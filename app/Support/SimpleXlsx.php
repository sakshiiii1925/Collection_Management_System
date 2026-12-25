<?php

namespace App\Support;

use ZipArchive;

/**
 * Minimal single-sheet .xlsx writer (needs only the PHP zip extension; no Composer package).
 * Cells: string => text, int/float => number, DateTimeInterface => date, null / '' => empty.
 * Rows are streamed to a temporary file, so large reports do not need much memory.
 */
class SimpleXlsx
{
    private $handle;

    private string $sheetFile;

    private int $rowNo = 0;
    private int $columnCount = 0;

    /** @param string[] $headings  @param float[] $widths optional column widths, in characters */
    public function __construct(private string $sheetName, array $headings, private int $defaultWidth = 18)
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Excel download needs the PHP zip extension. Enable it, or download the CSV instead.');
        }
        $this->sheetFile = tempnam(sys_get_temp_dir(), 'xlsx');
        $this->handle = fopen($this->sheetFile, 'w');
        $cols = count($headings);
        $this->columnCount = $cols;
        fwrite($this->handle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols><col min="1" max="' . max($cols, 1) . '" width="' . $this->defaultWidth . '" customWidth="1"/></cols>'
            . '<sheetData>');
        $this->writeRow($headings, 2); // style 2 = bold header
    }

    public function addRow(array $cells): void
    {
        $this->writeRow($cells, 0);
    }

    /** Write the workbook to $path. */
    public function save(string $path): void
    {
        $lastColumn = $this->colName(max(0, $this->columnCount - 1));

fwrite(
    $this->handle,
    '</sheetData>'
    . '<autoFilter ref="A1:' . $lastColumn . $this->rowNo . '"/>'
    . '</worksheet>'
);
        fclose($this->handle);

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the Excel file.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->esc(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $this->sheetName), 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        // cell styles: 0 = normal, 1 = date (m/d/yyyy), 2 = bold header
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="14" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs></styleSheet>');
        $zip->addFile($this->sheetFile, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($this->sheetFile);
    }

    private function writeRow(array $cells, int $style): void
    {
        $this->rowNo++;
        $xml = '<row r="' . $this->rowNo . '">';
        $col = 0;
        foreach ($cells as $v) {
            $ref = $this->colName($col++) . $this->rowNo;
            if ($v === null || $v === '') {
                continue;
            }
            if ($v instanceof \DateTimeInterface) {
                $serial = (int) floor((strtotime($v->format('Y-m-d') . ' UTC') / 86400) + 25569);
                $xml .= '<c r="' . $ref . '" s="1"><v>' . $serial . '</v></c>';
            } elseif (is_int($v) || is_float($v)) {
                $xml .= '<c r="' . $ref . '"' . ($style ? ' s="' . $style . '"' : '') . '><v>' . (is_float($v) ? rtrim(rtrim(sprintf('%.10F', $v), '0'), '.') : $v) . '</v></c>';
            } else {
                $xml .= '<c r="' . $ref . '" t="inlineStr"' . ($style ? ' s="' . $style . '"' : '') . '><is><t xml:space="preserve">' . $this->esc((string) $v) . '</t></is></c>';
            }
        }
        fwrite($this->handle, $xml . '</row>');
    }

    private function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s); // characters XML cannot carry

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colName(int $i): string
    {
        $n = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $n = chr(65 + ($i - 1) % 26) . $n;
        }

        return $n;
    }
}
