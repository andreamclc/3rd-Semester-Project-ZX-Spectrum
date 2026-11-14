<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linak TBD - @yield('title')</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <div class="page">

        <!-- menu -->
        <nav class="sidenav">
            <button class="menu-trigger" type="button" onclick="toggleNav()" aria-label="Close the menu">
                <span></span><span></span><span></span>
            </button>
            <a href="/">Home</a>
            <a href="/desks">Desks</a>
            <a href="/memberships">Memberships</a>
            <a href="/about">About&nbsp;Us</a>
            <a href="/faqs">FAQs</a>
            <a href="/" class="only-logged-in" onclick="logOut()">Log out</a>
        </nav>

        <div class="horizontal">
            <button class="menu-trigger" type="button" onclick="toggleNav()" aria-label="Open the menu">
                <span></span><span></span><span></span>
            </button>
            <a class="button login-button only-logged-out" href="/login">Login</a>
            <a class="user-pill only-logged-in" href="/my-desk">
                <span class="avatar"></span>
                Krzysztof
            </a>
        </div>

        <main>
            @yield('content')
        </main>

    </div>

    <script src="/js/app.js"></script>
</body>

</html>
