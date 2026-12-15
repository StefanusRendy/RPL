<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($this->user()->getKey(), 'id_user'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        $this->user()?->peran === 'pengemudi'
                        && Str::endsWith(Str::lower((string) $value), ['@admin.com', '@operator.com'])
                    ) {
                        $fail('Domain email tersebut khusus untuk akun pengelola.');
                    }
                },
            ],
        ];
    }
}
