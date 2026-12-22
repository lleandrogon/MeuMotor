<x-layouts.app>
    <main class="vehicle-page expense-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.expenses.index', $vehicle) }}" wire:navigate>← Voltar às despesas</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · DESPESAS</span>
                <h1>Registrar gasto</h1>
                <p>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</p>
            </header>

            <form class="vehicle-form" method="POST" enctype="multipart/form-data" action="{{ route('vehicles.expenses.store', $vehicle) }}">
                @csrf
                <div class="vehicle-form__grid">
                    <label class="vehicle-field">
                        <span>Categoria</span>
                        <select name="category" data-expense-category required>
                            <option value="">Selecione uma categoria</option>
                            <option value="fuel" @selected(old('category') === 'fuel')>Abastecimento</option>
                            <option value="oil_change" @selected(old('category') === 'oil_change')>Troca de óleo</option>
                            <option value="maintenance" @selected(old('category') === 'maintenance')>Manutenção</option>
                            <option value="repair" @selected(old('category') === 'repair')>Reparo</option>
                            <option value="tires" @selected(old('category') === 'tires')>Pneus</option>
                            <option value="insurance" @selected(old('category') === 'insurance')>Seguro</option>
                            <option value="taxes" @selected(old('category') === 'taxes')>Impostos e documentação</option>
                            <option value="other" @selected(old('category') === 'other')>Outro</option>
                        </select>
                        @error('category') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    @include('vehicles.expenses.partials.fuel-fields', ['expense' => null])

                    <label class="vehicle-field">
                        <span>Valor</span>
                        <div class="vehicle-field__input-wrap expense-field__amount">
                            <span>R$</span>
                            <input type="number" name="amount" value="{{ old('amount') }}" min="0" max="99999999.99" step="0.01" placeholder="0,00" required>
                        </div>
                        @error('amount') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Descrição <small>opcional</small></span>
                        <input type="text" name="description" value="{{ old('description') }}" maxlength="255" placeholder="Ex.: Gasolina comum">
                        @error('description') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Data</span>
                        <input type="date" name="occurred_at" value="{{ old('occurred_at', now()->toDateString()) }}" required>
                        @error('occurred_at') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Quilometragem <small>opcional</small></span>
                        <div class="vehicle-field__input-wrap expense-field__odometer">
                            <input type="number" name="odometer_km" value="{{ old('odometer_km') }}" min="0" step="1" placeholder="Ex.: 42500">
                            <span>km</span>
                        </div>
                        @error('odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field vehicle-field--wide">
                        <span>Observações <small>opcional</small></span>
                        <textarea name="notes" rows="4" placeholder="Detalhes adicionais sobre este gasto">{{ old('notes') }}</textarea>
                        @error('notes') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field vehicle-field--wide">
                        <span>Comprovantes <small>opcional · até 5 arquivos por despesa, 10 MB cada</small></span>
                        <input type="file" name="attachments[]" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple>
                        <small class="expense-attachments__hint">Formatos aceitos: PDF, JPG, PNG e WebP.</small>
                        @error('attachments') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                        @error('attachments.*') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>
                </div>

                <div class="vehicle-form__footer">
                    <p>O valor será somado ao histórico de despesas deste veículo.</p>
                    <button class="vehicle-button" type="submit">Salvar gasto <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </div>
    </main>
</x-layouts.app>
