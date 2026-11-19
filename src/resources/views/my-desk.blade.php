@extends('layouts.app')

@section('title', 'My desk')

@section('content')
<div class="panel dashboard">
    <div class="left">
        <h1 class="title">Home</h1>

        <section class="card split">
            <div class="info">
                <p class="label">Current session</p>
                <p class="big-text">Desk 3 · 1h 12m left</p>
                <div class="progress"><span style="width: 40%"></span></div>
                <p class="small-text">Started 14:00 · Ends 16:00</p>
                <div class="chips">
                    <span class="chip">Weekly access · 4 days left</span>
                    <span class="chip">Next: Thu 10:00 · Desk 5</span>
                </div>
            </div>
            <div class="actions">
                <button class="button" type="button">Extend 30 min</button>
                <button class="button outline" type="button">Check out</button>
            </div>
        </section>

        <section class="card">
            <p class="label">Free right now</p>
            <p class="big-text">3 of 6 desks</p>
            <ul class="desk-tiles">
                <li class="free">Desk 1 <small>Free</small></li>
                <li>Desk 2 <small>Until 15:30</small></li>
                <li class="you">Desk 3 <small>You</small></li>
                <li class="free">Desk 4 <small>Free</small></li>
                <li class="free">Desk 5 <small>Free</small></li>
                <li>Desk 6 <small>Until 17:00</small></li>
            </ul>
            <a class="button" href="/desks">Book a desk</a>
        </section>
    </div>

    <aside class="panel my-desk">
        <div class="top">
            <div>
                <p class="label">My desk</p>
                <h2>Desk 3</h2>
            </div>
            <span class="chip">● Connected</span>
        </div>

        <div class="height-box">
            <p class="label">Current height</p>
            <p class="height-number">74 <small>cm</small></p>
            <p class="small-text">Range 62–127 cm</p>
        </div>

        <div class="sit-stand">
            <button class="button" type="button">Sit · 74 cm</button>
            <button class="button outline" type="button">Stand · 112 cm</button>
        </div>
    </aside>
</div>
@endsection
