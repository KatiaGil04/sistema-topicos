<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Models\UserType;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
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
        ])->validate();

        // Avance 07: el primer usuario que se registra queda como Administrador (acceso completo).
        // Los siguientes entran sin tipo ni permisos hasta que un administrador se los asigne.
        $isFirstAdmin = ! User::whereHas('userType', fn ($types) => $types->where('full_access', true))->exists();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'user_type_id' => $isFirstAdmin ? UserType::administrator()->id : null,
            'status' => User::STATUS_ACTIVE,
        ]);
    }
}
