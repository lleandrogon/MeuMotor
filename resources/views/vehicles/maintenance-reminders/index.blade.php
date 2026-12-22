<x-layouts.app>
    <main class="vehicle-page reminder-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.index') }}" wire:navigate>← Voltar à garagem</a>

            <header class="vehicle-page__header expense-page__header">
                <div>
                    <span class="vehicle-page__eyebrow">MEU MOTOR · MANUTENÇÃO</span>
                    <h1>Lembretes</h1>
                    <p>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</p>
                </div>
                <a class="vehicle-button" href="{{ route('vehicles.maintenance-reminders.create', $vehicle) }}" wire:navigate>
                    <span aria-hidden="true">+</span> Novo lembrete
                </a>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            @if ($reminders->isEmpty())
                <section class="vehicle-empty">
                    <span class="vehicle-empty__icon" aria-hidden="true">◷</span>
                    <h2>Nenhum lembrete cadastrado</h2>
                    <p>Crie um lembrete por data, quilometragem ou pelos dois critérios para acompanhar a próxima manutenção.</p>
                    <a class="vehicle-button" href="{{ route('vehicles.maintenance-reminders.create', $vehicle) }}" wire:navigate>Criar primeiro lembrete <span aria-hidden="true">→</span></a>
                </section>
            @else
                <div class="reminder-list">
                    @foreach ($reminders as $reminder)
                        <article class="reminder-card {{ $reminder->completed_at ? 'reminder-card--completed' : '' }}">
                            <div class="reminder-card__mark" aria-hidden="true">◷</div>
                            <div class="reminder-card__content">
                                <div class="reminder-card__title-row">
                                    <h2>{{ $reminder->title }}</h2>
                                    <span class="reminder-status reminder-status--{{ $reminder->status }}">
                                        {{ $reminder->status_label }}
                                    </span>
                                </div>

                                <div class="reminder-card__criteria">
                                    @if ($reminder->due_date)
                                        <span>Data: {{ $reminder->due_date->format('d/m/Y') }}</span>
                                    @endif
                                    @if ($reminder->due_odometer_km !== null)
                                        <span>Quilometragem: {{ number_format($reminder->due_odometer_km, 0, ',', '.') }} km</span>
                                    @endif
                                    @if ($reminder->completed_at)
                                        <span>Concluído em {{ $reminder->completed_at->format('d/m/Y') }}</span>
                                    @endif
                                </div>

                                @if ($reminder->notes)
                                    <p class="reminder-card__notes">{{ $reminder->notes }}</p>
                                @endif
                            </div>

                            <div class="reminder-card__actions">
                                <a class="expense-card__action" href="{{ route('vehicles.maintenance-reminders.edit', ['vehicle' => $vehicle, 'reminder' => $reminder]) }}" wire:navigate>Editar</a>

                                @if (! $reminder->completed_at)
                                    <form method="POST" action="{{ route('vehicles.maintenance-reminders.complete', ['vehicle' => $vehicle, 'reminder' => $reminder]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="expense-card__action" type="submit">Concluir</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('vehicles.maintenance-reminders.destroy', ['vehicle' => $vehicle, 'reminder' => $reminder]) }}" onsubmit="return confirm('Tem certeza que deseja excluir este lembrete?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="expense-card__action expense-card__action--danger" type="submit">Excluir</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </main>
</x-layouts.app>
