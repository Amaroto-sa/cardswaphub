<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #6d28d9;
            --dark: #0f172a;
            --light: #f8fafc;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(124, 58, 237, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(236, 72, 153, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(124, 58, 237, 0.05) 0%, transparent 50%);
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .gradient-text {
            background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%);
        }

        .card-hover {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .glow {
            box-shadow: 0 0 20px rgba(124, 58, 237, 0.5);
        }

        .shine-effect {
            position: relative;
            overflow: hidden;
        }

        .shine-effect::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }

        .shine-effect:hover::before {
            left: 100%;
        }

        .floating {
            animation: floating 6s ease-in-out infinite;
        }

        @keyframes floating {
            0% { transform: translate(0, 0px); }
            50% { transform: translate(0, -15px); }
            100% { transform: translate(0, 0px); }
        }

        .input-focus:focus {
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }
    </style>
</head>
<body class="p-4">
    <!-- Floating background elements -->
    <div class="absolute -top-10 -left-10 w-64 h-40 bg-white/5 rounded-2xl transform rotate-6 floating" style="animation-delay: 0s;"></div>
    <div class="absolute -bottom-10 -right-10 w-64 h-40 bg-purple-500/10 rounded-2xl transform -rotate-6 floating" style="animation-delay: 1s;"></div>
    
    <!-- Main login container -->
    <div class="glass-effect rounded-2xl shadow-2xl overflow-hidden w-full max-w-md z-10 card-hover">
        <!-- Header section with gradient -->
        <div class="gradient-bg text-white p-8 text-center">
            <div class="flex justify-center items-center mb-4">
                <div class="w-12 h-12 rounded-lg bg-white/20 flex items-center justify-center text-white font-bold text-xl mr-3">
                    <i class="fas fa-exchange-alt"></i>
                </div>
                <span class="text-3xl font-black">CardSwap<span class="text-purple-200">Hub</span></span>
            </div>
            <h1 class="text-2xl font-bold">Welcome Back</h1>
            <p class="text-purple-100 mt-2">Sign in to your account to continue</p>
        </div>
        
        <!-- Form section -->
        <div class="bg-white p-8">
            <form id="loginForm" class="space-y-6">
                <!-- Messages -->
                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>
                <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm"></div>
                
                <!-- Email field -->
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="email">
                        <i class="fas fa-envelope text-purple-500 mr-2"></i>Email Address
                    </label>
                    <div class="relative">
                        <input type="email" id="email" name="email" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none input-focus transition-all duration-300 pl-10"
                            placeholder="Enter your email">
                        <div class="absolute left-3 top-3.5 text-gray-400">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Password field -->
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="password">
                        <i class="fas fa-lock text-purple-500 mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none input-focus transition-all duration-300 pl-10"
                            placeholder="Enter your password">
                        <div class="absolute left-3 top-3.5 text-gray-400">
                            <i class="fas fa-key"></i>
                        </div>
                    </div>
                </div>
                
                <!-- 2FA Section -->
                <div id="2faSection" class="hidden">
                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="2fa_code">
                        <i class="fas fa-shield-alt text-purple-500 mr-2"></i>Two-Factor Authentication Code
                    </label>
                    <div class="relative">
                        <input type="text" id="2fa_code" name="2fa_code" maxlength="6"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none input-focus transition-all duration-300 pl-10"
                            placeholder="Enter 6-digit code">
                        <div class="absolute left-3 top-3.5 text-gray-400">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Check your authenticator app for the code</p>
                </div>
                
                <!-- Options -->
                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" class="rounded text-purple-600 focus:ring-purple-500 mr-2">
                        <span class="text-sm text-gray-600">Remember me</span>
                    </label>
                    <a href="reset-password.php" class="text-sm text-purple-600 hover:text-purple-800 transition-colors font-medium">
                        Forgot password?
                    </a>
                </div>
                
                <!-- Submit button -->
                <button type="submit" class="w-full gradient-bg text-white py-3 px-4 rounded-lg font-semibold transition-all duration-300 transform hover:scale-[1.02] glow shine-effect">
                    <i class="fas fa-sign-in-alt mr-2"></i> Sign In
                </button>
            </form>
            
            <!-- Footer -->
            <div class="mt-8 pt-6 border-t border-gray-200 text-center">
                <p class="text-gray-600 text-sm">
                    Don't have an account? 
                    <a href="register.php" class="text-purple-600 hover:text-purple-800 font-semibold transition-colors">
                        Create one now
                    </a>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Security badges -->
    <div class="absolute bottom-6 left-0 right-0 flex justify-center space-x-6 text-white/70 text-sm">
        <div class="flex items-center">
            <i class="fas fa-shield-alt text-green-400 mr-2"></i>
            <span>Bank-Level Security</span>
        </div>
        <div class="flex items-center">
            <i class="fas fa-lock text-green-400 mr-2"></i>
            <span>Encrypted Connection</span>
        </div>
    </div>

    <script>
        // Your original authentication script - completely unchanged
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const twoFactorCode = document.getElementById('2fa_code').value;
            
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');
            const twoFASection = document.getElementById('2faSection');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            
            try {
                const response = await fetch('/cardswaphubs/api/auth/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email, password, '2fa_code': twoFactorCode })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.textContent = data.message;
                    successDiv.classList.remove('hidden');
                    setTimeout(() => {
                        window.location.href = data.data.is_admin ? '/cardswaphubs/admin/dashboard.php' : '/cardswaphubs/dashboard.php';
                    }, 1000);
                } else {
                    if (data.data && data.data['2fa_required']) {
                        twoFASection.classList.remove('hidden');
                    }
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Add subtle animations to form elements
        document.addEventListener('DOMContentLoaded', () => {
            const inputs = document.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('focus', () => {
                    input.parentElement.classList.add('ring-2', 'ring-purple-200');
                });
                input.addEventListener('blur', () => {
                    input.parentElement.classList.remove('ring-2', 'ring-purple-200');
                });
            });
        });
    </script>
</body>
</html>