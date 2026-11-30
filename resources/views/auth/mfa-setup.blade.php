<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MFA Setup - DALC</title>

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
                <i class="fa fa-qrcode"></i>
            </div>
            
            <h1 class="portal-auth-title">Set up two-factor authentication</h1>
            <p class="text-muted mb-4">Open <strong>Google Authenticator</strong> on your phone and scan the QR code below.</p>

            <div class="mb-4 p-3 bg-white d-inline-block border rounded">
                {!! $qrCodeImage !!}
            </div>

            <p class="text-muted small mb-4">Can't scan the code? Enter this setup key manually:<br> <code class="fs-6">{{ $secretKey }}</code></p>

            @if($errors->any())
                <div id="mfa-setup-error-alert" class="alert alert-danger" style="border-radius: 8px; font-size: 14px; transition: all 0.4s ease;">
                    {{ $errors->first() }}
                </div>
                <script>
                    setTimeout(() => {
                        const el = document.getElementById('mfa-setup-error-alert');
                        if (el) {
                            el.style.opacity = '0';
                            el.style.transform = 'translateY(-6px)';
                            setTimeout(() => el.style.display = 'none', 400);
                        }
                    }, 5000);
                </script>
            @endif

            <form action="{{ route('security.mfa.verify') }}" method="POST">
                @csrf
                <div class="mb-4 text-start">
                    <label for="oneTimePassword" class="portal-auth-field-label">Enter the 6-digit code</label>
                    <input type="text" name="one_time_password" id="oneTimePassword" class="form-control py-2 text-center" required placeholder="000000" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                </div>
                
                <button type="submit" class="btn portal-primary w-100 py-2">
                    <i class="fa fa-check-circle me-2"></i> Verify & Complete Setup
                </button>
            </form>
            
        </div>
    </main>

</body>
</html>