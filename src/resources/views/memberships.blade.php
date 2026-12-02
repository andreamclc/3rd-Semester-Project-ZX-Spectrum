@extends('layouts.app')

@section('title', 'Memberships')

@section('content')
<div class="panel">
    <h1 class="title">Memberships</h1>

    @if (session('status'))
        <p class="form-status" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="field-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (auth()->check() && auth()->user()->role === 'admin')
        <form method="POST" action="{{ route('memberships.prices') }}">
            @csrf
    @endif

    <section class="grid-3">
        @foreach ($plans as $plan)
            <article class="card plan {{ $plan->slug === 'weekly' ? 'featured' : '' }}">
                @if ($plan->slug === 'weekly')
                    <span class="chip green">Most popular</span>
                @endif
                <h2>{{ $plan->name }}</h2>
                @if (auth()->check() && auth()->user()->role === 'admin')
                    <label class="price-editor" for="price-{{ $plan->slug }}">
                        <input id="price-{{ $plan->slug }}" name="prices[{{ $plan->slug }}]" type="number" min="0" max="100000" step="1"
                            value="{{ old('prices.' . $plan->slug, $plan->price) }}" required>
                        DKK
                    </label>
                @else
                    <p class="price">{{ $plan->price }} DKK</p>
                @endif
                <p class="small-text">{{ $plan->price_unit }}</p>
                @if ($plan->slug === 'one_time')
                    <ul>
                        <li>One desk for 4 hours</li>
                        <li>Your height presets</li>
                        <li>Cancel up to 1h before</li>
                    </ul>
                @elseif ($plan->slug === 'weekly')
                    <ul>
                        <li>Unlimited bookings, 7 days</li>
                        <li>Book 3 days ahead</li>
                        <li>Stand reminders</li>
                    </ul>
                @else
                    <ul>
                        <li>Unlimited bookings, 30 days</li>
                        <li>Book 14 days ahead</li>
                        <li>First pick of window desks</li>
                    </ul>
                @endif
                <a class="button" href="/register">Choose</a>
            </article>
        @endforeach
    </section>

    @if (auth()->check() && auth()->user()->role === 'admin')
            <button class="button save-button" type="submit">Save prices</button>
        </form>
    @endif
</div>
@endsection
