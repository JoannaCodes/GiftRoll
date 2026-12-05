<div data-code-input>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" minlength="{{ $length }}" maxlength="{{ $length }}"
        autocapitalize="characters" autocomplete="off" spellcheck="false" pattern="[A-Za-z0-9]+"
        @isset($description) aria-describedby="{{ $description }}" @endisset
        @if ($autofocus ?? false) autofocus @endif required>
    <template>
        <div class="code-input-boxes" role="group" aria-labelledby="{{ $id }}-label">
            @for ($position = 1; $position <= $length; $position++)
                <input type="{{ $type }}" maxlength="1" pattern="[A-Za-z0-9]" autocapitalize="characters"
                    autocomplete="off" spellcheck="false" aria-label="Character {{ $position }} of {{ $length }}"
                    @if ($position === 1) id="{{ $id }}" @isset($description) aria-describedby="{{ $description }}" @endisset @endif required>
            @endfor
        </div>
    </template>
</div>
