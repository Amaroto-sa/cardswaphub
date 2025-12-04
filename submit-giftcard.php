<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();

// Get gift card types (excluding custom ones - those are handled separately)
$stmt = $db->prepare("SELECT * FROM gift_card_types WHERE is_active = TRUE AND (is_custom IS NULL OR is_custom = FALSE)");
$stmt->execute();
$giftCardTypes = $stmt->fetchAll();

// Get supported currencies
$stmt = $db->prepare("SELECT * FROM supported_currencies WHERE is_active = TRUE ORDER BY name");
$stmt->execute();
$currencies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Gift Card - CardSwapHub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0066ff;
            --primary-dark: #0052cc;
            --secondary: #00c4cc;
            --accent: #ff6b6b;
            --dark: #0f172a;
            --light: #ffffff;
            --gradient: linear-gradient(135deg, #0066ff 0%, #00c4cc 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px rgba(0, 102, 255, 0.1);
        }

        .gradient-text {
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .gradient-bg {
            background: var(--gradient);
        }

        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .card-hover:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 102, 255, 0.15);
            border-color: rgba(0, 102, 255, 0.2);
        }

        .glow {
            box-shadow: 0 0 30px rgba(0, 102, 255, 0.3);
        }

        .input-style {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #e2e8f0;
            color: #1e293b;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .input-style:focus {
            outline: none;
            border-color: #0066ff;
            box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.1);
            background: white;
        }

        .file-upload {
            border: 3px dashed #cbd5e1;
            background: rgba(248, 250, 252, 0.8);
            transition: all 0.3s ease;
        }

        .file-upload:hover {
            border-color: #0066ff;
            background: rgba(0, 102, 255, 0.05);
        }

        .file-upload.dragover {
            border-color: #0066ff;
            background: rgba(0, 102, 255, 0.1);
        }

        .floating {
            animation: floating 6s ease-in-out infinite;
        }

        @keyframes floating {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.8; }
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .status-success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .status-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .custom-select {
            position: relative;
        }

        .select-selected {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 1rem 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .select-selected:hover {
            border-color: #0066ff;
        }

        .select-selected:after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 1.25rem;
            transition: transform 0.3s ease;
            color: #64748b;
        }

        .select-selected.select-arrow-active:after {
            transform: rotate(180deg);
        }

        .select-items {
            position: absolute;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            top: 100%;
            left: 0;
            right: 0;
            z-index: 99;
            max-height: 300px;
            overflow-y: auto;
            margin-top: 0.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .select-items div {
            padding: 1rem 1.25rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .select-items div:last-child {
            border-bottom: none;
        }

        .select-items div:hover {
            background: #f8fafc;
        }

        .select-hide {
            display: none;
        }

        .card-brand-logo {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-weight: bold;
            font-size: 16px;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .card-type-btn {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .card-type-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .card-type-btn.active {
            background: linear-gradient(135deg, #0066ff 0%, #00c4cc 100%);
            color: white;
            border-color: transparent;
        }

        .progress-bar {
            height: 6px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient);
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .step-indicator {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #64748b;
            transition: all 0.3s ease;
        }

        .step-indicator.active {
            background: var(--gradient);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 102, 255, 0.3);
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }

        /* Mobile-specific styles */
        @media (max-width: 768px) {
            .mobile-padding {
                padding-left: 1rem;
                padding-right: 1rem;
            }
            
            .mobile-margin {
                margin-left: 1rem;
                margin-right: 1rem;
            }
            
            .mobile-text-center {
                text-align: center;
            }
            
            .mobile-stack {
                flex-direction: column;
            }
            
            .mobile-full {
                width: 100%;
            }
        }

        /* Touch-friendly improvements */
        @media (max-width: 1024px) {
            .input-style, .select-selected, button {
                min-height: 56px; /* Better touch targets */
            }
            
            .card-hover:hover {
                transform: none; /* Disable hover effects on touch devices */
            }
            
            .select-items div {
                min-height: 60px; /* Larger touch targets for dropdown */
            }
        }
    </style>
</head>
<body class="text-gray-800">
    <!-- Animated Background Elements -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-20 -right-20 w-80 h-80 bg-blue-200/30 rounded-full blur-3xl floating" style="animation-delay: 0s;"></div>
        <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-cyan-200/30 rounded-full blur-3xl floating" style="animation-delay: 2s;"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-96 h-96 bg-purple-200/20 rounded-full blur-3xl floating" style="animation-delay: 4s;"></div>
    </div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 md:py-8 relative z-10 mobile-padding">
        <!-- Progress Steps - Hidden on mobile for space -->
        <div class="glass-effect rounded-2xl p-4 md:p-6 mb-6 md:mb-8 hidden md:block">
            <div class="flex items-center justify-between max-w-2xl mx-auto">
                <div class="flex items-center flex-1">
                    <div class="step-indicator active">
                        <i class="fas fa-gift"></i>
                    </div>
                    <div class="h-1 flex-1 bg-blue-200 mx-4"></div>
                    <div class="step-indicator">
                        <i class="fas fa-upload"></i>
                    </div>
                    <div class="h-1 flex-1 bg-blue-200 mx-4"></div>
                    <div class="step-indicator">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>
            <div class="flex justify-between max-w-2xl mx-auto mt-4 text-sm font-medium text-gray-600">
                <span class="text-blue-600">Card Details</span>
                <span>Upload & Review</span>
                <span>Complete</span>
            </div>
        </div>

        <!-- Mobile Progress Indicator -->
        <div class="glass-effect rounded-2xl p-4 mb-6 md:hidden">
            <div class="flex items-center justify-center space-x-2">
                <div class="step-indicator active">
                    <i class="fas fa-gift text-sm"></i>
                </div>
                <div class="text-sm font-medium text-gray-600">
                    Step 1 of 3: Card Details
                </div>
            </div>
        </div>

        <!-- Header Section -->
        <div class="text-center mb-8 md:mb-12 mobile-padding">
            <!-- Mobile-only quick stats -->
            <div class="grid grid-cols-2 gap-3 mb-6 md:hidden">
                <div class="bg-white rounded-xl p-4 text-center border border-gray-100">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-bolt text-green-600"></i>
                    </div>
                    <p class="text-xs text-gray-600">Processing</p>
                    <p class="text-lg font-bold text-gray-800">5-15min</p>
                </div>
                <div class="bg-white rounded-xl p-4 text-center border border-gray-100">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-chart-line text-blue-600"></i>
                    </div>
                    <p class="text-xs text-gray-600">Success Rate</p>
                    <p class="text-lg font-bold text-gray-800">99.8%</p>
                </div>
            </div>

            <div class="inline-flex items-center gap-3 bg-white/80 backdrop-blur-sm rounded-2xl px-4 py-3 mb-4 md:mb-6 border border-white/50 shadow-lg">
                <div class="w-10 h-10 md:w-12 md:h-12 gradient-bg rounded-xl flex items-center justify-center">
                    <i class="fas fa-rocket text-white text-sm md:text-lg"></i>
                </div>
                <div class="text-left">
                    <p class="font-bold text-gray-800 text-sm md:text-base">Instant Payout</p>
                    <p class="text-xs md:text-sm text-gray-600">Get paid in minutes</p>
                </div>
            </div>
            <h1 class="text-3xl md:text-6xl font-black mb-4 md:mb-6 mobile-text-center">
                Submit <span class="gradient-text">Gift Card</span>
            </h1>
            <p class="text-base md:text-xl text-gray-600 max-w-3xl mx-auto leading-relaxed mobile-text-center">
                Convert your gift cards to instant cash with our lightning-fast processing. 
                <span class="font-semibold text-blue-600">Best rates guaranteed!</span>
            </p>
        </div>
        
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 md:gap-8">
            <!-- Main Form -->
            <div class="lg:col-span-2">
                <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                    <div class="flex items-center gap-3 mb-6 md:mb-8">
                        <div class="w-10 h-10 md:w-12 md:h-12 gradient-bg rounded-xl flex items-center justify-center">
                            <i class="fas fa-credit-card text-white text-base md:text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-xl md:text-2xl font-bold text-gray-800">Card Information</h2>
                            <p class="text-gray-600 text-sm md:text-base">Enter your gift card details</p>
                        </div>
                    </div>

                    <form id="submitForm" enctype="multipart/form-data" class="space-y-6 md:space-y-8">
                        <!-- Messages -->
                        <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 md:px-6 py-3 md:py-4 rounded-xl text-sm md:text-base"></div>
                        <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 md:px-6 py-3 md:py-4 rounded-xl text-sm md:text-base"></div>
                        
                        <!-- Card Type Selection -->
                        <div>
                            <label class="block text-gray-700 text-base md:text-lg font-bold mb-3 md:mb-4 flex items-center">
                                <i class="fas fa-tag text-blue-500 mr-2 md:mr-3 text-sm md:text-base"></i>
                                Card Type
                                <span class="text-red-500 ml-1">*</span>
                            </label>
                            
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <button type="button" id="standardCardBtn" class="card-type-btn active p-4 rounded-xl border-2 border-blue-500 bg-blue-50 text-blue-700 font-semibold">
                                    <i class="fas fa-gift mr-2"></i> Standard Card
                                </button>
                                <button type="button" id="customCardBtn" class="card-type-btn p-4 rounded-xl border-2 border-gray-300 bg-white text-gray-700 font-semibold">
                                    <i class="fas fa-plus-circle mr-2"></i> Custom Card
                                </button>
                            </div>
                            
                            <!-- Standard Card Selection -->
                            <div id="standardCardSection">
                                <div class="custom-select">
                                    <div class="select-selected" id="giftCardSelect">
                                        <div class="flex items-center">
                                            <div id="selectedBrandLogo" class="card-brand-logo bg-gray-100 text-gray-400 border border-gray-200" style="width: 36px; height: 36px;">
                                                <i class="fas fa-gift text-sm"></i>
                                            </div>
                                            <span id="selectedBrandName" class="text-gray-700 text-sm md:text-base">Select gift card type</span>
                                        </div>
                                    </div>
                                    <div class="select-items select-hide" id="giftCardOptions">
                                        <?php foreach ($giftCardTypes as $type): 
                                            $brandColor = getBrandColor($type['name']);
                                            $brandIcon = getBrandIcon($type['name']);
                                            $region = getCardRegion($type['name']);
                                        ?>
                                            <div data-value="<?php echo $type['id']; ?>" data-name="<?php echo htmlspecialchars($type['name']); ?>" data-color="<?php echo $brandColor; ?>" data-icon="<?php echo $brandIcon; ?>">
                                                <div class="card-brand-logo" style="background: <?php echo $brandColor; ?>; color: white; width: 36px; height: 36px;">
                                                    <i class="<?php echo $brandIcon; ?> text-sm"></i>
                                                </div>
                                                <span class="text-gray-800 font-medium text-sm md:text-base flex-1 truncate"><?php echo htmlspecialchars($type['name']); ?></span>
                                                <?php if ($region): ?>
                                                    <span class="text-gray-500 text-xs ml-2 flex-shrink-0"><?php echo $region; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <select id="gift_card_type_id" name="gift_card_type_id" class="hidden">
                                        <option value="">Select gift card type</option>
                                        <?php foreach ($giftCardTypes as $type): ?>
                                            <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Custom Card Section -->
                            <div id="customCardSection" class="hidden space-y-4">
                                <div>
                                    <label class="block text-gray-700 text-sm font-semibold mb-2" for="custom_card_name">
                                        Card Name <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="custom_card_name" name="custom_card_name" 
                                        class="input-style w-full px-4 py-3 rounded-xl"
                                        placeholder="e.g., Netflix Gift Card">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="custom_currency">
                                            Currency <span class="text-red-500">*</span>
                                        </label>
                                        <select id="custom_currency" name="custom_currency" 
                                            class="input-style w-full px-4 py-3 rounded-xl">
                                            <option value="">Select currency</option>
                                            <?php foreach ($currencies as $currency): ?>
                                                <option value="<?php echo htmlspecialchars($currency['code']); ?>" 
                                                    data-symbol="<?php echo htmlspecialchars($currency['symbol'] ?? $currency['code']); ?>">
                                                    <?php echo htmlspecialchars($currency['name'] . ' (' . $currency['code'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-gray-700 text-sm font-semibold mb-2" for="custom_original_amount">
                                            Amount <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" id="custom_original_amount" name="custom_original_amount" 
                                            step="0.01" min="0" 
                                            class="input-style w-full px-4 py-3 rounded-xl"
                                            placeholder="0.00">
                                    </div>
                                </div>
                                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4">
                                    <p class="text-sm text-yellow-800">
                                        <i class="fas fa-info-circle mr-2"></i>
                                        Custom cards require admin approval. Admin will set the payout amount after review.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Currency Selection (for standard cards) -->
                        <div id="currencySelection">
                            <label class="block text-gray-700 text-base md:text-lg font-bold mb-3 md:mb-4 flex items-center" for="currency">
                                <i class="fas fa-globe text-purple-500 mr-2 md:mr-3 text-sm md:text-base"></i>
                                Currency
                                <span class="text-red-500 ml-1">*</span>
                            </label>
                            <select id="currency" name="currency" 
                                class="input-style w-full px-4 md:px-6 py-3 md:py-4 rounded-xl text-base md:text-lg"
                                onchange="updateCurrencyDisplay()">
                                <option value="">Select currency</option>
                                <?php foreach ($currencies as $currency): ?>
                                    <option value="<?php echo htmlspecialchars($currency['code']); ?>" 
                                        data-symbol="<?php echo htmlspecialchars($currency['symbol'] ?? $currency['code']); ?>"
                                        <?php echo $currency['code'] === 'USD' ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($currency['name'] . ' (' . $currency['code'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Amount -->
                        <div id="amountSection">
                            <label class="block text-gray-700 text-base md:text-lg font-bold mb-3 md:mb-4 flex items-center" for="original_amount">
                                <i class="fas fa-money-bill-wave text-green-500 mr-2 md:mr-3 text-sm md:text-base"></i>
                                Original Amount (<span id="currencyDisplay">USD</span>)
                                <span class="text-red-500 ml-1">*</span>
                            </label>
                            <div class="relative">
                                <span id="currencySymbol" class="absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-500 font-semibold text-lg">$</span>
                                <input type="number" id="original_amount" name="original_amount" step="0.01" min="0" required
                                    class="input-style w-full pl-12 pr-4 md:px-6 py-3 md:py-4 rounded-xl text-base md:text-lg font-semibold"
                                    placeholder="0.00"
                                    oninput="calculateAmount()">
                            </div>
                            
                            <!-- Exchange Rate Info -->
                            <div id="exchangeRateInfo" class="mt-4 md:mt-6 p-4 md:p-6 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl md:rounded-2xl border border-blue-100 hidden">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3 md:gap-4 mb-3">
                                            <div class="w-10 h-10 md:w-12 md:h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                                <i class="fas fa-calculator text-blue-600 text-lg md:text-xl"></i>
                                            </div>
                                            <div>
                                                <p class="text-blue-900 font-bold text-base md:text-lg">Estimated Payout</p>
                                                <p class="text-blue-700 text-sm md:text-base">Best market rate applied</p>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-3 md:gap-4 mt-3 md:mt-4">
                                            <div>
                                                <p class="text-xs md:text-sm text-blue-600 font-medium">Exchange Rate</p>
                                                <p class="text-base md:text-lg text-blue-900 font-bold" id="exchangeRate">-</p>
                                            </div>
                                            <div>
                                                <p class="text-xs md:text-sm text-blue-600 font-medium">You Receive</p>
                                                <p class="text-xl md:text-2xl text-blue-900 font-bold" id="estimatedAmount">-</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Error message will be inserted here by JavaScript if rate not found -->
                            </div>
                        </div>
                        
                        <!-- Card Code -->
                        <div>
                            <label class="block text-gray-700 text-base md:text-lg font-bold mb-3 md:mb-4 flex items-center" for="card_code">
                                <i class="fas fa-key text-yellow-500 mr-2 md:mr-3 text-sm md:text-base"></i>
                                Card Code (Optional)
                            </label>
                            <input type="text" id="card_code" name="card_code"
                                class="input-style w-full px-4 md:px-6 py-3 md:py-4 rounded-xl text-base md:text-lg"
                                placeholder="Enter gift card code if available">
                        </div>
                        
                        <!-- Card Image -->
                        <div>
                            <label class="block text-gray-700 text-base md:text-lg font-bold mb-3 md:mb-4 flex items-center" for="card_image">
                                <i class="fas fa-camera text-purple-500 mr-2 md:mr-3 text-sm md:text-base"></i>
                                Card Image (Optional)
                            </label>
                            
                            <div id="fileUploadArea" class="file-upload rounded-xl md:rounded-2xl p-4 md:p-8 text-center cursor-pointer transition-all duration-300">
                                <input type="file" id="card_image" name="card_image" accept="image/*" class="hidden">
                                <div id="uploadContent">
                                    <div class="w-16 h-16 md:w-20 md:h-20 gradient-bg rounded-xl md:rounded-2xl flex items-center justify-center mx-auto mb-3 md:mb-4 glow">
                                        <i class="fas fa-cloud-upload-alt text-white text-xl md:text-2xl"></i>
                                    </div>
                                    <p class="text-gray-800 font-bold text-base md:text-lg mb-1 md:mb-2">Upload Gift Card Photo</p>
                                    <p class="text-gray-600 text-sm mb-1">Drag & drop or click to browse</p>
                                    <p class="text-gray-500 text-xs">JPG, PNG, or GIF (Max 5MB)</p>
                                </div>
                                <div id="filePreview" class="hidden">
                                    <img id="previewImage" class="max-h-32 md:max-h-48 mx-auto rounded-xl md:rounded-2xl mb-3 md:mb-4 shadow-lg">
                                    <p id="fileName" class="text-gray-800 font-bold text-base md:text-lg"></p>
                                    <button type="button" id="removeFile" class="text-red-500 hover:text-red-700 font-medium text-xs md:text-sm mt-1 md:mt-2 transition-colors">
                                        <i class="fas fa-times mr-1 md:mr-2"></i> Remove File
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="submit" class="w-full gradient-bg text-white py-4 md:py-5 px-6 md:px-8 rounded-xl md:rounded-2xl font-bold text-base md:text-lg transition-all duration-300 transform hover:scale-[1.02] glow hover:glow shadow-lg hover:shadow-xl">
                            <i class="fas fa-paper-plane mr-2 md:mr-3"></i> Submit Gift Card
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Sidebar Info -->
            <div class="lg:col-span-2 space-y-6 md:space-y-8">
                <!-- Stats Overview - Hidden on mobile (shown in header) -->
                <div class="grid grid-cols-2 gap-4 md:gap-6 hidden md:grid">
                    <div class="glass-effect rounded-2xl p-6 card-hover text-center">
                        <div class="feature-icon bg-green-100 text-green-600 mx-auto">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h3 class="text-gray-800 font-bold text-lg mb-2">Processing Time</h3>
                        <p class="text-3xl font-black text-green-600 mb-1">5-15min</p>
                        <p class="text-gray-600 text-sm">Average verification</p>
                    </div>
                    
                    <div class="glass-effect rounded-2xl p-6 card-hover text-center">
                        <div class="feature-icon bg-blue-100 text-blue-600 mx-auto">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="text-gray-800 font-bold text-lg mb-2">Success Rate</h3>
                        <p class="text-3xl font-black text-blue-600 mb-1">99.8%</p>
                        <p class="text-gray-600 text-sm">Cards approved</p>
                    </div>
                </div>

                <!-- Quick Tips -->
                <div class="glass-effect rounded-2xl p-4 md:p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4 md:mb-6">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-lightbulb text-yellow-600 text-base md:text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-800">Quick Tips</h3>
                            <p class="text-gray-600 text-sm md:text-base">For faster processing</p>
                        </div>
                    </div>
                    <div class="space-y-3 md:space-y-4">
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-yellow-50 border border-yellow-100">
                            <i class="fas fa-check-circle text-yellow-600 mt-0.5 md:mt-1 text-sm"></i>
                            <div>
                                <p class="font-semibold text-gray-800 text-sm md:text-base">Clear Balance Visibility</p>
                                <p class="text-gray-600 text-xs md:text-sm">Ensure card balance is clearly visible</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-blue-50 border border-blue-100">
                            <i class="fas fa-check-circle text-blue-600 mt-0.5 md:mt-1 text-sm"></i>
                            <div>
                                <p class="font-semibold text-gray-800 text-sm md:text-base">Good Lighting</p>
                                <p class="text-gray-600 text-xs md:text-sm">Take photos in well-lit conditions</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 p-3 rounded-xl bg-green-50 border border-green-100">
                            <i class="fas fa-check-circle text-green-600 mt-0.5 md:mt-1 text-sm"></i>
                            <div>
                                <p class="font-semibold text-gray-800 text-sm md:text-base">Both Sides</p>
                                <p class="text-gray-600 text-xs md:text-sm">Include both front and back if possible</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Support Info -->
                <div class="glass-effect rounded-2xl p-4 md:p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4 md:mb-6">
                        <div class="w-10 h-10 md:w-12 md:h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                            <i class="fas fa-headset text-purple-600 text-base md:text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-800">24/7 Support</h3>
                            <p class="text-gray-600 text-sm md:text-base">We're here to help</p>
                        </div>
                    </div>
                    <div class="space-y-3 md:space-y-4">
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl mobile-stack">
                            <span class="text-gray-700 font-medium text-sm md:text-base">Live Chat</span>
                            <span class="status-badge status-success text-xs">
                                <i class="fas fa-circle text-[10px]"></i>
                                Available
                            </span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl mobile-stack">
                            <span class="text-gray-700 font-medium text-sm md:text-base">Email Support</span>
                            <span class="status-badge status-info text-xs">
                                <i class="fas fa-envelope"></i>
                                support@cardswaphub.com
                            </span>
                        </div>
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl mobile-stack">
                            <span class="text-gray-700 font-medium text-sm md:text-base">Response Time</span>
                            <span class="status-badge status-warning text-xs">
                                <i class="fas fa-clock"></i>
                                < 5 minutes
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Security Badge -->
                <div class="glass-effect rounded-2xl p-4 md:p-6 text-center card-hover">
                    <div class="w-12 h-12 md:w-16 md:h-16 bg-green-100 rounded-xl md:rounded-2xl flex items-center justify-center mx-auto mb-3 md:mb-4">
                        <i class="fas fa-shield-alt text-green-600 text-lg md:text-2xl"></i>
                    </div>
                    <h3 class="text-base md:text-lg font-bold text-gray-800 mb-1 md:mb-2">Bank-Level Security</h3>
                    <p class="text-gray-600 text-xs md:text-sm mb-3 md:mb-4">Your data is encrypted and secure</p>
                    <div class="flex justify-center gap-3 md:gap-4 text-xs md:text-sm text-gray-500 mobile-stack">
                        <span class="flex items-center gap-1">
                            <i class="fas fa-lock"></i>
                            SSL Encrypted
                        </span>
                        <span class="flex items-center gap-1">
                            <i class="fas fa-user-shield"></i>
                            GDPR Compliant
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Safe Area -->
    <div class="h-6 md:h-0"></div>

    <script>
        // Exchange rates with currency support
        const exchangeRates = {};
        const exchangeRatesByCurrency = {};
        <?php
        $stmt = $db->prepare("
            SELECT er.rate, er.currency, gct.id, gct.name 
            FROM exchange_rates er
            JOIN gift_card_types gct ON er.gift_card_type_id = gct.id
            WHERE er.is_active = TRUE
        ");
        $stmt->execute();
        $rates = $stmt->fetchAll();
        
        // Build PHP arrays first
        $phpExchangeRates = [];
        $phpExchangeRatesByCurrency = [];
        
        foreach ($rates as $rate) {
            $cardId = $rate['id'];
            $currency = $rate['currency'] ?? 'USD';
            $rateValue = floatval($rate['rate']);
            
            if (!isset($phpExchangeRatesByCurrency[$cardId])) {
                $phpExchangeRatesByCurrency[$cardId] = [];
            }
            $phpExchangeRatesByCurrency[$cardId][$currency] = $rateValue;
            
            // Keep backward compatibility - use USD rate or first available rate
            if ($currency === 'USD') {
                $phpExchangeRates[$cardId] = $rateValue;
            } elseif (!isset($phpExchangeRates[$cardId])) {
                // If no USD rate, use the first available rate as fallback
                $phpExchangeRates[$cardId] = $rateValue;
            }
        }
        
        // Output to JavaScript - properly convert PHP arrays to JavaScript objects
        echo "Object.assign(exchangeRates, " . json_encode($phpExchangeRates) . ");\n";
        echo "Object.assign(exchangeRatesByCurrency, " . json_encode($phpExchangeRatesByCurrency) . ");\n";
        ?>
        
        // Debug: Log exchange rates
        console.log('Exchange Rates:', exchangeRates);
        console.log('Exchange Rates By Currency:', exchangeRatesByCurrency);
        
        // Declare all variables first before using them
        let isCustomCard = false;
        const standardCardBtn = document.getElementById('standardCardBtn');
        const customCardBtn = document.getElementById('customCardBtn');
        const standardCardSection = document.getElementById('standardCardSection');
        const customCardSection = document.getElementById('customCardSection');
        const currencySelection = document.getElementById('currencySelection');
        const amountSection = document.getElementById('amountSection');
        
        // Custom Select Functionality - declare these early
        const customSelect = document.querySelector(".custom-select");
        const selectSelected = document.getElementById("giftCardSelect");
        const selectItems = document.getElementById("giftCardOptions");
        const hiddenSelect = document.getElementById("gift_card_type_id");
        
        // Card type selection
        standardCardBtn.addEventListener('click', function() {
            isCustomCard = false;
            standardCardBtn.classList.add('active', 'border-blue-500', 'bg-blue-50', 'text-blue-700');
            standardCardBtn.classList.remove('border-gray-300', 'bg-white', 'text-gray-700');
            customCardBtn.classList.remove('active', 'border-blue-500', 'bg-blue-50', 'text-blue-700');
            customCardBtn.classList.add('border-gray-300', 'bg-white', 'text-gray-700');
            standardCardSection.classList.remove('hidden');
            customCardSection.classList.add('hidden');
            currencySelection.classList.remove('hidden');
            document.getElementById('gift_card_type_id').required = true;
            document.getElementById('custom_card_name').required = false;
            document.getElementById('custom_currency').required = false;
            document.getElementById('custom_original_amount').required = false;
            document.getElementById('original_amount').required = true;
        });
        
        customCardBtn.addEventListener('click', function() {
            isCustomCard = true;
            customCardBtn.classList.add('active', 'border-blue-500', 'bg-blue-50', 'text-blue-700');
            customCardBtn.classList.remove('border-gray-300', 'bg-white', 'text-gray-700');
            standardCardBtn.classList.remove('active', 'border-blue-500', 'bg-blue-50', 'text-blue-700');
            standardCardBtn.classList.add('border-gray-300', 'bg-white', 'text-gray-700');
            standardCardSection.classList.add('hidden');
            customCardSection.classList.remove('hidden');
            currencySelection.classList.add('hidden');
            document.getElementById('gift_card_type_id').required = false;
            document.getElementById('custom_card_name').required = true;
            document.getElementById('custom_currency').required = true;
            document.getElementById('custom_original_amount').required = true;
            document.getElementById('original_amount').required = false;
        });
        
        function calculateAmount() {
            if (isCustomCard) {
                // Hide exchange rate info for custom cards
                const infoDiv = document.getElementById('exchangeRateInfo');
                if (infoDiv) infoDiv.classList.add('hidden');
                return;
            }
            
            // Check if hiddenSelect exists before using it
            if (!hiddenSelect) {
                return;
            }
            
            const cardTypeId = hiddenSelect.value;
            const currencySelect = document.getElementById('currency');
            const currency = currencySelect?.value || 'USD';
            const originalAmount = parseFloat(document.getElementById('original_amount')?.value) || 0;
            const infoDiv = document.getElementById('exchangeRateInfo');
            
            console.log('Calculating amount:', { cardTypeId, currency, originalAmount });
            
            if (cardTypeId && originalAmount > 0) {
                // Get rate for selected currency - MUST match the selected currency
                let rate = null;
                
                // First priority: exact currency match
                if (exchangeRatesByCurrency[cardTypeId] && exchangeRatesByCurrency[cardTypeId][currency]) {
                    rate = exchangeRatesByCurrency[cardTypeId][currency];
                    console.log('Found rate for currency:', currency, rate);
                } 
                // Fallback: Check legacy exchangeRates (assumes USD)
                else if (exchangeRates[cardTypeId] && currency === 'USD') {
                    rate = exchangeRates[cardTypeId];
                    console.log('Using legacy USD rate:', rate);
                }
                
                if (rate) {
                    const estimatedAmount = (originalAmount * rate).toFixed(2);
                    const currencySymbol = document.getElementById('currencySymbol')?.textContent || '$';
                    document.getElementById('exchangeRate').textContent = rate + ' NGN/' + currencySymbol;
                    document.getElementById('estimatedAmount').textContent = '₦' + estimatedAmount;
                    if (infoDiv) {
                        infoDiv.classList.remove('hidden');
                        // Remove any error message
                        const errorMsg = infoDiv.querySelector('.rate-error');
                        if (errorMsg) errorMsg.remove();
                        // Show calculation display
                        const calcDisplay = infoDiv.querySelector('.flex-1');
                        if (calcDisplay) calcDisplay.style.display = 'block';
                    }
                } else {
                    console.log('No rate found for card type:', cardTypeId, 'currency:', currency);
                    // Show error message
                    if (infoDiv) {
                        infoDiv.classList.remove('hidden');
                        // Remove existing error if any
                        const existingError = infoDiv.querySelector('.rate-error');
                        if (existingError) existingError.remove();
                        
                        // Hide the calculation display
                        const calcDisplay = infoDiv.querySelector('.flex-1');
                        if (calcDisplay) calcDisplay.style.display = 'none';
                        
                        // Add error message
                        const errorDiv = document.createElement('div');
                        errorDiv.className = 'rate-error bg-yellow-50 border border-yellow-200 rounded-lg p-3';
                        errorDiv.innerHTML = `
                            <p class="text-yellow-800 text-sm">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Exchange rate for <strong>${currency}</strong> is not set for this card type. Please contact admin or select a different currency.
                            </p>
                        `;
                        infoDiv.appendChild(errorDiv);
                    }
                }
            } else {
                if (infoDiv) {
                    infoDiv.classList.add('hidden');
                    const errorMsg = infoDiv.querySelector('.rate-error');
                    if (errorMsg) errorMsg.remove();
                }
            }
        }
        
        function updateCurrencyDisplay() {
            const currencySelect = document.getElementById('currency');
            if (!currencySelect || !currencySelect.value) return;
            
            const selectedOption = currencySelect.options[currencySelect.selectedIndex];
            const symbol = selectedOption.getAttribute('data-symbol') || selectedOption.value;
            const code = selectedOption.value;
            
            document.getElementById('currencyDisplay').textContent = code;
            document.getElementById('currencySymbol').textContent = symbol;
            calculateAmount();
        }
        
        // Initialize currency display - set USD as default if not set
        const currencySelect = document.getElementById('currency');
        if (currencySelect) {
            // If no currency is selected, default to USD
            if (!currencySelect.value) {
                const usdOption = Array.from(currencySelect.options).find(opt => opt.value === 'USD');
                if (usdOption) {
                    currencySelect.value = 'USD';
                }
            }
            // Initialize display
            updateCurrencyDisplay();
        }
        
        // Toggle dropdown
        if (selectSelected && selectItems) {
            selectSelected.addEventListener("click", function(e) {
                e.stopPropagation();
                closeAllSelect(this);
                selectItems.classList.toggle("select-hide");
                this.classList.toggle("select-arrow-active");
            });
            
            // Handle option selection
            selectItems.querySelectorAll("div").forEach(option => {
                option.addEventListener("click", function() {
                    const value = this.getAttribute("data-value");
                    const name = this.getAttribute("data-name");
                    const color = this.getAttribute("data-color");
                    const icon = this.getAttribute("data-icon");
                    
                    // Update hidden select
                    if (hiddenSelect) {
                        hiddenSelect.value = value;
                    }
                    
                    // Update displayed selection
                    document.getElementById("selectedBrandLogo").innerHTML = `<i class="${icon}"></i>`;
                    document.getElementById("selectedBrandLogo").style.background = color;
                    document.getElementById("selectedBrandName").textContent = name;
                    
                    // Close dropdown
                    selectItems.classList.add("select-hide");
                    selectSelected.classList.remove("select-arrow-active");
                    
                    // Trigger change event for amount calculation
                    calculateAmount();
                });
            });
        }
        
        // Close dropdown when clicking outside
        document.addEventListener("click", closeAllSelect);
        
        function closeAllSelect(elmnt) {
            const selectItems = document.getElementsByClassName("select-items");
            const selectSelected = document.getElementsByClassName("select-selected");
            
            for (let i = 0; i < selectItems.length; i++) {
                if (elmnt != selectItems[i] && elmnt != selectSelected[i]) {
                    selectItems[i].classList.add("select-hide");
                    selectSelected[i].classList.remove("select-arrow-active");
                }
            }
        }
        
        // File upload functionality
        const fileUploadArea = document.getElementById('fileUploadArea');
        const cardImageInput = document.getElementById('card_image');
        const uploadContent = document.getElementById('uploadContent');
        const filePreview = document.getElementById('filePreview');
        const previewImage = document.getElementById('previewImage');
        const fileName = document.getElementById('fileName');
        const removeFile = document.getElementById('removeFile');
        
        // Click to upload
        fileUploadArea.addEventListener('click', () => {
            cardImageInput.click();
        });
        
        // Drag and drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, highlight, false);
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            fileUploadArea.addEventListener(eventName, unhighlight, false);
        });
        
        function highlight() {
            fileUploadArea.classList.add('dragover');
        }
        
        function unhighlight() {
            fileUploadArea.classList.remove('dragover');
        }
        
        fileUploadArea.addEventListener('drop', handleDrop, false);
        
        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            cardImageInput.files = files;
            handleFiles(files);
        }
        
        cardImageInput.addEventListener('change', function() {
            handleFiles(this.files);
        });
        
        function handleFiles(files) {
            if (files.length > 0) {
                const file = files[0];
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        previewImage.src = e.target.result;
                        fileName.textContent = file.name;
                        uploadContent.classList.add('hidden');
                        filePreview.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert('Please select an image file (JPG, PNG, GIF)');
                }
            }
        }
        
        removeFile.addEventListener('click', function(e) {
            e.stopPropagation();
            cardImageInput.value = '';
            uploadContent.classList.remove('hidden');
            filePreview.classList.add('hidden');
        });
        
        // Form submission
        document.getElementById('submitForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData();
            
            if (isCustomCard) {
                // Custom card submission
                formData.append('is_custom', '1');
                formData.append('custom_card_name', document.getElementById('custom_card_name').value);
                formData.append('custom_currency', document.getElementById('custom_currency').value);
                formData.append('custom_original_amount', document.getElementById('custom_original_amount').value);
            } else {
                // Standard card submission
                formData.append('is_custom', '0');
                formData.append('gift_card_type_id', hiddenSelect.value);
                formData.append('original_amount', document.getElementById('original_amount').value);
                formData.append('currency', document.getElementById('currency').value || 'USD');
            }
            
            formData.append('card_code', document.getElementById('card_code').value);
            
            const cardImage = document.getElementById('card_image').files[0];
            if (cardImage) {
                formData.append('card_image', cardImage);
            }
            
            const errorDiv = document.getElementById('errorMessage');
            const successDiv = document.getElementById('successMessage');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            
            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('/cardswaphubs/api/giftcards/submit.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.textContent = data.message;
                    successDiv.classList.remove('hidden');
                    document.getElementById('submitForm').reset();
                    uploadContent.classList.remove('hidden');
                    filePreview.classList.add('hidden');
                    document.getElementById('exchangeRateInfo').classList.add('hidden');
                    
                    // Reset custom select
                    document.getElementById("selectedBrandLogo").innerHTML = '<i class="fas fa-gift"></i>';
                    document.getElementById("selectedBrandLogo").style.background = '#f3f4f6';
                    document.getElementById("selectedBrandName").textContent = 'Select gift card type';
                    hiddenSelect.value = '';
                    
                    setTimeout(() => {
                        window.location.href = '/cardswaphubs/dashboard.php';
                    }, 2000);
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // Add subtle animations to cards
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.card-hover');
            
            cards.forEach((card, index) => {
                // Stagger animation
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Mobile-specific optimizations
        document.addEventListener('DOMContentLoaded', function() {
            // Improve touch experience
            if ('ontouchstart' in window) {
                document.body.classList.add('touch-device');
                
                // Add larger touch targets for mobile
                const interactiveElements = document.querySelectorAll('button, .select-selected, .select-items div');
                interactiveElements.forEach(el => {
                    el.style.cursor = 'pointer';
                });
            }

            // Handle viewport height for mobile
            function setViewportHeight() {
                let vh = window.innerHeight * 0.01;
                document.documentElement.style.setProperty('--vh', `${vh}px`);
            }

            setViewportHeight();
            window.addEventListener('resize', setViewportHeight);
            window.addEventListener('orientationchange', setViewportHeight);
        });
    </script>
</body>
</html>

<?php
// Helper functions for brand styling (unchanged)
function getBrandColor($brandName) {
    $colors = [
        'iTunes' => '#000000',
        'Amazon' => '#FF9900',
        'Google Play' => '#4285F4',
        'Steam' => '#000000',
        'Apple Store' => '#A2AAAD',
        'Sephora' => '#E40082',
        'Walmart' => '#0071CE',
        'eBay' => '#E53238',
        'Netflix' => '#E50914',
        'Nordstrom' => '#000000',
        'Razer Gold' => '#44D62C',
        'American Express' => '#2E77BC',
    ];
    
    foreach ($colors as $brand => $color) {
        if (stripos($brandName, $brand) !== false) {
            return $color;
        }
    }
    
    return '#0066ff'; // Default blue
}

function getBrandIcon($brandName) {
    $icons = [
        'iTunes' => 'fab fa-apple',
        'Amazon' => 'fab fa-amazon',
        'Google Play' => 'fab fa-google-play',
        'Steam' => 'fab fa-steam',
        'Apple Store' => 'fab fa-apple',
        'Sephora' => 'fas fa-store',
        'Walmart' => 'fas fa-shopping-bag',
        'eBay' => 'fab fa-ebay',
        'Netflix' => 'fab fa-netflix',
        'Nordstrom' => 'fas fa-store',
        'Razer Gold' => 'fas fa-dragon',
        'American Express' => 'fab fa-cc-amex',
    ];
    
    foreach ($icons as $brand => $icon) {
        if (stripos($brandName, $brand) !== false) {
            return $icon;
        }
    }
    
    return 'fas fa-gift'; // Default icon
}

function getCardRegion($brandName) {
    if (stripos($brandName, 'US') !== false || stripos($brandName, 'USA') !== false) {
        return '🇺🇸 US';
    } elseif (stripos($brandName, 'UK') !== false) {
        return '🇬🇧 UK';
    } elseif (stripos($brandName, 'Canada') !== false || stripos($brandName, 'CA') !== false) {
        return '🇨🇦 CA';
    }
    
    return '🌍 Global';
}
?>