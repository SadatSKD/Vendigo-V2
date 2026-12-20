<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Replenisher;
use App\Models\User;
use App\Notifications\OperatorInvited;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * A company adds an operator: we create the account, generate the ID (first name + 4 digits) and email it
 * with a link where the operator sets their own password. Operators cannot sign up on their own.
 * Owner of the UI: Member 1 (M1-4), which calls invite() from the "Add operator" form and resend() from the list.
 *
 * The set-password link reuses Laravel's password-reset token, so it expires after config('auth.passwords.users.expire') minutes;
 * "resend" issues a new one.
 */
class OperatorInvitation
{
    public function __construct(private OperatorIdGenerator $ids) {}

    public function invite(Replenisher $company, string $name, string $email, ?string $phone = null): User
    {
        $operator = DB::transaction(function () use ($company, $name, $email, $phone) {
            $user = (new User)->forceFill([
                'name' => $name,
                'email' => Str::lower($email),
                'phone' => $phone,
                'user_code' => $this->ids->generate($name),
                'role' => Role::Operator,
                'replenisher_id' => $company->id,
                'password' => Hash::make(Str::random(40)), // unusable until the operator sets their own
                'email_verified_at' => now(),            // the invitation email proves the address
            ]);
            $user->save();

            return $user;
        });

        $this->send($operator, $company);

        return $operator;
    }

    /** Issue a fresh set-password link (the old one may have expired). */
    public function resend(User $operator): void
    {
        $this->send($operator, $operator->replenisher);
    }

    private function send(User $operator, Replenisher $company): void
    {
        $token = Password::broker()->createToken($operator);

        $operator->notify(new OperatorInvited($company->brand ?: $company->company_name, $operator->user_code, $token));
    }
}
