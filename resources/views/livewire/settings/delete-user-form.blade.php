<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>Excluir conta</flux:heading>
        <flux:subheading>Exclua sua conta e todos os dados associados a ela.</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
            Excluir conta
        </flux:button>
    </flux:modal.trigger>

    <flux:modal
        name="confirm-user-deletion"
        :show="$errors->isNotEmpty()"
        focusable
        class="max-w-lg delete-account-modal"
        x-data="{}"
        x-init="(() => {
            const dialog = $el.querySelector('dialog');
            const applyTheme = () => {
                const dark = $flux.dark;
                const setStyle = (element, property, value) => dark
                    ? element.style.setProperty(property, value, 'important')
                    : element.style.removeProperty(property);

                setStyle(dialog, 'background-color', '#202020');
                setStyle(dialog, 'color', '#f2eeee');
                setStyle(dialog, 'border-color', '#494141');
                setStyle(dialog, 'box-shadow', '0 24px 70px rgb(0 0 0 / 55%)');

                dialog.querySelectorAll('[data-flux-heading], [data-flux-label]').forEach((element) => {
                    setStyle(element, 'color', '#f2eeee');
                });
                dialog.querySelectorAll('[data-flux-subheading]').forEach((element) => {
                    setStyle(element, 'color', '#b9b0af');
                });

                const closeButton = Array.from(dialog.querySelectorAll('[aria-label]'))
                    .find((element) => element.getAttribute('aria-label') === 'Close modal');
                const cancelButton = dialog.querySelector('.delete-account-modal__cancel');

                if (closeButton) setStyle(closeButton, 'color', '#b9b0af');
                if (cancelButton) {
                    setStyle(cancelButton, 'background-color', '#302b2b');
                    setStyle(cancelButton, 'border-color', '#514747');
                    setStyle(cancelButton, 'color', '#f2eeee');
                    setStyle(cancelButton, '-webkit-text-fill-color', '#f2eeee');
                }
            };

            applyTheme();
            $watch('$flux.dark', applyTheme);
        })()"
    >
        <form wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading size="lg">Tem certeza de que deseja excluir sua conta?</flux:heading>

                <flux:subheading>
                    Depois da exclusão, os dados da conta serão removidos permanentemente. Informe sua senha para confirmar.
                </flux:subheading>
            </div>

            <flux:input wire:model="password" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" id="password" label="Senha" type="password" name="password" />

            <div class="flex justify-end space-x-2">
                <flux:modal.close>
                    <flux:button variant="filled" class="delete-account-modal__cancel">Cancelar</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" type="submit">Excluir conta</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
