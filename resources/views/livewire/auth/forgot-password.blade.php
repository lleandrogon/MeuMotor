<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        Password::sendResetLink($this->only('email'));

        session()->flash('status', __('A reset link will be sent if the account exists.'));
    }
}; ?>

<div class="flex flex-col gap-6">
    <x-auth-header title="Esqueceu sua senha?" description="Preencha seu email pra receber um link de reset de senha." />

    <!-- Session Status -->
    <x-auth-session-status class="text-center" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="flex flex-col gap-6">
        <!-- Email Address -->
        <div class="grid gap-2">
        <flux:input wire:model="email" class:input="auth-dark-input" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" label="{{ __('Email') }}" type="email" name="email" required autofocus placeholder="usuario@email.com" />
        </div>

        <flux:button variant="primary" type="submit" class="w-full">{{ __('Enviar Link') }}</flux:button>
    </form>

    <div class="space-x-1 text-center text-sm text-zinc-400">
        Retornar para tela de
        <x-text-link href="{{ route('login') }}">login</x-text-link>
    </div>
</div>
