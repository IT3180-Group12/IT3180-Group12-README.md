<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, Unique|ValidationRule|array<mixed>|string>>
     */
    protected function profileRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
        ];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate user emails.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function emailRules(?int $userId = null): array
    {
        return [
            'required',
            'string',
            'email',
            'max:255',
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /**
     * Get the validation rules used to validate Vietnamese mobile numbers.
     *
     * @return array<int, string>
     */
    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/'];
    }

    /**
     * Strip separators and convert +84 / 84 prefixes to a leading 0.
     */
    protected function normalizePhone(?string $phone): ?string
    {
        $phone = preg_replace('/[\s.\-]/', '', (string) $phone);
        $phone = preg_replace('/^(\+84|84)/', '0', $phone);

        return $phone === '' ? null : $phone;
    }
}
