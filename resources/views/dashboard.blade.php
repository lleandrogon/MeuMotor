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

    <main class="dashboard-page">
        <div class="dashboard-page__container">
            <header class="dashboard-header">
                <div>
                    <span class="dashboard-eyebrow">MEU MOTOR · PAINEL</span>
                    <h1>Olá, {{ auth()->user()->name }}</h1>
                    <p>Acompanhe seus veículos e os gastos registrados.</p>
                </div>

                <a class="dashboard-button" href="{{ route('vehicles.index') }}" wire:navigate>Ver minha garagem <span aria-hidden="true">→</span></a>
            </header>

            <form class="dashboard-filter" method="GET" action="{{ route('dashboard') }}">
                <div class="dashboard-filter__copy">
                    <label for="dashboard-vehicle-filter">Filtrar despesas por veículo</label>
                    <span>O resumo financeiro, os gráficos e os gastos recentes serão atualizados.</span>
                </div>
                <div class="dashboard-filter__controls">
                    <select id="dashboard-vehicle-filter" name="vehicle">
                        <option value="">Todos os veículos</option>
                        @foreach ($vehicles as $vehicle)
                            <option value="{{ $vehicle->id }}" @selected((int) ($selectedVehicle?->id) === (int) $vehicle->id)>
                                {{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}{{ $vehicle->year ? ' · '.$vehicle->year : '' }}
                            </option>
                        @endforeach
                    </select>
                    <button class="dashboard-filter__submit" type="submit">Aplicar filtro</button>
                    <button
                        class="dashboard-filter__export"
                        type="submit"
                        formaction="{{ route('reports.expenses.export') }}"
                        formmethod="GET"
                    >
                        Exportar Excel <span aria-hidden="true">↓</span>
                    </button>
                </div>
            </form>

            <section class="dashboard-stats" aria-label="Resumo">
                <article class="dashboard-stat">
                    <span class="dashboard-stat__icon" aria-hidden="true">▣</span>
                    <span class="dashboard-stat__label">Veículos cadastrados</span>
                    <strong>{{ $vehiclesCount }}</strong>
                    <span class="dashboard-stat__caption">na sua garagem</span>
                </article>

                <article class="dashboard-stat">
                    <span class="dashboard-stat__icon dashboard-stat__icon--red" aria-hidden="true">R$</span>
                    <span class="dashboard-stat__label">Gastos neste mês</span>
                    <strong>R$ {{ number_format($monthlyExpensesTotal, 2, ',', '.') }}</strong>
                    <span class="dashboard-stat__caption">{{ $monthlyExpensesCount }} {{ $monthlyExpensesCount === 1 ? 'lançamento' : 'lançamentos' }} em {{ now()->format('m/Y') }}</span>
                </article>
            </section>

            <section class="dashboard-charts" aria-label="Análise de gastos">
                <article class="dashboard-chart-card">
                    <div class="dashboard-chart-card__heading">
                        <div>
                            <span class="dashboard-eyebrow">ÚLTIMOS 6 MESES</span>
                            <h2>Gastos por mês</h2>
                        </div>
                    </div>
                    @if (count($chartCategoryLabels))
                        <div class="dashboard-chart-card__canvas">
                            <canvas
                                data-dashboard-chart="monthly"
                                data-labels="{{ json_encode($chartMonthlyLabels) }}"
                                data-values="{{ json_encode($chartMonthlyValues) }}"
                                role="img"
                                aria-label="Gráfico de gastos mensais nos últimos seis meses"
                            ></canvas>
                        </div>
                    @else
                        <p class="dashboard-chart-card__empty">Registre gastos para acompanhar a evolução mensal.</p>
                    @endif
                </article>

                <article class="dashboard-chart-card">
                    <div class="dashboard-chart-card__heading">
                        <div>
                            <span class="dashboard-eyebrow">ÚLTIMOS 6 MESES</span>
                            <h2>Gastos por categoria</h2>
                        </div>
                    </div>
                    @if (count($chartCategoryLabels))
                        <div class="dashboard-chart-card__canvas dashboard-chart-card__canvas--doughnut">
                            <canvas
                                data-dashboard-chart="category"
                                data-labels="{{ json_encode($chartCategoryLabels) }}"
                                data-values="{{ json_encode($chartCategoryValues) }}"
                                role="img"
                                aria-label="Gráfico de gastos agrupados por categoria"
                            ></canvas>
                        </div>
                    @else
                        <p class="dashboard-chart-card__empty">Registre gastos para visualizar a divisão por categoria.</p>
                    @endif
                </article>
            </section>

            <section class="dashboard-section">
                <div class="dashboard-section__heading">
                    <div>
                        <span class="dashboard-eyebrow">MANUTENÇÃO</span>
                        <h2>Próximos lembretes</h2>
                    </div>
                    <a href="{{ route('maintenance-reminders.index') }}" wire:navigate>Ver lembretes <span aria-hidden="true">→</span></a>
                </div>

                @if ($maintenanceReminders->isEmpty())
                    <div class="dashboard-empty">
                        <h3>Nenhum lembrete pendente</h3>
                        <p>Seus próximos cuidados com os veículos aparecerão aqui.</p>
                    </div>
                @else
                    <div class="dashboard-expense-list dashboard-reminder-list">
                        @foreach ($maintenanceReminders as $reminder)
                            <article class="dashboard-expense">
                                <span class="dashboard-expense__mark" aria-hidden="true">◷</span>
                                <div class="dashboard-expense__details">
                                    <strong>{{ $reminder->title }}</strong>
                                    <span>{{ $reminder->vehicle->nickname ?: $reminder->vehicle->make.' '.$reminder->vehicle->model }}</span>
                                </div>
                                <span class="reminder-status reminder-status--{{ $reminder->status }}">{{ $reminder->status_label }}</span>
                                <a class="dashboard-reminder__link" href="{{ route('vehicles.maintenance-reminders.index', $reminder->vehicle) }}" wire:navigate>Detalhes</a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="dashboard-section">
                <div class="dashboard-section__heading">
                    <div>
                        <span class="dashboard-eyebrow">ACOMPANHAMENTO</span>
                        <h2>Gastos recentes</h2>
                    </div>
                    <a href="{{ route('vehicles.index') }}" wire:navigate>Ver veículos <span aria-hidden="true">→</span></a>
                </div>

                @if ($recentExpenses->isEmpty())
                    <div class="dashboard-empty">
                        <h3>{{ $vehiclesCount === 0 ? 'Comece cadastrando um veículo' : ($selectedVehicle ? 'Nenhum gasto registrado para este veículo' : 'Nenhum gasto registrado ainda') }}</h3>
                        <p>{{ $vehiclesCount === 0 ? 'Depois, você poderá registrar abastecimentos, manutenções e acompanhar os custos por aqui.' : ($selectedVehicle ? 'Quando houver gastos deste veículo no período, eles aparecerão neste resumo.' : 'Quando registrar um gasto para um dos seus veículos, ele aparecerá neste resumo.') }}</p>
                        <a class="dashboard-button dashboard-button--secondary" href="{{ $vehiclesCount === 0 ? route('vehicles.create') : ($selectedVehicle ? route('vehicles.expenses.create', $selectedVehicle) : route('vehicles.index')) }}" wire:navigate>
                            {{ $vehiclesCount === 0 ? 'Cadastrar veículo' : ($selectedVehicle ? 'Registrar gasto' : 'Abrir garagem') }} <span aria-hidden="true">→</span>
                        </a>
                    </div>
                @else
                    <div class="dashboard-expense-list">
                        @foreach ($recentExpenses as $expense)
                            <article class="dashboard-expense">
                                <span class="dashboard-expense__mark" aria-hidden="true">R$</span>
                                <div class="dashboard-expense__details">
                                    <strong>{{ $expense->description ?: ($categoryLabels[$expense->category] ?? $expense->category) }}</strong>
                                    <span>{{ $expense->vehicle->nickname ?: $expense->vehicle->make.' '.$expense->vehicle->model }} · {{ $categoryLabels[$expense->category] ?? $expense->category }}</span>
                                </div>
                                <time datetime="{{ $expense->occurred_at->toDateString() }}">{{ $expense->occurred_at->format('d/m/Y') }}</time>
                                <strong class="dashboard-expense__amount">R$ {{ number_format((float) $expense->amount, 2, ',', '.') }}</strong>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </main>
</x-layouts.app>
