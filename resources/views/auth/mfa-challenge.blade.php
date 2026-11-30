<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Authentication - DALC</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('image/logo.png') }}">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="{{ asset('css/portal.css') }}" rel="stylesheet">
</head>
<body class="portal-auth">

    <main class="portal-auth-card">
        <div>
            <div class="portal-auth-brand">
                <span class="portal-school-mark"><img src="{{ asset('image/logo.png') }}" alt=""></span>
                <span>Dream Achievers Learning Center</span>
            </div>
            
            <div class="d-inline-flex align-items-center justify-content-center border rounded mb-3" style="width: 2.25rem; height: 2.25rem; color: var(--portal-accent); background: var(--portal-tint);">
                <i class="fa fa-mobile-alt"></i>
            </div>
            
            <h1 class="portal-auth-title">Verify your sign-in</h1>
            <p class="text-muted mb-4">Enter the six-digit code from your authenticator app.</p>

            @if($errors->any())
                <div id="mfa-error-alert" class="alert alert-danger" style="border-radius: 8px; font-size: 14px; transition: all 0.4s ease;">
                    {{ $errors->first() }}
                </div>
                <script>
                    setTimeout(() => {
                        const el = document.getElementById('mfa-error-alert');
                        if (el) {
                            el.style.opacity = '0';
                            el.style.transform = 'translateY(-6px)';
                            setTimeout(() => el.style.display = 'none', 400);
                        }
                    }, 5000);
                </script>
            @endif

            <form action="{{ route('security.mfa.verify-login') }}" method="POST">
                @csrf
                <div class="mb-3 text-start">
                    <label for="oneTimePassword" class="portal-auth-field-label">Authentication Code</label>
                    <input type="text" name="one_time_password" id="oneTimePassword" class="form-control py-2 text-center" required placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="one-time-code" autofocus>
                </div>
                
                <div class="form-check text-start mb-4">
                    <input class="form-check-input" type="checkbox" name="remember_device" id="remember_device">
                    <label class="form-check-label text-muted small" for="remember_device">
                        Remember this device for 30 days
                    </label>
                </div>
                
                <button type="submit" class="btn portal-primary w-100 py-2 mb-3">
                    <i class="fa fa-unlock-alt me-2"></i> Verify Code
                </button>
            </form>
            
            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <button type="submit" class="btn portal-secondary">Cancel and Log Out</button>
            </form>
        </div>
    </main>

</body>
</html>