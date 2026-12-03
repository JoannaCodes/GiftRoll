@extends('giftroll.layout')

@section('title', 'Your draw codes')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column join-column">
    <h1 class="page-title">{{ count($codes) === 1 ? 'You’re in!' : 'Guests added' }}</h1>
    <p class="page-intro">Save each code and share it privately with the guest it belongs to. Use the invite link again when the draw opens.</p>
    <div class="detail-card">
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
