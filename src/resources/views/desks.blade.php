
@extends('layouts.app')

@section('title', 'Desks')

@section('content')
<div class="panel">

    <h1 class="title">Desks</h1>

    {{-- success message --}}
    @if (session('status'))
        <p class="form-status" role="status">
            {{ session('status') }}
        </p>
    @endif

    {{-- booking conflict message --}}
    @error('booking')
        <p class="field-error" role="alert">
            {{ $message }}
        </p>
    @enderror

    {{-- select booking period --}}
    <section class="card">
        <h2>Check desk availability</h2>

        <form method="GET" action="{{ route('desks.index') }}"
                           class="booking-period-form">
        
            <label for="starts_at">Start time</label>
            <input
                type="datetime-local"
                id="starts_at"
                name="starts_at"
                value="{{ old('starts_at', $startsAtInput ?? '') }}"
                required
            >
        

            @error('starts_at')
                <p class="field-error">{{ $message }}</p>
            @enderror

        
            <label for="ends_at">End time</label>
            <input
                type="datetime-local"
                id="ends_at"
                name="ends_at"
                value="{{ old('ends_at', $endsAtInput ?? '') }}"
                required
            >
        

            @error('ends_at')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <button class="button" type="submit">
                Check availability
            </button>

        </form>
    </section>


    @if (!$availabilityChecked)

        <p class="small-text">
            Select a start and end time to see which desks are available.
        </p>

    @elseif (!$bookingPeriodInFuture)

        <p class="field-error">
            The selected start time is in the past.
        </p>

    @endif


    {{-- Display desks from the database --}}
    <section class="grid-3">

        @forelse ($desks as $desk)

            <article class="card desk">

                <img src="/images/desk.png" alt="Adjustable desk">

                <div class="info">

                    <h2>{{ $desk->name }}</h2>

                    <p>
                        Height
                        {{ number_format($desk->min_height / 10, 1) }}
                        –
                        {{ number_format($desk->max_height / 10, 1) }}
                        cm
                    </p>

                    @if (!$availabilityChecked)

                        <span class="chip">
                            Select a time
                        </span>

                    @elseif ($bookingTimeError !== null)

                        <span class="chip">
                            Invalid time period
                        </span>

                    @elseif (!$bookingPeriodInFuture)

                        <span class="chip">
                            Past time period
                        </span>

                    @elseif (!$desk->is_available)

                        <span class="chip">
                            Unavailable
                        </span>

                        <p class="small-text">
                            Booked times:
                        </p>

                        @foreach ($desk->conflicting_bookings as $booking)

                            <p class="small-text">
                                {{ $booking->starts_at->format('H:i') }}
                                –
                                {{ $booking->ends_at->format('H:i') }}
                            </p>

                        @endforeach

                    @else

                        @if (auth()->check())

                            <form method="POST" action="{{ route('bookings.store') }}">

                                @csrf

                                <input
                                    type="hidden"
                                    name="desk_id"
                                    value="{{ $desk->id }}"
                                >

                                <input
                                    type="hidden"
                                    name="starts_at"
                                    value="{{ $startsAtInput }}"
                                >

                                <input
                                    type="hidden"
                                    name="ends_at"
                                    value="{{ $endsAtInput }}"
                                >

                                <button class="button" type="submit">
                                    Book this desk
                                </button>

                            </form>

                        @else

                            <a href="{{ route('login') }}" class="button">
                                Log in to book
                            </a>

                        @endif

                    @endif

                </div>

            </article>

        @empty

            <p>No desks found in the database.</p>

        @endforelse

    </section>

</div>
@endsection
