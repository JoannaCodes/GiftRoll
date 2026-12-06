@extends('giftroll.layout')

@section('title', 'Your draw codes')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column join-column">
    <h1 class="page-title">{{ count($codes) === 1 ? 'You’re in!' : 'Guests added' }}</h1>
    <div class="detail-card draw-code-card">
        <h2>Save your {{ count($codes) === 1 ? 'draw code' : 'draw codes' }}</h2>
        <p>When the draw opens, return to the same invite link and enter your personal draw code to reveal who you’re buying a gift for.</p>
        <p>If you added anyone else, send each guest their own code privately.</p>
        <ul class="participant-list issued-codes">
            @foreach ($codes as $guest)
                <li>
                    <span>{{ $guest['name'] }}</span>
                    <div class="code-row">
                        <code>{{ $guest['code'] }}</code>
                        <button class="button button-secondary" type="button" data-copy-text="{{ $guest['code'] }}" aria-label="Copy code for {{ $guest['name'] }}">Copy code</button>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="issued-code-actions">
        <a class="button button-secondary" href="{{ route('exchange.join', $token) }}">Back to exchange</a>
    </div>
</section>
@endsection
