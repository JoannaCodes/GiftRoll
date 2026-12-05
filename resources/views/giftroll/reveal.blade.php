@extends('giftroll.layout')

@section('title', 'Your gift match')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column reveal-column"
    @if ($recipient && $exchange->reveal_style)
        data-reveal-result data-reveal-seen="{{ $revealSeen ? 'true' : 'false' }}"
        data-reveal-url="{{ route('exchange.reveal-seen', $token) }}"
        data-reveal-guest="{{ $participant->id }}" data-reveal-csrf="{{ csrf_token() }}"
    @endif>
    @if ($recipient)
        <div>
            <div class="success-icon reveal-icon" aria-hidden="true">✳</div>
            <p class="match-label">{{ $exchange->title }} · Your match is</p>
            @if ($exchange->reveal_style)
                @include('giftroll.reveal-stage', ['style' => $exchange->reveal_style, 'name' => $recipient->name, 'preview' => false])
            @else
                <h1 class="reveal-name"><span data-match-name>{{ $recipient->name }}</span></h1>
            @endif
        </div>
        <div data-match-details data-exchange-title="{{ $exchange->title }}">
            <p class="page-intro">Keep your match a surprise!</p>
            @if ($exchange->budget)<div class="budget-note">Gift budget <strong>{{ $exchange->budget }}</strong></div>@endif
            @if ($wishes)
                <section class="detail-card gift-wishes">
                    <h2>{{ $recipient->name }}’s wish list</h2>
                    <ul>
                        @foreach ($wishes as $wish)
                            <li>
                                <svg class="wish-gift-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M4 11h16v9H4zM3 7h18v4H3zM12 7v13M12 7H8a2 2 0 1 1 2-2l2 2Zm0 0h4a2 2 0 1 0-2-2l-2 2Z"/>
                                </svg>
                                <span>{{ $wish }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <div class="match-actions">
                <button class="button button-primary" type="button" data-download-match hidden>Download image</button>
                @if ($exchange->reveal_style)
                    <button class="button button-secondary" type="button" data-reveal-replay hidden>Replay reveal</button>
                @endif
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
                <label id="return-code-label" for="return-code">Personal draw code</label>
                @include('giftroll.code-input', ['id' => 'return-code', 'name' => 'return_code', 'type' => 'text', 'length' => 8, 'description' => 'draw-code-help'])
                @error('return_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                <button class="button button-primary" type="submit">Reveal my recipient</button>
                <p class="form-footnote" id="draw-code-help">If you lost your code, ask your host to resend it.</p>
            </form>
        </div>
    @endif
</section>
@endsection
