<?php

declare(strict_types=1);

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The sign-in form: an email, a password and whether to keep the session.
 */
final class SignInRequest extends FormRequest
{
    /**
     * The longest text the fields accept.
     */
    private const int MAX_LENGTH = 255;

    /**
     * Returns the rules the input is validated against.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:'.self::MAX_LENGTH],
            'password' => ['required', 'string', 'max:'.self::MAX_LENGTH],
            'remember' => ['boolean'],
        ];
    }

    /**
     * Returns the key the sign-in attempts are counted under: the email and the address it came from.
     */
    public function throttleKey(): string
    {
        return mb_strtolower(trim($this->string('email')->toString())).'|'.$this->ip();
    }
}
