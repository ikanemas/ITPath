<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCareerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'onet_soc_code' => ['required', 'string', 'regex:/^\d{2}-\d{4}\.\d{2}$/', Rule::unique('careers')->ignore($this->route('career'))],
            'description' => ['nullable', 'string', 'max:20000'],
            'is_active' => ['required', 'boolean'],
            'onet_version' => ['nullable', 'string', 'max:255'],
            'source_reference' => ['required', 'string', 'max:255'],
            'emasco_code' => ['nullable', 'required_with:emasco_title', 'string', 'max:255'],
            'emasco_title' => ['nullable', 'required_with:emasco_code', 'string', 'max:255'],
            'mapping_notes' => ['nullable', 'string', 'max:5000'],
        ];

        foreach (['realistic', 'investigative', 'artistic', 'social', 'enterprising', 'conventional'] as $area) {
            $rules[$area] = ['required', 'numeric', 'between:1,7'];
        }

        return $rules;
    }
}
