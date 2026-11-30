@extends('giftroll.layout')

@section('title', 'Sign-ups are closed')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column">
    <p class="eyebrow">{{ $exchange->title }}</p>
    <h1 class="page-title">This exchange<br><em>is closed.</em></h1>
    <p class="page-intro">The draw is complete. Use your private guest code to see your match. Your host can resend it.</p>
    <a class="button button-primary" href="{{ route('home', ['mode' => 'join']) }}">Open my draw</a>
</section>
@endsection
