<?php

namespace App\Http\Controllers\Auth;

use App\Enums\DistributorStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Distributor;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Public sign-up has exactly two kinds of account:
 *  - user         a regular user, active straight away
 *  - distributor  a supplier company; the account exists but waits for admin approval
 * Operators never sign up: their company invites them (App\Services\OperatorInvitation).
 */
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $request->mergeIfMissing(['account_type' => 'user']);
        $isCompany = $request->input('account_type') === 'distributor';

        $data = $request->validate([
            'account_type' => ['required', Rule::in(['user', 'distributor'])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],

            'company_name' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'trade_license_no' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:100'],
            'tin' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:50'],
            'company_address' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:255'],
            'company_phone' => [Rule::requiredIf($isCompany), 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'company_email' => ['nullable', 'email', 'max:255'],
        ]);

        // role is not mass-assignable, so it is set explicitly here and never read from the request.
        $user = DB::transaction(function () use ($data, $isCompany) {
            $user = (new User)->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => $isCompany ? Role::Distributor : Role::User,
            ]);
            $user->save();

            if ($isCompany) {
                Distributor::create([
                    'owner_user_id' => $user->id,
                    'company_name' => $data['company_name'],
                    'brand' => ($data['brand'] ?? null) ?: $data['company_name'],
                    'trade_license_no' => $data['trade_license_no'],
                    'tin' => $data['tin'],
                    'address' => $data['company_address'],
                    'phone' => $data['company_phone'],
                    'email' => ($data['company_email'] ?? null) ?: $data['email'],
                    'status' => DistributorStatus::Pending,
                ]);
            }

            return $user;
        });

        if ($isCompany) {
            $notifications->send(User::where('role', Role::Admin->value)->get(), 'distributor.applied', [
                'title' => 'New company awaiting approval',
                'body' => $data['company_name'].' registered as a distributor.',
                'url' => url('/admin/approvals'),
            ]);
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route($user->homeRoute(), absolute: false));
    }
}
