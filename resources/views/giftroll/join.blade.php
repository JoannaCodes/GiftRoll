@extends('giftroll.layout')

@section('title', 'Join '.$exchange->title)
@section('theme', $exchange->theme)

@section('content')
<section class="single-column join-column">
    <p class="eyebrow"><span class="eyebrow-dot"></span> You’re invited</p>
    <h1 class="page-title">{{ $exchange->title }}</h1>
    @if ($exchange->event_date)
        <div class="event-meta">
            <span>{{ \Illuminate\Support\Carbon::parse($exchange->event_date)->format('F j, Y') }}</span>
        </div>
    @endif
    @if ($exchange->budget)<div class="budget-note">Gift budget <strong>{{ $exchange->budget }}</strong></div>@endif
    <p class="page-intro">Add your name or enter several guests. Each person gets their own private draw code.</p>

    <div class="form-card join-card">

        <form action="{{ route('exchange.join.store', $token) }}" method="POST" class="stack-form" data-join-form>
            @csrf
            @error('exchange') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @error('return_code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            @error('guests') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            <div class="guest-entries" data-guest-entries>
                @foreach (array_slice((array) old('guests', [[]]), 0, 20) ?: [[]] as $index => $guest)
                    @include('giftroll.guest-fields', ['index' => $loop->index, 'guest' => $guest])
                @endforeach
            </div>
            <template data-guest-template>
                @include('giftroll.guest-fields', ['index' => '__INDEX__', 'guest' => []])
            </template>
            <button class="button button-secondary" type="button" data-add-guest hidden>Add another person</button>
            <button class="button button-primary" type="submit">Join exchange</button>
        </form>
        <div class="join-list" aria-labelledby="participant-heading">
            <h2 id="participant-heading">Already joining</h2>
            <ul>
                @forelse ($participants as $participant)
                    <li>{{ $participant }}</li>
                @empty
                    <li class="join-list-empty">Be the first to join.</li>
                @endforelse
            </ul>
        </div>
    </div>
</section>

@endsection
