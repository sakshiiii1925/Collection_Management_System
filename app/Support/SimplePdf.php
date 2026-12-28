<?php

namespace App\Support;

/**
 * Minimal table-to-PDF writer (A4 landscape, built-in Helvetica, header repeated on every page),
 * so list pages can offer a PDF download without any extra package.
 */
class SimplePdf
{
    private const W = 842.0;   // A4 landscape, points
    private const H = 595.0;
    private const M = 28.0;    // page margin
    private const FS = 7.5;    // font size
    private const LEAD = 14.0; // row height

    private array $rows = [];

    /**
     * @param int $repeat 0 fits every column on one page width. A number above 0 is for wide reports: columns keep a
     *                    readable width and continue on the next page, with the first $repeat columns shown again.
     */
    public function __construct(private string $title, private array $headings, private int $repeat = 0) {}

    public function addRow(array $row): void
    {
        $this->rows[] = array_map(fn ($v) => $this->latin($v), array_values($row));
    }

    public function output(): string
    {
        $n = count($this->headings);
        $heads = array_map(fn ($h) => $this->latin($h), $this->headings);

        // column widths follow the longest text in each column (capped), then are scaled to fit the page
        $want = [];
        foreach ($heads as $i => $h) {
            $len = strlen($h);
            foreach (array_slice($this->rows, 0, 300) as $r) {
                $len = max($len, min(strlen($r[$i] ?? ''), 34));
            }
            $want[$i] = max(4, min($len, 34));
        }
        $usable = self::W - 2 * self::M;
        if ($this->repeat > 0) {
            [$bands, $width] = $this->bands($heads, $usable);
        } else {
            $scale = $usable / array_sum($want);
            $width = array_map(fn ($w) => $w * $scale, $want);
            $bands = [array_keys($heads)];
        }

        $perPage = (int) floor((self::H - 2 * self::M - 22) / self::LEAD) - 1;
        $pages = array_chunk($this->rows, max(1, $perPage)) ?: [[]];
        $total = count($pages) * count($bands);
        $pageNo = 0;

        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $next = 5;

        foreach ($pages as $chunk) {
          foreach ($bands as $band) {
            $bandWidth = array_map(fn ($i) => $width[$i], $band);
            $pageNo++;
            $c = '';
            $y = self::H - self::M;
            $c .= $this->text(self::M, $y, $this->title . '  -  ' . now()->format('d-m-Y H:i') . '  (' . count($this->rows) . ' rows)', 9, true);
            $y -= 20;
            $c .= $this->line($y, $bandWidth, true);
            $x = self::M;
            foreach ($band as $i) {
                $c .= $this->text($x + 2, $y - 10, $this->fit($heads[$i], $width[$i]), self::FS, true);
                $x += $width[$i];
            }
            $y -= self::LEAD;
            foreach ($chunk as $r) {
                $x = self::M;
                foreach ($band as $i) {
                    $c .= $this->text($x + 2, $y - 10, $this->fit((string) ($r[$i] ?? ''), $width[$i]), self::FS, false);
                    $x += $width[$i];
                }
                $y -= self::LEAD;
                $c .= $this->line($y + 1, $bandWidth, false);
            }
            $c .= $this->text(self::W - self::M - 60, 14, 'Page ' . $pageNo . ' of ' . $total, 7, false);

            $cid = $next++;
            $pid = $next++;
            $objs[$cid] = '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . "\nendstream";
            $objs[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] /Contents ' . $cid . ' 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> >>';
            $kids[] = $pid . ' 0 R';
          }
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);

        $pdf = "%PDF-1.4\n";
        $off = [];
        foreach ($objs as $id => $body) {
            $off[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref
0 ' . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= 'trailer << /Size ' . (count($objs) + 1) . ' /Root 1 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF";

        return $pdf;
    }

    /** Wide mode: a readable width for each column, and the groups of columns that go on one page. */
    private function bands(array $heads, float $usable): array
    {
        $width = [];
        foreach ($heads as $i => $h) {
            $len = strlen($h);
            foreach ($this->rows as $r) {
                $len = max($len, strlen($r[$i] ?? ''));
            }
            $width[$i] = min(max($len, 3), 30) * self::FS * 0.62 + 6;
        }
        $fixed = array_slice(array_keys($heads), 0, $this->repeat);
        $fixedWidth = array_sum(array_map(fn ($i) => $width[$i], $fixed));

        $bands = [];
        $band = [];
        $used = $fixedWidth;
        foreach (array_slice(array_keys($heads), $this->repeat) as $i) {
            if ($band && $used + $width[$i] > $usable) {
                $bands[] = array_merge($fixed, $band);
                $band = [];
                $used = $fixedWidth;
            }
            $band[] = $i;
            $used += $width[$i];
        }
        $bands[] = array_merge($fixed, $band);

        return [$bands, $width];
    }

    private function text(float $x, float $y, string $s, float $size, bool $bold): string
    {
        $s = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);

        return sprintf("BT /%s %.1f Tf %.1f %.1f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, $s);
    }

    private function line(float $y, array $width, bool $heavy): string
    {
        return sprintf("%s %.1f %.1f m %.1f %.1f l S\n", $heavy ? '0.8 w 0 G' : '0.3 w 0.75 G', self::M, $y, self::M + array_sum($width), $y);
    }

    /** Cut a text so it fits its column (Helvetica averages about half the font size per character). */
    private function fit(string $s, float $w): string
    {
        $max = max(2, (int) floor(($w - 4) / (self::FS * 0.5)));

        return strlen($s) > $max ? substr($s, 0, $max - 2) . '..' : $s;
    }

    /** Built-in PDF fonts only know Latin-1: convert, and replace what cannot be shown. */
    private function latin($v): string
    {
        $s = (string) ($v ?? '');
        $s = preg_replace('/\s+/', ' ', $s);
        $c = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $s);

        return $c === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $c;
    }
}
