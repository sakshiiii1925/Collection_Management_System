<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\Response;

/**
 * One place for the "Download" button on list pages.
 * A list page calls TableExport::wants($request) and, if true, returns TableExport::send(...) with the
 * same (unpaginated) query it uses for the screen, so the file holds every row the filters match.
 * Format comes from ?download=xlsx, ?download=csv or ?download=pdf.
 */
class TableExport
{
    public static function wants(Request $request): bool
    {
        return in_array($request->query('download'), ['xlsx', 'csv', 'pdf'], true);
    }

    /**
     * @param Builder|\Illuminate\Database\Query\Builder $query unpaginated query (ordered)
     * @param string[] $headings
     * @param callable $rowOf  fn ($model): array  (same length as $headings)
     */
    public static function send(Request $request, string $name, array $headings, $query, callable $rowOf): Response
    {
        $file = $name . '_' . now()->format('Ymd_His');

        if ($request->query('download') === 'pdf') {
            $pdf = new SimplePdf(str_replace('_', ' ', $name), $headings);
            $query->chunk(500, function ($rows) use ($pdf, $rowOf) {
                foreach ($rows as $r) {
                    $pdf->addRow($rowOf($r));
                }
            });

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $file . '.pdf"',
            ]);
        }

        if ($request->query('download') === 'csv') {
            return response()->streamDownload(function () use ($headings, $query, $rowOf) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens UTF-8 correctly
                fputcsv($out, $headings);
                $query->chunk(500, function ($rows) use ($out, $rowOf) {
                    foreach ($rows as $r) {
                        fputcsv($out, array_map([self::class, 'cell'], $rowOf($r)));
                    }
                });
                fclose($out);
            }, $file . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $book = new SimpleXlsx(substr(preg_replace('/[^A-Za-z0-9 _-]/', '', $name), 0, 31) ?: 'Sheet1', $headings);
        $query->chunk(500, function ($rows) use ($book, $rowOf) {
            foreach ($rows as $r) {
                $book->addRow(array_map([self::class, 'cell'], $rowOf($r)));
            }
        });
        $tmp = tempnam(sys_get_temp_dir(), 'tbl');
        $book->save($tmp);

        return response()->download($tmp, $file . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Keep numbers numeric, everything else text; neutralise spreadsheet formula injection in text. */
    private static function cell($v)
    {
        if ($v === null || is_int($v) || is_float($v) || $v instanceof \DateTimeInterface) {
            return $v;
        }
        $v = (string) $v;

        return preg_match('/^[=+\-@]/', $v) && ! is_numeric($v) ? "'" . $v : $v;
    }
}
