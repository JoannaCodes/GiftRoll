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
            <a href="{{ route('home', ['mode' => 'join']) }}" @if ($mode === 'join') aria-current="page" @endif>Join Exchange</a>
            <a href="{{ route('home', ['mode' => 'creator']) }}" @if ($mode === 'creator') aria-current="page" @endif>Creator access</a>
        </nav>

        @if ($mode === 'join')
            <div class="card-heading"><h2>Open your draw</h2></div>
            <form action="{{ route('exchange.recover') }}" method="POST" class="stack-form" data-draw-access>
                @csrf
                <label for="return_code">Private guest code</label>
                <input id="return_code" name="return_code" type="password" minlength="4" maxlength="16" pattern="[A-Za-z0-9]{4}|[A-Za-z0-9]{6}|[A-Za-z0-9]{16}" autocomplete="off" required autofocus>
                @error('return_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <label for="draw_exchange_code">Draw exchange code (for short guest codes)</label>
                <input id="draw_exchange_code" name="draw_exchange_code" type="password" minlength="10" maxlength="10" pattern="[A-Za-z0-9]{10}" autocomplete="off">
                @error('draw_exchange_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <button class="button button-primary" type="submit">Open my draw</button>
                <p class="form-footnote">Your host can resend your codes.</p>
            </form>
        @elseif ($mode === 'creator')
            <div class="card-heading"><h2>Creator access</h2></div>
            <form action="{{ route('exchange.creator-access') }}" method="POST" class="stack-form">
                @csrf
                <label for="creator_code">Creator access code</label>
                <input id="creator_code" name="creator_code" type="password" maxlength="10" autocomplete="off" required autofocus>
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
                <legend>Pick a little personality</legend>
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
