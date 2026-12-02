@extends('layouts.app')

@section('title', 'My desk')

@section('content')
<div class="panel dashboard">
    <div class="left">
        <h1 class="title">Home</h1>

        <section class="card split">
            <div class="info">
                <p class="label">Current session</p>
                @if ($session)
                    <p class="big-text">{{ $session->desk->name }} · Active</p>
                    <p class="small-text">Started {{ $session->started_at->format('H:i') }} · Ends {{ $session->ends_at->format('H:i') }}</p>
                @else
                    <p class="big-text">No active desk session</p>
                    <p class="small-text">Save your preferred heights below, then book a desk to use them.</p>
                @endif
            </div>
            @unless ($session)
                <a class="button" href="/desks">Book a desk</a>
            @endunless
        </section>

        <section class="card user-bookings">
            <p class="label">Your bookings</p>

            @if ($bookings->isEmpty())
                <p class="small-text">You don’t have any bookings yet.</p>
            @else
                <div class="user-booking-list">
                    @foreach ($bookings as $booking)
                        @php
                            $started = $booking->starts_at->lte($now);
                            $ended = $booking->ends_at->lte($now);
                        @endphp
                        <article class="user-booking-row">
                            <div>
                                <p class="label">Table</p>
                                <p class="big-text">{{ $booking->desk->name }}</p>
                            </div>
                            <div>
                                <p class="label">Date and time</p>
                                <p>{{ $booking->starts_at->format('D, j M') }}</p>
                                <p class="small-text">{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</p>
                            </div>
                            <div>
                                <p class="label">Status</p>
                                @if ($booking->status === 'cancelled')
                                    <span class="chip">Cancelled</span>
                                @elseif ($booking->status === 'completed' || $ended)
                                    <span class="chip">Completed</span>
                                @elseif ($started)
                                    @php
                                        $remainingSeconds = max(0, $booking->ends_at->timestamp - $now->timestamp);
                                        $remainingMinutes = (int) ceil($remainingSeconds / 60);
                                        $remainingHours = intdiv($remainingMinutes, 60);
                                        $minutePart = $remainingMinutes % 60;
                                        $remainingText = $remainingHours > 0
                                            ? $remainingHours . 'h ' . str_pad((string) $minutePart, 2, '0', STR_PAD_LEFT) . 'm'
                                            : $remainingMinutes . 'm';
                                    @endphp
                                    <span class="chip green">In progress</span>
                                    <p class="small-text">
                                        Time left:
                                        <strong data-booking-countdown="{{ $booking->ends_at->timestamp }}">{{ $remainingText }}</strong>
                                    </p>
                                @else
                                    <span class="chip">Upcoming</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card">
            <p class="label">Your height presets</p>
            <p class="big-text">Saved with your account</p>
            <p class="small-text">Choose your sitting and standing heights once. They’ll be ready to use whenever you have an active desk session.</p>
        </section>
    </div>

    <aside class="panel my-desk">
        <div class="top">
            <div>
                <p class="label">My desk</p>
                <h2>{{ $session?->desk->name ?? 'No desk booked' }}</h2>
            </div>
            <span class="chip">{{ $session ? 'Session active' : 'No active session' }}</span>
        </div>

        <div class="height-box">
            <p class="label">Current height</p>
            @if ($session)
                <p class="height-number">{{ number_format($session->desk->current_height / 10, 1) }} <small>cm</small></p>
                <p class="small-text">Range {{ number_format($session->desk->min_height / 10, 1) }}–{{ number_format($session->desk->max_height / 10, 1) }} cm</p>
            @else
                <p class="height-number height-number-empty">—</p>
                <p class="small-text">Your current desk height will appear during a session.</p>
            @endif
        </div>

        <form class="height-preferences" method="POST" action="{{ route('my-desk.heights') }}">
            @csrf
            <p class="label">My preferred heights</p>
            <label for="sitting_cm">Sitting height (cm)</label>
            <input id="sitting_cm" name="sitting_cm" type="number" min="62" max="127" step="0.1" required
                value="{{ old('sitting_cm', auth()->user()->sitting_mm !== null ? number_format(auth()->user()->sitting_mm / 10, 1, '.', '') : '') }}"
                placeholder="For example, 72.0">
            @error('sitting_cm')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror

            <label for="standing_cm">Standing height (cm)</label>
            <input id="standing_cm" name="standing_cm" type="number" min="62" max="127" step="0.1" required
                value="{{ old('standing_cm', auth()->user()->standing_mm !== null ? number_format(auth()->user()->standing_mm / 10, 1, '.', '') : '') }}"
                placeholder="For example, 110.0">
            @error('standing_cm')
                <p class="field-error" role="alert">{{ $message }}</p>
            @enderror

            <p class="small-text">Choose a height from 62 to 127 cm.</p>
            <button class="button" type="submit">Save heights</button>
        </form>

        @if (session('status'))
            <p class="form-status" role="status">{{ session('status') }}</p>
        @endif
        @error('preset')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        <div class="sit-stand">
            <form method="POST" action="{{ route('my-desk.move') }}">
                @csrf
                <input type="hidden" name="preset" value="sitting">
                <button class="button" type="submit" @disabled(!$session || auth()->user()->sitting_mm === null)>
                    Sit · {{ auth()->user()->sitting_mm !== null ? number_format(auth()->user()->sitting_mm / 10, 1) . ' cm' : 'not set' }}
                </button>
            </form>
            <form method="POST" action="{{ route('my-desk.move') }}">
                @csrf
                <input type="hidden" name="preset" value="standing">
                <button class="button outline" type="submit" @disabled(!$session || auth()->user()->standing_mm === null)>
                    Stand · {{ auth()->user()->standing_mm !== null ? number_format(auth()->user()->standing_mm / 10, 1) . ' cm' : 'not set' }}
                </button>
            </form>
        </div>
    </aside>
</div>
@endsection
