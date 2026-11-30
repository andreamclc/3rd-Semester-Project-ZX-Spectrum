@extends('layouts.app')

@section('title', 'About Us')

@section('content')
<div class="panel">
    <h1 class="title">About us</h1>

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
        <form method="POST" action="{{ route('about.team-members.update') }}">
            @csrf
            @method('PUT')
    @endif

    <section class="grid-3">
        @foreach ($members as $member)
            <article class="card member">
                <span class="avatar {{ $member->avatar_class }}"></span>
                <h2>{{ $member->name }}</h2>

                @if (auth()->check() && auth()->user()->role === 'admin')
                    <input type="hidden"
                        name="members[{{ $member->id }}][id]"
                        value="{{ $member->id }}">

                    <label>
                        Description
                        <input type="text"
                            name="members[{{ $member->id }}][description]"
                            value="{{ old("members.{$member->id}.description", $member->description) }}"
                            required>
                    </label>
                @else
                    <p>{{ $member->description }}</p>
                @endif
            </article>
        @endforeach
    </section>

    @if (auth()->check() && auth()->user()->role === 'admin')
            <button class="button save-button" type="submit">Save team</button>
        </form>
    @endif
</div>
@endsection