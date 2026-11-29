<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * Minimal CSV writer for the export controls in the PRD (audit export,
 * transaction export, flag export). One helper instead of three copies.
 */
class Csv
{
    public static function download(string $filename, array $headers, array $rows): Response
    {
        $lines = [self::row($headers)];

        foreach ($rows as $row) {
            $lines[] = self::row($row);
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public static function row(array $values): string
    {
        return implode(',', array_map(static function ($value): string {
            $value = $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i') : (string) $value;

            return '"'.str_replace('"', '""', $value).'"';
        }, $values));
    }
}
