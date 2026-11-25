<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linak TBD - Register</title>
    <link rel="stylesheet" href="/css/style.css">
</head>

<body>
    <div class="form-page">
        <h1 class="pill">Register</h1>

        <form method="post" class="panel form" id="register-form">
            @csrf
            <div class="fields">
                @if ($errors->any())
                    <div role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <label for="name">Name</label>
                <input type="text" placeholder="Enter Name" id="name" name="name" value="{{ old('name') }}" required>

                <label for="email">Email</label>
                <input type="email" placeholder="Enter Email" id="email" name="email" value="{{ old('email') }}" required>

                <label for="password">Password</label>
                <input type="password" placeholder="Enter Password" id="password" name="password" minlength="8" required>

                <label for="password_confirmation">Repeat Password</label>
                <input type="password" placeholder="Repeat Password" id="password_confirmation" name="password_confirmation" required>

                <p class="terms">By creating an account you agree to our <a href="#">Terms & Privacy</a>.</p>

                <button type="submit" class="button white">Register</button>
            </div>

            <div class="bar">
                <a class="button red" href="/">Cancel</a>
            </div>

            <p class="bar dark">Already have an account? <a href="/login">Sign in</a></p>
        </form>

        <p class="pill small">Semester Project</p>
    </div>

    <script src="/js/app.js"></script>
</body>

</html>
