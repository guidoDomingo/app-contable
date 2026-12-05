<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_registration_creates_user_firm_and_owner_membership(): void
    {
        $this->seed(AuthorizationSeeder::class);

        Livewire::test(Register::class)
            ->set('name', 'Ana Contadora')->set('email', 'ANA@example.com')->set('firmName', 'Estudio Ana')
            ->set('password', 'Clave1234')->set('passwordConfirmation', 'Clave1234')->call('register')
            ->assertHasNoErrors()->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ana@example.com']);
        $this->assertDatabaseHas('accounting_firms', ['legal_name' => 'Estudio Ana']);
    }
}
