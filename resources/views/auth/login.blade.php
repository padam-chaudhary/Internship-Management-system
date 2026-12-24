<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In - IMS Dashboard</title>
    <link rel="icon" href="{{ asset('images/AIC-logo.jpeg') }}" type="image/jpeg">
    <link rel="apple-touch-icon" href="{{ asset('images/AIC-logo.jpeg') }}">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/login.css'])
</head>
<body>

<div class="auth-shell">
    <div class="auth-card">
        <div class="row g-0">
            <!-- Left brand panel -->
            <div class="col-lg-6">
                <div class="brand-panel h-100">
                    <div class="brand-icon">
                        <i class="bi bi-mortarboard-fill"></i>
                    </div>
                    <h1>IMS Dashboard</h1>
                    <p>Empowering the next generation of professionals through seamless internship management and career tracking.</p>
                    <div class="brand-stats">
                        <div>
                            <div class="stat-num">1k+</div>
                            <div class="stat-label">Students</div>
                        </div>
                        <div class="divider"></div>
                        <div>
                            <div class="stat-num">10+</div>
                            <div class="stat-label">Partners</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right form panel -->
            <div class="col-lg-6">
                <div class="form-panel h-100">
                    <h2>Welcome Back</h2>
                    <p class="subtitle">Access your portal to manage internships and applications.</p>

                    @if ($errors->any())
                        <div class="alert alert-danger py-2 small">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    @if (session('status'))
       <div class="alert alert-success py-2 small">
           {{ session('status') }}
       </div>
   @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email"
                                       placeholder="ram079@college.edu.np"
                                       value="{{ old('email') }}" required autofocus>
                            </div>
                        </div>

                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <label for="password" class="form-label mb-1">Password</label>
                                <a href="{{ route('password.request') }}" class="forgot-link mb-1">Forgot Password?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="••••••••" required>
                                <span class="input-group-text toggle-password" id="togglePassword">
                                    <i class="bi bi-eye" id="toggleIcon"></i>
                                </span>
                            </div>
                        </div>

                        <div class="form-check mb-4 mt-3">
                            <input class="form-check-input" type="checkbox" id="remember" name="remember">
                            <label class="form-check-label" for="remember">
                                Remember me for 30 days
                            </label>
                        </div>

                        <button type="submit" class="btn btn-signin w-100 mb-3">
                            Sign In <i class="bi bi-arrow-right ms-1"></i>
                        </button>

                        <p class="text-center small mt-3">
                            Don't have an account?
                            <a href="{{ route('register') }}" class="text-primary fw-medium">Register</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const toggle = document.getElementById('togglePassword');
    const pwd = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    toggle.addEventListener('click', function () {
        const isPassword = pwd.getAttribute('type') === 'password';
        pwd.setAttribute('type', isPassword ? 'text' : 'password');
        icon.classList.toggle('bi-eye');
        icon.classList.toggle('bi-eye-slash');
    });
</script>
</body>
</html>