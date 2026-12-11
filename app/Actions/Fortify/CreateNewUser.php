<?php

namespace App\Actions\Fortify;

use App\Jobs\CopyDefaultTagShortcutsAndPhotosJob;
use App\Models\User;
use App\Rules\PassesTurnstileCheck;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
            'turnstile_token' => PassesTurnstileCheck::isConfigured() ? ['bail', 'required', 'string', new PassesTurnstileCheck] : '',
        ], [
            'turnstile_token.required' => 'Please complete the security check.',
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        CopyDefaultTagShortcutsAndPhotosJob::dispatch($user);

        return $user;
    }
}
