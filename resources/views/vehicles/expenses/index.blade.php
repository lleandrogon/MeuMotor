<x-layouts.app>
    @php
        $categoryLabels = [
            'fuel' => 'Abastecimento',
            'oil_change' => 'Troca de óleo',
            'maintenance' => 'Manutenção',
            'repair' => 'Reparo',
            'tires' => 'Pneus',
            'insurance' => 'Seguro',
            'taxes' => 'Impostos e documentação',
            'other' => 'Outro',
        ];
    @endphp

    <main class="vehicle-page expense-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.index') }}" wire:navigate>← Voltar à garagem</a>

            <header class="vehicle-page__header expense-page__header">
                <div>
                    <span class="vehicle-page__eyebrow">MEU MOTOR · DESPESAS</span>
                    @if ($vehicle->photo_path)
                        <img class="expense-vehicle-photo" src="{{ route('vehicles.photo', $vehicle) }}" alt="Foto de {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}">
                    @endif
                    <h1>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</h1>
                    <p>Histórico de gastos com este veículo.</p>
                </div>
                <div class="expense-page__header-actions">
                    <a class="vehicle-button vehicle-button--secondary" href="{{ route('vehicles.odometer.index', $vehicle) }}" wire:navigate>Quilometragem</a>
                    <a class="vehicle-button" href="{{ route('vehicles.expenses.create', $vehicle) }}" wire:navigate>
                        <span aria-hidden="true">+</span> Registrar gasto
                    </a>
                </div>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            @if ($expenses->isEmpty())
                <section class="vehicle-empty">
                    <span class="vehicle-empty__icon" aria-hidden="true">R$</span>
                    <h2>Nenhum gasto registrado</h2>
                    <p>Registre abastecimentos, trocas de óleo e outros gastos para acompanhar quanto custa cuidar do veículo.</p>
                    <a class="vehicle-button" href="{{ route('vehicles.expenses.create', $vehicle) }}" wire:navigate>Registrar primeiro gasto <span aria-hidden="true">→</span></a>
                </section>
            @else
                <section class="expense-summary" aria-label="Resumo das despesas">
                    <span class="expense-summary__label">Total registrado</span>
                    <strong>R$ {{ number_format((float) $expenses->sum('amount'), 2, ',', '.') }}</strong>
                    <span class="expense-summary__count">{{ $expenses->count() }} {{ $expenses->count() === 1 ? 'despesa' : 'despesas' }}</span>
                </section>

                <section class="fuel-consumption" aria-labelledby="fuel-consumption-heading">
                    <div class="fuel-consumption__heading">
                        <div>
                            <span class="vehicle-page__eyebrow">ABASTECIMENTOS</span>
                            <h2 id="fuel-consumption-heading">Consumo de combustível</h2>
                            <p>Calculado entre abastecimentos marcados como tanque cheio.</p>
                        </div>
                    </div>

                    @if ($fuelConsumption['last_interval'])
                        <div class="fuel-consumption__metrics">
                            <article class="fuel-consumption__metric">
                                <span>Último intervalo</span>
                                <strong>{{ number_format($fuelConsumption['last_interval']['consumption'], 2, ',', '.') }} km/L</strong>
                                <small>
                                    {{ $fuelConsumption['last_interval']['start_date']->format('d/m/Y') }}
                                    a {{ $fuelConsumption['last_interval']['end_date']->format('d/m/Y') }}
                                </small>
                            </article>
                            <article class="fuel-consumption__metric">
                                <span>Média ponderada</span>
                                <strong>{{ number_format($fuelConsumption['average'], 2, ',', '.') }} km/L</strong>
                                <small>Considera {{ count($fuelConsumption['intervals']) }} {{ count($fuelConsumption['intervals']) === 1 ? 'intervalo válido' : 'intervalos válidos' }}</small>
                            </article>
                        </div>

                        <p class="fuel-consumption__interval-detail">
                            Último trecho: {{ number_format($fuelConsumption['last_interval']['distance_km'], 0, ',', '.') }} km
                            com {{ number_format($fuelConsumption['last_interval']['liters'], 3, ',', '.') }} L abastecidos.
                        </p>

                        @if (count($fuelConsumption['intervals']) >= 2)
                            <div class="fuel-consumption__chart-wrap">
                                <h3>Evolução do consumo</h3>
                                <div class="fuel-consumption__chart">
                                    <canvas
                                        data-fuel-consumption-chart
                                        data-labels="{{ json_encode($fuelConsumption['chart_labels']) }}"
                                        data-values="{{ json_encode($fuelConsumption['chart_values']) }}"
                                        role="img"
                                        aria-label="Gráfico de linha do consumo de combustível em quilômetros por litro"
                                    ></canvas>
                                </div>
                            </div>
                        @else
                            <p class="fuel-consumption__chart-hint">O gráfico de evolução aparece depois de registrar mais um intervalo válido.</p>
                        @endif
                    @else
                        <div class="fuel-consumption__empty">
                            <p>Para calcular, registre dois abastecimentos marcados como tanque cheio, ambos com quilometragem e litros. Informe os litros em todos os abastecimentos entre eles.</p>
                        </div>
                    @endif
                </section>

                <div class="expense-list">
                    @foreach ($expenses as $expense)
                        <article class="expense-card">
                            <div class="expense-card__icon" aria-hidden="true">R$</div>
                            <div class="expense-card__details">
                                <div class="expense-card__heading">
                                    <h2>{{ $expense->description ?: ($categoryLabels[$expense->category] ?? $expense->category) }}</h2>
                                    <span class="expense-card__category">{{ $categoryLabels[$expense->category] ?? $expense->category }}</span>
                                </div>
                                <div class="expense-card__meta">
                                    <span>{{ $expense->occurred_at->format('d/m/Y') }}</span>
                                    @if ($expense->odometer_km !== null)
                                        <span>{{ number_format($expense->odometer_km, 0, ',', '.') }} km</span>
                                    @endif
                                    @if ($expense->category === 'fuel' && $expense->liters !== null)
                                        <span>{{ number_format((float) $expense->liters, 3, ',', '.') }} L</span>
                                    @endif
                                    @if ($expense->category === 'fuel' && $expense->is_full_tank)
                                        <span class="expense-card__fuel-full">Tanque cheio</span>
                                    @endif
                                </div>
                                @if ($expense->notes)
                                    <p class="expense-card__notes">{{ $expense->notes }}</p>
                                @endif
                                @if ($expense->attachments->isNotEmpty())
                                    <ul class="expense-attachments__list expense-attachments__list--compact" aria-label="Comprovantes">
                                        @foreach ($expense->attachments as $attachment)
                                            <li>
                                                <a href="{{ route('vehicles.expenses.attachments.download', ['vehicle' => $vehicle, 'expense' => $expense, 'attachment' => $attachment]) }}">{{ $attachment->original_name }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                            <div class="expense-card__actions">
                                <strong class="expense-card__amount">R$ {{ number_format((float) $expense->amount, 2, ',', '.') }}</strong>
                                <a class="expense-card__action" href="{{ route('vehicles.expenses.edit', ['vehicle' => $vehicle, 'expense' => $expense]) }}" wire:navigate>Editar</a>
                                <form method="POST" action="{{ route('vehicles.expenses.destroy', ['vehicle' => $vehicle, 'expense' => $expense]) }}" onsubmit="return confirm('Tem certeza que deseja excluir esta despesa?')">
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
