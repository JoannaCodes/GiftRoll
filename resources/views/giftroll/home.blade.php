@extends('giftroll.layout')

@section('title', 'Make a gift exchange')

@section('content')
@php($mode = request()->query('mode', $errors->has('creator_code') ? 'creator' : 'create'))
<section class="hero-grid">
    <div class="hero-copy">
        <p class="eyebrow"><span class="eyebrow-dot"></span> The easy, lovely way to swap gifts</p>
        <h1>Give a little<br><em>joy.</em></h1>
        <p class="hero-intro">Bring your favorite people together for a gift exchange. We’ll do the name drawing, so you can enjoy the surprise.</p>
    </div>

    <div class="form-card">
        <nav class="exchange-switch" aria-label="Exchange options">
            <a href="{{ route('home', ['mode' => 'create']) }}" @if ($mode === 'create') aria-current="page" @endif>Create an exchange</a>
            <a href="{{ route('home', ['mode' => 'creator']) }}" @if ($mode === 'creator') aria-current="page" @endif>Creator access</a>
        </nav>

        @if ($mode === 'creator')
            <div class="card-heading"><h2>Creator access</h2></div>
            <form action="{{ route('exchange.creator-access') }}" method="POST" class="stack-form">
                @csrf
                <label id="creator_code-label" for="creator_code">Creator access code</label>
                @include('giftroll.code-input', ['id' => 'creator_code', 'name' => 'creator_code', 'type' => 'password', 'length' => 10, 'autofocus' => true])
                @error('creator_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <button class="button button-primary" type="submit">Open creator page</button>
                <p class="form-footnote">Use the private code you saved when you created the exchange.</p>
            </form>
        @else
        <div class="card-heading">
            <h2>Start your exchange</h2>
        </div>

        <form action="{{ route('exchange.create') }}" method="POST" class="stack-form">
            @csrf
            <label for="title">What are we celebrating?</label>
            <input id="title" name="title" type="text" maxlength="80" placeholder="The Lopez family gift swap" value="{{ old('title') }}" required>
            @error('title') <p class="field-error">{{ $message }}</p> @enderror

            <div class="form-row">
                <div class="field-group">
                    <label for="event_date">Exchange date <span class="optional">optional</span></label>
                    <input id="event_date" name="event_date" type="date" value="{{ old('event_date') }}">
                    @error('event_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field-group">
                    <label for="budget">Gift budget <span class="optional">optional</span></label>
                    <input id="budget" name="budget" type="text" maxlength="40" placeholder="₱500" value="{{ old('budget') }}">
                    @error('budget') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <fieldset class="theme-picker">
                <legend>Theme</legend>
                <div class="theme-options">
                    <label class="theme-option theme-choice-evergreen">
                        <input type="radio" name="theme" value="evergreen" @checked(old('theme', 'evergreen') === 'evergreen')>
                        <span class="theme-swatch"></span><span>Evergreen</span>
                    </label>
                    <label class="theme-option theme-choice-berry">
                        <input type="radio" name="theme" value="berry" @checked(old('theme') === 'berry')>
                        <span class="theme-swatch"></span><span>Berry</span>
                    </label>
                    <label class="theme-option theme-choice-starlight">
                        <input type="radio" name="theme" value="starlight" @checked(old('theme') === 'starlight')>
                        <span class="theme-swatch"></span><span>Starlight</span>
                    </label>
                </div>
                @error('theme') <p class="field-error">{{ $message }}</p> @enderror
            </fieldset>

            <fieldset class="theme-picker" data-reveal-preview>
                <legend>Reveal style</legend>
                <div class="reveal-style-options">
                    @foreach (\App\RevealStyle::cases() as $style)
                        <label class="theme-option reveal-style-option">
                            <input type="radio" name="reveal_style" value="{{ $style->value }}" @checked(old('reveal_style', 'envelope') === $style->value)>
                            <span>{{ $style->label() }}@if ($style === \App\RevealStyle::ScratchOff)<small>Swipe to reveal</small>@endif</span>
                        </label>
                    @endforeach
                </div>
                @error('reveal_style') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <div class="preview-actions">
                    <button class="button button-secondary preview-trigger" type="button" data-preview-trigger aria-controls="reveal-preview" aria-expanded="false" hidden>
                        <svg class="preview-play-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 4 9 6-9 6Z"/></svg>
                        <svg class="preview-replay-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3.5 9a6.5 6.5 0 1 1 1.6 5.4M3.5 4.5V9H8"/></svg>
                        <span data-preview-label>Preview reveal</span>
                    </button>
                </div>
                <div id="reveal-preview" class="reveal-preview-panel" data-preview-panel hidden>
                    @include('giftroll.reveal-stage', ['style' => 'envelope', 'name' => 'Alex Morgan', 'preview' => true])
                </div>
            </fieldset>

            <button class="button button-primary" type="submit">Create my exchange <span aria-hidden="true">↗</span></button>
            <p class="form-footnote">Save your private creator code to reopen your dashboard later.</p>
        </form>
        @endif
    </div>
</section>

<section class="how-strip" aria-label="How GiftRoll works">
    <div><span class="how-number">01</span><span>Make your exchange</span></div>
    <span class="how-divider" aria-hidden="true"></span>
    <div><span class="how-number">02</span><span>Share the invite</span></div>
    <span class="how-divider" aria-hidden="true"></span>
    <div><span class="how-number">03</span><span>Reveal the surprise</span></div>
</section>
@endsection
