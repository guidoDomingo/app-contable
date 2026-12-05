<?php

namespace App\Domain\Identity\Actions;

use App\Domain\Tenancy\Actions\CreateAccountingFirm;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterFirmOwner
{
    public function __construct(private CreateAccountingFirm $createAccountingFirm) {}

    /** @param array{name:string,email:string,password:string,firm_name:string} $attributes */
    public function handle(array $attributes): User
    {
        return DB::transaction(function () use ($attributes): User {
            $user = User::query()->create([
                'name' => $attributes['name'],
                'email' => mb_strtolower($attributes['email']),
                'password' => $attributes['password'],
            ]);

            $this->createAccountingFirm->handle($user, ['legal_name' => $attributes['firm_name']]);

            return $user;
        });
    }
}
