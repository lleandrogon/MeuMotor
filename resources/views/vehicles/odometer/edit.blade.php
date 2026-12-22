<x-layouts.app>
    <main class="vehicle-page odometer-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.odometer.index', $vehicle) }}" wire:navigate>← Voltar ao histórico</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · QUILOMETRAGEM</span>
                <h1>Editar leitura</h1>
                <p>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</p>
            </header>

            <form class="vehicle-form odometer-edit-form" method="POST" action="{{ route('vehicles.odometer.update', ['vehicle' => $vehicle, 'reading' => $reading]) }}">
                @csrf
                @method('PUT')

                <label class="vehicle-field">
                    <span>Quilometragem</span>
                    <div class="vehicle-field__input-wrap">
                        <input type="number" name="odometer_km" value="{{ old('odometer_km', $reading->odometer_km) }}" min="0" max="4294967295" step="1" required>
                        <span>km</span>
                    </div>
                    @error('odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <label class="vehicle-field">
                    <span>Data da leitura</span>
                    <input type="date" name="recorded_at" value="{{ old('recorded_at', $reading->recorded_at->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    @error('recorded_at') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <label class="vehicle-field">
                    <span>Observação <small>opcional</small></span>
                    <textarea name="notes" rows="4" maxlength="2000" placeholder="Detalhes sobre esta leitura">{{ old('notes', $reading->notes) }}</textarea>
                    @error('notes') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <div class="vehicle-form__footer">
                    <p>Corrigir uma leitura antiga não reduz a quilometragem atual do veículo.</p>
                    <button class="vehicle-button" type="submit">Salvar alterações <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </main>
</x-layouts.app>
