<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

$balance = getUserBalance($userId);

// Get bank accounts
$stmt = $db->prepare("SELECT * FROM bank_accounts WHERE user_id = ? ORDER BY is_default DESC");
$stmt->execute([$userId]);
$bankAccounts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw - CardSwapHub</title>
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

        .custom-select {
            position: relative;
        }

        .select-selected {
            background: white;
            border: 2px solid #E5E7EB;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .select-selected:after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 1rem;
            transition: transform 0.3s ease;
            color: #6B7280;
        }

        .select-selected.select-arrow-active:after {
            transform: rotate(180deg);
        }

        .select-items {
            position: absolute;
            background: white;
            border: 2px solid #E5E7EB;
            border-radius: 0.75rem;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 99;
            max-height: 300px;
            overflow-y: auto;
            margin-top: 0.5rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .select-items div {
            padding: 0.75rem 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
            border-bottom: 1px solid #F3F4F6;
        }

        .select-items div:last-child {
            border-bottom: none;
        }

        .select-items div:hover {
            background: #F5F3FF;
        }

        .select-hide {
            display: none;
        }

        .method-card {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }

        .method-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 15px -3px rgba(124, 58, 237, 0.1);
        }

        .method-card.active {
            background: #F5F3FF;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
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

        .progress-ring {
            transform: rotate(-90deg);
        }

        .progress-ring-circle {
            stroke-dasharray: 283;
            stroke-dashoffset: 283;
            transition: stroke-dashoffset 0.5s ease;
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
                        <h1 class="text-xl font-bold">Withdraw Funds</h1>
                        <p class="text-purple-100 text-sm">Transfer money to your account</p>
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

    <main class="max-w-6xl mx-auto px-4 py-6 relative z-10">
        <!-- Current Balance Card -->
        <div class="primary-gradient text-white rounded-2xl p-6 mb-6 card-shadow relative overflow-hidden smooth-appear">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-16 translate-x-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/10 rounded-full translate-y-12 -translate-x-12"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm mb-2">Available Balance</p>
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

        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 smooth-appear">
            <!-- Main Form -->
            <div class="lg:col-span-2">
                <div class="glass-effect rounded-2xl p-6 card-shadow">
                    <form id="withdrawForm" class="space-y-6">
                        <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg"></div>
                        <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg"></div>
                        
                        <!-- Withdrawal Method -->
                        <div>
                            <label class="block text-gray-700 text-lg font-bold mb-4 flex items-center">
                                <i class="fas fa-money-bill-transfer text-purple-600 mr-3"></i>Withdrawal Method
                            </label>
                            
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                <div class="method-card rounded-xl p-4 text-center hover-lift" data-method="bank">
                                    <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                                        <i class="fas fa-university text-white text-xl"></i>
                                    </div>
                                    <p class="font-semibold text-gray-800">Bank Transfer</p>
                                    <p class="text-xs text-gray-600 mt-1">1-2 Business Days</p>
                                </div>
                                
                                <div class="method-card rounded-xl p-4 text-center hover-lift" data-method="paypal">
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-400 to-blue-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                                        <i class="fab fa-paypal text-white text-xl"></i>
                                    </div>
                                    <p class="font-semibold text-gray-800">PayPal</p>
                                    <p class="text-xs text-gray-600 mt-1">Instant</p>
                                </div>
                                
                                <div class="method-card rounded-xl p-4 text-center hover-lift" data-method="crypto">
                                    <div class="w-12 h-12 bg-gradient-to-br from-yellow-500 to-orange-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                                        <i class="fab fa-bitcoin text-white text-xl"></i>
                                    </div>
                                    <p class="font-semibold text-gray-800">Cryptocurrency</p>
                                    <p class="text-xs text-gray-600 mt-1">15-30 Minutes</p>
                                </div>
                            </div>
                            
                            <input type="hidden" id="withdrawal_method" name="withdrawal_method" required>
                        </div>
                        
                        <!-- Bank Account Section -->
                        <div id="bankAccountSection" class="hidden">
                            <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                                <i class="fas fa-university text-purple-600 mr-3"></i>Bank Account
                            </label>
                            
                            <div class="custom-select">
                                <div class="select-selected" id="bankAccountSelect">
                                    <div class="flex items-center">
                                        <i class="fas fa-university text-gray-500 mr-3"></i>
                                        <span id="selectedBankName" class="text-gray-700">Select bank account</span>
                                    </div>
                                </div>
                                <div class="select-items select-hide" id="bankAccountOptions">
                                    <?php if (empty($bankAccounts)): ?>
                                        <div class="text-center py-4 text-gray-500">
                                            <i class="fas fa-exclamation-circle mr-2"></i>
                                            No bank accounts found
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($bankAccounts as $account): ?>
                                            <?php $accountDetails = getMaskedBankAccountDetails($account); ?>
                                            <div 
                                                data-value="<?php echo $account['id']; ?>" 
                                                data-name="<?php echo htmlspecialchars($account['bank_name'] . ' - ' . $accountDetails['masked']); ?>"
                                                class="flex items-center">
                                                <i class="fas fa-university text-purple-500 mr-3"></i>
                                                <span class="text-gray-700"><?php echo htmlspecialchars($account['bank_name'] . ' - ' . $accountDetails['masked']); ?></span>
                                                <?php if ($account['is_default']): ?>
                                                    <span class="ml-auto text-xs bg-purple-100 text-purple-700 px-2 py-1 rounded">Default</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                                <select id="bank_account_id" name="bank_account_id" class="hidden">
                                    <option value="">Select bank account</option>
                                    <?php foreach ($bankAccounts as $account): ?>
                                        <option value="<?php echo $account['id']; ?>">
                                            <?php 
                                                echo htmlspecialchars($account['bank_name']) . ' - ';
                                                $details = getMaskedBankAccountDetails($account);
                                                echo htmlspecialchars($details['masked']);
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <?php if (empty($bankAccounts)): ?>
                                <a href="profile.php" class="flex items-center text-purple-600 hover:text-purple-700 mt-3 text-sm font-medium">
                                    <i class="fas fa-plus mr-2"></i> Add new bank account
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Details Section -->
                        <div id="detailsSection" class="hidden">
                            <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="withdrawal_details">
                                <i class="fas fa-user-circle text-green-600 mr-3"></i>Account Details
                            </label>
                            <input type="text" id="withdrawal_details" name="withdrawal_details"
                                class="input-style w-full px-4 py-3 rounded-lg"
                                placeholder="Enter PayPal email or crypto wallet address">
                        </div>
                        
                        <!-- Amount -->
                        <div>
                            <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="amount">
                                <i class="fas fa-coins text-yellow-500 mr-3"></i>Amount
                            </label>
                            <div class="relative">
                                <input type="number" id="amount" name="amount" step="0.01" min="0" max="<?php echo $balance; ?>" required
                                    class="input-style w-full px-4 py-3 rounded-lg pr-20"
                                    placeholder="Enter withdrawal amount">
                                <div class="absolute right-3 top-1/2 transform -translate-y-1/2">
                                    <button type="button" id="maxAmount" class="text-purple-600 hover:text-purple-700 text-sm font-medium transition-colors">
                                        MAX
                                    </button>
                                </div>
                            </div>
                            <p class="text-sm text-gray-600 mt-2">Maximum: <?php echo formatCurrency($balance); ?></p>
                        </div>
                        
                        <!-- Aesthetic Slide Button -->
                        <div class="slide-button-container" id="withdrawButtonContainer">
                            <button type="submit" class="slide-button" id="withdrawButton">
                                <!-- Wave effect -->
                                <span class="slide-button-wave"></span>
                                
                                <!-- Main content -->
                                <div class="slide-button-content">
                                    <div class="button-text">
                                        <span>Request Withdrawal</span>
                                    </div>
                                    <div class="slide-button-icon">
                                        <i class="fas fa-paper-plane"></i>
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
                                    <span>Withdrawal Requested!</span>
                                </div>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Sidebar Info -->
            <div class="space-y-6">
                <!-- Processing Info -->
                <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-clock text-purple-600 mr-3"></i>
                        Processing Times
                    </h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fas fa-university text-purple-500 mr-3"></i>
                                <span class="text-gray-700">Bank Transfer</span>
                            </div>
                            <span class="text-green-600 font-semibold">1-2 Days</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fab fa-paypal text-blue-500 mr-3"></i>
                                <span class="text-gray-700">PayPal</span>
                            </div>
                            <span class="text-green-600 font-semibold">Instant</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <i class="fab fa-bitcoin text-yellow-500 mr-3"></i>
                                <span class="text-gray-700">Cryptocurrency</span>
                            </div>
                            <span class="text-green-600 font-semibold">15-30 Min</span>
                        </div>
                    </div>
                </div>
                
                <!-- Fees & Limits -->
                <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-percentage text-purple-600 mr-3"></i>
                        Fees & Limits
                    </h3>
                    <div class="space-y-3 text-sm text-gray-700">
                        <div class="flex items-center justify-between">
                            <span>Bank Transfer Fee</span>
                            <span class="text-green-600 font-semibold">1%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>PayPal Fee</span>
                            <span class="text-green-600 font-semibold">2.5%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Crypto Fee</span>
                            <span class="text-green-600 font-semibold">0.5%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>Minimum Withdrawal</span>
                            <span class="text-green-600 font-semibold">₦1,000</span>
                        </div>
                    </div>
                </div>
                
                <!-- Security Info -->
                <div class="glass-effect rounded-2xl p-6 card-shadow hover-lift">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-shield-alt text-green-600 mr-3"></i>
                        Security First
                    </h3>
                    <div class="space-y-3 text-sm text-gray-700">
                        <div class="flex items-center">
                            <i class="fas fa-lock text-green-500 mr-3"></i>
                            <span>Bank-Level Encryption</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-purple-500 mr-3"></i>
                            <span>Verified Payment Methods</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-bolt text-yellow-500 mr-3"></i>
                            <span>Instant Processing</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fas fa-headset text-blue-500 mr-3"></i>
                            <span>24/7 Support</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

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

        // Method selection
        const methodCards = document.querySelectorAll('.method-card');
        const withdrawalMethodInput = document.getElementById('withdrawal_method');
        const bankAccountSection = document.getElementById('bankAccountSection');
        const detailsSection = document.getElementById('detailsSection');
        
        methodCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove active class from all cards
                methodCards.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked card
                this.classList.add('active');
                
                // Set the method value
                const method = this.getAttribute('data-method');
                withdrawalMethodInput.value = method;
                
                // Show/hide sections based on method
                bankAccountSection.classList.add('hidden');
                detailsSection.classList.add('hidden');
                
                if (method === 'bank') {
                    bankAccountSection.classList.remove('hidden');
                } else if (method === 'paypal' || method === 'crypto') {
                    detailsSection.classList.remove('hidden');
                }
            });
        });
        
        // Custom Select Functionality for Bank Accounts
        const bankSelect = document.querySelectorAll('.custom-select')[0];
        const bankSelectSelected = document.getElementById('bankAccountSelect');
        const bankSelectItems = document.getElementById('bankAccountOptions');
        const bankHiddenSelect = document.getElementById('bank_account_id');
        
        // Toggle dropdown
        if (bankSelectSelected) {
            bankSelectSelected.addEventListener('click', function(e) {
                e.stopPropagation();
                closeAllSelect(this);
                bankSelectItems.classList.toggle('select-hide');
                this.classList.toggle('select-arrow-active');
            });
            
            // Handle option selection
            bankSelectItems.querySelectorAll("div").forEach(option => {
                option.addEventListener('click', function() {
                    const value = this.getAttribute('data-value');
                    const name = this.getAttribute('data-name');
                    
                    // Update hidden select
                    bankHiddenSelect.value = value;
                    
                    // Update displayed selection
                    document.getElementById('selectedBankName').textContent = name;
                    
                    // Close dropdown
                    bankSelectItems.classList.add('select-hide');
                    bankSelectSelected.classList.remove('select-arrow-active');
                });
            });
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', closeAllSelect);
        
        function closeAllSelect(elmnt) {
            const selectItems = document.getElementsByClassName('select-items');
            const selectSelected = document.getElementsByClassName('select-selected');
            
            for (let i = 0; i < selectItems.length; i++) {
                if (elmnt != selectItems[i] && elmnt != selectSelected[i]) {
                    selectItems[i].classList.add('select-hide');
                    selectSelected[i].classList.remove('select-arrow-active');
                }
            }
        }
        
        // Max amount button
        document.getElementById('maxAmount').addEventListener('click', function() {
            document.getElementById('amount').value = '<?php echo $balance; ?>';
        });
        
        // Button ripple effect
        const slideButton = document.getElementById('withdrawButton');
        if (slideButton) {
            slideButton.addEventListener('click', createRipple);
        }

        // Form submission
        document.getElementById('withdrawForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = {
                amount: parseFloat(document.getElementById('amount').value),
                withdrawal_method: withdrawalMethodInput.value,
                bank_account_id: document.getElementById('bank_account_id').value || null,
                withdrawal_details: document.getElementById('withdrawal_details').value || ''
            };
            
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            
            // Validate method selection
            if (!formData.withdrawal_method) {
                errorDiv.textContent = 'Please select a withdrawal method';
                errorDiv.classList.remove('hidden');
                return;
            }
            
            // Validate bank account for bank transfers
            if (formData.withdrawal_method === 'bank' && !formData.bank_account_id) {
                errorDiv.textContent = 'Please select a bank account';
                errorDiv.classList.remove('hidden');
                return;
            }
            
            // Validate details for PayPal/crypto
            if ((formData.withdrawal_method === 'paypal' || formData.withdrawal_method === 'crypto') && !formData.withdrawal_details) {
                errorDiv.textContent = 'Please enter your account details';
                errorDiv.classList.remove('hidden');
                return;
            }
            
            // Show loading state
            const buttonContainer = document.getElementById('withdrawButtonContainer');
            buttonContainer.classList.add('loading');
            buttonContainer.classList.remove('success');
            
            try {
                const response = await fetch('/cardswaphubs/api/withdrawals/request.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.textContent = data.message;
                    successDiv.classList.remove('hidden');
                    
                    // Show success state on button
                    buttonContainer.classList.remove('loading');
                    buttonContainer.classList.add('success');
                    
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 2000);
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                    buttonContainer.classList.remove('loading');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
                buttonContainer.classList.remove('loading');
            }
        });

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
        
        // Add subtle animations to cards
        document.addEventListener('DOMContentLoaded', () => {
            loadNotifications();
            setInterval(loadNotifications, 30000);
            
            const cards = document.querySelectorAll('.hover-lift');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>