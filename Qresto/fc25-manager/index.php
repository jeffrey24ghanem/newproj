<?php
require_once 'config/bootstrap.php';

use FC25Manager\Auth\UserService;
use FC25Manager\Security\CsrfProtection;

$userService = new UserService();

// Check remember me cookie
$userService->checkRememberMe();

// If already logged in, redirect to dashboard
if ($userService->getCurrentUser()) {
    header('Location: pages/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FC25 Manager | Elite Career Companion</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        .landing-hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow: hidden;
        }

        .hero-inner {
            max-width: 900px;
            text-align: center;
            z-index: 2;
        }

        .hero-badge {
            display: inline-block;
            padding: 8px 20px;
            background: rgba(124, 58, 237, 0.1);
            border: 1px solid rgba(124, 58, 237, 0.2);
            border-radius: 100px;
            color: var(--primary-light);
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.2em;
            margin-bottom: 32px;
            animation: fadeIn 0.8s ease-out forwards;
        }

        .hero-title {
            font-size: clamp(3rem, 10vw, 6rem);
            font-weight: 950;
            letter-spacing: -0.05em;
            line-height: 0.9;
            margin-bottom: 24px;
            background: linear-gradient(to bottom, #fff 30%, rgba(255,255,255,0.5) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: fadeIn 1s ease-out 0.2s forwards;
            opacity: 0;
        }

        .hero-subtitle {
            font-size: clamp(1.1rem, 3vw, 1.5rem);
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto 48px;
            line-height: 1.6;
            animation: fadeIn 1s ease-out 0.4s forwards;
            opacity: 0;
        }

        .hero-actions {
            display: flex;
            gap: 20px;
            justify-content: center;
            animation: fadeIn 1s ease-out 0.6s forwards;
            opacity: 0;
        }

        .hero-actions .btn {
            padding: 18px 48px;
            font-size: 0.9rem;
            font-weight: 800;
            border-radius: 16px;
        }

        .stats-strip {
            margin-top: 80px;
            display: flex;
            gap: 48px;
            justify-content: center;
            animation: fadeIn 1s ease-out 0.8s forwards;
            opacity: 0;
        }

        .stat-item {
            text-align: center;
        }

        .stat-num {
            font-size: 1.5rem;
            font-weight: 900;
            color: #fff;
            display: block;
        }

        .stat-label {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-top: 4px;
        }

        /* Simplified Form Styling */
        .modal-header {
            margin-bottom: 40px;
        }

        .modal-title {
            font-size: 2rem;
            font-weight: 900;
            letter-spacing: -0.03em;
        }

        .modal-subtitle {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="landing-hero">
        <div class="hero-inner">
            <span class="hero-badge">Next-Gen Manager Protocol</span>
            <h1 class="hero-title">FC25<br>MANAGER</h1>
            <p class="hero-subtitle">The cinematic companion for the world's most detailed Career Mode journeys. Track, analyze, and dominate.</p>
            
            <div class="hero-actions">
                <button onclick="showLoginModal()" class="btn btn-primary animate-pulse-glow">RESUME COMMAND</button>
                <button onclick="showRegisterModal()" class="btn btn-secondary">INITIALIZE IDENTITY</button>
            </div>

            <div class="stats-strip">
                <div class="stat-item">
                    <span class="stat-num">1.2K+</span>
                    <span class="stat-label">MANAGERS</span>
                </div>
                <div class="stat-item">
                    <span class="stat-num">50K+</span>
                    <span class="stat-label">MATCHES</span>
                </div>
                <div class="stat-item">
                    <span class="stat-num">99.9%</span>
                    <span class="stat-label">PRECISION</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" style="position: absolute; top: 32px; right: 32px; font-size: 2rem; opacity: 0.5;" onclick="closeModals()">&times;</button>
            <div class="modal-header">
                <h2 class="modal-title">Welcome Back</h2>
                <p class="modal-subtitle">Authorize your credentials to resume command.</p>
            </div>
            <form id="loginForm" onsubmit="handleLogin(event)">
                <?= CsrfProtection::tokenField() ?>
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Username</label>
                    <input type="text" name="username" class="form-input" placeholder="e.g. gaffer_01" required>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Security Key</label>
                    <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                </div>
                <div class="form-group mb-4">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="remember_me" value="1">
                        <span style="font-size: 0.85rem; color: var(--text-secondary);">Remember me for <?= REMEMBER_ME_DAYS ?> days</span>
                    </label>
                </div>
                <div id="loginMessage"></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 18px; margin-top: 12px;">AUTHORIZE ACCESS</button>
            </form>
        </div>
    </div>

    <!-- Register Modal -->
    <div id="registerModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" style="position: absolute; top: 32px; right: 32px; font-size: 2rem; opacity: 0.5;" onclick="closeModals()">&times;</button>
            <div class="modal-header">
                <h2 class="modal-title">New Commission</h2>
                <p class="modal-subtitle">Initialize your managerial identity today.</p>
            </div>
            <form id="registerForm" onsubmit="handleRegister(event)">
                <?= CsrfProtection::tokenField() ?>
                <div class="grid-2 mb-4">
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Codename</label>
                        <input type="text" name="username" class="form-input" placeholder="Username" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Comms Link</label>
                        <input type="email" name="email" class="form-input" placeholder="Email" required>
                    </div>
                </div>
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Master Key</label>
                    <input type="password" name="password" class="form-input" placeholder="Min. 6 characters" required minlength="6">
                </div>
                <div class="form-group mb-4">
                    <label class="form-label" style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.1em; font-weight: 800;">Verify Key</label>
                    <input type="password" name="confirm_password" class="form-input" placeholder="Repeat password" required>
                </div>
                <div id="registerMessage"></div>
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 18px; margin-top: 12px;">FINALIZE IDENTITY</button>
            </form>
        </div>
    </div>

    <script>
        function showLoginModal() {
            document.getElementById('loginModal').classList.add('active');
            document.getElementById('loginModal').style.display = 'flex';
        }

        function showRegisterModal() {
            document.getElementById('registerModal').classList.add('active');
            document.getElementById('registerModal').style.display = 'flex';
        }

        function closeModals() {
            document.querySelectorAll('.modal').forEach(m => {
                m.classList.remove('active');
                m.style.display = 'none';
            });
        }

        function handleLogin(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            fetch('api/login.php', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = data.has_club ? 'pages/dashboard.php' : 'pages/club_selection.php';
                    } else {
                        document.getElementById('loginMessage').innerHTML = '<div class="alert alert-error mt-4">' + data.message + '</div>';
                    }
                });
        }

        function handleRegister(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const messageDiv = document.getElementById('registerMessage');
            
            if (formData.get('password') !== formData.get('confirm_password')) {
                messageDiv.innerHTML = '<div class="alert alert-error mt-4">Passwords do not match!</div>';
                return;
            }
            
            fetch('api/register.php', { method: 'POST', body: formData })
                .then(r => {
                    const contentType = r.headers.get('content-type');
                    if (!contentType || !contentType.includes('application/json')) {
                        return r.text().then(text => {
                            throw new Error('Server error: ' + text.substring(0, 200));
                        });
                    }
                    return r.json();
                })
                .then(data => {
                    if (data.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success mt-4">Registration successful! Logging you in...</div>';
                        setTimeout(() => {
                            // Auto-login after registration
                            const loginForm = document.getElementById('loginForm');
                            loginForm.querySelector('[name="username"]').value = formData.get('username');
                            loginForm.querySelector('[name="password"]').value = formData.get('password');
                            handleLogin({ preventDefault: () => {}, target: loginForm });
                        }, 1000);
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-error mt-4">' + data.message + '</div>';
                    }
                })
                .catch(err => {
                    console.error('Registration error:', err);
                    messageDiv.innerHTML = '<div class="alert alert-error mt-4">Registration failed. Check console for details.</div>';
                });
        }

        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) closeModals();
        }
    </script>
</body>
</html>