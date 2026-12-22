<label class="vehicle-field">
    <span>Tipo de veículo</span>
    <select name="vehicle_type_id" id="vehicle_type_id" required data-catalog-type>
        <option value="">Selecione o tipo</option>
        @foreach ($vehicleTypes as $type)
            <option value="{{ $type->id }}" @selected((string) $selectedTypeId === (string) $type->id)>{{ $type->name }}</option>
        @endforeach
    </select>
    @error('vehicle_type_id') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>

<label class="vehicle-field">
    <span>Marca</span>
    <select
        name="vehicle_make_id"
        id="vehicle_make_id"
        required
        data-catalog-make
        data-url-template="{{ route('vehicle-catalog.makes', ['vehicleType' => '__TYPE__']) }}"
        @disabled(! $selectedTypeId)
    >
        <option value="">Selecione a marca</option>
        @foreach ($vehicleMakes as $make)
            <option value="{{ $make->id }}" @selected((string) $selectedMakeId === (string) $make->id)>{{ $make->name }}</option>
        @endforeach
        <option value="other" @selected($selectedMakeId === 'other')>Minha marca não aparece</option>
    </select>
    @error('vehicle_make_id') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>

<label class="vehicle-field" data-custom-make-field @if ($selectedMakeId !== 'other') hidden @endif>
    <span>Informe a marca</span>
    <input type="text" name="custom_make" value="{{ $customMake }}" maxlength="255" placeholder="Ex.: Toyota" autocomplete="organization" data-custom-make>
    @error('custom_make') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>

<label class="vehicle-field">
    <span>Modelo</span>
    <select
        name="vehicle_model_id"
        id="vehicle_model_id"
        required
        data-catalog-model
        data-url-template="{{ route('vehicle-catalog.models', ['vehicleMake' => '__MAKE__']) }}"
        @disabled(! $selectedMakeId)
    >
        <option value="">Selecione o modelo</option>
        @foreach ($vehicleModels as $model)
            <option value="{{ $model->id }}" @selected((string) $selectedModelId === (string) $model->id)>{{ $model->name }}</option>
        @endforeach
        <option value="other" @selected($selectedModelId === 'other')>Meu modelo não aparece</option>
    </select>
    @error('vehicle_model_id') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>

<label class="vehicle-field" data-custom-model-field @if ($selectedModelId !== 'other') hidden @endif>
    <span>Informe o modelo</span>
    <input type="text" name="custom_model" value="{{ $customModel }}" maxlength="255" placeholder="Ex.: Corolla" data-custom-model>
    @error('custom_model') <small class="vehicle-field__error">{{ $message }}</small> @enderror
</label>
