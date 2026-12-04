<div class="reveal-stage" data-reveal-stage data-style="{{ $style }}">
    <div class="reveal-stage-window">
        @if ($preview)
            <p class="reveal-name" data-match-name tabindex="-1">{{ $name }}</p>
        @else
            <h1 class="reveal-name" data-match-name tabindex="-1">{{ $name }}</h1>
        @endif
        <div class="reveal-prop" aria-hidden="true">
            <div class="reveal-slot">
                @foreach ($preview ? ['Sam Rivera', 'Jamie Chen', 'Taylor Singh', 'Jordan Lee'] : $reelNames as $reelName)
                    <span>{{ $reelName }}</span>
                @endforeach
            </div>
            <svg class="reveal-ribbon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
                <path d="M24 2v44M2 24h44M24 24c-2-10-12-16-12-8 0 5 7 8 12 8Zm0 0c2-10 12-16 12-8 0 5-7 8-12 8Z"/>
            </svg>
        </div>
        <div class="reveal-confetti" aria-hidden="true">
            @for ($bit = 0; $bit < 8; $bit++)
                <i></i>
            @endfor
        </div>
        <canvas class="reveal-scratch" data-reveal-scratch aria-hidden="true"></canvas>
    </div>
    <button class="button button-secondary reveal-bypass" type="button" data-reveal-bypass hidden>Reveal without scratching</button>
</div>
