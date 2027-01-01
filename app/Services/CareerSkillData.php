<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use RuntimeException;

class CareerSkillData
{
    public function __construct(private ?string $path = null) {}

    /** @return array<string, mixed> */
    public function read(): array
    {
        $path = $this->path ?? database_path('seeders/career-skills.json');

        if (! is_readable($path)) {
            throw new RuntimeException('Cannot read the career skills seed file.');
        }

        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        Validator::make($data, [
            'version' => ['required', 'string', 'max:20'],
            'careers' => ['required', 'array'],
            'careers.*' => ['required', 'array', 'min:1'],
        ])->validate();

        $rules = [
            '*.source_key' => ['required', 'string', 'max:100'],
            '*.kind' => ['required', 'in:essential,transferable,software'],
            '*.element_id' => ['required', 'string', 'max:30'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.description' => ['present', 'nullable', 'string'],
            '*.category' => ['present', 'nullable', 'string', 'max:255'],
            '*.importance' => ['present', 'nullable', 'numeric', 'between:1,5'],
            '*.level' => ['present', 'nullable', 'numeric', 'between:0,7'],
            '*.importance_suppressed' => ['required', 'boolean'],
            '*.level_suppressed' => ['required', 'boolean'],
            '*.level_not_relevant' => ['required', 'boolean'],
            '*.hot_technology' => ['required', 'boolean'],
            '*.in_demand' => ['required', 'boolean'],
            '*.date_updated' => ['present', 'nullable', 'date_format:m/Y'],
            '*.domain_source' => ['present', 'nullable', 'string', 'max:255'],
        ];

        foreach ($data['careers'] as $code => $skills) {
            foreach (array_chunk($skills, 100) as $chunk) {
                Validator::make($chunk, $rules)->validate();
            }

            if (! preg_match('/^\d{2}-\d{4}\.\d{2}$/', $code)
                || count(array_unique(array_column($skills, 'source_key'))) !== count($skills)) {
                throw new RuntimeException('Invalid career code or duplicate skill keys: '.$code);
            }

            foreach ($skills as $skill) {
                if ($skill['kind'] === 'software'
                    ? $skill['importance'] !== null || $skill['level'] !== null
                    : $skill['importance'] === null || $skill['level'] === null) {
                    throw new RuntimeException('Invalid skill rating type: '.$code);
                }
            }
        }

        return $data;
    }
}
