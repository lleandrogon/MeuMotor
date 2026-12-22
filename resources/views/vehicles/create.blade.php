<x-layouts.app>
    <main class="vehicle-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('dashboard') }}" wire:navigate>← Voltar ao painel</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · GARAGEM</span>
                <h1>Cadastre seu veículo</h1>
                <p>Adicione as informações básicas para começar a acompanhar os cuidados com ele.</p>
            </header>

            <form class="vehicle-form" method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data" data-vehicle-catalog-form>
                @csrf
                <div class="vehicle-form__grid">
                    <label class="vehicle-field vehicle-field--wide">
                        <span>Apelido <small>opcional</small></span>
                        <input type="text" name="nickname" value="{{ old('nickname') }}" placeholder="Ex.: Meu carro" autocomplete="off">
                        @error('nickname') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    @include('vehicles.partials.catalog-fields')

                    <label class="vehicle-field">
                        <span>Ano <small>opcional</small></span>
                        <input type="number" name="year" value="{{ old('year') }}" min="1886" max="{{ now()->year + 1 }}" placeholder="Ex.: {{ now()->year }}">
                        @error('year') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Quilometragem atual <small>opcional</small></span>
                        <div class="vehicle-field__input-wrap">
                            <input type="number" name="current_odometer_km" value="{{ old('current_odometer_km') }}" min="0" step="1" placeholder="Ex.: 42500">
                            <span>km</span>
                        </div>
                        @error('current_odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field vehicle-field--wide">
                        <span>Foto do veículo <small>opcional</small></span>
                        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <small class="vehicle-field__hint">JPG, PNG ou WebP, até 5 MB.</small>
                        @error('photo') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>
                </div>

                <div class="vehicle-form__footer">
                    <p>Você poderá atualizar esses dados depois.</p>
                    <button class="vehicle-button" type="submit">Cadastrar veículo <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </main>
</x-layouts.app>
