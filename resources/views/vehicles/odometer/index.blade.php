<x-layouts.app>
    <main class="vehicle-page odometer-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.index') }}" wire:navigate>← Voltar à garagem</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · QUILOMETRAGEM</span>
                <h1>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</h1>
                <p>Acompanhe as leituras registradas nos gastos e adicione medições feitas no painel do veículo.</p>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            <section class="odometer-entry-panel" aria-labelledby="odometer-add-heading">
                <div class="odometer-section-heading">
                    <span class="vehicle-page__eyebrow">NOVA MEDIÇÃO</span>
                    <h2 id="odometer-add-heading">Adicionar leitura manual</h2>
                    <p>Informe o valor exibido no painel e a data em que fez a leitura.</p>
                </div>

                <form method="POST" action="{{ route('vehicles.odometer.store', $vehicle) }}" class="odometer-form">
                    @csrf
                    <label class="vehicle-field">
                        <span>Quilometragem</span>
                        <div class="vehicle-field__input-wrap">
                            <input type="number" name="odometer_km" value="{{ old('odometer_km') }}" min="0" max="4294967295" step="1" placeholder="Ex.: 42500" required>
                            <span>km</span>
                        </div>
                        @error('odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Data da leitura</span>
                        <input type="date" name="recorded_at" value="{{ old('recorded_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        @error('recorded_at') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field odometer-form__notes">
                        <span>Observação <small>opcional</small></span>
                        <textarea name="notes" rows="2" maxlength="2000" placeholder="Ex.: leitura após a viagem">{{ old('notes') }}</textarea>
                        @error('notes') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <button class="vehicle-button" type="submit">Salvar leitura <span aria-hidden="true">→</span></button>
                </form>
            </section>

            @if (count($chartLabels) >= 2)
                <section class="odometer-chart-panel" aria-labelledby="odometer-chart-heading">
                    <div class="odometer-section-heading">
                        <span class="vehicle-page__eyebrow">EVOLUÇÃO</span>
                        <h2 id="odometer-chart-heading">Quilometragem ao longo do tempo</h2>
                        <p>O gráfico reúne todas as leituras disponíveis, da mais antiga à mais recente.</p>
                    </div>
                    <div class="odometer-chart-container">
                        <canvas
                            data-odometer-chart
                            data-labels="{{ json_encode($chartLabels) }}"
                            data-values="{{ json_encode($chartValues) }}"
                            role="img"
                            aria-label="Gráfico de linha com a evolução da quilometragem do veículo ao longo do tempo"
                        ></canvas>
                    </div>
                </section>
            @endif

            <section class="odometer-history" aria-labelledby="odometer-history-heading">
                <div class="odometer-section-heading">
                    <span class="vehicle-page__eyebrow">HISTÓRICO</span>
                    <h2 id="odometer-history-heading">Leituras registradas</h2>
                    <p>As quilometragens dos gastos são exibidas aqui automaticamente; os gastos não são duplicados.</p>
                </div>

                @if ($history->isEmpty())
                    <div class="odometer-empty">
                        <h3>Ainda não há leituras no histórico</h3>
                        <p>Adicione uma leitura acima ou registre um gasto com a quilometragem do veículo.</p>
                    </div>
                @else
                    <div class="odometer-reading-list">
                        @foreach ($history as $entry)
                            <article class="odometer-reading">
                                <div class="odometer-reading__main">
                                    <span class="odometer-reading__source {{ $entry['manual'] ? 'odometer-reading__source--manual' : '' }}">
                                        {{ $entry['manual'] ? 'Leitura manual' : 'Despesa' }}
                                    </span>
                                    <h3>{{ number_format($entry['odometer_km'], 0, ',', '.') }} km</h3>
                                    <p>{{ $entry['title'] }} · {{ $entry['recorded_at']->format('d/m/Y') }}</p>
                                    @if ($entry['notes'])
                                        <p class="odometer-reading__notes">{{ $entry['notes'] }}</p>
                                    @endif
                                </div>

                                <div class="odometer-reading__distance">
                                    @if ($entry['lower_than_previous'])
                                        <span class="odometer-reading__warning">Leitura menor que a anterior; confira os dados.</span>
                                    @elseif ($entry['distance_km'] !== null)
                                        <span>+{{ number_format($entry['distance_km'], 0, ',', '.') }} km desde a leitura anterior</span>
                                    @else
                                        <span>Primeira leitura</span>
                                    @endif
                                </div>

                                @if ($entry['manual'])
                                    <div class="odometer-reading__actions">
                                        <a class="vehicle-card__edit" href="{{ route('vehicles.odometer.edit', ['vehicle' => $vehicle, 'reading' => $entry['reading']]) }}" wire:navigate>Editar</a>
                                        <form method="POST" action="{{ route('vehicles.odometer.destroy', ['vehicle' => $vehicle, 'reading' => $entry['reading']]) }}" onsubmit="return confirm('Tem certeza que deseja excluir esta leitura?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="vehicle-card__edit odometer-reading__delete" type="submit">Excluir</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </main>
</x-layouts.app>
