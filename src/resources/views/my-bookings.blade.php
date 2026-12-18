@extends('layouts.app')

@section('title', 'My bookings')

@section('content')
    <div class="panel">
        <h1 class="title">My bookings</h1>

        @if (session('status'))
            <p class="form-status" role="status">{{ session('status') }}</p>
        @endif

        @error('booking')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror

        @if ($bookings->isEmpty())
            <section class="card">
                <p class="big-text">No bookings yet</p>
                <a class="button" href="{{ route('desks.index') }}">Browse desks</a>
            </section>
        @else
            <section class="user-booking-list">
                @foreach ($bookings as $booking)
                    <article class="card user-booking-row my-booking-row">
                        <div>
                            <p class="label">Desk</p>
                            <p class="big-text">{{ $booking->desk->name }}</p>
                        </div>

                        <div>
                            <p class="label">Date and time</p>
                            <p>{{ $booking->starts_at->format('D, j M Y') }}</p>
                            <p>{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</p>
                        </div>

                        <div>
                            <p class="label">Status</p>
                            @if ($booking->status === 'cancelled')
                                <span class="chip">Cancelled</span>
                            @elseif ($booking->status === 'completed' || $booking->ends_at->lte(now()))
                                <span class="chip">Completed</span>
                            @elseif ($booking->starts_at->lte(now()))
                                <span class="chip green">In progress</span>
                            @else
                                <span class="chip">Upcoming</span>
                            @endif
                        </div>

                        <div class="my-booking-actions">
                            @if ($booking->status === 'active' && $booking->starts_at->isFuture())
                                <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button outline" type="submit">Cancel booking</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection