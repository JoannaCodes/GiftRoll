@extends('giftroll.layout')

@section('title', 'Your gift match')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column reveal-column">
    @if ($recipient)
        <div>
            <div class="success-icon reveal-icon" aria-hidden="true">✳</div>
            <p class="match-label">{{ $exchange->title }} · Your match is</p>
            <h1 class="reveal-name"><span data-match-name>{{ $recipient->name }}</span></h1>
        </div>
        <div data-match-details data-exchange-title="{{ $exchange->title }}">
            <p class="page-intro">Keep your match a surprise!</p>
            @if ($exchange->budget)<div class="budget-note">Gift budget <strong>{{ $exchange->budget }}</strong></div>@endif
            @if ($wishes)
                <section class="detail-card gift-wishes">
                    <h2>{{ $recipient->name }}’s wish list</h2>
                    <ul>
                        @foreach ($wishes as $wish)<li>{{ $wish }}</li>@endforeach
                    </ul>
                </section>
            @endif
            <div class="match-actions">
                <button class="button button-primary" type="button" data-download-match hidden>Download image</button>
                <form method="POST" action="{{ route('exchange.forget-guest', $token) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button button-secondary" type="submit">Use a different code</button>
                </form>
            </div>
            <p class="field-error" data-download-error role="alert" hidden>Couldn’t create the image. Try downloading it again.</p>
        </div>
    @else
        <h1 class="page-title">{{ $exchange->title }}</h1>
        <p class="page-intro">The draw is open. Enter the personal code you received when you joined.</p>
        <div class="form-card">
            <form method="POST" action="{{ route('exchange.redeem', $token) }}" class="stack-form">
                @csrf
                <label for="return-code">Personal draw code</label>
                <input id="return-code" name="return_code" type="text" autocapitalize="characters" autocomplete="off" spellcheck="false" aria-describedby="draw-code-help" required>
                @error('return_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <button class="button button-primary" type="submit">Reveal my recipient</button>
                <p class="form-footnote" id="draw-code-help">If you lost your code, ask your host to resend it.</p>
            </form>
        </div>
    @endif
</section>
@endsection
