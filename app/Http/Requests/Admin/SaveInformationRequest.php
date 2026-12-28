<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveInformationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $section = $this->route('information');

        if ($this->missing('slug')) {
            $this->merge(['slug' => $section?->slug ?? 'section-'.Str::uuid()]);
        }

        if ($section?->slug === 'riasec') {
            foreach (str_split('RIASEC') as $index => $code) {
                $title = $this->input("items.$index.title");
                if (is_string($title) && filled($title) && ! preg_match('/\([RIASEC]\)$/', $title)) {
                    $this->merge(["items.$index.title" => $title." ($code)"]);
                }
            }
        } elseif (is_array($this->input('items'))) {
            $this->merge(['items' => array_values(array_filter(
                $this->input('items'),
                static fn (mixed $item): bool => ! is_array($item) || filled($item['title'] ?? null) || filled($item['body'] ?? null),
            ))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $section = $this->route('information');
        $slugRules = ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', Rule::unique('information')->ignore($section)];

        if ($section !== null) {
            $slugRules[] = Rule::in([$section->slug]);
        } else {
            $slugRules[] = Rule::notIn(['careers', 'riasec', 'understanding-results', 'emasco']);
        }

        $rules = [
            'slug' => $slugRules,
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'items' => ['nullable', 'array', 'max:30'],
            'items.*' => ['array:title,body'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.body' => ['required', 'string', 'max:5000'],
        ];

        if ($section?->slug === 'riasec') {
            $rules['items'] = ['required', 'array', 'size:6'];

            foreach (str_split('RIASEC') as $index => $code) {
                $rules["items.$index.title"] = ['required', 'string', 'max:255', "regex:/^.+ \\($code\\)$/u"];
            }
        }

        return $rules;
    }
}
