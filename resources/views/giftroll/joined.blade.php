@extends('giftroll.layout')

@section('title', 'You’re in')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column">
    <div class="success-icon" aria-hidden="true">♥</div>
    <p class="eyebrow">You’re on the list, {{ $name }}</p>
    <h1 class="page-title">You’re all<br><em>set.</em></h1>
    <p class="page-intro">When the draw is done, enter the shared exchange code and your name on GiftRoll to see your match.</p>
    <a class="button button-primary" href="{{ route('exchange.join', $token) }}">Back to the exchange</a>
</section>
@endsection
