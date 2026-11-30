@extends('giftroll.layout')

@section('title', 'Find your gift match')
@section('theme', $exchange->theme)

@section('content')
<section class="single-column access-column">
    <div class="draw-animation" aria-hidden="true">
        <span></span><span></span><span></span>
    </div>
    <h1 class="page-title">The draw is<br><em>complete.</em></h1>
    <p class="page-intro">Enter the name you used when you joined to see your gift match.</p>
    <div class="form-card">
        <form action="{{ route('exchange.result.store', $token) }}" method="POST" class="stack-form">
            @csrf
            <label for="name">Your joined name</label>
            <input id="name" name="name" type="text" maxlength="60" required autofocus>
            @error('name') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            <button class="button button-primary" type="submit">Show my match</button>
        </form>
    </div>
</section>
@endsection
