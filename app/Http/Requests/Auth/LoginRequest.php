<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\AuditLogger;

/**
 * Login by email OR operator ID (user_code), on one of three tabs:
 * user (also admins), distributor, operator.
 */
class LoginRequest extends FormRequest
{
    protected ?string $throttleKey = null;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'account' => ['nullable', Rule::in(['user', 'distributor', 'operator'])],
        ];
    }

    /** @throws ValidationException */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = $this->resolveUser();

        // One generic message for unknown account, bad password and wrong tab: no account enumeration.
        if (! $user || ! $user->password || ! Hash::check($this->string('password')->toString(), $user->password) || ! $this->matchesTab($user)) {
            RateLimiter::hit($this->throttleKey());
            app(AuditLogger::class)->log('auth.login_failed', null, ['login_identifier' => Str::limit($this->string('login')->toString(), 120)]);

            throw ValidationException::withMessages(['login' => trans('auth.failed')]);
        }

        // Only reveal the account state once the password has proven who is asking.
        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'login' => 'This account has been deactivated. Please contact your company or Vendigo.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));
        app(AuditLogger::class)->log('auth.login', $user, ['role' => $user->role->value]);

        RateLimiter::clear($this->throttleKey());
    }

    /** Email if it contains "@", otherwise an operator ID such as rahim4821. */
    protected function resolveUser(): ?User
    {
        $login = Str::lower(trim($this->string('login')->toString()));

        return str_contains($login, '@')
            ? User::where('email', $login)->first()
            : User::where('user_code', $login)->first();
    }

    protected function matchesTab(User $user): bool
    {
        return match ($this->input('account', 'user')) {
            'distributor' => $user->role === Role::Distributor,
            'operator' => $user->role === Role::Operator,
            default => in_array($user->role, [Role::User, Role::Admin], true),
        };
    }

    /** @throws ValidationException */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return $this->throttleKey ??= Str::transliterate(Str::lower($this->string('login')->toString()).'|'.$this->ip());
    }
}
