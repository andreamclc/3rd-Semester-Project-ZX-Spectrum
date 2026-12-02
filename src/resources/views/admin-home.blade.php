@extends('layouts.app')

@section('title', 'Bookings')

@section('content')
<div class="panel">
    <div>
        <h1 class="title">Bookings</h1>
        <p class="intro">All bookings, with their assigned desks.</p>
    </div>

    @if ($bookings->isEmpty())
        <section class="card">
            <p class="big-text">No bookings yet</p>
        </section>
    @else
        <section class="admin-booking-list">
            @foreach ($bookings as $booking)
                <article class="card admin-booking">
                    <div>
                        <p class="label">{{ $booking->starts_at->format('D, j M Y') }}</p>
                        <h2>{{ $booking->desk->name }}</h2>
                    </div>
                    <div>
                        <p class="label">Booked by</p>
                        <p>{{ $booking->user->name }}</p>
                    </div>
                    <div>
                        <p class="label">Time</p>
                        <p>{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</p>
                    </div>
                    <span class="chip">{{ ucfirst($booking->status) }}</span>
                </article>
            @endforeach
        </section>
    @endif
</div>
@endsection
