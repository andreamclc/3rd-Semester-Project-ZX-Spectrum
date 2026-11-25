<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linak TBD - Login</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <div class="form-page">
        <h1 class="pill">Login</h1>

        <form method="post" class="panel form" id="login-form">
            @csrf
            <div class="fields">
                @if ($errors->any())
                    <div role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <label for="email">Email</label>
                <input type="email" placeholder="Enter Email" id="email" name="email" value="{{ old('email') }}" required>

                <label for="password">Password</label>
                <input type="password" placeholder="Enter Password" id="password" name="password" required>

                <label class="check"><input type="checkbox" name="remember" checked> Remember me</label>

                <button type="submit" class="button white">Login</button>
            </div>

            <div class="bar">
                <a class="button red" href="/">Cancel</a>
                <span>Forgot <a href="#">password?</a></span>
            </div>

            <p class="bar dark">Don't have an account? <a href="/register">Create account</a></p>
        </form>

        <p class="pill small">Semester Project</p>
    </div>

    <script src="/js/app.js"></script>
</body>

</html>
