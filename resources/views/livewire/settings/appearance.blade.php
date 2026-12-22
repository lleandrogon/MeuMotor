<?php

use Livewire\Volt\Component;

new class extends Component {
    //
}; ?>

<div class="flex flex-col items-start">
    @include('partials.settings-heading')

    <x-settings.layout heading="Aparência" subheading="Escolha como o MeuMotor será exibido.">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">Claro</flux:radio>
            <flux:radio value="dark" icon="moon">Escuro</flux:radio>
            <flux:radio value="system" icon="computer-desktop">Sistema</flux:radio>
        </flux:radio.group>
        <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">A opção Sistema acompanha a configuração de aparência do seu dispositivo. Sua escolha fica salva neste navegador.</p>
    </x-settings.layout>
</div>
