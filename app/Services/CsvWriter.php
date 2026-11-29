<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams CSV downloads that open cleanly in Excel and cannot carry spreadsheet formulas.
 *
 * Text that a spreadsheet would treat as a formula (starting with =, +, -, @, tab or carriage return)
 * is prefixed with an apostrophe (OWASP "CSV injection"), because exported values include text typed
 * by members of the public, such as organisation names and locations.
 */
class CsvWriter
{
    private const FORMULA_TRIGGERS = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * @param  list<string>  $headings
     * @param  iterable<array<array-key, mixed>>  $rows
     */
    public function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF"); // UTF-8 byte order mark, so Excel shows accented characters correctly.
            fputcsv($output, $headings, escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map(self::cell(...), array_values($row)), escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $text = (string) $value;

        return $text !== '' && in_array($text[0], self::FORMULA_TRIGGERS, true) ? "'".$text : $text;
    }
}
