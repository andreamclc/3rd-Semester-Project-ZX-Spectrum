@extends('layouts.app')

@section('title', 'About Us')

@section('content')
<div class="panel">
    <h1 class="title">About us</h1>

    <section class="grid-3">
        <article class="card member">
            <span class="avatar red"></span>
            <h2>Andreea</h2>
            <p>Frontend, Backend, Report</p>
        </article>
        <article class="card member">
            <span class="avatar purple"></span>
            <h2>Bianka</h2>
            <p>Frontend, Backend, Report</p>
        </article>
        <article class="card member">
            <span class="avatar pink"></span>
            <h2>Gosia</h2>
            <p>Frontend, Backend, Report</p>
        </article>
        <article class="card member">
            <span class="avatar green"></span>
            <h2>Claudiu</h2>
            <p>Docker, Database, Backend, Report</p>
        </article>
        <article class="card member">
            <span class="avatar"></span>
            <h2>Vlad</h2>
            <p>Diagrams, Frontend, Backend, Report</p>
        </article>
        <article class="card member">
            <span class="avatar orange"></span>
            <h2>Martina</h2>
            <p>Pico, Backend, Report</p>
        </article>
    </section>
</div>
@endsection
