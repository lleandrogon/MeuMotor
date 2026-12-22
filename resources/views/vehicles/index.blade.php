<x-layouts.app>
    <main class="vehicle-page">
        <div class="vehicle-page__container">
            <header class="vehicle-page__header vehicle-garage__header">
                <div>
                    <span class="vehicle-page__eyebrow">MEU MOTOR · GARAGEM</span>
                    <h1>Seus veículos</h1>
                    <p>Acompanhe os veículos cadastrados e mantenha os dados sempre atualizados.</p>
                </div>

                <a class="vehicle-button vehicle-garage__add" href="{{ route('vehicles.create') }}" wire:navigate>
                    <span aria-hidden="true">+</span> Cadastrar veículo
                </a>
            </header>

            @if ($vehicles->isEmpty())
                <section class="vehicle-empty">
                    <span class="vehicle-empty__icon" aria-hidden="true">＋</span>
                    <h2>Sua garagem está vazia</h2>
                    <p>Cadastre seu primeiro veículo para começar a acompanhar os cuidados e a manutenção.</p>
                    <a class="vehicle-button" href="{{ route('vehicles.create') }}" wire:navigate>Cadastrar meu primeiro veículo <span aria-hidden="true">→</span></a>
                </section>
            @else
                <div class="vehicle-garage__summary">
                    {{ $vehicles->count() }} {{ $vehicles->count() === 1 ? 'veículo cadastrado' : 'veículos cadastrados' }}
                </div>

                <div class="vehicle-list">
                    @foreach ($vehicles as $vehicle)
                        <article class="vehicle-card">
                            @if ($vehicle->photo_path)
                                <img class="vehicle-card__photo" src="{{ route('vehicles.photo', $vehicle) }}" alt="Foto de {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}">
                            @else
                                <div class="vehicle-card__mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($vehicle->make, 0, 1)) }}</div>
                            @endif

                            <div class="vehicle-card__details">
                                <h2>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</h2>
                                <p class="vehicle-card__subtitle">
                                    {{ $vehicle->make }} {{ $vehicle->model }}
                                    @if ($vehicle->year) <span>·</span> {{ $vehicle->year }} @endif
                                </p>
                                <div class="vehicle-card__meta">
                                    @if ($vehicle->current_odometer_km !== null)
                                        <span>{{ number_format($vehicle->current_odometer_km, 0, ',', '.') }} km</span>
                                    @else
                                        <span>Quilometragem não informada</span>
                                    @endif
                                </div>
                            </div>

                            <div class="vehicle-card__actions">
                                <a class="vehicle-card__edit" href="{{ route('vehicles.expenses.index', $vehicle) }}" wire:navigate>Despesas</a>
                                <a class="vehicle-card__edit" href="{{ route('vehicles.odometer.index', $vehicle) }}" wire:navigate>Quilometragem</a>
                                <a class="vehicle-card__edit" href="{{ route('vehicles.maintenance-reminders.index', $vehicle) }}" wire:navigate>Lembretes</a>
                                <a class="vehicle-card__edit" href="{{ route('vehicles.edit', $vehicle) }}" wire:navigate aria-label="Editar {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}">
                                    Editar <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</x-layouts.app>
