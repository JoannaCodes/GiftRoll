@extends('giftroll.layout')

@section('title', 'Manage '.$exchange->title)
@section('theme', $exchange->theme)

@section('content')
<section class="single-column manager-column">
    <p class="eyebrow">Your exchange · Creator page</p>
    <h1 class="page-title">{{ $exchange->title }}</h1>
    <div class="manager-status"><span class="status-dot status-{{ $exchange->status }}"></span>{{ $exchange->status === 'open' ? 'Taking names' : 'Names have been drawn' }}<span class="status-count">{{ $participants->count() }} joined</span></div>

    @if ($exchange->status === 'open')
        <div class="detail-card">
            <h2>Sign-up link</h2>
            <p>Share this link with the group so they can join.</p>
            <div class="copy-row">
                <input id="signup-link" aria-label="Sign-up link" readonly value="{{ route('exchange.join', $token) }}">
                <button class="button button-secondary" type="button" data-copy="signup-link">Copy link</button>
            </div>
        </div>
    @endif

        <div class="detail-card creator-card">
            <div class="detail-topline"><span aria-hidden="true">✦</span><h2>Your private creator code</h2></div>
            @if ($creatorCode)
            <p>Save this code. Enter it from the GiftRoll homepage whenever you need to return here.</p>
            <div class="code-row"><code>{{ $creatorCode }}</code><button class="button button-secondary" type="button" data-copy-text="{{ $creatorCode }}">Copy code</button></div>
            @else
                <p>This exchange used a one-time display. Create a replacement if you need a code to sign in again. Any previous creator code will expire.</p>
                <form class="code-row" method="POST" action="{{ route('exchange.creator-code.replace', $token) }}">
                    @csrf
                    <button class="button button-secondary" type="submit">Replace creator code</button>
                </form>
            @endif
        </div>

    <div class="detail-card">
        <h2>Guests</h2>
        @if ($drawExchangeCode)
            <p>Guests with short personal codes also need this draw exchange code.</p>
            <div class="code-row"><code>{{ $drawExchangeCode }}</code><button class="button button-secondary" type="button" data-copy-text="{{ $drawExchangeCode }}">Copy draw exchange code</button></div>
        @endif
        @if ($participants->isNotEmpty())<p>Send each code privately to the guest it belongs to.</p>@endif
        @if ($participants->isEmpty())
            <p>No one has joined yet. Share the invite to get things rolling.</p>
        @else
            <ul class="participant-list">
                @foreach ($participants as $participant)
                    <li id="participant-{{ $participant->id }}">
                        <span class="participant-avatar">{{ mb_strtoupper(mb_substr($participant->name, 0, 1)) }}</span>
                        <span>{{ $participant->name }}</span>
                        @if ($participant->personalCode)
                            <button class="button button-secondary participant-actions" type="button"
                                aria-label="Copy access code for {{ $participant->name }}"
                                data-copy-text="{{ $participant->personalCode }}">Copy access code</button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($exchange->status === 'open')
        <div class="draw-panel">
            <div><p class="eyebrow">Ready when you are</p><h2>Close the exchange & draw names</h2><p>Once you draw, no one else can join.</p></div>
            <form action="{{ route('exchange.draw', $token) }}" method="POST">
                @csrf
                <button class="button button-primary" type="submit" @disabled($participants->count() < 2)>Close & draw</button>
            </form>
        </div>
        @if ($participants->count() < 2)<p class="form-footnote centered">At least two people must join before you can draw.</p>@endif
    @else
        <div id="draw-result" @class(['draw-panel', 'draw-complete', 'draw-celebration' => session('giftroll_draw_completed') === $exchange->id])>
            <div>
                <h2>The draw is complete</h2>
                <p>Share the draw link so guests can enter their private code and reveal their match.</p>
                <button class="button button-primary" type="button"
                    data-copy-text="{{ route('home', ['mode' => 'join']) }}{{ $drawExchangeCode ? '#exchange='.$drawExchangeCode : '' }}">Copy draw link</button>
            </div>
            <span class="draw-sparkle" aria-hidden="true">✳</span>
        </div>
    @endif
    @error('exchange') <p class="field-error centered">{{ $message }}</p> @enderror
</section>
@endsection
