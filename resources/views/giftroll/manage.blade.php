@extends('giftroll.layout')

@section('title', 'Manage '.$exchange->title)
@section('theme', $exchange->theme)

@section('content')
<section class="single-column manager-column">
    <p class="eyebrow">Your exchange · Creator page</p>
    <h1 class="page-title">{{ $exchange->title }}</h1>
    <div class="manager-status"><span class="status-dot status-{{ $exchange->status }}"></span>{{ $exchange->status === 'open' ? 'Taking names' : 'Names have been drawn' }}<span class="status-count">{{ $participants->count() }} joined</span></div>
    <p class="form-footnote">Reveal style · {{ \App\RevealStyle::tryFrom($exchange->reveal_style ?? '')?->label() ?? 'Classic' }}</p>

    <div class="detail-card">
        <div class="detail-topline">
            <span aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 13a4 4 0 0 0 6 .3l3-3a4 4 0 0 0-5.7-5.7l-1.7 1.7m2.4 4.7a4 4 0 0 0-6-.3l-3 3a4 4 0 0 0 5.7 5.7l1.7-1.7"/>
                </svg>
            </span>
            <h2>Invite and draw link</h2>
        </div>
        <p>Share the same link for sign-ups and the draw.</p>
        <div class="copy-row">
            <input id="signup-link" aria-label="Invite and draw link" readonly value="{{ route('exchange.join', $token) }}">
            <button class="button button-secondary" type="button" data-copy="signup-link">Copy link</button>
        </div>
    </div>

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
        <div class="detail-topline">
            <span aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="8" r="3"/>
                    <path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2m1-15a3 3 0 0 1 0 6m5 9v-2a4 4 0 0 0-3-3.9"/>
                </svg>
            </span>
            <h2>Guests</h2>
        </div>
        @if ($participants->isNotEmpty())<p>Send each code privately to the guest it belongs to.</p>@endif
        @if ($participants->isEmpty())
            <p>No one has joined yet. Share the invite to get things rolling.</p>
        @else
            <ul class="participant-list">
                @foreach ($participants as $participant)
                    <li id="participant-{{ $participant->id }}">
                        <span class="participant-avatar">{{ mb_strtoupper(mb_substr($participant->name, 0, 1)) }}</span>
                        <div>
                            <span>{{ $participant->name }}</span>
                            @if ($exchange->status === 'drawn')
                                <span class="participant-reveal-status">{{ $participant->match_revealed_at ? 'Match revealed' : 'Not yet revealed' }}</span>
                            @endif
                        </div>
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
                    data-copy-text="{{ route('exchange.join', $token) }}">Copy draw link</button>
            </div>
            <span class="draw-sparkle" aria-hidden="true">✳</span>
        </div>
    @endif
    @error('exchange') <p class="field-error centered">{{ $message }}</p> @enderror
</section>
@endsection
