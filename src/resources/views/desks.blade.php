@extends('layouts.app')

@section('title', 'Desks')

@section('content')
<div class="panel">
    <h1 class="title">Desks</h1>

    <section class="grid-3">
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 1</h2>
                <span class="chip green">Free now</span>
                <p>Window<br>Height 62–127 cm</p>
                <a class="button" href="/my-desk">Book</a>
            </div>
        </article>
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 2</h2>
                <span class="chip">Busy</span>
                <p>Window<br>Height 62–127 cm</p>
                <button class="button outline" type="button" disabled>Free at 15:30</button>
            </div>
        </article>
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 3</h2>
                <span class="chip">Busy</span>
                <p>Middle<br>Height 62–127 cm</p>
                <button class="button outline" type="button" disabled>Free at 16:00</button>
            </div>
        </article>
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 4</h2>
                <span class="chip green">Free now</span>
                <p>Middle<br>Height 62–127 cm</p>
                <a class="button" href="/my-desk">Book</a>
            </div>
        </article>
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 5</h2>
                <span class="chip green">Free now</span>
                <p>Quiet corner<br>Height 62–127 cm</p>
                <a class="button" href="/my-desk">Book</a>
            </div>
        </article>
        <article class="card desk">
            <img src="/images/desk.png" alt="">
            <div class="info">
                <h2>Desk 6</h2>
                <span class="chip">Busy</span>
                <p>Quiet corner<br>Height 62–127 cm</p>
                <button class="button outline" type="button" disabled>Free at 17:00</button>
            </div>
        </article>
    </section>
</div>
@endsection
