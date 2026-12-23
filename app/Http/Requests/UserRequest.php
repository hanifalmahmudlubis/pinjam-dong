<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($target)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'unit' => ['nullable', 'string', 'max:255'],
            'password' => [$target ? 'nullable' : 'required', 'string', Password::min(8)],
            'is_active' => ['boolean'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->route('user')?->is($this->user())) {
                return;
            }
            if ($this->input('role') !== UserRole::Admin->value || ! $this->boolean('is_active')) {
                $validator->errors()->add('role', 'Kamu tidak bisa mencabut akses adminmu sendiri. Minta admin lain.');
            }
        }];
    }
}
