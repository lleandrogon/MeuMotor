<x-layouts.app>
    <main class="vehicle-page expense-page">
        <div class="vehicle-page__container">
            <a class="vehicle-page__back" href="{{ route('vehicles.expenses.index', $vehicle) }}" wire:navigate>← Voltar às despesas</a>

            <header class="vehicle-page__header">
                <span class="vehicle-page__eyebrow">MEU MOTOR · DESPESAS</span>
                <h1>Editar gasto</h1>
                <p>{{ $vehicle->nickname ?: $vehicle->make.' '.$vehicle->model }}</p>
            </header>

            @if (session('status'))
                <div class="vehicle-notice" role="status">{{ session('status') }}</div>
            @endif

            <form class="vehicle-form" method="POST" enctype="multipart/form-data" action="{{ route('vehicles.expenses.update', ['vehicle' => $vehicle, 'expense' => $expense]) }}">
                @csrf
                @method('PUT')
                <div class="vehicle-form__grid">
                    <label class="vehicle-field">
                        <span>Categoria</span>
                        <select name="category" data-expense-category required>
                            <option value="fuel" @selected(old('category', $expense->category) === 'fuel')>Abastecimento</option>
                            <option value="oil_change" @selected(old('category', $expense->category) === 'oil_change')>Troca de óleo</option>
                            <option value="maintenance" @selected(old('category', $expense->category) === 'maintenance')>Manutenção</option>
                            <option value="repair" @selected(old('category', $expense->category) === 'repair')>Reparo</option>
                            <option value="tires" @selected(old('category', $expense->category) === 'tires')>Pneus</option>
                            <option value="insurance" @selected(old('category', $expense->category) === 'insurance')>Seguro</option>
                            <option value="taxes" @selected(old('category', $expense->category) === 'taxes')>Impostos e documentação</option>
                            <option value="other" @selected(old('category', $expense->category) === 'other')>Outro</option>
                        </select>
                        @error('category') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    @include('vehicles.expenses.partials.fuel-fields', ['expense' => $expense])

                    <label class="vehicle-field">
                        <span>Valor</span>
                        <div class="vehicle-field__input-wrap expense-field__amount">
                            <span>R$</span>
                            <input type="number" name="amount" value="{{ old('amount', $expense->amount) }}" min="0" max="99999999.99" step="0.01" placeholder="0,00" required>
                        </div>
                        @error('amount') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Descrição <small>opcional</small></span>
                        <input type="text" name="description" value="{{ old('description', $expense->description) }}" maxlength="255" placeholder="Ex.: Gasolina comum">
                        @error('description') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Data</span>
                        <input type="date" name="occurred_at" value="{{ old('occurred_at', $expense->occurred_at->toDateString()) }}" required>
                        @error('occurred_at') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field">
                        <span>Quilometragem <small>opcional</small></span>
                        <div class="vehicle-field__input-wrap expense-field__odometer">
                            <input type="number" name="odometer_km" value="{{ old('odometer_km', $expense->odometer_km) }}" min="0" step="1" placeholder="Ex.: 42500">
                            <span>km</span>
                        </div>
                        @error('odometer_km') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    <label class="vehicle-field vehicle-field--wide">
                        <span>Observações <small>opcional</small></span>
                        <textarea name="notes" rows="4" placeholder="Detalhes adicionais sobre este gasto">{{ old('notes', $expense->notes) }}</textarea>
                        @error('notes') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                    </label>

                    @if ($expense->attachments->isNotEmpty())
                        <div class="vehicle-field vehicle-field--wide">
                            <span>Comprovantes anexados</span>
                            <ul class="expense-attachments__list">
                                @foreach ($expense->attachments as $attachment)
                                    <li>
                                        <a href="{{ route('vehicles.expenses.attachments.download', ['vehicle' => $vehicle, 'expense' => $expense, 'attachment' => $attachment]) }}">{{ $attachment->original_name }}</a>
                                        <span>{{ number_format($attachment->size / 1024, 0, ',', '.') }} KB</span>
                                        <button class="expense-attachments__remove" type="submit" form="delete-attachment-{{ $attachment->id }}">Remover</button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($expense->attachments->count() < 5)
                        <label class="vehicle-field vehicle-field--wide">
                            <span>Adicionar comprovantes <small>opcional · limite de 5 arquivos por despesa, 10 MB cada</small></span>
                            <input type="file" name="attachments[]" accept=".pdf,.jpg,.jpeg,.png,.webp" multiple>
                            <small class="expense-attachments__hint">Formatos aceitos: PDF, JPG, PNG e WebP.</small>
                            @error('attachments') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                            @error('attachments.*') <small class="vehicle-field__error">{{ $message }}</small> @enderror
                        </label>
                    @else
                        <p class="expense-attachments__hint vehicle-field--wide">Limite de comprovantes atingido. Remova um arquivo para adicionar outro.</p>
                    @endif
                </div>

                <div class="vehicle-form__footer">
                    <p>As alterações serão salvas no histórico deste veículo.</p>
                    <button class="vehicle-button" type="submit">Salvar alterações <span aria-hidden="true">→</span></button>
                </div>
            </form>

            @foreach ($expense->attachments as $attachment)
                <form id="delete-attachment-{{ $attachment->id }}" method="POST" action="{{ route('vehicles.expenses.attachments.destroy', ['vehicle' => $vehicle, 'expense' => $expense, 'attachment' => $attachment]) }}" onsubmit="return confirm('Remover este comprovante?')">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        </div>
    </main>
</x-layouts.app>
