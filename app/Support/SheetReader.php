<?php

namespace App\Support;

use DOMDocument;
use ZipArchive;

/** Reads the first sheet of a CSV / TSV / XLSX upload into rows keyed by normalised header. */
class SheetReader
{
    public static function normalizeHeader($value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', (string) $value);

        return preg_replace('/[^a-z0-9_]/', '', preg_replace('/[\s\-]+/', '_', strtolower(trim($value))));
    }

    public static function read(string $path, string $extension): array
    {
        return strtolower($extension) === 'xlsx' ? self::readXlsx($path) : self::readDelimited($path);
    }

    /** Pasted text with a user-chosen separator and "optionally enclosed by" character. */
    public static function readText(string $text, string $delimiter, string $enclosure = '"'): array
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, preg_replace('/^\xEF\xBB\xBF/', '', $text));
        rewind($handle);

        return self::readHandle($handle, $delimiter, $enclosure);
    }

    private static function readDelimited(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \RuntimeException('Unable to read the uploaded file.');
        }

        return self::readHandle($handle, null, '"');
    }

    private static function readHandle($handle, ?string $delimiter, string $enclosure): array
    {
        if ($delimiter === null) {
            $first = (string) fgets($handle);
            rewind($handle);
            $delimiter = substr_count($first, "\t") > substr_count($first, ',') ? "\t" : (substr_count($first, ';') > substr_count($first, ',') ? ';' : ',');
        }
        $enclosure = $enclosure === '' ? "\x01" : substr($enclosure, 0, 1); // "\x01" = effectively no enclosure

        do {
            $headerRow = fgetcsv($handle, 0, $delimiter, $enclosure) ?: [];
        } while ($headerRow !== [] && count(array_filter($headerRow, fn ($v) => trim((string) $v) !== '')) === 0 && ! feof($handle));
        $headers = array_map([self::class, 'normalizeHeader'], $headerRow);
        $rows = [];
        while (($values = fgetcsv($handle, 0, $delimiter, $enclosure)) !== false) {
            if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $mapped = [];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $mapped[$h] = trim((string) ($values[$i] ?? ''));
                }
            }
            $rows[] = $mapped;
        }
        fclose($handle);

        return $rows;
    }

    private static function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class) || ! class_exists(DOMDocument::class)) {
            throw new \RuntimeException('XLSX upload needs the PHP zip and xml extensions. Enable them, or upload a CSV file.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Invalid XLSX file.');
        }
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $doc = new DOMDocument();
            $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
            foreach ($doc->getElementsByTagName('si') as $si) {
                $t = '';
                foreach ($si->getElementsByTagName('t') as $node) {
                    $t .= $node->textContent;
                }
                $shared[] = $t;
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            throw new \RuntimeException('The workbook has no first worksheet.');
        }
        $doc = new DOMDocument();
        $doc->loadXML($sheet, LIBXML_NONET | LIBXML_NOBLANKS);

        $matrix = [];
        foreach ($doc->getElementsByTagName('row') as $rowNode) {
            $line = [];
            foreach ($rowNode->getElementsByTagName('c') as $cell) {
                preg_match('/^[A-Z]+/', $cell->getAttribute('r'), $m);
                $col = 0;
                foreach (str_split($m[0] ?? 'A') as $ch) {
                    $col = $col * 26 + (ord($ch) - 64);
                }
                $col--;
                $type = $cell->getAttribute('t');
                $value = '';
                if ($type === 'inlineStr') {
                    foreach ($cell->getElementsByTagName('t') as $t) {
                        $value .= $t->textContent;
                    }
                } else {
                    $v = $cell->getElementsByTagName('v')->item(0);
                    $value = $v?->textContent ?? '';
                    if ($type === 's') {
                        $value = $shared[(int) $value] ?? '';
                    }
                }
                $line[$col] = $value;
            }
            if ($line) {
                $max = max(array_keys($line));
                $dense = [];
                for ($i = 0; $i <= $max; $i++) {
                    $dense[$i] = $line[$i] ?? '';
                }
                $matrix[] = $dense;
            }
        }
        if (! $matrix) {
            return [];
        }
        // Header row = first row with any text (files often start with blank rows)
        $start = 0;
        foreach ($matrix as $i => $line) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) > 0) {
                $start = $i;
                break;
            }
        }
        $headers = array_map([self::class, 'normalizeHeader'], $matrix[$start]);
        $rows = [];
        foreach (array_slice($matrix, $start + 1) as $line) {
            $values = [];
            foreach ($headers as $i => $h) {
                if ($h !== '') {
                    $values[$h] = trim((string) ($line[$i] ?? ''));
                }
            }
            if (count(array_filter($values, fn ($v) => $v !== ''))) {
                $rows[] = $values;
            }
        }

        return $rows;
    }
}
