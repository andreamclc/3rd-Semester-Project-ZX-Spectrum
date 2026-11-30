@extends('layouts.app')

@section('title', 'Cleaning heights')

@section('content')
<div class="panel">
    <div>
        <h1 class="title">Cleaning heights</h1>
        <p class="intro">Choose your preferred height for each table. The maximum is set by the system and cannot be changed here.</p>
    </div>

    @if (session('status'))
        <p class="form-status" role="status">{{ session('status') }}</p>
    @endif
    @error('heights')
        <p class="field-error" role="alert">{{ $message }}</p>
    @enderror

    @if ($desks->isEmpty())
        <section class="card">
            <p class="big-text">No tables are available yet.</p>
        </section>
    @else
        <form method="POST" action="{{ route('my-desk.cleaning-heights') }}" class="cleaning-height-form">
            @csrf
            <section class="grid-3">
                @foreach ($desks as $desk)
                    @php
                        $savedHeight = $preferences->get($desk->id)?->height_mm;
                        $defaultHeight = $savedHeight === null
                            ? $desk->max_height
                            : max($desk->min_height, min($savedHeight, $desk->max_height));
                    @endphp
                    <article class="card cleaning-desk-card">
                        <div>
                            <p class="label">Table</p>
                            <h2>{{ $desk->name }}</h2>
                        </div>

                        <p class="cleaning-max-height">
                            Maximum height
                            <strong>{{ number_format($desk->max_height / 10, 1) }} cm</strong>
                        </p>
                        <p class="small-text">
                            Adjustable range: {{ number_format($desk->min_height / 10, 1) }}–{{ number_format($desk->max_height / 10, 1) }} cm
                        </p>

                        <label for="cleaning-height-{{ $desk->id }}">Your preferred cleaning height</label>
                        <div class="cleaning-height-input">
                            <input
                                id="cleaning-height-{{ $desk->id }}"
                                name="heights[{{ $desk->id }}]"
                                type="number"
                                min="{{ number_format($desk->min_height / 10, 1, '.', '') }}"
                                max="{{ number_format($desk->max_height / 10, 1, '.', '') }}"
                                step="0.1"
                                value="{{ old('heights.' . $desk->id, number_format($defaultHeight / 10, 1, '.', '')) }}"
                                required
                            >
                            <span>cm</span>
                        </div>
                        @error('heights.' . $desk->id)
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </article>
                @endforeach
            </section>

            <button class="button" type="submit">Save all cleaning heights</button>
        </form>
    @endif
</div>
@endsection
