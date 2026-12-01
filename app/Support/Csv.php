<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** Neutralise l'injection de formules (Excel/LibreOffice) dans les cellules exportées. */
    public static function safe(mixed $value): string
    {
        $v = (string) ($value ?? '');

        return ($v !== '' && str_contains("=+-@\t\r", $v[0])) ? "'".$v : $v;
    }

    /** @param list<string> $headers  @param iterable<array> $rows */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
            fputcsv($out, $headers, ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safe'], $row), ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
