<fieldset class="wish-fields guest-fields">
    <legend>Guest details</legend>
    <label for="guest-{{ $index }}">Name</label>
    <input id="guest-{{ $index }}" name="guests[{{ $index }}][name]" type="text" maxlength="60" value="{{ is_string(data_get($guest, 'name')) ? data_get($guest, 'name') : '' }}" required>
    @error('guests.'.$index.'.name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
    <details @if (array_filter((array) data_get($guest, 'wishes', [])) || $errors->has('guests.'.$index.'.wishes*')) open @endif>
        <summary>Wish list <span>(optional)</span></summary>
        <div class="stack-form">
            @for ($wish = 0; $wish < 3; $wish++)
                <label for="wish-{{ $index }}-{{ $wish }}">Wish {{ $wish + 1 }}</label>
                <input id="wish-{{ $index }}-{{ $wish }}" name="guests[{{ $index }}][wishes][]" type="text" maxlength="120" value="{{ is_string(data_get($guest, 'wishes.'.$wish)) ? data_get($guest, 'wishes.'.$wish) : '' }}">
                @error('guests.'.$index.'.wishes.'.$wish) <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @endfor
        </div>
    </details>
    <button class="button button-secondary" type="button" data-remove-guest hidden>Remove guest</button>
</fieldset>
