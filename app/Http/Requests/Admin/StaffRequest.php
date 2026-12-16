<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'gate_name' => ['nullable', 'string', 'max:60'],
            'password' => [$this->route('user') ? 'nullable' : 'required', Password::defaults()],
            'is_active' => ['boolean'],
        ];
    }
}
