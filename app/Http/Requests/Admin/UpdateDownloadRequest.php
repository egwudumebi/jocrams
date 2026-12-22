<?php

namespace App\Http\Requests\Admin;

use App\Enums\Visibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDownloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $effectiveVisibility = $this->input('visibility') ?? $this->route('download')?->visibility?->value;

        if ($effectiveVisibility !== Visibility::TierSpecific->value) {
            $this->merge(['allowed_tier_ids' => null]);
        } elseif ($this->has('allowed_tier_ids') && is_string($this->input('allowed_tier_ids'))) {
            $decoded = json_decode($this->input('allowed_tier_ids'), true);
            if (is_array($decoded)) {
                $this->merge(['allowed_tier_ids' => $decoded]);
            }
        }

        if ($this->has('is_active')) {
            $this->merge(['is_active' => filter_var($this->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $this->input('is_active')]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'visibility' => ['sometimes', Rule::enum(Visibility::class)],
            'allowed_tier_ids' => ['nullable', 'required_if:visibility,tier_specific', 'array', 'min:1'],
            'allowed_tier_ids.*' => ['integer', 'exists:membership_tiers,id'],
            'is_active' => ['sometimes', 'boolean'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:25600'],
        ];
    }
}
