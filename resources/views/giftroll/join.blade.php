@extends('giftroll.layout')

@section('title', 'Join '.$exchange->title)
@section('theme', $exchange->theme)

@section('content')
<section class="single-column join-column">
    <p class="eyebrow"><span class="eyebrow-dot"></span> You’re invited</p>
    <h1 class="page-title">{{ $exchange->title }}</h1>
    <div class="event-meta">
        @if ($exchange->event_date)<span>{{ \Illuminate\Support\Carbon::parse($exchange->event_date)->format('F j, Y') }}</span>@endif
        @if ($exchange->budget)<span>Gift budget: {{ $exchange->budget }}</span>@endif
    </div>
    <p class="page-intro">Add your name to join. You’ll get a private code to come back and see your match.</p>

    <div class="form-card join-card">
        <form id="join-form" action="{{ route('exchange.join.store', $token) }}" method="POST" class="stack-form" data-join-form data-participant-names="{{ $participantNames }}">
            @csrf
            <label for="name">Your name</label>
            <input id="name" name="name" type="text" maxlength="60" placeholder="How your family knows you" value="{{ old('name') }}" aria-describedby="name-help name-client-error" required autofocus>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
            <p class="field-error" id="name-client-error" hidden></p>
            @error('exchange') <p class="field-error">{{ $message }}</p> @enderror
            <fieldset class="wish-fields">
                <legend>Wish list <span>(optional)</span></legend>
                <p class="form-footnote" id="wish-help">Add up to three ideas for the person who draws your name.</p>
                @error('wishes') <p class="field-error">{{ $message }}</p> @enderror
                @for ($index = 0; $index < 3; $index++)
                    <label for="wish-{{ $index }}">Wish {{ $index + 1 }}</label>
                    <input id="wish-{{ $index }}" name="wishes[]" type="text" maxlength="120" value="{{ is_string(old('wishes.'.$index)) ? old('wishes.'.$index) : '' }}" aria-describedby="wish-help">
                    @error('wishes.'.$index) <p class="field-error">{{ $message }}</p> @enderror
                @endfor
            </fieldset>
            <button class="button button-primary" type="submit">Count me in <span aria-hidden="true">↗</span></button>
            <p class="form-footnote" id="name-help">Choose the name your group knows you by. Each name can join once.</p>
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
