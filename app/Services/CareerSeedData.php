<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use RuntimeException;
use SplFileObject;

class CareerSeedData
{
    private const COLUMNS = [
        'O*NET-SOC Code' => 'onet_soc_code',
        'O*NET Occupation' => 'name',
        'eMASCO Code' => 'emasco_code',
        'eMASCO Career Title' => 'emasco_title',
        'R' => 'realistic',
        'I' => 'investigative',
        'A' => 'artistic',
        'S' => 'social',
        'E' => 'enterprising',
        'C' => 'conventional',
    ];

    public function __construct(private ?string $path = null) {}

    /**
     * @return list<array{onet_soc_code: string, name: string, emasco_code: string, emasco_title: string, realistic: string, investigative: string, artistic: string, social: string, enterprising: string, conventional: string, description?: ?string, source_reference?: string, mapping_notes?: string}>
     */
    public function rows(): array
    {
        $path = $this->path ?? database_path('seeders/careers.csv');

        if (! is_readable($path)) {
            throw new RuntimeException("Cannot read career seed CSV: {$path}");
        }

        $file = new SplFileObject($path, 'r');
        $headers = $file->fgetcsv(',', '"', '');

        if ($headers === false || $headers === [null]) {
            throw new RuntimeException('The career seed CSV is empty.');
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
        $headers = array_map(static fn (?string $header): string => trim((string) $header), $headers);
        $missingHeaders = array_diff(array_keys(self::COLUMNS), $headers);

        if ($missingHeaders !== []) {
            throw new RuntimeException('Missing career seed CSV headers: '.implode(', ', $missingHeaders));
        }

        if (count($headers) !== count(array_unique($headers))) {
            throw new RuntimeException('The career seed CSV contains duplicate headers.');
        }

        $rows = [];
        $attributes = [];
        $rowNumber = 1;

        while (! $file->eof()) {
            $values = $file->fgetcsv(',', '"', '');
            $rowNumber++;

            if ($values === false || array_filter($values, static fn (?string $value): bool => trim((string) $value) !== '') === []) {
                continue;
            }

            if (count($values) !== count($headers)) {
                throw new RuntimeException("Career seed CSV row {$rowNumber} has a different number of columns from the header.");
            }

            $record = array_combine($headers, $values);

            foreach (self::COLUMNS as $header => $field) {
                $rows[$rowNumber][$field] = trim((string) $record[$header]);
                $attributes["rows.{$rowNumber}.{$field}"] = "CSV row {$rowNumber} ({$header})";
            }

            if (array_key_exists('Job scope', $record)) {
                $description = trim((string) $record['Job scope']);
                $rows[$rowNumber]['description'] = $description === '' ? null : $description;
                $attributes["rows.{$rowNumber}.description"] = "CSV row {$rowNumber} (Job scope)";
            }

            foreach (['Source reference' => 'source_reference', 'Mapping notes' => 'mapping_notes', 'O*NET Version' => 'onet_version', 'Catalogue group' => 'catalogue_group', 'Selection basis' => 'selection_basis'] as $header => $field) {
                $value = trim((string) ($record[$header] ?? ''));

                if ($value !== '') {
                    $rows[$rowNumber][$field] = $value;
                    $attributes["rows.{$rowNumber}.{$field}"] = "CSV row {$rowNumber} ({$header})";
                }
            }
        }

        $rules = [
            'rows' => ['required', 'array'],
            'rows.*.onet_soc_code' => ['required', 'regex:/^\d{2}-\d{4}\.\d{2}$/', 'distinct'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.emasco_code' => ['nullable', 'required_with:rows.*.emasco_title', 'regex:/^\d{4}-\d{2}$/'],
            'rows.*.emasco_title' => ['nullable', 'required_with:rows.*.emasco_code', 'string', 'max:255'],
            'rows.*.description' => ['nullable', 'string'],
            'rows.*.source_reference' => ['sometimes', 'string', 'max:255'],
            'rows.*.mapping_notes' => ['sometimes', 'string'],
            'rows.*.onet_version' => ['sometimes', 'string', 'max:255'],
            'rows.*.catalogue_group' => ['sometimes', 'in:Digital technology,Related field'],
            'rows.*.selection_basis' => ['sometimes', 'string'],
        ];

        foreach (['realistic', 'investigative', 'artistic', 'social', 'enterprising', 'conventional'] as $field) {
            $rules["rows.*.{$field}"] = ['required', 'numeric', 'between:0,999.99'];
        }

        Validator::make(['rows' => $rows], $rules, [], $attributes)->validate();

        return array_values($rows);
    }
}
