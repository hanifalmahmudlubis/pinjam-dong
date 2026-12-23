<?php

namespace App\Http\Requests;

use App\Enums\AssetType;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requires_approval' => $this->boolean('requires_approval'),
            'is_active' => $this->boolean('is_active'),
            'buffer_minutes' => $this->input('buffer_minutes') ?? 0,
        ]);
        if ($this->input('type') !== AssetType::Tool->value) {
            $this->merge(['quantity' => 1]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(AssetType::class)],
            'code' => ['required', 'string', 'max:30', Rule::unique('assets')->ignore($this->route('asset'))],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'manager_id' => ['nullable', Rule::exists('users', 'id')->where('is_active', true)
                ->whereIn('role', [UserRole::Approver->value, UserRole::Admin->value])],
            'requires_approval' => ['boolean'],
            'buffer_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'max_duration_hours' => ['nullable', 'integer', 'min:1', 'max:2160'],
            'is_active' => ['boolean'],
        ];
    }
}
