<x-layouts.app>
    <main class="vehicle-page reminder-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.maintenance-reminders.index', $vehicle) }}" wire:navigate>← Voltar aos lembretes</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · MANUTENÇÃO</span>
                <h1>Editar lembrete</h1>
                <p>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</p>
            </header>

            <form class="vehicle-form" method="POST" action="{{ route('vehicles.maintenance-reminders.update', ['vehicle' => $vehicle, 'reminder' => $reminder]) }}">
                @csrf
                @method('PUT')
                <div class="vehicle-form__grid">
                    <label class="vehicle-field vehicle-field--wide">
                        <span>Manutenção</span>
                        <input type="text" name="title" value="{{ old('title', $reminder->title) }}" maxlength="255" required autofocus>
                        @error('title') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Data prevista <small>opcional</small></span>
                        <input type="date" name="due_date" value="{{ old('due_date', $reminder->due_date?->toDateString()) }}">
                        @error('due_date') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Quilometragem prevista <small>opcional</small></span>
                        <div class="vehicle-field__input-wrap">
                            <input type="number" name="due_odometer_km" value="{{ old('due_odometer_km', $reminder->due_odometer_km) }}" min="0" step="1" placeholder="Ex.: 50000">
                            <span>km</span>
                        </div>
                        @error('due_odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <p class="reminder-form__hint vehicle-field--wide">Preencha a data, a quilometragem ou ambas.</p>

                    <label class="vehicle-field vehicle-field--wide">
                        <span>Observações <small>opcional</small></span>
                        <textarea name="notes" rows="4" placeholder="Detalhes sobre esta manutenção">{{ old('notes', $reminder->notes) }}</textarea>
                        @error('notes') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>
                </div>

                <div class="vehicle-form__footer">
                    <p>As alterações serão salvas neste lembrete.</p>
                    <button class="vehicle-button" type="submit">Salvar alterações <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </main>
</x-layouts.app>
