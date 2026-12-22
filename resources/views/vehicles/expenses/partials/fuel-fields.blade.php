@php
    $currentExpense = $expense ?? null;
    $selectedCategory = old('category', $currentExpense?->category ?? '');
@endphp

<label class="vehicle-field" data-fuel-fields @if ($selectedCategory !== 'fuel') hidden @endif>
    <span>Litros abastecidos <small>opcional</small></span>
    <div class="vehicle-field__input-wrap expense-field__liters">
        <input type="number" name="liters" value="{{ old('liters', $currentExpense?->liters) }}" min="0.001" max="1000" step="0.001" placeholder="Ex.: 12,500">
        <span>L</span>
    </div>
    <small class="expense-fuel__hint">Informe os litros para incluir o abastecimento no cálculo de consumo.</small>
    @error('liters') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>

<label class="expense-full-tank" data-fuel-fields @if ($selectedCategory !== 'fuel') hidden @endif>
    <input type="checkbox" name="is_full_tank" value="1" data-full-tank @checked((bool) old('is_full_tank', $currentExpense?->is_full_tank ?? false))>
    <span>Completei o tanque</span>
    @error('is_full_tank') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>
