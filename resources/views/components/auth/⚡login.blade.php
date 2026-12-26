<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate([
            'email' => [
                'required',
                'email',
            ],

            'password' => [
                'required',
            ],
        ]);

        if (! Auth::attempt(
            [
                'email' => $this->email,
                'password' => $this->password,
            ],
            $this->remember
        )) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect.',
            ]);
        }

        session()->regenerate();

        return redirect()->intended('/dashboard');
    }
};

?>

<div class="min-h-screen flex items-center justify-center">

    <div class="w-full max-w-md p-8">

        <h1 class="text-2xl font-bold text-center mb-6">
            Login to ITPath
        </h1>

        <form wire:submit="login">

            {{-- Email --}}
            <div class="mb-4">

                <label for="email">
                    Email
                </label>

                <input
                    id="email"
                    type="email"
                    wire:model="email"
                    class="w-full border rounded px-3 py-2"
                >

                @error('email')
                    <p class="text-red-500 text-sm">
                        {{ $message }}
                    </p>
                @enderror

            </div>

            {{-- Password --}}
            <div class="mb-4">

                <label for="password">
                    Password
                </label>

                <input
                    id="password"
                    type="password"
                    wire:model="password"
                    class="w-full border rounded px-3 py-2"
                >

                @error('password')
                    <p class="text-red-500 text-sm">
                        {{ $message }}
                    </p>
                @enderror

            </div>

            {{-- Remember me --}}
            <div class="mb-4">

                <label>
                    <input
                        type="checkbox"
                        wire:model="remember"
                    >

                    Remember me
                </label>

            </div>

            {{-- Login button --}}
            <button
                type="submit"
                class="w-full border rounded px-4 py-2"
            >
                Login
            </button>

            <div class="text-center mt-4">

                <p>
                    Don't have an account?

                    <a href="{{ route('register') }}">
                        Register
                    </a>
                </p>

            </div>

        </form>

    </div>

</div>