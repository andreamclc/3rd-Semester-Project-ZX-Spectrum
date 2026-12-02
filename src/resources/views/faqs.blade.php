@extends('layouts.app')

@section('title', 'FAQs')

@section('content')
<div class="panel">
    <h1 class="title">FAQs</h1>

    <section class="grid-2">
        <article class="card faq">
            <div class="question">
                <span class="avatar small"></span>
                <div>
                    <p class="label">Ana asked</p>
                    <h2>How do I save my sitting and standing heights?</h2>
                </div>
            </div>
            <div class="answer">
                <p class="label">Our team answered</p>
                <p>Your sitting and standing heights are saved with your account. On your desk page, tap Sit or Stand and the desk moves there.</p>
            </div>
        </article>

        <article class="card faq">
            <div class="question">
                <span class="avatar small green"></span>
                <div>
                    <p class="label">Mihai asked</p>
                    <h2>How low and how high can the desk go?</h2>
                </div>
            </div>
            <div class="answer">
                <p class="label">Our team answered</p>
                <p>From 62 cm up to 127 cm. That covers sitting comfortably and standing for most people.</p>
            </div>
        </article>
    </section>
</div>
@endsection
