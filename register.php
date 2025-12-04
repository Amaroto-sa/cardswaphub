<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <meta name="theme-color" content="#7c3aed">
    <title>Register - CardSwapHub</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #6d28d9;
            --dark: #0f172a;
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            width: 100%;
            padding: 16px;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            overflow-x: hidden;
        }

        .main-card {
            width: 100%;
            max-width: 420px;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255,255,255,0.06);
            backdrop-filter: blur(12px);
        }

        /* Disable blur on mobile for stability */
        @media(max-width: 640px) {
            .main-card {
                backdrop-filter: none !important;
                background: rgba(255,255,255,0.12) !important;
            }
        }

        .gradient-bg {
            background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%);
        }

        .input-focus:focus {
            border-color: #7c3aed !important;
            box-shadow: 0 0 0 3px rgba(124,58,237,0.25) !important;
        }

        @supports(-webkit-touch-callout:none) {
            input, select, textarea {
                font-size: 16px !important;
            }
        }

        /* Compact footer / no overlapping */
        .security-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 0.6rem 0;
            background: rgba(15,23,42,0.97);
            border-top: 1px solid rgba(255,255,255,0.05);
            backdrop-filter: blur(6px);
            z-index: 100;
        }

        .password-strength {
            height: 4px;
            flex: 1;
            border-radius: 2px;
            background: #d1d5db;
            transition: 0.25s ease;
        }
    </style>
</head>

