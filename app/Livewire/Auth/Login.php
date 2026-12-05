<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app')]
class Login extends Component
{
    #[Validate(['required', 'email'])]
    public string $email = '';

    #[Validate(['required', 'string'])]
    public string $password = '';

    public bool $remember = false;

    public function authenticate(): void
    {
        $this->validate();

        if (! Auth::attempt(['email' => mb_strtolower($this->email), 'password' => $this->password], $this->remember)) {
            throw ValidationException::withMessages(['email' => 'Las credenciales ingresadas no son válidas.']);
        }

        session()->regenerate();
        $this->redirectIntended(route('dashboard', absolute: false));
    }

    public function render(): mixed
    {
        return view('livewire.auth.login');
    }
}
