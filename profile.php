<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get user profile
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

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
    <title>Profile - CardSwapHub</title>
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

        .bank-card {
            background: linear-gradient(135deg, rgba(0, 102, 255, 0.05) 0%, rgba(0, 196, 204, 0.05) 100%);
            border: 1px solid rgba(0, 102, 255, 0.2);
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

        .status-error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .floating {
            animation: floating 6s ease-in-out infinite;
        }

        @keyframes floating {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(1deg); }
        }

        /* Mobile-specific styles */
        @media (max-width: 768px) {
            .mobile-padding {
                padding-left: 1rem;
                padding-right: 1rem;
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
                min-height: 56px;
            }
            
            .card-hover:hover {
                transform: none;
            }
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border: 4px solid white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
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

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 md:py-8 relative z-10 mobile-padding">
        <!-- Header Section -->
        <div class="text-center mb-8 md:mb-12">
            <!-- User Avatar & Quick Stats -->
            <div class="flex items-center justify-center mb-6 md:mb-8">
                <div class="relative">
                    <div class="profile-avatar rounded-full gradient-bg p-1">
                        <div class="w-full h-full rounded-full bg-white flex items-center justify-center overflow-hidden">
                            <?php if (!empty($user['profile_picture'])): ?>
                                <img src="/cardswaphubs/uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fas fa-user text-gray-400 text-4xl"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="absolute -bottom-2 -right-2 w-10 h-10 bg-green-500 rounded-full flex items-center justify-center border-4 border-white shadow-lg">
                        <i class="fas fa-check text-white text-sm"></i>
                    </div>
                </div>
            </div>

            <h1 class="text-3xl md:text-5xl font-black mb-4 mobile-text-center">
                User <span class="gradient-text">Profile</span>
            </h1>
            <p class="text-base md:text-xl text-gray-600 max-w-2xl mx-auto leading-relaxed mobile-text-center">
                Manage your account settings, security, and payment information
            </p>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 md:gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6 md:space-y-8">
                <!-- Profile Settings Card -->
                <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                    <div class="flex items-center justify-between mb-6 md:mb-8">
                        <div class="flex items-center gap-3">
                            <div class="feature-icon bg-blue-100 text-blue-600">
                                <i class="fas fa-user-cog"></i>
                            </div>
                            <div>
                                <h3 class="text-xl md:text-2xl font-bold text-gray-800">Profile Settings</h3>
                                <p class="text-gray-600 text-sm md:text-base">Update your personal information</p>
                            </div>
                        </div>
                        <div class="w-3 h-3 bg-green-400 rounded-full animate-pulse"></div>
                    </div>

                    <!-- Profile Picture Section -->
                    <div class="mb-6 md:mb-8 pb-6 md:pb-8 border-b border-gray-200">
                        <label class="block text-gray-700 text-sm font-bold mb-4 flex items-center">
                            <i class="fas fa-camera text-blue-500 mr-2"></i>Profile Picture
                        </label>
                        <div class="flex items-center gap-4 md:gap-6 mobile-stack">
                            <div class="flex-shrink-0">
                                <div class="w-20 h-20 md:w-28 md:h-28 rounded-full gradient-bg p-1">
                                    <div class="w-full h-full rounded-full bg-gray-100 flex items-center justify-center overflow-hidden">
                                        <?php if (!empty($user['profile_picture'])): ?>
                                            <img src="/cardswaphubs/uploads/profiles/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-user text-gray-400 text-xl md:text-3xl"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-1">
                                <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="hidden">
                                <button type="button" onclick="document.getElementById('profile_picture').click()"
                                    class="bg-white border border-gray-300 text-gray-700 px-4 md:px-6 py-3 rounded-lg hover:bg-gray-50 transition-all duration-300 transform hover:scale-105 shadow-sm hover:shadow-md mobile-full">
                                    <i class="fas fa-cloud-upload-alt mr-2"></i>
                                    <?php echo !empty($user['profile_picture']) ? 'Change Picture' : 'Upload Picture'; ?>
                                </button>
                                <p class="text-xs text-gray-500 mt-2">JPG, PNG or GIF (Max 5MB)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Form -->
                    <form id="profileForm" class="space-y-6">
                        <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 md:px-6 py-3 md:py-4 rounded-xl text-sm md:text-base"></div>
                        <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 md:px-6 py-3 md:py-4 rounded-xl text-sm md:text-base"></div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="first_name">
                                    <i class="fas fa-user text-blue-500 mr-2"></i>First Name
                                </label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required
                                    class="input-style w-full px-4 py-3 rounded-lg"
                                    placeholder="Enter your first name">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="last_name">
                                    <i class="fas fa-user text-blue-500 mr-2"></i>Last Name
                                </label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required
                                    class="input-style w-full px-4 py-3 rounded-lg"
                                    placeholder="Enter your last name">
                            </div>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="email">
                                <i class="fas fa-envelope text-yellow-500 mr-2"></i>Email
                            </label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled
                                class="input-style w-full px-4 py-3 rounded-lg bg-gray-100 text-gray-600">
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="phone_number">
                                <i class="fas fa-phone text-green-500 mr-2"></i>Phone Number
                            </label>
                            <input type="tel" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>"
                                class="input-style w-full px-4 py-3 rounded-lg"
                                placeholder="Enter your phone number">
                        </div>

                        <button type="submit" class="w-full gradient-bg text-white py-4 px-4 rounded-xl font-bold text-base md:text-lg transition-all duration-300 transform hover:scale-[1.02] glow shadow-lg hover:shadow-xl">
                            <i class="fas fa-save mr-2"></i> Update Profile
                        </button>
                    </form>
                </div>

                <!-- Password Change Card -->
                <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                    <div class="flex items-center gap-3 mb-6 md:mb-8">
                        <div class="feature-icon bg-green-100 text-green-600">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800">Change Password</h3>
                            <p class="text-gray-600 text-sm md:text-base">Update your password regularly</p>
                        </div>
                    </div>

                    <form id="passwordForm" class="space-y-6">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="current_password">
                                <i class="fas fa-key text-yellow-500 mr-2"></i>Current Password
                            </label>
                            <input type="password" id="current_password" name="current_password" required
                                class="input-style w-full px-4 py-3 rounded-lg"
                                placeholder="Enter current password">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="new_password">
                                    <i class="fas fa-lock text-green-500 mr-2"></i>New Password
                                </label>
                                <input type="password" id="new_password" name="new_password" required minlength="8"
                                    class="input-style w-full px-4 py-3 rounded-lg"
                                    placeholder="Enter new password">
                            </div>
                            <div>
                                <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="confirm_new_password">
                                    <i class="fas fa-lock text-green-500 mr-2"></i>Confirm Password
                                </label>
                                <input type="password" id="confirm_new_password" name="confirm_new_password" required minlength="8"
                                    class="input-style w-full px-4 py-3 rounded-lg"
                                    placeholder="Confirm new password">
                            </div>
                        </div>

                        <button type="submit" class="w-full bg-green-600 text-white py-4 px-4 rounded-xl font-bold text-base md:text-lg transition-all duration-300 transform hover:scale-[1.02] hover:bg-green-700 shadow-lg hover:shadow-xl">
                            <i class="fas fa-key mr-2"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6 md:space-y-8">
                <!-- 2FA Card -->
                <div class="glass-effect rounded-2xl p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="feature-icon bg-purple-100 text-purple-600">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-800">Two-Factor Authentication</h3>
                            <p class="text-gray-600 text-sm">Enhanced account security</p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-700">Status</span>
                            <span class="<?php echo $user['two_factor_enabled'] ? 'text-green-600 font-bold' : 'text-yellow-600 font-bold'; ?>">
                                <?php echo $user['two_factor_enabled'] ? 'Enabled' : 'Disabled'; ?>
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">
                            <?php echo $user['two_factor_enabled'] ? 'Your account is protected with 2FA.' : 'Add an extra layer of security to your account.'; ?>
                        </p>
                        <a href="setup-2fa.php" class="w-full gradient-bg text-white py-3 px-4 rounded-lg font-semibold transition-all duration-300 transform hover:scale-[1.02] glow shadow-md hover:shadow-lg block text-center">
                            <i class="fas fa-cog mr-2"></i>
                            <?php echo $user['two_factor_enabled'] ? 'Manage 2FA' : 'Setup 2FA'; ?>
                        </a>
                    </div>
                </div>

                <!-- Account Info Card -->
                <div class="glass-effect rounded-2xl p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="feature-icon bg-blue-100 text-blue-600">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-800">Account Stats</h3>
                            <p class="text-gray-600 text-sm">Your account overview</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-gray-200">
                            <span class="text-gray-700">Member Since</span>
                            <span class="text-gray-900 font-semibold"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-200">
                            <span class="text-gray-700">Account Type</span>
                            <span class="text-green-600 font-semibold">Verified</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-gray-700">Last Login</span>
                            <span class="text-gray-900 font-semibold">Recently</span>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="glass-effect rounded-2xl p-6 card-hover">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="feature-icon bg-yellow-100 text-yellow-600">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <div>
                            <h3 class="text-lg md:text-xl font-bold text-gray-800">Quick Actions</h3>
                            <p class="text-gray-600 text-sm">Quick access to features</p>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <a href="/cardswaphubs/dashboard.php" class="flex items-center p-3 rounded-lg bg-gray-50 hover:bg-gray-100 transition-all duration-300 border border-gray-200">
                            <i class="fas fa-tachometer-alt text-blue-600 w-6"></i>
                            <span class="ml-3 text-gray-800 font-medium">Dashboard</span>
                        </a>
                        <a href="/cardswaphubs/submit-giftcard.php" class="flex items-center p-3 rounded-lg bg-gray-50 hover:bg-gray-100 transition-all duration-300 border border-gray-200">
                            <i class="fas fa-gift text-green-600 w-6"></i>
                            <span class="ml-3 text-gray-800 font-medium">Sell Gift Card</span>
                        </a>
                        <a href="/cardswaphubs/transactions.php" class="flex items-center p-3 rounded-lg bg-gray-50 hover:bg-gray-100 transition-all duration-300 border border-gray-200">
                            <i class="fas fa-history text-purple-600 w-6"></i>
                            <span class="ml-3 text-gray-800 font-medium">Transaction History</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bank Accounts Section -->
        <div class="mt-8 md:mt-12">
            <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 md:mb-8">
                    <div class="flex items-center gap-3 mb-4 md:mb-0">
                        <div class="feature-icon bg-yellow-100 text-yellow-600">
                            <i class="fas fa-university"></i>
                        </div>
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800">Bank Accounts</h3>
                            <p class="text-gray-600 text-sm md:text-base">Manage your payment methods</p>
                        </div>
                    </div>
                    <button onclick="showAddBankForm()" class="gradient-bg text-white px-6 py-3 rounded-xl font-semibold transition-all duration-300 transform hover:scale-105 glow shadow-md hover:shadow-lg mobile-full md:w-auto">
                        <i class="fas fa-plus mr-2"></i> Add Bank Account
                    </button>
                </div>

                <!-- Add Bank Form -->
                <div id="addBankForm" class="hidden mb-6 md:mb-8 p-4 md:p-6 glass-effect rounded-xl border-2 border-blue-200 bg-blue-50">
                    <form id="bankAccountForm" class="space-y-4 md:space-y-6">
                        <!-- SELECT BANK -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="bank_code">
                                <i class="fas fa-building text-blue-500 mr-2"></i>Select Bank
                            </label>
                            <select id="bank_code" name="bank_code" required
                                class="input-style w-full px-4 py-3 rounded-lg">
                                <option value="">Loading banks...</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-info-circle mr-1"></i>
                                Banks are fetched from Paystack API
                            </p>
                        </div>

                        <!-- ACCOUNT NUMBER -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center" for="account_number">
                                <i class="fas fa-credit-card text-green-500 mr-2"></i>Account Number
                            </label>
                            <input
                                type="text"
                                maxlength="10"
                                id="account_number"
                                name="account_number"
                                required
                                class="input-style w-full px-4 py-3 rounded-lg"
                                placeholder="Enter 10-digit account number">
                        </div>

                        <!-- AUTO VERIFIED NAME -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-3 flex items-center">
                                <i class="fas fa-user-check text-purple-500 mr-2"></i>Account Holder Name
                            </label>
                            <input
                                type="text"
                                id="account_holder_name"
                                class="input-style w-full px-4 py-3 rounded-lg bg-gray-100 text-gray-600"
                                readonly
                                placeholder="Auto-filled after verification">
                        </div>

                        <!-- STATUS -->
                        <div id="verifyStatus" class="text-sm mt-1"></div>

                        <!-- BUTTONS -->
                        <div class="flex gap-3 mobile-stack">
                            <button type="submit" id="addBankBtn" disabled
                                class="bg-green-600 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 hover:bg-green-700 shadow-md opacity-50 cursor-not-allowed mobile-full">
                                <i class="fas fa-check mr-2"></i> Add Account
                            </button>

                            <button type="button" onclick="hideAddBankForm()"
                                class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 hover:bg-gray-300 mobile-full">
                                <i class="fas fa-times mr-2"></i> Cancel
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bank Accounts List -->
                <div class="space-y-4">
                    <?php if (empty($bankAccounts)): ?>
                        <div class="text-center py-8 md:py-12">
                            <div class="w-16 h-16 md:w-24 md:h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-university text-gray-400 text-2xl md:text-3xl"></i>
                            </div>
                            <p class="text-gray-600 text-lg mb-2">No bank accounts added yet</p>
                            <p class="text-gray-500 text-sm">Add your first bank account to receive payments</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($bankAccounts as $account): ?>
                            <?php 
                                $accountDetails = getMaskedBankAccountDetails($account);
                                $isCorrupted = $accountDetails['is_corrupted'];
                            ?>
                            <div class="bank-card rounded-xl p-4 md:p-6 card-hover <?php echo $isCorrupted ? 'border-2 border-red-300 bg-red-50' : ''; ?>">
                                <?php if ($isCorrupted): ?>
                                    <div class="mb-4 p-3 bg-red-100 border border-red-300 rounded-lg">
                                        <p class="text-red-700 text-sm flex items-center">
                                            <i class="fas fa-exclamation-triangle mr-2"></i>
                                            <strong>Encryption Error:</strong> This account needs to be re-added. Please delete and add it again.
                                        </p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                                    <div class="flex items-center gap-3 md:gap-4 mb-4 md:mb-0">
                                        <div class="w-10 h-10 md:w-12 md:h-12 gradient-bg rounded-lg flex items-center justify-center">
                                            <i class="fas fa-university text-white text-lg"></i>
                                        </div>
                                        <div>
                                            <p class="font-bold text-gray-800 text-base md:text-lg"><?php echo htmlspecialchars($account['bank_name']); ?></p>
                                            <p class="text-gray-600"><?php echo $accountDetails['masked']; ?></p>
                                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($account['account_holder_name']); ?></p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col space-y-2">
                                        <div class="flex flex-wrap gap-2">
                                            <?php if ($account['is_default']): ?>
                                                <span class="status-badge status-info text-xs">
                                                    <i class="fas fa-star mr-1"></i> Default
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($account['is_verified'] && !$isCorrupted): ?>
                                                <span class="status-badge status-success text-xs">
                                                    <i class="fas fa-check mr-1"></i> Verified
                                                </span>
                                            <?php elseif ($isCorrupted): ?>
                                                <span class="status-badge status-error text-xs">
                                                    <i class="fas fa-times mr-1"></i> Error
                                                </span>
                                            <?php else: ?>
                                                <span class="status-badge status-warning text-xs">
                                                    <i class="fas fa-clock mr-1"></i> Pending
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <button onclick="deleteBankAccount(<?php echo $account['id']; ?>)" 
                                            class="bg-red-600 hover:bg-red-700 text-white px-3 md:px-4 py-2 rounded-lg text-sm font-semibold transition-all duration-300 shadow-sm hover:shadow-md">
                                            <i class="fas fa-trash mr-1"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Safe Area -->
    <div class="h-6 md:h-0"></div>

    <script>
        // All JavaScript functionality remains exactly the same
        // Only design has been updated
        
        // Load banks from API
        async function loadBanks() {
            const bankSelect = document.getElementById('bank_code');
            bankSelect.innerHTML = '<option value="">Loading banks...</option>';
            
            try {
                const response = await fetch('/cardswaphubs/api/banks/list.php');
                const data = await response.json();
                
                if (data.success && data.data && data.data.length > 0) {
                    bankSelect.innerHTML = '<option value="">Select Bank</option>';
                    data.data.forEach(bank => {
                        const option = document.createElement('option');
                        option.value = bank.code;
                        option.textContent = bank.name;
                        bankSelect.appendChild(option);
                    });
                } else {
                    loadFallbackBanks();
                }
            } catch (error) {
                console.error('Error loading banks:', error);
                loadFallbackBanks();
            }
        }
        
        // Fallback banks list
        function loadFallbackBanks() {
            const bankSelect = document.getElementById('bank_code');
            const fallbackBanks = [
                {code: '044', name: 'Access Bank'},
                {code: '023', name: 'Citibank'},
                {code: '070', name: 'Ecobank Nigeria'},
                {code: '011', name: 'First Bank of Nigeria'},
                {code: '214', name: 'First City Monument Bank'},
                {code: '058', name: 'Guaranty Trust Bank'},
                {code: '030', name: 'Heritage Bank'},
                {code: '082', name: 'Keystone Bank'},
                {code: '101', name: 'Providus Bank'},
                {code: '076', name: 'Polaris Bank'},
                {code: '221', name: 'Stanbic IBTC Bank'},
                {code: '068', name: 'Standard Chartered Bank'},
                {code: '232', name: 'Sterling Bank'},
                {code: '032', name: 'Union Bank of Nigeria'},
                {code: '033', name: 'United Bank For Africa'},
                {code: '215', name: 'Unity Bank'},
                {code: '035', name: 'Wema Bank'},
                {code: '057', name: 'Zenith Bank'}
            ];
            
            bankSelect.innerHTML = '<option value="">Select Bank</option>';
            fallbackBanks.forEach(bank => {
                const option = document.createElement('option');
                option.value = bank.code;
                option.textContent = bank.name;
                bankSelect.appendChild(option);
            });
        }
        
        // Card animation
        document.addEventListener('DOMContentLoaded', () => {
            loadBanks();
            
            const cards = document.querySelectorAll('.card-hover');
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

        // Show/hide add bank form
        function showAddBankForm() {
            document.getElementById('addBankForm').classList.remove('hidden');
        }

        function hideAddBankForm() {
            document.getElementById('addBankForm').classList.add('hidden');
            document.getElementById('bankAccountForm').reset();
            document.getElementById('verifyStatus').innerHTML = '';
            document.getElementById('account_holder_name').value = '';
            document.getElementById('addBankBtn').disabled = true;
        }

        // Profile update
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = {
                first_name: document.getElementById('first_name').value,
                last_name: document.getElementById('last_name').value,
                phone_number: document.getElementById('phone_number').value
            };

            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Updating...';
            submitBtn.disabled = true;

            try {
                const response = await fetch('/cardswaphubs/api/user/profile.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                const errorDiv = document.getElementById('errorMessage');
                const successDiv = document.getElementById('successMessage');

                errorDiv.classList.add('hidden');
                successDiv.classList.add('hidden');

                if (data.success) {
                    successDiv.textContent = data.message;
                    successDiv.classList.remove('hidden');
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                const errorDiv = document.getElementById('errorMessage');
                errorDiv.textContent = 'An error occurred';
                errorDiv.classList.remove('hidden');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // Profile picture upload
        document.getElementById('profile_picture').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;

            const formData = new FormData();
            formData.append('profile_picture', file);

            try {
                const response = await fetch('/cardswaphubs/api/user/upload-profile-picture.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('An error occurred');
            }
        });

        // Password change
        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_new_password').value;

            if (newPassword !== confirmPassword) {
                alert('New passwords do not match');
                return;
            }

            const formData = {
                current_password: document.getElementById('current_password').value,
                new_password: newPassword
            };

            const submitBtn = e.target.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Changing...';
            submitBtn.disabled = true;

            try {
                const response = await fetch('/cardswaphubs/api/user/change-password.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    alert('Password changed successfully');
                    document.getElementById('passwordForm').reset();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('An error occurred');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });

        // AUTO VERIFY WITH PAYSTACK
        document.getElementById('account_number').addEventListener('keyup', async () => {
            const accountNumber = document.getElementById('account_number').value.trim();
            const bankCode = document.getElementById('bank_code').value;
            const statusDiv = document.getElementById('verifyStatus');
            const addBtn = document.getElementById('addBankBtn');
            const nameField = document.getElementById('account_holder_name');

            addBtn.disabled = true;
            addBtn.classList.add('opacity-50', 'cursor-not-allowed');
            statusDiv.innerHTML = '';
            nameField.value = '';

            if (accountNumber.length !== 10 || bankCode === '') {
                return;
            }

            statusDiv.innerHTML = '<span class="text-yellow-600"><i class="fas fa-spinner fa-spin"></i> Verifying...</span>';

            try {
                const response = await fetch('/cardswaphubs/api/user/verify_account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        account_number: accountNumber,
                        bank_code: bankCode
                    })
                });

                const data = await response.json();

                if (data.success) {
                    nameField.value = data.data.account_name;
                    statusDiv.innerHTML =
                        '<span class="text-green-600 font-semibold"><i class="fas fa-check-circle"></i> Account Verified</span>';

                    addBtn.disabled = false;
                    addBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                } else {
                    statusDiv.innerHTML =
                        '<span class="text-red-600 font-semibold"><i class="fas fa-times-circle"></i> ' + data.message + '</span>';
                }

            } catch (err) {
                statusDiv.innerHTML = '<span class="text-red-600">Verification Error</span>';
            }
        });

        // SUBMIT ADD BANK ACCOUNT
        document.getElementById('bankAccountForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const bankCode = document.getElementById('bank_code').value;
            const bankName = document.querySelector('#bank_code option:checked').textContent;

            const formData = {
                bank_code: bankCode,
                bank_name: bankName,
                account_number: document.getElementById('account_number').value,
                account_holder_name: document.getElementById('account_holder_name').value,
                is_default: false
            };

            const submitBtn = document.getElementById('addBankBtn');
            const original = submitBtn.innerHTML;

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Adding...';
            submitBtn.disabled = true;

            try {
                const response = await fetch('/cardswaphubs/api/user/bank_account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }

            } catch (err) {
                alert('An error occurred');
            } finally {
                submitBtn.innerHTML = original;
                submitBtn.disabled = false;
            }
        });

        // DELETE BANK ACCOUNT
        async function deleteBankAccount(accountId) {
            if (!confirm('Are you sure you want to delete this bank account? This action cannot be undone.')) {
                return;
            }

            try {
                const response = await fetch('/cardswaphubs/api/user/bank_account.php', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ account_id: accountId })
                });

                const data = await response.json();

                if (data.success) {
                    alert('Bank account deleted successfully');
                    location.reload();
                } else {
                    alert(data.message || 'Failed to delete bank account');
                }
            } catch (err) {
                alert('An error occurred while deleting the bank account');
                console.error(err);
            }
        }
    </script>
</body>
</html>