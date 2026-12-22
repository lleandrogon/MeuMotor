<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $photo = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id)
            ],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photo = $validated['photo'] ?? null;
        unset($validated['photo']);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $oldAvatarPath = $user->avatar_path;
        $oldAvatarDisk = $user->avatar_disk ?: 'azure';
        $newAvatarPath = null;

        if ($photo) {
            $newAvatarPath = $photo->store("users/{$user->id}/profile", 'azure_images');

            if (! $newAvatarPath) {
                throw new \RuntimeException('Não foi possível enviar a foto para o armazenamento.');
            }

            $user->avatar_path = $newAvatarPath;
            $user->avatar_disk = 'azure_images';
        }

        try {
            $user->save();
        } catch (\Throwable $exception) {
            if ($newAvatarPath) {
                Storage::disk('azure_images')->delete($newAvatarPath);
            }

            throw $exception;
        }

        if ($newAvatarPath && $oldAvatarPath) {
            Storage::disk($oldAvatarDisk)->delete($oldAvatarPath);
        }

        $this->reset('photo');

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function removeProfilePhoto(): void
    {
        $user = Auth::user();
        $oldAvatarPath = $user->avatar_path;
        $oldAvatarDisk = $user->avatar_disk ?: 'azure';

        $user->forceFill(['avatar_path' => null, 'avatar_disk' => null])->save();

        if ($oldAvatarPath) {
            Storage::disk($oldAvatarDisk)->delete($oldAvatarPath);
        }

        $this->reset('photo');
        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout heading="Perfil" subheading="Atualize seu nome e endereço de e-mail.">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <div class="profile-photo-field">
                <span class="profile-photo-field__label">Foto do perfil</span>
                <div class="profile-photo-field__content">
                    @if ($photo)
                        <img class="profile-photo-field__preview" src="{{ $photo->temporaryUrl() }}" alt="Prévia da foto de perfil">
                    @elseif (auth()->user()->avatar_path)
                        <img class="profile-photo-field__preview" src="{{ route('profile.avatar') }}" alt="Foto de perfil atual">
                    @else
                        <span class="profile-photo-field__initials">{{ auth()->user()->initials() }}</span>
                    @endif

                    <div class="profile-photo-field__actions">
                        <label class="profile-photo-field__upload">
                            Escolher foto
                            <input type="file" wire:model="photo" accept=".jpg,.jpeg,.png,.webp">
                        </label>
                        @if (auth()->user()->avatar_path)
                            <button class="profile-photo-field__remove" type="button" wire:click="removeProfilePhoto" wire:confirm="Remover sua foto de perfil?">Remover foto</button>
                        @endif
                        <small>JPG, PNG ou WebP; até 5 MB.</small>
                        @error('photo') <small class="profile-photo-field__error">{{ $message }}</small> @enderror
                        <span class="profile-photo-field__status" wire:loading wire:target="photo">Enviando foto…</span>
                    </div>
                </div>
            </div>

            <flux:input wire:model="name" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" label="Nome" type="text" name="name" required autofocus autocomplete="name" />

            <div>
                <flux:input wire:model="email" input:x-bind:style="$flux.dark ? 'background-color: #242020 !important; color: #f2eeee !important; -webkit-text-fill-color: #f2eeee !important; border-color: #514747 !important;' : ''" label="E-mail" type="email" name="email" required autocomplete="email" />

                @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail &&! auth()->user()->hasVerifiedEmail())
                    <div>
                        <p class="mt-2 text-sm text-gray-800">
                            Seu endereço de e-mail ainda não foi verificado.

                            <button
                                wire:click.prevent="resendVerificationNotification"
                                class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Clique aqui para reenviar o e-mail de verificação.
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 text-sm font-medium text-green-600">
                                Um novo link de verificação foi enviado para seu e-mail.
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-4">
                <div class="flex items-center justify-end">
                    <flux:button variant="primary" type="submit" class="w-full settings-save-button">Salvar</flux:button>
                </div>

                <x-action-message class="me-3" on="profile-updated">
                    Salvo.
                </x-action-message>
            </div>
        </form>

        <livewire:settings.delete-user-form />
    </x-settings.layout>
</section>
