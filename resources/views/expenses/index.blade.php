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

    <main class="vehicle-page expense-overview">
        <div class="vehicle-page__container expense-overview__container">
            <header class="vehicle-page__header expense-overview__header">
                <div>
                    <span class="vehicle-page__eyebrow">MEU MOTOR · ACOMPANHAMENTO</span>
                    <h1>Despesas</h1>
                    <p>Consulte os gastos registrados em todos os seus veículos.</p>
                </div>
                <a class="vehicle-button" href="{{ route('expenses.create') }}" wire:navigate>+ Registrar despesa</a>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            <form class="vehicle-form expense-overview__filters" method="GET" action="{{ route('expenses.index') }}">
                <label class="vehicle-field">
                    <span>Veículo</span>
                    <select name="vehicle">
                        <option value="">Todos os veículos</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((string) ($filters['vehicle'] ?? '') === (string) $vehicle->id)>
                                {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}
                            </option>
                        @endforeach
                    </select>
                    @error('vehicle') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <label class="vehicle-field">
                    <span>Categoria</span>
                    <select name="category">
                        <option value="">Todas as categorias</option>
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <label class="vehicle-field">
                    <span>De</span>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
                    @error('from') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <label class="vehicle-field">
                    <span>Até</span>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
                    @error('to') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                </label>

                <div class="expense-overview__filter-actions">
                    <button class="vehicle-button" type="submit">Filtrar</button>
                    <a class="expense-overview__clear" href="{{ route('expenses.index') }}">Limpar filtros</a>
                </div>
            </form>

            <section class="expense-overview__summary" aria-label="Resumo das despesas filtradas">
                <div>
                    <span>Total gasto</span>
                    <strong>R$ {{ number_format((float) $totalAmount, 2, ',', '.') }}</strong>
                </div>
                <div>
                    <span>Lançamentos:</span>
                    <strong>{{ $totalCount }}</strong>
                </div>
            </section>

            <section class="expense-analysis" aria-label="Análises das despesas">
                <article class="expense-analysis__card">
                    <div class="expense-analysis__heading">
                        <div>
                            <span class="vehicle-page__eyebrow">{{ mb_strtoupper($chartPeriodLabel) }}</span>
                            <h2>Maiores despesas por descrição</h2>
                        </div>
                    </div>
                    @if (count($chartTopExpenseLabels))
                        <div class="expense-analysis__canvas">
                            <canvas
                                data-expense-chart="top-expenses"
                                data-labels="{{ json_encode($chartTopExpenseLabels) }}"
                                data-details="{{ json_encode($chartTopExpenseDetails) }}"
                                data-values="{{ json_encode($chartTopExpenseValues) }}"
                                role="img"
                                aria-label="Gráfico das cinco maiores despesas agrupadas por descrição entre os veículos filtrados"
                            ></canvas>
                        </div>
                    @else
                        <p class="expense-analysis__empty">Não há despesas no período selecionado para montar o ranking.</p>
                    @endif
                </article>

                <article class="expense-analysis__card">
                    <div class="expense-analysis__heading">
                        <div>
                            <span class="vehicle-page__eyebrow">{{ mb_strtoupper($chartPeriodLabel) }}</span>
                            <h2>Gastos por veículo</h2>
                        </div>
                    </div>
                    @if (count($chartVehicleLabels))
                        <div class="expense-analysis__canvas expense-analysis__canvas--vehicles">
                            <canvas
                                data-expense-chart="vehicle-spend"
                                data-labels="{{ json_encode($chartVehicleLabels) }}"
                                data-values="{{ json_encode($chartVehicleValues) }}"
                                role="img"
                                aria-label="Gráfico de gastos agrupados por veículo para os filtros selecionados"
                            ></canvas>
                        </div>
                    @else
                        <p class="expense-analysis__empty">Não há lançamentos no período selecionado para comparar os veículos.</p>
                    @endif
                </article>
            </section>

            @if ($expenses->isEmpty())
                <section class="vehicle-empty">
                    <span class="vehicle-empty__icon" aria-hidden="true">R$</span>
                    <h2>Nenhuma despesa encontrada</h2>
                    <p>Não há lançamentos para os filtros selecionados.</p>
                    @if ($vehicles->isEmpty())
                        <a class="vehicle-button" href="{{ route('vehicles.create') }}" wire:navigate>Cadastrar veículo <span aria-hidden="true">→</span></a>
                    @endif
                </section>
            @else
                <div class="expense-overview__results-heading">
                    <h2>Histórico</h2>
                    <span>{{ $expenses->total() }} {{ $expenses->total() === 1 ? 'lançamento' : 'lançamentos' }}</span>
                </div>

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
                                    <span>{{ $expense->vehicle->nickname ?: $expense->vehicle->make.' '.$expense->vehicle->model }}</span>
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
                                    @if ($expense->attachments->isNotEmpty())
                                        <span>{{ $expense->attachments->count() }} {{ $expense->attachments->count() === 1 ? 'anexo' : 'anexos' }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="expense-card__actions">
                                <strong class="expense-card__amount">R$ {{ number_format((float) $expense->amount, 2, ',', '.') }}</strong>
                                <a class="expense-card__action" href="{{ route('vehicles.expenses.edit', ['vehicle' => $expense->vehicle, 'expense' => $expense]) }}" wire:navigate>Editar</a>
                                <form method="POST" action="{{ route('expenses.destroy', ['expense' => $expense->id] + request()->only(['vehicle', 'category', 'from', 'to'])) }}" onsubmit="return confirm('Tem certeza que deseja excluir esta despesa?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="expense-card__action expense-card__action--danger" type="submit">Excluir</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="expense-overview__pagination">
                    {{ $expenses->links() }}
                </div>
            @endif
        </div>
    </main>
</x-layouts.app>
