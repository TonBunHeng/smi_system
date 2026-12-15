<?php

namespace App\Support;

use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Download a table as CSV, Excel (XLSX) or a print-ready page that the browser saves as PDF. */
class Export
{
    public const FORMATS = ['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'];

    /**
     * @param  array<int, string>  $headings
     * @param  iterable<array<int, mixed>>  $rows
     * @param  array<string, string>  $filters  Labels of the filters applied, shown on the printed page.
     */
    public static function download(string $format, string $title, array $headings, iterable $rows, array $filters = []): Response
    {
        $name = Str::slug(Str::ascii($title)) ?: 'export';
        $name .= '-'.now(config('iis.timezone'))->format('Ymd-Hi');

        return match ($format) {
            'xlsx' => self::xlsx($name.'.xlsx', $headings, $rows),
            'pdf' => response()->view('exports.print', compact('title', 'headings', 'rows', 'filters'))
                ->header('Cache-Control', 'private, no-store'),
            default => self::csv($name.'.csv', $headings, $rows),
        };
    }

    private static function csv(string $file, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 byte order mark so Excel shows Khmer correctly
            fputcsv($out, $headings, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'text'], $row), ',', '"', '');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private static function xlsx(string $file, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $writer = new Writer;
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headings, (new Style)->setFontBold()));
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($v) => is_int($v) || is_float($v) ? $v : (string) ($v ?? ''), $row)));
            }
            $writer->close();
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store']);
    }

    /** Spreadsheet programs run cells that start with = + - @ as formulas; prefix them so they stay text. */
    public static function text(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[\s]*[=+\-@\t\r]/u', $value) ? "'".$value : $value;
    }
}
