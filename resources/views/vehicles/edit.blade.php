<x-layouts.app>
    <main class="vehicle-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('dashboard') }}" wire:navigate>← Voltar ao painel</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · GARAGEM</span>
                <h1>Editar veículo</h1>
                <p>Atualize as informações de {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}.</p>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            <form class="vehicle-form" method="POST" action="{{ route('vehicles.update', $vehicle) }}" enctype="multipart/form-data" data-vehicle-catalog-form>
                @csrf
                @method('PUT')
                <div class="vehicle-form__grid">
                    <label class="vehicle-field vehicle-field--wide">
                        <span>Apelido <small>opcional</small></span>
                        <input type="text" name="nickname" value="{{ old('nickname', $vehicle->nickname) }}" placeholder="Ex.: Meu carro" autocomplete="off">
                        @error('nickname') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    @include('vehicles.partials.catalog-fields')

                    <label class="vehicle-field">
                        <span>Ano <small>opcional</small></span>
                        <input type="number" name="year" value="{{ old('year', $vehicle->year) }}" min="1886" max="{{ now()->year + 1 }}" placeholder="Ex.: {{ now()->year }}">
                        @error('year') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Quilometragem atual <small>opcional</small></span>
                        <div class="vehicle-field__input-wrap">
                            <input type="number" name="current_odometer_km" value="{{ old('current_odometer_km', $vehicle->current_odometer_km) }}" min="0" step="1" placeholder="Ex.: 42500">
                            <span>km</span>
                        </div>
                        @error('current_odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <div class="vehicle-field vehicle-field--wide">
                        <span>Foto do veículo <small>opcional</small></span>
                        @if ($vehicle->photo_path)
                            <img class="vehicle-photo-preview" src="{{ route('vehicles.photo', $vehicle) }}" alt="Foto atual de {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}">
                            <label class="vehicle-photo-remove">
                                <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))>
                                <span>Remover foto atual</span>
                            </label>
                        @endif
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <small class="vehicle-field__hint">JPG, PNG ou WebP, até 5 MB. Enviar uma nova foto substitui a atual.</small>
                        @error('photo') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="vehicle-form__footer">
                    <p>As alterações serão salvas na sua garagem.</p>
                    <button class="vehicle-button" type="submit">Salvar alterações <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </main>
</x-layouts.app>