<body>

    <div class="main-card">

        <!-- HEADER -->
        <div class="gradient-bg text-white text-center p-7">
            <div class="flex justify-center items-center mb-4">
                <div class="w-12 h-12 bg-white/20 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-exchange-alt text-xl"></i>
                </div>
                <span class="text-3xl font-black">CardSwap<span class="text-purple-200">Hub</span></span>
            </div>
            <p class="opacity-90">Create your account to start trading</p>
        </div>

        <!-- FORM -->
        <div class="bg-white/90 p-6 pb-24"> <!-- extra bottom padding added -->

            <form id="registerForm" class="space-y-4 sm:space-y-6">

                <!-- ERROR / SUCCESS MESSAGES -->
                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>
                <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm"></div>

                <!-- NAME GRID -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-semibold">First Name</label>
                        <input id="first_name" name="first_name"
                            class="w-full px-4 py-3 border rounded-lg input-focus" required>
                    </div>

                    <div>
                        <label class="text-sm font-semibold">Last Name</label>
                        <input id="last_name" name="last_name"
                            class="w-full px-4 py-3 border rounded-lg input-focus" required>
                    </div>
                </div>

                <!-- EMAIL -->
                <div>
                    <label class="text-sm font-semibold">Email</label>
                    <input id="email" name="email" type="email"
                        class="w-full px-4 py-3 border rounded-lg input-focus" required>
                </div>

                <!-- PASSWORD -->
                <div>
                    <label class="text-sm font-semibold">Password</label>
                    <input id="password" name="password" type="password" minlength="8"
                        class="w-full px-4 py-3 border rounded-lg input-focus" required>

                    <!-- Strength bars -->
                    <div class="flex gap-1 mt-3">
                        <div id="strength-1" class="password-strength"></div>
                        <div id="strength-2" class="password-strength"></div>
                        <div id="strength-3" class="password-strength"></div>
                        <div id="strength-4" class="password-strength"></div>
                    </div>

                    <p class="text-xs text-gray-600 mt-1">
                        Minimum 8 characters, uppercase, lowercase, number & symbol
                    </p>
                </div>

                <!-- CONFIRM PASSWORD -->
                <div>
                    <label class="text-sm font-semibold">Confirm Password</label>
                    <input id="confirm_password" name="confirm_password" type="password"
                        class="w-full px-4 py-3 border rounded-lg input-focus" required>

                    <div id="passwordMatch" class="hidden text-green-600 text-xs mt-2 flex items-center">
                        <i class="fas fa-check mr-1"></i> Passwords match
                    </div>

                    <div id="passwordMismatch" class="hidden text-red-600 text-xs mt-2 flex items-center">
                        <i class="fas fa-times mr-1"></i> Passwords do not match
                    </div>
                </div>

                <!-- REFERRAL LOGIC (UNCHANGED BACKEND) -->
                <?php if (isset($_GET['ref'])): ?>
                    <div>
                        <label class="text-sm font-semibold">Referral Code</label>
                        <input type="text" id="referral_code" name="referral_code"
                            value="<?php echo htmlspecialchars($_GET['ref']); ?>" readonly
                            class="w-full px-4 py-3 border rounded-lg bg-gray-100">
                        <p class="text-xs text-green-600 mt-1 flex items-center">
                            <i class="fas fa-check mr-1"></i> Referral code applied
                        </p>
                    </div>
                <?php else: ?>
                    <div>
                        <label class="text-sm font-semibold">Referral Code (Optional)</label>
                        <input id="referral_code" name="referral_code"
                            class="w-full px-4 py-3 border rounded-lg input-focus"
                            placeholder="Enter referral code">
                    </div>
                <?php endif; ?>

                <!-- SUBMIT BTN -->
                <button type="submit"
                    class="w-full gradient-bg text-white py-3 rounded-lg font-semibold active:scale-95 transition">
                    <i class="fas fa-user-plus mr-2"></i> Create Account
                </button>

            </form>

            <!-- SIGN IN LINK -->
            <p class="text-center text-gray-600 text-sm mt-6">
                Already have an account?
                <a href="login.php" class="text-purple-600 font-semibold">Sign in</a>
            </p>
        </div>
    </div>

    <!-- SECURITY FOOTER (COMPACT – NO BLOCKING) -->
    <div class="security-footer flex justify-center gap-12 text-white/70">

        <div class="flex items-center">
            <i class="fas fa-shield-alt text-green-400 text-2xl"></i>
        </div>

        <div class="flex items-center">
            <i class="fas fa-lock text-green-400 text-2xl"></i>
        </div>

    </div>

    <!-- JS LOGIC (UNCHANGED, BACKEND SAFE) -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('registerForm');
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');

            form.addEventListener('submit', async (e) => {
                e.preventDefault();

                errorDiv.classList.add('hidden');
                successDiv.classList.add('hidden');

                const password = document.getElementById('password').value;
                const confirmPassword = document.getElementById('confirm_password').value;

                if (password !== confirmPassword) {
                    showError('Passwords do not match');
                    return;
                }

                const formData = {
                    first_name: document.getElementById('first_name').value.trim(),
                    last_name: document.getElementById('last_name').value.trim(),
                    email: document.getElementById('email').value.trim(),
                    password: password,
                    referral_code: document.getElementById('referral_code')?.value.trim() || ''
                };

                const submitBtn = form.querySelector('button[type="submit"]');
                const originalHTML = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating...';
                submitBtn.disabled = true;

                try {
                    const response = await fetch('/cardswaphubs/api/auth/register.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(formData)
                    });

                    const data = await response.json();

                    if (data.success) {
                        showSuccess(data.message || 'Account created! Redirecting...');
                        setTimeout(() => {
                            window.location.href = '/cardswaphubs/login.php';
                        }, 1500);
                    } else {
                        showError(data.message || 'Registration failed.');
                    }

                } catch (err) {
                    showError('A network error occurred.');
                }

                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            });

            function showError(msg) {
                errorDiv.textContent = msg;
                errorDiv.classList.remove('hidden');
                if (window.innerWidth < 640) errorDiv.scrollIntoView({ behavior: 'smooth' });
            }

            function showSuccess(msg) {
                successDiv.textContent = msg;
                successDiv.classList.remove('hidden');
            }

            // PASSWORD STRENGTH LOGIC
            document.getElementById('password').addEventListener('input', function() {
                const p = this.value;
                const bars = [
                    document.getElementById('strength-1'),
                    document.getElementById('strength-2'),
                    document.getElementById('strength-3'),
                    document.getElementById('strength-4')
                ];

                bars.forEach(b => b.style.background = '#d1d5db');

                let strength = 0;
                if (p.length >= 8) strength++;
                if (/[A-Z]/.test(p)) strength++;
                if (/[0-9]/.test(p)) strength++;
                if (/[^A-Za-z0-9]/.test(p)) strength++;

                const colors = ['#ef4444', '#fb923c', '#facc15', '#22c55e'];

                for (let i = 0; i < strength; i++) {
                    bars[i].style.background = colors[strength - 1];
                }
            });

            // PASSWORD MATCH INDICATOR
            const confirm = document.getElementById('confirm_password');
            confirm.addEventListener('input', () => {
                const p = document.getElementById('password').value;
                const c = confirm.value;

                const match = document.getElementById('passwordMatch');
                const mismatch = document.getElementById('passwordMismatch');

                if (!c) {
                    match.classList.add('hidden');
                    mismatch.classList.add('hidden');
                    return;
                }

                if (p === c) {
                    match.classList.remove('hidden');
                    mismatch.classList.add('hidden');
                } else {
                    mismatch.classList.remove('hidden');
                    match.classList.add('hidden');
                }
            });

        });
    </script>

</body>
</html>
