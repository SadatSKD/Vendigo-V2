<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;

/** "Rahim Uddin" -> rahim4821: first name, lower case, plus 4 random digits, unique. Owner: Member 1 (M1-4). */
class OperatorIdGenerator
{
    public function generate(string $fullName): string
    {
        $first = Str::of(Str::ascii($fullName))->trim()->before(' ')->lower()->replaceMatches('/[^a-z]/', '')->toString() ?: 'operator';

        for ($i = 0; $i < 50; $i++) {
            $code = $first.str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

            if (! User::where('user_code', $code)->exists()) {
                return $code;
            }
        }

        // Extremely unlikely: fall back to 6 digits.
        return $first.random_int(100000, 999999);
    }
}
