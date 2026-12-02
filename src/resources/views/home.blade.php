@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <div class="panel">
        <div class="home-heading">
            <div class="home-copy">
                <h1 class="title">Home</h1>
                <p class="intro">Book a LINAK sit-stand desk, set your height and get to work.</p>
            </div>
            <div class="card home-gif-card">
                <video class="model-gif" src="/images/model.mp4" autoplay muted loop playsinline disablepictureinpicture
                    disableremoteplayback></video>
            </div>
        </div>

        <section class="card split">
            <div class="info">
                <p class="label">Free right now</p>
                <p class="big-text">{{ $freeDeskCount }} of {{ $deskCount }} desks are free</p>
                <div class="progress">
                    <span style="width: {{ $freeDeskPercentage }}%"></span>
                </div>
                <p class="small-text">{{ $occupiedDeskCount }} desks occupied right now</p>
                <div class="chips">
                    <span class="chip">Height 62–127 cm</span>
                    <span class="chip">Sit and stand heights</span>
                </div>
            </div>
            <div class="actions">
                <a class="button only-logged-out" href="/login">Log in</a>
                <a class="button outline" href="/desks">See desks</a>
            </div>
        </section>

        <section class="grid-3">
            <div class="card">
                <p class="label">Step 1</p>
                <h2 class="step-title">Find a desk</h2>
                <p class="small-text">See which of the six desks are free right now.</p>
            </div>
            <div class="card">
                <p class="label">Step 2</p>
                <h2 class="step-title">Book it</h2>
                <p class="small-text">Pick a free desk and it is yours for your session.</p>
            </div>
            <div class="card">
                <p class="label">Step 3</p>
                <h2 class="step-title">Set your height</h2>
                <p class="small-text">Save presets and the desk remembers them.</p>
            </div>
        </section>
    </div>
@endsection