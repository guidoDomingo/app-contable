<?php

namespace App\Livewire\Auth;

use App\Domain\Identity\Actions\RegisterFirmOwner;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $firmName = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function register(RegisterFirmOwner $registerFirmOwner): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'firmName' => ['required', 'string', 'max:255'],
            'password' => ['required', 'same:passwordConfirmation', Password::min(8)->letters()->numbers()],
        ], ['password.same' => 'La confirmación de contraseña no coincide.']);

        $user = $registerFirmOwner->handle(['name' => $validated['name'], 'email' => $validated['email'], 'firm_name' => $validated['firmName'], 'password' => $validated['password']]);
        Auth::login($user);
        session()->regenerate();
        $this->redirectRoute('dashboard');
    }

    public function render(): mixed
    {
        return view('livewire.auth.register');
    }
}
