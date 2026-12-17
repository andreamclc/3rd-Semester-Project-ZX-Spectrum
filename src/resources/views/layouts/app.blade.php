<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linak TBD - @yield('title')</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body class="@auth logged-in @else logged-out @endauth">
    <div class="page">

        <!-- menu -->
        <nav id="site-navigation" class="sidenav">
            <a href="/">Home</a>
            <a href="/desks">Desks</a>
            @if (!auth()->check() || !in_array(auth()->user()->role, ['manager', 'cleaning'], true))
                <a href="{{ route('memberships.index') }}">Memberships</a>
            @endif
            @if (!auth()->check() || !in_array(auth()->user()->role, ['manager', 'cleaning'], true))
                @if (auth()->check() && !in_array(auth()->user()->role, ['admin', 'manager', 'cleaning'], true))
                    <a href="{{ route('bookings.mine') }}">Bookings</a>
                @else
                    <a href="{{ route('about') }}">About&nbsp;Us</a>
                @endif

                <a href="{{ route('faqs') }}">FAQs</a>
            @endif
            <a href="/" class="only-logged-in" onclick="logOut(event)">Log out</a>
            <div class="card sidenav-photo-card">
                <img class="sidenav-photo" src="/images/zxspectrum.png" alt="ZX Spectrum">
            </div>
        </nav>

        <form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>
            @csrf
        </form>

        <div class="horizontal">
            <button class="menu-trigger" type="button" onclick="toggleNav()" aria-label="Open the menu"
                aria-controls="site-navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <a class="button login-button only-logged-out" href="/login">Login</a>
            @auth
                <a class="user-pill only-logged-in" href="/my-desk">
                    <span class="avatar"></span>
                    {{ auth()->user()->name }}
                </a>
            @endauth
        </div>

        <main>
            @yield('content')
        </main>

    </div>

    <script src="/js/app.js"></script>
</body>

</html>