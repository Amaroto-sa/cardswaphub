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
$stmt = $db->prepare("SELECT first_name, last_name, email, phone_number FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Bills - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1E40AF;
            --primary-light: #3B82F6;
            --accent: #10B981;
            --dark: #111827;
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
            background: linear-gradient(135deg, #F8FAFC 0%, #E2E8F0 100%);
            min-height: 100vh;
            color: #1F2937;
        }

        .fintech-gradient {
            background: linear-gradient(135deg, #1E40AF 0%, #3B82F6 100%);
        }

        .accent-gradient {
            background: linear-gradient(135deg, #10B981 0%, #34D399 100%);
        }

        .card-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .hover-lift {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .bill-category-card {
            background: white;
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .bill-category-card:hover {
            border-color: #3B82F6;
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.1);
        }

        .bill-category-card.active {
            background: #EFF6FF;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .input-style {
            background: white;
            border: 2px solid #E5E7EB;
            color: #1F2937;
            transition: all 0.3s ease;
        }

        .input-style:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .amount-option {
            background: white;
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .amount-option:hover {
            border-color: #3B82F6;
        }

        .amount-option.selected {
            background: #EFF6FF;
            border-color: #3B82F6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }

        .bundle-card {
            background: white;
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .bundle-card:hover {
            border-color: #3B82F6;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.1);
        }

        .bundle-card.selected {
            background: #EFF6FF;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .provider-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
            font-size: 0.875rem;
        }

        .logo-mtn {
            background: linear-gradient(135deg, #FFCC00 0%, #FF6600 100%);
        }

        .logo-airtel {
            background: linear-gradient(135deg, #E60A2B 0%, #C60A2B 100%);
        }

        .logo-glo {
            background: linear-gradient(135deg, #00A859 0%, #008A4C 100%);
        }

        .logo-9mobile {
            background: linear-gradient(135deg, #00A859 0%, #007A3E 100%);
        }

        .logo-dstv {
            background: linear-gradient(135deg, #0033A0 0%, #00227A 100%);
        }

        .logo-gotv {
            background: linear-gradient(135deg, #FF6B00 0%, #E55A00 100%);
        }

        .logo-startimes {
            background: linear-gradient(135deg, #E60A2B 0%, #C60A2B 100%);
        }

        .electricity-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: contain;
            background: white;
            padding: 4px;
            border: 2px solid #E5E7EB;
        }

        .provider-card {
            background: white;
            border: 2px solid #E5E7EB;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .provider-card:hover {
            border-color: #3B82F6;
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.1);
        }

        .provider-card.active {
            background: #EFF6FF;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .pulse-ring {
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.4); opacity: 0; }
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Header/Navigation -->
    <header class="fintech-gradient text-white">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <a href="dashboard.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center hover:bg-white/30 transition-colors">
                        <i class="fas fa-arrow-left text-white"></i>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold">Pay Bills</h1>
                        <p class="text-blue-100 text-sm">Airtime, Data, TV, Electricity</p>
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
                                <button onclick="markAllNotificationsRead()" class="text-blue-600 text-sm hover:text-blue-700">Mark all read</button>
                            </div>
                            <div id="notificationList" class="divide-y divide-gray-100">
                                <div class="p-4 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin mb-2"></i>
                                    <p>Loading...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php" class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center active:scale-95 transition">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
        <circle cx="12" cy="8" r="4"/>
        <path d="M6 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/>
    </svg>
</a>

                </div>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 py-6 -mt-6 relative z-10">
        <!-- Current Balance Card -->
        <div class="fintech-gradient text-white rounded-2xl p-6 mb-6 card-shadow relative overflow-hidden">
            <div class="absolute top-0 right-0 w-32 h-32 bg-white/10 rounded-full -translate-y-16 translate-x-16"></div>
            <div class="absolute bottom-0 left-0 w-24 h-24 bg-white/10 rounded-full translate-y-12 -translate-x-12"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm mb-2">Current Balance</p>
                        <h2 class="text-3xl font-bold"><?php echo formatCurrency($balance); ?></h2>
                    </div>
                    <div class="relative">
                        <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center pulse-ring">
                            <i class="fas fa-wallet text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Form -->
        <div class="bg-white rounded-2xl p-6 card-shadow mb-6">
            <form id="billForm" class="space-y-6">
                <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg"></div>
                <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg"></div>

                <!-- Bill Category Selection -->
                <div>
                    <label class="block text-gray-700 text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-list text-blue-600 mr-3"></i>Select Bill Type
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bill-category-card rounded-xl p-4 text-center" data-category="airtime" data-item-code="BIL136">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-mobile-alt text-green-600 text-xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Airtime</h3>
                            <p class="text-gray-600 text-xs">MTN, Airtel, Glo, 9mobile</p>
                        </div>

                        <div class="bill-category-card rounded-xl p-4 text-center" data-category="data" data-item-code="BIL136">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-wifi text-blue-600 text-xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Data</h3>
                            <p class="text-gray-600 text-xs">Internet data bundles</p>
                        </div>

                        <div class="bill-category-card rounded-xl p-4 text-center" data-category="tv" data-item-code="BIL136">
                            <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-tv text-purple-600 text-xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">TV Subscription</h3>
                            <p class="text-gray-600 text-xs">DSTV, GOTV, Startimes</p>
                        </div>

                        <div class="bill-category-card rounded-xl p-4 text-center" data-category="electricity" data-item-code="BIL136">
                            <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-bolt text-yellow-600 text-xl"></i>
                            </div>
                            <h3 class="font-bold text-gray-800 mb-1">Electricity</h3>
                            <p class="text-gray-600 text-xs">Prepaid & Postpaid</p>
                        </div>
                    </div>
                    <input type="hidden" id="bill_category" name="bill_category" required>
                    <input type="hidden" id="item_code" name="item_code" required>
                </div>

                <!-- Network/Provider Selection (for airtime/data) -->
                <div id="networkSelection" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                        <i class="fas fa-network-wired text-blue-600 mr-3"></i>Select Network
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="provider-card rounded-xl p-4 text-center" data-network="MTN">
                            <div class="provider-logo logo-mtn mx-auto mb-3">
                                MTN
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">MTN</h3>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-network="AIRTEL">
                            <div class="provider-logo logo-airtel mx-auto mb-3">
                                Airtel
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">Airtel</h3>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-network="GLO">
                            <div class="provider-logo logo-glo mx-auto mb-3">
                                Glo
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">Glo</h3>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-network="9MOBILE">
                            <div class="provider-logo logo-9mobile mx-auto mb-3">
                                9mobile
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">9mobile</h3>
                        </div>
                    </div>
                    <input type="hidden" id="network" name="network" required>
                </div>

                <!-- Bundle Type Selector (for data only) -->
                <div id="bundleTypeSelection" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                        <i class="fas fa-filter text-purple-600 mr-3"></i>Bundle Type
                    </label>
                    <select id="bundle_type" name="bundle_type" class="input-style w-full px-4 py-3 rounded-lg">
                        <option value="all">All Bundles</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                        <option value="night">Night Plans</option>
                        <option value="social">Social Plans</option>
                        <option value="corporate">Corporate/SME Plans</option>
                    </select>
                </div>

                <!-- Data Bundles Selection (for data only) -->
                <div id="dataBundlesContainer" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                        <i class="fas fa-box text-blue-600 mr-3"></i>Select Data Bundle
                    </label>
                    <div id="bundlesLoading" class="text-center py-8 hidden">
                        <i class="fas fa-spinner fa-spin text-blue-600 text-2xl mb-2"></i>
                        <p class="text-gray-600">Loading bundles...</p>
                    </div>
                    <div id="bundlesError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"></div>
                    <div id="bundlesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <!-- Bundles will be loaded here -->
                    </div>
                    <input type="hidden" id="selected_bundle_item_code" name="selected_bundle_item_code">
                    <input type="hidden" id="selected_bundle_biller_code" name="selected_bundle_biller_code">
                    <input type="hidden" id="selected_bundle_cost_price" name="selected_bundle_cost_price">
                    <input type="hidden" id="selected_bundle_name" name="selected_bundle_name">
                </div>

                <!-- TV Provider Selection -->
                <div id="tvProviderSelection" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                        <i class="fas fa-satellite-dish text-purple-600 mr-3"></i>Select TV Provider
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="DSTV">
                            <div class="provider-logo logo-dstv mx-auto mb-3">
                                DSTV
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">DSTV</h3>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="GOTV">
                            <div class="provider-logo logo-gotv mx-auto mb-3">
                                GOTV
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">GOTV</h3>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="STARTIMES">
                            <div class="provider-logo logo-startimes mx-auto mb-3">
                                Startimes
                            </div>
                            <h3 class="font-semibold text-gray-800 text-sm">Startimes</h3>
                        </div>
                    </div>
                    <input type="hidden" id="tv_provider" name="tv_provider" required>
                </div>

                <!-- Electricity Provider Selection -->
                <div id="electricityProviderSelection" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center">
                        <i class="fas fa-plug text-yellow-600 mr-3"></i>Select Electricity Provider
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="AEDC">
                            <img src="assets/images/electricity/aedc-logo.png" alt="AEDC" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">AEDC</h3>
                            <p class="text-gray-600 text-xs">Abuja Electricity</p>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="EEDC">
                            <img src="assets/images/electricity/eedc-logo.png" alt="EEDC" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">EEDC</h3>
                            <p class="text-gray-600 text-xs">Enugu Electricity</p>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="EKEDC">
                            <img src="assets/images/electricity/ekedc-logo.png" alt="EKEDC" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">EKEDC</h3>
                            <p class="text-gray-600 text-xs">Eko Electricity</p>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="IKEDC">
                            <img src="assets/images/electricity/ikedc-logo.png" alt="IKEDC" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">IKEDC</h3>
                            <p class="text-gray-600 text-xs">Ikeja Electricity</p>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="KEDCO">
                            <img src="assets/images/electricity/kedco-logo.png" alt="KEDCO" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">KEDCO</h3>
                            <p class="text-gray-600 text-xs">Kano Electricity</p>
                        </div>
                        <div class="provider-card rounded-xl p-4 text-center" data-provider="PHED">
                            <img src="assets/images/electricity/phed-logo.png" alt="PHED" class="electricity-logo mx-auto mb-3" onerror="this.src='/assets/images/placeholder-logo.png'">
                            <h3 class="font-semibold text-gray-800 text-sm">PHED</h3>
                            <p class="text-gray-600 text-xs">Port Harcourt Electricity</p>
                        </div>
                    </div>
                    <input type="hidden" id="electricity_provider" name="electricity_provider" required>
                </div>

                <!-- Phone Number / Account Number -->
                <div id="phoneNumberField">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="phone_number">
                        <i class="fas fa-phone text-green-600 mr-3"></i>Phone Number
                    </label>
                    <input type="tel" id="phone_number" name="phone_number" 
                        class="input-style w-full px-4 py-3 rounded-lg"
                        placeholder="08012345678" 
                        value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>">
                </div>

                <!-- Smart Card / Meter Number (for TV/Electricity) -->
                <div id="smartCardField" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="smart_card">
                        <i class="fas fa-credit-card text-purple-600 mr-3"></i>Smart Card / Meter Number
                    </label>
                    <input type="text" id="smart_card" name="smart_card" 
                        class="input-style w-full px-4 py-3 rounded-lg"
                        placeholder="Enter smart card or meter number">
                </div>

                <!-- Quick Amount Options (for airtime only) -->
                <div id="quickAmountOptions" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-4 flex items-center">
                        <i class="fas fa-coins text-yellow-600 mr-3"></i>Quick Amount
                    </label>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="amount-option rounded-lg p-4 text-center" data-amount="100">
                            <p class="text-lg font-bold text-gray-800">₦100</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center" data-amount="500">
                            <p class="text-lg font-bold text-gray-800">₦500</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center" data-amount="1000">
                            <p class="text-lg font-bold text-gray-800">₦1,000</p>
                        </div>
                        <div class="amount-option rounded-lg p-4 text-center" data-amount="5000">
                            <p class="text-lg font-bold text-gray-800">₦5,000</p>
                        </div>
                    </div>
                </div>

                <!-- Custom Amount (for airtime only) -->
                <div id="amountField" class="hidden">
                    <label class="block text-gray-700 text-lg font-bold mb-3 flex items-center" for="amount">
                        <i class="fas fa-money-bill-wave text-green-600 mr-3"></i>Amount
                    </label>
                    <div class="relative">
                        <input type="number" id="amount" name="amount" step="0.01" min="50"
                            class="input-style w-full px-4 py-3 rounded-lg pr-20"
                            placeholder="Enter amount (minimum ₦50)">
                        <div class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 font-medium">
                            NGN
                        </div>
                    </div>
                    <p class="text-sm text-gray-600 mt-2">Minimum: ₦50.00</p>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="w-full fintech-gradient text-white py-4 px-4 rounded-lg font-semibold text-lg transition-all duration-300 transform hover:scale-[1.02] hover:shadow-lg">
                    <i class="fas fa-paper-plane mr-2"></i> Pay Bill
                </button>
            </form>
        </div>

        <!-- Info Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bolt text-yellow-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Instant Payment</h3>
                <p class="text-gray-600 text-sm">Processed immediately</p>
            </div>
            <div class="bg-white rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-green-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">Secure</h3>
                <p class="text-gray-600 text-sm">Bank-level encryption</p>
            </div>
            <div class="bg-white rounded-xl p-6 text-center card-shadow hover-lift">
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-blue-600 text-xl"></i>
                </div>
                <h3 class="font-bold text-gray-800 mb-2">24/7 Support</h3>
                <p class="text-gray-600 text-sm">We're here to help</p>
            </div>
        </div>
    </main>

    <script>
        // Bill category selection
        const categoryCards = document.querySelectorAll('.bill-category-card');
        const categoryInput = document.getElementById('bill_category');
        const itemCodeInput = document.getElementById('item_code');
        const networkSelection = document.getElementById('networkSelection');
        const tvProviderSelection = document.getElementById('tvProviderSelection');
        const electricityProviderSelection = document.getElementById('electricityProviderSelection');
        const phoneNumberField = document.getElementById('phoneNumberField');
        const smartCardField = document.getElementById('smartCardField');
        const quickAmountOptions = document.getElementById('quickAmountOptions');

        categoryCards.forEach(card => {
            card.addEventListener('click', function() {
                categoryCards.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                const category = this.dataset.category;
                const itemCode = this.dataset.itemCode;
                categoryInput.value = category;
                itemCodeInput.value = itemCode;

                // Show/hide relevant fields based on category
                networkSelection.classList.add('hidden');
                tvProviderSelection.classList.add('hidden');
                electricityProviderSelection.classList.add('hidden');
                smartCardField.classList.add('hidden');
                quickAmountOptions.classList.add('hidden');
                document.getElementById('bundleTypeSelection').classList.add('hidden');
                document.getElementById('dataBundlesContainer').classList.add('hidden');
                document.getElementById('amountField').classList.add('hidden');
                
                // Reset selections
                document.querySelectorAll('.provider-card').forEach(c => c.classList.remove('active'));
                document.getElementById('network').value = '';
                document.getElementById('tv_provider').value = '';
                document.getElementById('electricity_provider').value = '';
                
                // Reset bundle selection
                document.getElementById('selected_bundle_item_code').value = '';
                document.getElementById('selected_bundle_biller_code').value = '';
                document.getElementById('selected_bundle_cost_price').value = '';
                document.getElementById('selected_bundle_name').value = '';

                if (category === 'airtime') {
                    networkSelection.classList.remove('hidden');
                    quickAmountOptions.classList.remove('hidden');
                    document.getElementById('amountField').classList.remove('hidden');
                    document.getElementById('amount').required = true;
                    phoneNumberField.classList.remove('hidden');
                    phoneNumberField.querySelector('label').innerHTML = '<i class="fas fa-phone text-green-600 mr-3"></i>Phone Number';
                } else if (category === 'data') {
                    networkSelection.classList.remove('hidden');
                    document.getElementById('bundleTypeSelection').classList.remove('hidden');
                    document.getElementById('dataBundlesContainer').classList.remove('hidden');
                    document.getElementById('amount').required = false;
                    phoneNumberField.classList.remove('hidden');
                    phoneNumberField.querySelector('label').innerHTML = '<i class="fas fa-phone text-green-600 mr-3"></i>Phone Number';
                } else if (category === 'tv') {
                    tvProviderSelection.classList.remove('hidden');
                    smartCardField.classList.remove('hidden');
                    phoneNumberField.classList.add('hidden');
                } else if (category === 'electricity') {
                    electricityProviderSelection.classList.remove('hidden');
                    smartCardField.classList.remove('hidden');
                    phoneNumberField.classList.remove('hidden');
                    phoneNumberField.querySelector('label').innerHTML = '<i class="fas fa-phone text-green-600 mr-3"></i>Meter Number';
                }
            });
        });

        // Network selection
        document.querySelectorAll('#networkSelection .provider-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('#networkSelection .provider-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('network').value = this.dataset.network;
                
                // If data category is selected, load bundles
                if (categoryInput.value === 'data') {
                    loadDataBundles();
                }
            });
        });

        // TV provider selection
        document.querySelectorAll('#tvProviderSelection .provider-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('#tvProviderSelection .provider-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('tv_provider').value = this.dataset.provider;
            });
        });

        // Electricity provider selection
        document.querySelectorAll('#electricityProviderSelection .provider-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('#electricityProviderSelection .provider-card').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('electricity_provider').value = this.dataset.provider;
            });
        });

        // Amount selection (for airtime)
        const amountOptions = document.querySelectorAll('.amount-option');
        const amountInput = document.getElementById('amount');

        amountOptions.forEach(option => {
            option.addEventListener('click', function() {
                amountOptions.forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                amountInput.value = this.dataset.amount;
            });
        });

        // Load data bundles
        async function loadDataBundles() {
            const network = document.getElementById('network').value;
            const bundleType = document.getElementById('bundle_type').value;
            
            if (!network) {
                document.getElementById('dataBundlesContainer').classList.add('hidden');
                return;
            }

            const bundlesGrid = document.getElementById('bundlesGrid');
            const bundlesLoading = document.getElementById('bundlesLoading');
            const bundlesError = document.getElementById('bundlesError');
            
            bundlesGrid.innerHTML = '';
            bundlesLoading.classList.remove('hidden');
            bundlesError.classList.add('hidden');
            document.getElementById('dataBundlesContainer').classList.remove('hidden');

            try {
                const response = await fetch(`/cardswaphubs/api/bills/bundles.php?network=${encodeURIComponent(network)}&bundle_type=${encodeURIComponent(bundleType)}`);
                const data = await response.json();

                bundlesLoading.classList.add('hidden');

                if (!data.success || !data.data.bundles || data.data.bundles.length === 0) {
                    bundlesError.textContent = data.message || 'No bundles available for this network. Please try another network.';
                    bundlesError.classList.remove('hidden');
                    return;
                }

                bundlesGrid.innerHTML = '';
                data.data.bundles.forEach(bundle => {
                    // Calculate selling price with markup (this will be recalculated on server, but show estimate)
                    const costPrice = parseFloat(bundle.cost_price);
                    const estimatedSellingPrice = costPrice + (costPrice * 0.05) + 20; // 5% + ₦20 estimate
                    
                    const bundleCard = document.createElement('div');
                    bundleCard.className = 'bundle-card rounded-lg p-4';
                    bundleCard.dataset.itemCode = bundle.item_code;
                    bundleCard.dataset.billerCode = bundle.biller_code;
                    bundleCard.dataset.costPrice = bundle.cost_price;
                    bundleCard.dataset.bundleName = bundle.name;
                    
                    bundleCard.innerHTML = `
                        <div class="flex justify-between items-start mb-2">
                            <h4 class="font-bold text-gray-800 text-sm">${bundle.name}</h4>
                            <span class="text-xs text-gray-600">${bundle.validity}</span>
                        </div>
                        <div class="mt-3">
                            <p class="text-2xl font-bold text-blue-600">₦${parseFloat(estimatedSellingPrice).toFixed(2)}</p>
                            <p class="text-xs text-gray-600 mt-1">Cost: ₦${parseFloat(bundle.cost_price).toFixed(2)}</p>
                        </div>
                    `;
                    
                    bundleCard.addEventListener('click', function() {
                        document.querySelectorAll('.bundle-card').forEach(c => c.classList.remove('selected'));
                        this.classList.add('selected');
                        
                        document.getElementById('selected_bundle_item_code').value = this.dataset.itemCode;
                        document.getElementById('selected_bundle_biller_code').value = this.dataset.billerCode;
                        document.getElementById('selected_bundle_cost_price').value = this.dataset.costPrice;
                        document.getElementById('selected_bundle_name').value = this.dataset.bundleName;
                    });
                    
                    bundlesGrid.appendChild(bundleCard);
                });

            } catch (error) {
                console.error('Error loading bundles:', error);
                bundlesLoading.classList.add('hidden');
                bundlesError.textContent = 'Failed to load bundles. Please try again.';
                bundlesError.classList.remove('hidden');
            }
        }

        // Load bundles when bundle type changes
        document.getElementById('bundle_type').addEventListener('change', loadDataBundles);

        // Form submission
        document.getElementById('billForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const category = categoryInput.value;
            const amount = parseFloat(amountInput.value) || 0;
            const phoneNumber = document.getElementById('phone_number').value.trim();
            const network = document.getElementById('network').value;
            const tvProvider = document.getElementById('tv_provider').value;
            const electricityProvider = document.getElementById('electricity_provider').value;
            const smartCard = document.getElementById('smart_card').value;
            
            // Get bundle details for data
            const bundleItemCode = document.getElementById('selected_bundle_item_code').value;
            const bundleBillerCode = document.getElementById('selected_bundle_biller_code').value;
            const bundleCostPrice = document.getElementById('selected_bundle_cost_price').value;
            const bundleName = document.getElementById('selected_bundle_name').value;

            // Initialize formattedPhone variable (will be set for airtime/data)
            let formattedPhone = phoneNumber;

            if (!category) {
                showError('Please select a bill type');
                return;
            }

            // Validation for airtime
            if (category === 'airtime') {
                if (!amount || amount < 50) {
                    showError('Minimum amount is ₦50');
                    return;
                }
            }

            // Validation for data bundles
            if (category === 'data') {
                if (!bundleItemCode || !bundleBillerCode) {
                    showError('Please select a data bundle');
                    return;
                }
                if (!bundleCostPrice || parseFloat(bundleCostPrice) <= 0) {
                    showError('Invalid bundle selected. Please select a valid bundle.');
                    return;
                }
            }

            if (category === 'airtime' || category === 'data') {
                if (!network) {
                    showError('Please select a network');
                    return;
                }
                
                // Validate phone number format - accept 10, 11 (starting with 0), or 13 digits (starting with 234)
                const cleanPhone = phoneNumber.replace(/[^0-9]/g, '');
                
                if (!cleanPhone) {
                    showError('Please enter a phone number');
                    return;
                }
                
                // Format phone number to international format (234XXXXXXXXXX)
                if (cleanPhone.length === 10) {
                    // 10 digits: 8012345678 -> 2348012345678
                    formattedPhone = '234' + cleanPhone;
                } else if (cleanPhone.length === 11) {
                    // 11 digits: could be 08012345678 or 09060990946
                    if (cleanPhone.startsWith('0')) {
                        // Remove leading 0 and add 234
                        formattedPhone = '234' + cleanPhone.substring(1);
                    } else {
                        // Already 11 digits without 0, add 234
                        formattedPhone = '234' + cleanPhone;
                    }
                } else if (cleanPhone.length === 13 && cleanPhone.startsWith('234')) {
                    // Already in international format: 2348012345678
                    formattedPhone = cleanPhone;
                } else {
                    showError('Invalid phone number format. Please enter 10 or 11 digits (e.g., 09060990946, 08012345678).');
                    return;
                }
                
                // Final validation: must be 13 digits starting with 2347, 2348, or 2349
                if (formattedPhone.length !== 13) {
                    showError('Invalid phone number. Please enter a valid Nigerian number.');
                    return;
                }
                
                // Check if it starts with 234 and the 4th digit is 7, 8, or 9
                if (!formattedPhone.startsWith('234')) {
                    showError('Invalid phone number format.');
                    return;
                }
                
                const fourthDigit = formattedPhone.charAt(3);
                if (!['7', '8', '9'].includes(fourthDigit)) {
                    showError('Phone number must start with 0 followed by 7, 8, or 9 (e.g., 09060934076, 08012345678, 07012345678).');
                    return;
                }
            } else if (category === 'tv') {
                if (!tvProvider) {
                    showError('Please select a TV provider');
                    return;
                }
                if (!smartCard) {
                    showError('Please enter your smart card number');
                    return;
                }
            } else if (category === 'electricity') {
                if (!electricityProvider) {
                    showError('Please select an electricity provider');
                    return;
                }
                if (!smartCard) {
                    showError('Please enter your meter number');
                    return;
                }
            }

            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
            submitBtn.disabled = true;

            try {
                const payload = {
                    category: category,
                    phone_number: formattedPhone,
                    network: network,
                    tv_provider: tvProvider,
                    electricity_provider: electricityProvider,
                    smart_card: smartCard
                };

                // For airtime, include amount
                if (category === 'airtime') {
                    payload.amount = amount;
                }

                // For data bundles, include bundle details (no amount field)
                if (category === 'data') {
                    payload.bundle_item_code = bundleItemCode;
                    payload.bundle_biller_code = bundleBillerCode;
                    payload.bundle_cost_price = parseFloat(bundleCostPrice);
                    payload.bundle_name = bundleName;
                }

                const response = await fetch('/cardswaphubs/api/bills/pay.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (!data.success) {
                    showError(data.message || 'Bill payment failed');
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    return;
                }

                showSuccess('Bill payment successful! Your transaction has been processed.');
                setTimeout(() => {
                    window.location.href = '/cardswaphubs/dashboard.php';
                }, 2000);

            } catch (error) {
                console.error('Error:', error);
                showError('An error occurred. Please try again.');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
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
            successDiv.textContent = message;
            successDiv.classList.remove('hidden');
            document.getElementById('errorMessage').classList.add('hidden');
        }
        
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
                                <div class="p-4 hover:bg-gray-50 cursor-pointer ${!notif.is_read ? 'bg-blue-50' : ''}" onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
                                    <div class="flex items-start">
                                        <div class="w-10 h-10 rounded-lg ${notif.type === 'success' ? 'bg-green-100 text-green-600' : notif.type === 'error' ? 'bg-red-100 text-red-600' : notif.type === 'warning' ? 'bg-yellow-100 text-yellow-600' : 'bg-blue-100 text-blue-600'} flex items-center justify-center mr-3 flex-shrink-0">
                                            <i class="fas ${notif.type === 'success' ? 'fa-check-circle' : notif.type === 'error' ? 'fa-exclamation-circle' : notif.type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'}"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="font-semibold text-gray-800 text-sm">${notif.title}</p>
                                            <p class="text-gray-600 text-xs mt-1">${notif.message}</p>
                                            <p class="text-gray-400 text-xs mt-1">${new Date(notif.created_at).toLocaleString()}</p>
                                        </div>
                                        ${!notif.is_read ? '<div class="w-2 h-2 bg-blue-600 rounded-full ml-2 flex-shrink-0"></div>' : ''}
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
    </script>
</body>
</html>