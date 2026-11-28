<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueUserEmail implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreUserId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $query = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value), 'UTF-8')]);

        if ($this->ignoreUserId !== null) {
            $query->where('user_id', '!=', $this->ignoreUserId);
        }

        if ($query->exists()) {
            $fail('This email is already registered to an account. Each email can have only one role.');
        }
    }
}
