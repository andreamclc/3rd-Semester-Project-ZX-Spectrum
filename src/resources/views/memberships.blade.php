@extends('layouts.app')

@section('title', 'Memberships')

@section('content')
<div class="panel">
    <h1 class="title">Memberships</h1>

    <section class="grid-3">
        <article class="card plan">
            <h2>One time use</h2>
            <p class="price">15 DKK <small>per booking</small></p>
            <ul>
                <li>One desk for 4 hours</li>
                <li>Your height presets</li>
                <li>Cancel up to 1h before</li>
            </ul>
            <a class="button" href="/register">Choose</a>
        </article>

        <article class="card plan featured">
            <span class="chip green">Most popular</span>
            <h2>Weekly access</h2>
            <p class="price">59 DKK <small>per week</small></p>
            <ul>
                <li>Unlimited bookings, 7 days</li>
                <li>Book 3 days ahead</li>
                <li>Stand reminders</li>
            </ul>
            <a class="button" href="/register">Choose</a>
        </article>

        <article class="card plan">
            <h2>Monthly access</h2>
            <p class="price">179 DKK <small>per month</small></p>
            <ul>
                <li>Unlimited bookings, 30 days</li>
                <li>Book 14 days ahead</li>
                <li>First pick of window desks</li>
            </ul>
            <a class="button" href="/register">Choose</a>
        </article>
    </section>
</div>
@endsection
