<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered(($user = User::create($validated))));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header title="Crie sua conta!" description="Preencha seus dados abaixo para criar sua conta." />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="register" class="flex flex-col gap-6">
        <!-- Nome -->
        <div class="grid gap-2">
            <flux:input wire:model="name" class:input="auth-dark-input" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" id="name" label="{{ __('Nome') }}" type="text" name="name" required autofocus autocomplete="name" placeholder="Nome completo" />
        </div>

        <!-- Endereço de email -->
        <div class="grid gap-2">
            <flux:input wire:model="email" class:input="auth-dark-input" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" id="email" label="{{ __('Email') }}" type="email" name="email" required autocomplete="email" placeholder="usuario@email.com" />
        </div>

        <!-- Senha -->
        <div class="grid gap-2">
            <flux:input
                wire:model="password"
                class:input="auth-dark-input"
                input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''"
                id="password"
                label="{{ __('Senha') }}"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Senha"
            />
        </div>

        <!-- Confirmar senha -->
        <div class="grid gap-2">
            <flux:input
                wire:model="password_confirmation"
                class:input="auth-dark-input"
                input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''"
                id="password_confirmation"
                label="{{ __('Confirme a senha') }}"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Confirme a senha"
            />
        </div>

        <div class="flex items-center justify-end">
            <flux:button type="submit" variant="primary" class="w-full">
                {{ __('Criar conta') }}
            </flux:button>
        </div>
    </form>

    <div class="space-x-1 text-center text-sm text-zinc-600 dark:text-zinc-400">
        Já tem uma conta?
        <x-text-link href="{{ route('login') }}">Entrar</x-text-link>
    </div>
</div>
