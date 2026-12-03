@extends('giftroll.layout')

@section('title', 'Your gift match')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column reveal-column">
    @if ($recipient)
        <div class="match-reveal" data-match-reveal>
            <div class="match-deck" aria-hidden="true"><span></span><span></span><span></span></div>
            <div class="success-icon reveal-icon" aria-hidden="true">✳</div>
            <p class="eyebrow" data-match-label>{{ $exchange->title }} · Your match is</p>
            <h1 class="reveal-name" data-match-name aria-live="polite">{{ $recipient->name }}</h1>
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
            <button class="button button-secondary download-match" type="button" data-download-match hidden>Download image</button>
            <p class="field-error" data-download-error role="alert" hidden>Couldn’t create the image. Try downloading it again.</p>
        </div>
    @elseif ($ready)
        <h1 class="page-title">Your match is ready</h1>
        <p class="page-intro">{{ $exchange->title }} has drawn names.</p>
        <form method="GET" action="{{ route('exchange.my-draw', $participant->id) }}">
            <button class="button button-primary" type="submit" name="reveal" value="1">Reveal my match</button>
        </form>
    @else
        <div class="success-icon" aria-hidden="true">◷</div>
        <p class="eyebrow">{{ $exchange->title }}</p>
        <h1 class="page-title">The surprise<br><em>is still wrapped.</em></h1>
        <p class="page-intro">You’re in, {{ $participant->name }}. Check this page again after the host draws names.</p>
        <a class="button button-secondary" href="{{ route('exchange.my-draw', $participant->id) }}">Check draw status</a>
    @endif
    @if ($personalCode && ! $recipient)
        <section class="detail-card guest-access">
            <h2>Save your private access</h2>
            <p>Use {{ $drawExchangeCode ? 'these codes' : 'this code' }} or scan the QR to open your draw on another device. Keep them private.</p>
            <div class="guest-access-options">
                <div class="guest-access-code">
                    <h3>Private guest code</h3>
                    <div class="code-row">
                        <code>{{ $personalCode }}</code>
                        <button class="button button-secondary" type="button" data-copy-text="{{ $personalCode }}">Copy code</button>
                    </div>
                </div>
                @if ($drawExchangeCode)
                    <div class="guest-access-code">
                        <h3>Draw exchange code</h3>
                        <div class="code-row">
                            <code>{{ $drawExchangeCode }}</code>
                            <button class="button button-secondary" type="button" data-copy-text="{{ $drawExchangeCode }}">Copy code</button>
                        </div>
                    </div>
                @endif
                <div class="guest-access-qr" data-qr-panel hidden>
                    <h3>Scan to open</h3>
                    <canvas data-personal-qr="{{ route('home', ['mode' => 'join']) }}#draw={{ $personalCode }}{{ $drawExchangeCode ? '-'.$drawExchangeCode : '' }}" role="img" aria-label="Private QR code to open your draw" hidden></canvas>
                </div>
            </div>
        </section>
    @endif
</section>
@endsection
