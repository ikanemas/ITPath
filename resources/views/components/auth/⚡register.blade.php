<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $validated = $this->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'password' => [
                'required',
                'min:3',
                'confirmed',
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        session()->regenerate();

        return redirect()->route('dashboard');
    }
};

?>

<div class="min-h-screen flex items-center justify-center">

    <div class="w-full max-w-md p-8">

        <h1 class="text-2xl font-bold text-center mb-6">
            Create an ITPath Account
        </h1>

        <form wire:submit="register">

            <div class="mb-4">
                <label for="name">
                    Name
                </label>

                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    class="w-full border rounded px-3 py-2"
                >

                @error('name')
                    <p class="text-red-500 text-sm">
                        {{ $message }}
                    </p>
                @enderror
            </div>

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

            <div class="mb-6">
                <label for="password_confirmation">
                    Confirm Password
                </label>

                <input
                    id="password_confirmation"
                    type="password"
                    wire:model="password_confirmation"
                    class="w-full border rounded px-3 py-2"
                >
            </div>

            <button
                type="submit"
                class="w-full border rounded px-4 py-2"
            >
                Register
            </button>

        </form>

        <div class="text-center mt-4">

            <p>
                Already have an account?

                <a href="{{ route('login') }}">
                    Login
                </a>
            </p>

        </div>

    </div>

</div>