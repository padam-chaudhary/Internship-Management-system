<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create an Account - IMS</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/register.css'])
</head>
<body>

<div class="auth-shell">
    <div class="col-lg-6 d-none d-lg-flex info-panel">
        <div class="brand-mark">
            <span class="logo-box"><i class="bi bi-chat-dots-fill"></i></span>
            <span class="brand-name">IMS</span>
        </div>

        <h1>Launch your career journey today.</h1>
        <p class="lead-text">Connect with leading organizations, manage your applications, and track your professional growth through our unified internship platform.</p>

        <div class="info-image"></div>

        <p class="info-footer">© {{ date('Y') }} Internship Management System. All rights reserved.</p>
    </div>

    <div class="col-lg-6 col-12 form-panel mx-auto" style="max-width: 480px;">
        <h2>Create an Account</h2>
        <p class="subtitle">Please enter your details to register as a student(For external sources only).</p>

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div class="mb-3">
                <label for="role" class="form-label">Register As</label>
                <select class="form-select" id="role" name="role">
                    <option value="student" selected>Student</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" class="form-control" id="name" name="name"
                       placeholder="Ram Thapa" value="{{ old('name') }}" required autofocus>
            </div>

            <div class="mb-3">
    <label for="student_id" class="form-label">Student ID</label>
    <input type="text" class="form-control" id="student_id" name="student_id"
           placeholder="2024001" value="{{ old('student_id') }}" required>
</div>

            <div class="mb-3">
    <label for="program" class="form-label">Program</label>
    <input type="text" class="form-control" id="program" name="program"
           placeholder="e.g. BCA" value="{{ old('program') }}" required>
</div>

            <div class="mb-3">
                <label for="email" class="form-label">University Email</label>
                <input type="email" class="form-control" id="email" name="email"
                       placeholder="ram@college.edu.np" value="{{ old('email') }}" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Create a password" required autocomplete="new-password"
                           minlength="6" maxlength="16">
                    <span class="input-group-text toggle-password" id="togglePassword">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </span>
                </div>
                <div class="form-text password-criteria mt-2">
                    <span class="criteria-title">Password must contain:</span>
                    <ul class="mb-0 ps-3">
                        <li>6–16 characters</li>
                        <li>At least one uppercase letter (A–Z)</li>
                        <li>At least one lowercase letter (a–z)</li>
                        <li>At least one number (0–9)</li>
                        <li>At least one special character (e.g. ! @ # $ %)</li>
                    </ul>
                </div>
            </div>

            <div class="mb-3">
    <label for="password_confirmation" class="form-label">Confirm Password</label>
    <div class="input-group">
        <input type="password" class="form-control" id="password_confirmation"
               name="password_confirmation" placeholder="Re-enter your password"
               required autocomplete="new-password">
        <span class="input-group-text toggle-password" id="togglePasswordConfirm">
            <i class="bi bi-eye" id="toggleIconConfirm"></i>
        </span>
    </div>
</div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                <label class="form-check-label" for="terms">
                    I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
                </label>
            </div>

            <button type="submit" class="btn btn-create w-100 mb-3">
                Create Account <i class="bi bi-arrow-right ms-1"></i>
            </button>

            <p class="login-text mb-0">
                Already have an account?
                <a href="{{ route('login') }}">Login</a>
            </p>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function setupPasswordToggle(toggleId, inputId, iconId) {
        const toggle = document.getElementById(toggleId);
        const pwd = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        toggle.addEventListener('click', function () {
            const isPassword = pwd.getAttribute('type') === 'password';
            pwd.setAttribute('type', isPassword ? 'text' : 'password');
            icon.classList.toggle('bi-eye');
            icon.classList.toggle('bi-eye-slash');
        });
    }

    setupPasswordToggle('togglePassword', 'password', 'toggleIcon');
    setupPasswordToggle('togglePasswordConfirm', 'password_confirmation', 'toggleIconConfirm');
</script>
</body>
</html>