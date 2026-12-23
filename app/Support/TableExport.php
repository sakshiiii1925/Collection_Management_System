<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TableExport
{
    public static function wants(Request $request): bool
    {
        return in_array(
            $request->query('download'),
            ['xlsx', 'csv', 'pdf'],
            true
        );
    }

    /**
     * Export all records matching the current filters.
     *
     * @param string[] $headings
     * @param callable $rowOf
     */
    public static function send(
        Request $request,
        string $name,
        array $headings,
        $query,
        callable $rowOf
    ): Response {
        $file = $name . '_' . now()->format('Ymd_His');

        // CSV DOWNLOAD
        if ($request->query('download') === 'csv') {
            return response()->streamDownload(function () use ($headings, $query, $rowOf) {
                $out = fopen('php://output', 'w');

                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headings);

                $query->chunk(500, function ($rows) use ($out, $rowOf) {
                    foreach ($rows as $row) {
                        fputcsv(
                            $out,
                            array_map([self::class, 'cell'], $rowOf($row))
                        );
                    }
                });

                fclose($out);
            }, $file . '.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        // PDF DOWNLOAD
        if ($request->query('download') === 'pdf') {
            $rows = [];

            $query->chunk(500, function ($records) use (&$rows, $rowOf) {
                foreach ($records as $record) {
                    $rows[] = array_map(
                        [self::class, 'pdfCell'],
                        $rowOf($record)
                    );
                }
            });

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
                'exports.table-pdf',
                [
                    'title' => $name,
                    'headings' => $headings,
                    'rows' => $rows,
                ]
            )->setPaper('a4', 'landscape');

            return $pdf->download($file . '.pdf');
        }

        // EXCEL DOWNLOAD
        $book = new SimpleXlsx(
            substr(
                preg_replace('/[^A-Za-z0-9 _-]/', '', $name),
                0,
                31
            ) ?: 'Sheet1',
            $headings
        );

        $query->chunk(500, function ($rows) use ($book, $rowOf) {
            foreach ($rows as $row) {
                $book->addRow(
                    array_map([self::class, 'cell'], $rowOf($row))
                );
            }
        });

        $tmp = tempnam(sys_get_temp_dir(), 'tbl');

        $book->save($tmp);

        return response()->download($tmp, $file . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Keep numbers numeric and protect spreadsheet exports
     * against formula injection.
     */
    private static function cell($value)
    {
        if (
            $value === null ||
            is_int($value) ||
            is_float($value) ||
            $value instanceof \DateTimeInterface
        ) {
            return $value;
        }

        $value = (string) $value;

        return preg_match('/^[=+\-@]/', $value) && !is_numeric($value)
            ? "'" . $value
            : $value;
    }

    /**
     * Convert values for PDF output.
     */
    private static function pdfCell($value)
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }
}
