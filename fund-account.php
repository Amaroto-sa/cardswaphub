<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';
Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

$balance = getUserBalance($userId);

// Get user info
$stmt = $db->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Handle Flutterwave redirect after bank transfer
if (isset($_GET['payment']) && $_GET['payment'] === 'flutterwave' && isset($_GET['ref'])) {
    $reference = Security::sanitize($_GET['ref']);
    // The webhook will handle the actual payment processing
    // This is just to show a message to the user
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fund Account - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #7C3AED;
            --primary-light: #8B5CF6;
            --accent: #10B981;
            --secondary: #F59E0B;
            --dark: #1F2937;
            --light: #F9FAFB;
            --card-bg: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            min-height: 100vh;
            color: #1F2937;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .primary-gradient {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);
        }

        .accent-gradient {
            background: linear-gradient(135deg, var(--accent) 0%, #34D399 100%);
        }

        .secondary-gradient {
            background: linear-gradient(135deg, var(--secondary) 0%, #FBBF24 100%);
        }

        .card-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
        }

        .payment-method-card {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }

        .payment-method-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 15px -3px rgba(124, 58, 237, 0.1);
        }

        .payment-method-card.active {
            background: #F5F3FF;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .amount-option {
            background: white;
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .amount-option:hover {
            border-color: var(--primary);
        }

        .amount-option.selected {
            background: #F5F3FF;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.1);
        }

        .input-style {
            background: white;
            border: 2px solid #E5E7EB;
            color: #1F2937;
            transition: all 0.3s ease;
        }

        .input-style:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-completed {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .pulse-ring {
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.4); opacity: 0; }
        }

        .smooth-appear {
            animation: smoothAppear 0.5s ease-out;
        }

        @keyframes smoothAppear {
            0% { opacity: 0; transform: translateY(10px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        .progress-ring {
            transform: rotate(-90deg);
        }

        .progress-ring-circle {
            stroke-dasharray: 283;
            stroke-dashoffset: 283;
            transition: stroke-dashoffset 0.5s ease;
        }

        .floating {
            animation: floating 3s ease-in-out infinite;
        }

        @keyframes floating {
            0% { transform: translate(0, 0px); }
            50% { transform: translate(0, -8px); }
            100% { transform: translate(0, 0px); }
        }

        /* Slide Button Styles */
        .slide-button-container {
            width: 100%;
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            background: linear-gradient(135deg, #7C3AED 0%, #8B5CF6 100%);
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .slide-button-container:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3);
        }

        .slide-button-container.active {
            background: linear-gradient(135deg, #10B981 0%, #34D399 100%);
        }

        .slide-button-container.loading {
            background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%);
        }

        .slide-button {
            width: 100%;
            padding: 20px;
            border: none;
            background: transparent;
            color: white;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.3s ease;
        }

        .slide-button-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            position: relative;
            z-index: 2;
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .slide-button-container.loading .slide-button-content {
            transform: translateY(40px);
        }

        .slide-button-icon {
            transition: transform 0.3s ease;
        }

        .slide-button-container:hover .slide-button-icon {
            transform: translateX(5px);
        }

        .slide-button-container.active .slide-button-icon {
            transform: translateX(8px);
        }

        .slide-button-loader {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            z-index: 1;
        }

        .slide-button-container.loading .slide-button-loader {
            opacity: 1;
            transform: translate(-50%, -50%);
        }

        .loader-spinner {
            width: 24px;
            height: 24px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .slide-button-success {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            z-index: 1;
        }

        .slide-button-container.success .slide-button-success {
            opacity: 1;
            transform: translate(-50%, -50%);
        }

        .success-icon {
            width: 24px;
            height: 24px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: scaleIn 0.3s ease-out;
        }

        .success-icon i {
            color: #10B981;
            font-size: 14px;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            70% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* Wave effect */
        .slide-button-wave {
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
            z-index: 1;
        }

        .slide-button-container:hover .slide-button-wave {
            left: 100%;
        }

        /* Ripple effect */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        }

        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }

        /* Button text animation */
        .button-text {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .button-text span {
            display: inline-block;
            transition: transform 0.3s ease;
        }

        .slide-button-container:hover .button-text span {
            animation: textWave 0.3s ease;
        }

        @keyframes textWave {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-2px); }
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header/Navigation -->
    <header class="primary-gradient text-white sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <a href="dashboard.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors">
                        <i class="fas fa-arrow-left text-white"></i>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold">Fund Account</h1>
                        <p class="text-purple-100 text-sm">Add money to your wallet</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <button id="notificationBell" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors relative">
                            <i class="fas fa-bell"></i>
                            <span id="notificationBadge" class="hidden absolute -top-1 -right-1 w-5 h-5 bg-red-500 rounded-full flex items-center justify-center text-white text-xs font-bold">0</span>
                        </button>
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-2xl z-50 border border-gray-200" style="max-height: 400px; overflow-y: auto;">
                            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                                <h3 class="font-bold text-gray-800">Notifications</h3>
                                <button onclick="markAllNotificationsRead()" class="text-purple-600 text-sm hover:text-purple-700">Mark all read</button>
                            </div>
                            <div id="notificationList" class="divide-y divide-gray-100">
                                <div class="p-4 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin mb-2"></i>
                                    <p>Loading...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-6 relative z-10">
        <!-- Current Balance Card -->
        <div class="primary-gradient text-white rounded-2xl p-6 mb-6 card-shadow relative overflow-hidden smooth-appear">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-16 translate-x-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/10 rounded-full translate-y-12 -translate-x-12"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm mb-2">Current Balance</p>
                        <h2 class="text-3xl font-bold"><?php echo formatCurrency($balance); ?></h2>
                    </div>
                    <div class="relative">
                        <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center pulse-ring floating">
                            <i class="fas fa-wallet text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Form -->
        <div class="glass-effect rounded-2xl p-6 card-shadow mb-6 smooth-appear">
            <form id="fundForm" class="space-y-6">
                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg"></div>
                <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg"></div>
                
                <?php if (isset($_GET['payment']) && $_GET['payment'] === 'flutterwave' && isset($_GET['ref'])): 
                    $redirectRef = Security::sanitize($_GET['ref']);
                    $redirectAmount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;
                ?>
                    <div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg mb-4" id="redirectMessage">
                        <p class="flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>Bank transfer initiated! Checking payment status automatically...
                        </p>
                        <button onclick="manualVerify('<?php echo htmlspecialchars($redirectRef); ?>', 'flutterwave', '', <?php echo $redirectAmount; ?>)" class="mt-3 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors">
                            <i class="fas fa-sync-alt mr-2"></i>Check Payment Status Now
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Payment Method Selection -->
                <div>
                    <label class="block text-gray-700 text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-credit-card text-purple-600 mr-3"></i>Payment Method
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Paystack Card -->
                        <div class="payment-method-card rounded-xl p-4 hover-lift" data-provider="paystack" data-method="card">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-10 h-10 bg-green-50 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-credit-card text-green-600 text-lg"></i>
                                </div>
                                <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Paystack</span>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Card Payment</h3>
                            <p class="text-gray-600 text-sm">Visa, Mastercard, Verve</p>
                            <p class="text-green-600 text-xs mt-2 flex items-center">
                                <i class="fas fa-bolt mr-1"></i> Instant
                            </p>
                        </div>

                        <!-- Flutterwave Card -->
                        <div class="payment-method-card rounded-xl p-4 hover-lift" data-provider="flutterwave" data-method="card">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-10 h-10 bg-purple-50 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-credit-card text-purple-600 text-lg"></i>
                                </div>
                                <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded">Flutterwave</span>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Card Payment</h3>
                            <p class="text-gray-600 text-sm">Visa, Mastercard, Verve</p>
                            <p class="text-green-600 text-xs mt-2 flex items-center">
                                <i class="fas fa-bolt mr-1"></i> Instant
                            </p>
                        </div>

                        <!-- Bank Transfer Paystack -->
                        <div class="payment-method-card rounded-xl p-4 hover-lift" data-provider="paystack" data-method="bank">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-university text-blue-600 text-lg"></i>
                                </div>
                                <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded">Paystack</span>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Bank Transfer</h3>
                            <p class="text-gray-600 text-sm">Direct bank transfer</p>
                            <p class="text-yellow-600 text-xs mt-2 flex items-center">
                                <i class="fas fa-clock mr-1"></i> 1-3 minutes
                            </p>
                        </div>

                        <!-- Bank Transfer Flutterwave -->
                        <div class="payment-method-card rounded-xl p-4 hover-lift" data-provider="flutterwave" data-method="bank">
                            <div class="flex items-center justify-between mb-3">
                                <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-university text-blue-600 text-lg"></i>
                                </div>
                                <span class="text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded">Flutterwave</span>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Bank Transfer</h3>
                            <p class="text-gray-600 text-sm">Direct bank transfer</p>
                            <p class="text-yellow-600 text-xs mt-2 flex items-center">
                                <i class="fas fa-clock mr-1"></i> 1-3 minutes
                            </p>
                        </div>
                    </div>
                    <input type="hidden" id="payment_provider" name="payment_provider" required>
                    <input type="hidden" id="payment_method" name="payment_method" required>
                </div>

                <!-- Quick Amount Options -->
                <div>
                    <label class="block text-gray-700 text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-coins text-yellow-500 mr-3"></i>Quick Amount
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="amount-option rounded-lg p-4 text-center hover-lift" data-amount="1000">
                            <p class="text-lg font-bold text-gray-800">₦1,000</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center hover-lift" data-amount="5000">
                            <p class="text-lg font-bold text-gray-800">₦5,000</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center hover-lift" data-amount="10000">
                            <p class="text-lg font-bold text-gray-800">₦10,000</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center hover-lift" data-amount="50000">
                            <p class="text-lg font-bold text-gray-800">₦50,000</p>
                        </div>
                    </div>
                </div>

                <!-- Custom Amount -->
                <div>
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="amount">
                        <i class="fas fa-money-bill-wave text-green-500 mr-3"></i>Custom Amount
                    </label>
                    <div class="relative">
                        <input type="number" id="amount" name="amount" step="0.01" min="100" required
                            class="input-style w-full px-4 py-3 rounded-lg pr-20"
                            placeholder="Enter amount (minimum ₦100)">
                        <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 font-medium">
                            NGN
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2">Minimum: ₦100.00</p>
                </div>

                <!-- Aesthetic Slide Button -->
                <div class="slide-button-container" id="paymentButtonContainer">
                    <button type="submit" class="slide-button" id="paymentButton">
                        <!-- Wave effect -->
                        <span class="slide-button-wave"></span>
                        
                        <!-- Main content -->
                        <div class="slide-button-content">
                            <div class="button-text">
                                <span>Proceed to Payment</span>
                            </div>
                            <div class="slide-button-icon">
                                <i class="fas fa-arrow-right"></i>
                            </div>
                        </div>
                        
                        <!-- Loading state -->
                        <div class="slide-button-loader">
                            <div class="loader-spinner"></div>
                            <span>Processing...</span>
                        </div>
                        
                        <!-- Success state -->
                        <div class="slide-button-success">
                            <div class="success-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <span>Payment Successful!</span>
                        </div>
                    </button>
                </div>
            </form>
        </div>

        <!-- Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 smooth-appear">
            <div class="glass-effect rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-green-50 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-green-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Secure Payment</h3>
                <p class="text-gray-600 text-sm">Bank-level encryption</p>
            </div>
            <div class="glass-effect rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-yellow-50 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bolt text-yellow-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Instant Credit</h3>
                <p class="text-gray-600 text-sm">Funds added immediately</p>
            </div>
            <div class="glass-effect rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-blue-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">24/7 Support</h3>
                <p class="text-gray-600 text-sm">We're here to help</p>
            </div>
        </div>
    </main>

    <script src="https://js.paystack.co/v1/inline.js"></script>
    <script src="https://checkout.flutterwave.com/v3.js"></script>
    <script>
        // Create ripple effect on button click
        function createRipple(event) {
            const button = event.currentTarget;
            const circle = document.createElement("span");
            const diameter = Math.max(button.clientWidth, button.clientHeight);
            const radius = diameter / 2;
            
            circle.style.width = circle.style.height = `${diameter}px`;
            circle.style.left = `${event.clientX - button.getBoundingClientRect().left - radius}px`;
            circle.style.top = `${event.clientY - button.getBoundingClientRect().top - radius}px`;
            circle.classList.add("ripple");
            
            const ripple = button.getElementsByClassName("ripple")[0];
            if (ripple) {
                ripple.remove();
            }
            
            button.appendChild(circle);
        }

        // Payment method selection
        const methodCards = document.querySelectorAll('.payment-method-card');
        const providerInput = document.getElementById('payment_provider');
        const methodInput = document.getElementById('payment_method');

        methodCards.forEach(card => {
            card.addEventListener('click', function() {
                methodCards.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                providerInput.value = this.dataset.provider;
                methodInput.value = this.dataset.method;
            });
        });

        // Amount selection
        const amountOptions = document.querySelectorAll('.amount-option');
        const amountInput = document.getElementById('amount');

        amountOptions.forEach(option => {
            option.addEventListener('click', function() {
                amountOptions.forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                amountInput.value = this.dataset.amount;
            });
        });

        // Button ripple effect
        const slideButton = document.querySelector('.slide-button');
        if (slideButton) {
            slideButton.addEventListener('click', createRipple);
        }

        // Form submission
        document.getElementById('fundForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const provider = providerInput.value;
            const method = methodInput.value;
            const amount = parseFloat(amountInput.value);

            if (!provider || !method) {
                showError('Please select a payment method');
                return;
            }

            if (!amount || amount < 100) {
                showError('Minimum amount is ₦100');
                return;
            }

            // Store amount globally for verification callback
            paymentAmount = amount;

            const buttonContainer = document.getElementById('paymentButtonContainer');
            const submitBtn = document.getElementById('paymentButton');
            
            // Show loading state
            buttonContainer.classList.add('loading');
            buttonContainer.classList.remove('success');

            try {
                // Initialize payment
                const response = await fetch('/cardswaphubs/api/payments/initialize.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        amount: amount,
                        provider: provider,
                        method: method
                    })
                });

                const data = await response.json();
                
                if (!data.success) {
                    showError(data.message);
                    buttonContainer.classList.remove('loading');
                    return;
                }

                // Handle payment based on provider
                if (provider === 'paystack' && method === 'card') {
                    const publicKey = data.data?.public_key;
                    
                    if (!publicKey || typeof publicKey !== 'string' || publicKey.trim() === '') {
                        showError('Paystack configuration error: Public key is missing or invalid. Please contact support.');
                        buttonContainer.classList.remove('loading');
                        return;
                    }
                    
                    const trimmedKey = publicKey.trim();
                    
                    if (!trimmedKey.startsWith('pk_')) {
                        showError('Paystack configuration error: Invalid key format. Please contact support.');
                        buttonContainer.classList.remove('loading');
                        return;
                    }
                    
                    if (typeof PaystackPop === 'undefined') {
                        showError('Payment system error. Please refresh the page and try again.');
                        buttonContainer.classList.remove('loading');
                        return;
                    }
                    
                    try {
                        const handler = PaystackPop.setup({
                            key: trimmedKey,
                            email: data.data.email,
                            amount: data.data.amount_kobo,
                            currency: 'NGN',
                            ref: data.data.reference,
                            metadata: {
                                custom_fields: [{
                                    display_name: "User ID",
                                    variable_name: "user_id",
                                    value: data.data.user_id
                                }]
                            },
                            callback: function(response) {
                                console.log('Paystack callback:', response);
                                handlePaymentCallback(response.reference, provider);
                            },
                            onClose: function() {
                                showError('Payment window closed');
                                buttonContainer.classList.remove('loading');
                            }
                        });
                        handler.openIframe();
                    } catch (error) {
                        console.error('Paystack initialization error:', error);
                        showError('Failed to initialize payment. Error: ' + error.message);
                        buttonContainer.classList.remove('loading');
                    }
                } else if (provider === 'flutterwave') {
                    let flutterwaveConfig = {
                        public_key: data.data.public_key,
                        tx_ref: data.data.reference,
                        amount: amount,
                        currency: 'NGN',
                        customer: {
                            email: data.data.email,
                            name: data.data.name,
                            phone_number: ''
                        },
                        callback: function(response) {
                            console.log('Flutterwave callback:', response);
                            
                            const status = response.status?.toLowerCase() || '';
                            const isSuccessful = status === 'successful' || 
                                                status === 'success' || 
                                                status === 'completed' ||
                                                (method === 'bank' && response.flw_ref);
                            
                            if (method === 'bank') {
                                const verifyRef = response.tx_ref || data.data.reference;
                                const transactionId = response.transaction_id || response.id || response.flw_ref;
                                
                                showSuccess('Bank transfer initiated! Checking payment status...');
                                startPaymentPolling(verifyRef, provider, transactionId, amount);
                            } else if (isSuccessful) {
                                const verifyRef = response.tx_ref || data.data.reference;
                                const transactionId = response.transaction_id || response.id || response.flw_ref;
                                handlePaymentCallback(verifyRef, provider, transactionId);
                            } else {
                                console.error('Flutterwave payment failed:', response);
                                const errorMsg = response.message || 
                                                response.data?.message || 
                                                'Payment was not successful. Please try again or contact support.';
                                showError(errorMsg);
                                buttonContainer.classList.remove('loading');
                            }
                        },
                        onclose: function() {
                            if (method !== 'bank') {
                                showError('Payment window closed');
                            }
                            buttonContainer.classList.remove('loading');
                        }
                    };
                    
                    if (method === 'card') {
                        flutterwaveConfig.payment_options = 'card';
                    } else {
                        flutterwaveConfig.payment_options = 'banktransfer';
                        flutterwaveConfig.redirect_url = window.location.origin + '/cardswaphubs/fund-account.php?payment=flutterwave&ref=' + data.data.reference + '&amount=' + amount;
                    }
                    
                    FlutterwaveCheckout(flutterwaveConfig);
                } else if (provider === 'paystack' && method === 'bank') {
                    showBankTransferDetails(data.data);
                    buttonContainer.classList.remove('loading');
                    
                    showSuccess('Virtual account created! Transfer the amount above. Checking payment status automatically...');
                    startPaymentPolling(data.data.reference, provider, null, amount);
                }

            } catch (error) {
                console.error('Error:', error);
                showError('An error occurred. Please try again.');
                buttonContainer.classList.remove('loading');
            }
        });

        function showError(message) {
            const errorDiv = document.getElementById('errorMessage');
            errorDiv.textContent = message;
            errorDiv.classList.remove('hidden');
            document.getElementById('successMessage').classList.add('hidden');
        }

        function showSuccess(message) {
            const successDiv = document.getElementById('successMessage');
            successDiv.innerHTML = message;
            successDiv.classList.remove('hidden');
            document.getElementById('errorMessage').classList.add('hidden');
        }

        let paymentAmount = 0;
        let pollingInterval = null;
        let pollAttempts = 0;
        const MAX_POLL_ATTEMPTS = 20;

        function startPaymentPolling(reference, provider, transactionId, amount) {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }
            
            pollAttempts = 0;
            checkPaymentStatus(reference, provider, transactionId, amount);
            
            pollingInterval = setInterval(() => {
                pollAttempts++;
                if (pollAttempts >= MAX_POLL_ATTEMPTS) {
                    clearInterval(pollingInterval);
                    showError('Payment verification is taking longer than expected. Please click "Check Payment Status" below or contact support with reference: ' + reference);
                    showManualVerificationButton(reference, provider, transactionId, amount);
                    return;
                }
                checkPaymentStatus(reference, provider, transactionId, amount);
            }, 15000);
        }

        async function checkPaymentStatus(reference, provider, transactionId, amount) {
            try {
                const response = await fetch('/cardswaphubs/api/payments/verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        reference: reference,
                        provider: provider,
                        transaction_id: transactionId,
                        amount: amount
                    })
                });

                const data = await response.json();

                if (data.success) {
                    if (pollingInterval) {
                        clearInterval(pollingInterval);
                    }
                    showSuccess('Payment successful! Your account has been funded.');
                    const buttonContainer = document.getElementById('paymentButtonContainer');
                    buttonContainer.classList.remove('loading');
                    buttonContainer.classList.add('success');
                    
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 2000);
                } else if (response.status === 202) {
                    const statusMsg = `Payment is being processed... (Checking ${pollAttempts + 1}/${MAX_POLL_ATTEMPTS})`;
                    const successDiv = document.getElementById('successMessage');
                    successDiv.innerHTML = statusMsg + '<br><button onclick="manualVerify(\'' + reference + '\', \'' + provider + '\', \'' + (transactionId || '') + '\', ' + amount + ')" class="mt-3 bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm font-semibold transition-colors"><i class="fas fa-sync-alt mr-2"></i>Check Payment Status Now</button>';
                    successDiv.classList.remove('hidden');
                }
            } catch (error) {
                console.error('Polling error:', error);
            }
        }

        function showManualVerificationButton(reference, provider, transactionId, amount) {
            const successDiv = document.getElementById('successMessage');
            successDiv.innerHTML = `
                <p class="mb-3">Payment verification is taking longer than expected. Please click the button below to check your payment status manually.</p>
                <button onclick="manualVerify('${reference}', '${provider}', '${transactionId || ''}', ${amount})" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition-colors">
                    <i class="fas fa-sync-alt mr-2"></i>Check Payment Status Now
                </button>
            `;
            successDiv.classList.remove('hidden');
        }

        async function manualVerify(reference, provider, transactionId, amount) {
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Checking...';
            btn.disabled = true;

            try {
                const response = await fetch('/cardswaphubs/api/payments/verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        reference: reference,
                        provider: provider,
                        transaction_id: transactionId,
                        amount: amount
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess('Payment successful! Your account has been funded.');
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 2000);
                } else if (response.status === 202) {
                    showSuccess('Payment is still being processed. Please wait a few more minutes and try again, or contact support with reference: ' + reference);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                } else {
                    showError(data.message || 'Payment verification failed. Please contact support with reference: ' + reference);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (error) {
                console.error('Verification error:', error);
                showError('Error verifying payment. Please contact support with reference: ' + reference);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        window.manualVerify = manualVerify;
        
        // Notification functionality
        let notificationDropdownOpen = false;
        const notificationBell = document.getElementById('notificationBell');
        if (notificationBell) {
            notificationBell.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationDropdownOpen = !notificationDropdownOpen;
                const dropdown = document.getElementById('notificationDropdown');
                if (notificationDropdownOpen) {
                    dropdown.classList.remove('hidden');
                    loadNotifications();
                } else {
                    dropdown.classList.add('hidden');
                }
            });
        }
        
        document.addEventListener('click', function(e) {
            if (!e.target.closest('#notificationBell') && !e.target.closest('#notificationDropdown')) {
                const dropdown = document.getElementById('notificationDropdown');
                if (dropdown) {
                    dropdown.classList.add('hidden');
                    notificationDropdownOpen = false;
                }
            }
        });
        
        async function loadNotifications() {
            try {
                const response = await fetch('/cardswaphubs/api/notifications/get.php');
                const data = await response.json();
                if (data.success) {
                    const notifications = data.data.notifications || [];
                    const unreadCount = data.data.unread_count || 0;
                    const badge = document.getElementById('notificationBadge');
                    if (badge) {
                        if (unreadCount > 0) {
                            badge.textContent = unreadCount > 99 ? '99+' : unreadCount;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    }
                    const list = document.getElementById('notificationList');
                    if (list) {
                        if (notifications.length === 0) {
                            list.innerHTML = '<div class="p-8 text-center text-gray-500"><i class="fas fa-bell-slash text-2xl mb-2"></i><p>No notifications</p></div>';
                        } else {
                            list.innerHTML = notifications.map(notif => `
                                <div class="p-4 hover:bg-gray-50 cursor-pointer ${!notif.is_read ? 'bg-purple-50' : ''}" onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
                                    <div class="flex items-start">
                                        <div class="w-10 h-10 rounded-lg ${notif.type === 'success' ? 'bg-green-100 text-green-600' : notif.type === 'error' ? 'bg-red-100 text-red-600' : notif.type === 'warning' ? 'bg-yellow-100 text-yellow-600' : 'bg-purple-100 text-purple-600'} flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas ${notif.type === 'success' ? 'fa-check-circle' : notif.type === 'error' ? 'fa-exclamation-circle' : notif.type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-semibold text-gray-800 text-sm">${notif.title}</p>
                                            <p class="text-gray-600 text-xs mt-1">${notif.message}</p>
                                            <p class="text-gray-400 text-xs mt-1">${new Date(notif.created_at).toLocaleString()}</p>
                                        </div>
                                        ${!notif.is_read ? '<div class="w-2 h-2 bg-purple-600 rounded-full ml-2 flex-shrink-0"></div>' : ''}
                                    </div>
                                </div>
                            `).join('');
                        }
                    }
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
            }
        }
        
        async function handleNotificationClick(notificationId, link) {
            try {
                await fetch('/cardswaphubs/api/notifications/mark-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ notification_id: notificationId })
                });
                loadNotifications();
                if (link) window.location.href = link;
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        async function markAllNotificationsRead() {
            try {
                await fetch('/cardswaphubs/api/notifications/mark-all-read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });
                loadNotifications();
            } catch (error) {
                console.error('Error:', error);
            }
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            loadNotifications();
            setInterval(loadNotifications, 30000);
        });

        <?php if (isset($_GET['payment']) && $_GET['payment'] === 'flutterwave' && isset($_GET['ref'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const ref = '<?php echo htmlspecialchars($redirectRef); ?>';
            const amount = <?php echo $redirectAmount > 0 ? $redirectAmount : 'parseFloat(document.getElementById("amount")?.value) || 0'; ?>;
            if (ref) {
                showSuccess('Bank transfer initiated! Checking payment status automatically...');
                startPaymentPolling(ref, 'flutterwave', '', amount);
            }
        });
        <?php endif; ?>

        async function handlePaymentCallback(reference, provider, transactionId = null) {
            try {
                const amount = parseFloat(document.getElementById('amount').value) || paymentAmount;

                const response = await fetch('/cardswaphubs/api/payments/verify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        reference: reference,
                        provider: provider,
                        transaction_id: transactionId,
                        amount: amount
                    })
                });

                const data = await response.json();

                if (data.success) {
                    showSuccess('Payment successful! Your account has been funded.');
                    const buttonContainer = document.getElementById('paymentButtonContainer');
                    buttonContainer.classList.remove('loading');
                    buttonContainer.classList.add('success');
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 2000);
                } else if (response.status === 202) {
                    showSuccess(data.data?.message || 'Payment is being processed. Your account will be credited automatically once confirmed. Please wait a few moments and refresh your dashboard.');
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 3000);
                } else {
                    showError(data.message || 'Payment verification failed. Please contact support with reference: ' + reference);
                    const buttonContainer = document.getElementById('paymentButtonContainer');
                    buttonContainer.classList.remove('loading');
                }
            } catch (error) {
                console.error('Verification error:', error);
                showError('Error verifying payment. Please contact support with reference: ' + reference);
                const buttonContainer = document.getElementById('paymentButtonContainer');
                buttonContainer.classList.remove('loading');
            }
        }

        function showBankTransferDetails(paymentData) {
            const details = `
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-4">
                    <h3 class="font-bold text-gray-800 mb-4">Bank Transfer Details</h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Amount:</span>
                            <span class="text-gray-800 font-semibold">${paymentData.amount_formatted || '₦' + paymentData.amount}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Bank:</span>
                            <span class="text-gray-800 font-semibold">${paymentData.bank_name || 'N/A'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Account Number:</span>
                            <span class="text-gray-800 font-mono font-semibold">${paymentData.account_number || 'N/A'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Account Name:</span>
                            <span class="text-gray-800 font-semibold">${paymentData.account_name || 'N/A'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Reference:</span>
                            <span class="text-gray-800 font-mono font-semibold">${paymentData.reference || 'N/A'}</span>
                        </div>
                    </div>
                    <p class="text-yellow-600 text-xs mt-4">
                        <i class="fas fa-info-circle mr-1"></i>
                        Transfer the exact amount above and include the reference. Your account will be credited within 1-3 minutes after confirmation.
                    </p>
                </div>
            `;
            showSuccess(details);
        }
    </script>
</body>
</html>