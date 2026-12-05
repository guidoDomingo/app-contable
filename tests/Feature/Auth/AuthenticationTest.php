<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_credentials_authenticate_and_redirect_to_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'Clave1234']);

        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'Clave1234')->call('authenticate')->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create(['password' => 'Clave1234']);

        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'incorrecta')->call('authenticate')->assertHasErrors('email');
        $this->assertGuest();
    }
}
