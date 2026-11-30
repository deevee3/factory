<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Import;
use App\Models\InboxMessage;
use App\Models\Source;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Real import handling: CSV, JSON and ICS files are validated, stored in the
 * app's own tables, and audited in afterthought_imports. The file content is
 * kept on the import row so "Retry import" reprocesses the stored file without
 * writing anything to disk.
 */
class Importer
{
    private const REQUIRED_COLUMNS = [
        'inbox' => ['sender', 'subject'],
        'calendar' => ['title', 'start_at'],
        'tasks' => ['title'],
    ];

    public function import(User $user, string $content, string $fileName, string $sourceType): Import
    {
        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (! in_array($extension, ['csv', 'json', 'ics'], true)) {
            return Import::create([
                'user_id' => $user->id,
                'file_name' => $fileName,
                'file_type' => $extension,
                'source_type' => $sourceType,
                'status' => 'failed',
                'rows_imported' => 0,
                'error' => 'Unsupported file type. Use CSV, JSON, or ICS.',
            ]);
        }

        $import = Import::create([
            'user_id' => $user->id,
            'file_name' => $fileName,
            'file_type' => $extension,
            'source_type' => $sourceType,
            'status' => 'stored',
            'rows_imported' => 0,
            'raw_content' => $content,
        ]);

        return $this->process($user, $import);
    }

    /**
     * Parse and store the content of an already-recorded import.
     */
    public function retry(User $user, Import $import): Import
    {
        return $this->process($user, $import);
    }

    private function process(User $user, Import $import): Import
    {
        try {
            $rows = match ($import->file_type) {
                'csv' => $this->rowsFromCsv($import->raw_content ?? '', $import->source_type),
                'json' => $this->rowsFromJson($import->raw_content ?? ''),
                'ics' => $this->eventsFromIcs($import->raw_content ?? ''),
                default => [],
            };

            $source = Source::create([
                'user_id' => $user->id,
                'type' => $import->source_type,
                'name' => $import->file_name,
                'source_ref' => 'import:'.$import->id,
                'imported_at' => Carbon::now(),
            ]);

            $stored = 0;

            foreach ($rows as $row) {
                $stored += $this->storeRow($user, $source, $import->source_type, $row) ? 1 : 0;
            }

            $import->update([
                'status' => $stored > 0 ? 'imported' : 'failed',
                'rows_imported' => $stored,
                'error' => $stored > 0 ? null : 'No usable rows found in the file.',
            ]);
        } catch (\Throwable $e) {
            $import->update([
                'status' => 'failed',
                'rows_imported' => 0,
                'error' => $e->getMessage(),
            ]);
        }

        return $import;
    }

    /**
     * CSV: header row first, then one record per line.
     */
    private function rowsFromCsv(string $content, string $sourceType): array
    {
        $lines = array_filter(preg_split('/\r\n|\r|\n/', trim($content)), fn ($line) => $line !== '');

        if ($lines === []) {
            throw new \InvalidArgumentException('The file is empty.');
        }

        $header = array_map('strtolower', array_map('trim', str_getcsv(array_shift($lines))));
        $missing = array_diff(self::REQUIRED_COLUMNS[$sourceType] ?? [], $header);

        if ($missing !== []) {
            throw new \InvalidArgumentException('The CSV is missing required columns: '.implode(', ', $missing));
        }

        $rows = [];

        foreach ($lines as $line) {
            $values = str_getcsv($line);
            $row = [];

            foreach ($header as $index => $column) {
                $row[$column] = trim($values[$index] ?? '');
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * JSON: an array of records, or an object keyed by messages/events/tasks/rows.
     */
    private function rowsFromJson(string $content): array
    {
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new \InvalidArgumentException('The JSON could not be read.');
        }

        if (isset($decoded[0]) && is_array($decoded[0])) {
            return array_map(fn ($row) => array_change_key_case($row, CASE_LOWER), $decoded);
        }

        foreach (['messages', 'events', 'tasks', 'rows', 'items'] as $key) {
            if (isset($decoded[$key]) && is_array($decoded[$key])) {
                return array_map(fn ($row) => array_change_key_case($row, CASE_LOWER), $decoded[$key]);
            }
        }

        throw new \InvalidArgumentException('The JSON has no array of records to import.');
    }

    /**
     * ICS: one row per VEVENT block.
     */
    private function eventsFromIcs(string $content): array
    {
        $content = str_replace("\r\n ", '', $content);
        $events = [];

        if (preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $content, $matches) === 0) {
            throw new \InvalidArgumentException('The ICS file has no events (BEGIN:VEVENT blocks).');
        }

        foreach ($matches[1] as $block) {
            $summary = $this->field($block, 'SUMMARY');
            $start = $this->field($block, 'DTSTART');

            if ($summary === null || $start === null) {
                continue;
            }

            $events[] = [
                'title' => $summary,
                'start_at' => $start,
                'end_at' => $this->field($block, 'DTEND'),
                'attendees' => $this->field($block, 'ATTENDEE'),
                'status' => 'confirmed',
            ];
        }

        return $events;
    }

    private function field(string $block, string $name): ?string
    {
        if (preg_match('/^'.$name.'(;[^:]*)?:(.*)$/m', $block, $match)) {
            $value = trim($match[2]);

            return $value === '' ? null : $value;
        }

        return null;
    }

    private function storeRow(User $user, Source $source, string $sourceType, array $row): bool
    {
        foreach (self::REQUIRED_COLUMNS[$sourceType] ?? [] as $column) {
            if (($row[$column] ?? '') === '') {
                return false;
            }
        }

        if ($sourceType === 'calendar' && $this->parseDate($row['start_at']) === null) {
            return false;
        }

        match ($sourceType) {
            'inbox' => InboxMessage::create([
                'user_id' => $user->id,
                'source_id' => $source->id,
                'sender' => $row['sender'],
                'subject' => $row['subject'],
                'body' => $row['body'] ?? null,
                'received_at' => $this->parseDate($row['received_at'] ?? null) ?? Carbon::now(),
                'status' => strtolower($row['status'] ?? 'unread'),
            ]),
            'calendar' => CalendarEvent::create([
                'user_id' => $user->id,
                'source_id' => $source->id,
                'title' => $row['title'],
                'start_at' => $this->parseDate($row['start_at']),
                'end_at' => $this->parseDate($row['end_at'] ?? null),
                'attendees' => $row['attendees'] ?? null,
                'status' => strtolower($row['status'] ?? 'confirmed'),
            ]),
            'tasks' => Task::create([
                'user_id' => $user->id,
                'source_id' => $source->id,
                'title' => $row['title'],
                'due_at' => $this->parseDate($row['due_at'] ?? null),
                'priority' => strtolower($row['priority'] ?? 'medium'),
                'status' => strtolower($row['status'] ?? 'open'),
            ]),
            default => null,
        };

        return true;
    }

    private function parseDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})Z?$/', $value, $match)) {
            return Carbon::create((int) $match[1], (int) $match[2], (int) $match[3], (int) $match[4], (int) $match[5], (int) $match[6]);
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
