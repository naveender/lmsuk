<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two-Factor Authentication</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h4 class="mb-2">Two-Factor Authentication</h4>
                    <p class="text-muted small mb-4">Enter the authentication code from your authenticator app or one of your emergency recovery codes.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('two-factor.login') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="code" class="form-label">Authentication Code</label>
                            <input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" name="code" class="form-control" autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="recovery_code" class="form-label">Or Recovery Code</label>
                            <input id="recovery_code" type="text" autocomplete="one-time-code" name="recovery_code" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Verify &amp; Sign In</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
