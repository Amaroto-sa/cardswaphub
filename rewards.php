<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

$rewardPoints = getUserRewardPoints($userId);

// Get reward points history
$stmt = $db->prepare("
    SELECT * FROM reward_points 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$userId]);
$pointsHistory = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reward Points - CardSwapHub</title>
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

        .points-earned {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .points-spent {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .points-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .history-item {
            transition: all 0.3s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .history-item:hover {
            background: #f8fafc;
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

        .tier-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .tier-bronze {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .tier-silver {
            background: #e5e7eb;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .tier-gold {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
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
        <!-- Main Points Display -->
        <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 mb-6 md:mb-8 text-center card-hover">
            <div class="flex flex-col md:flex-row md:items-center md:justify-center gap-4 md:gap-6 mb-6 md:mb-8">
                <div class="feature-icon bg-yellow-100 text-yellow-600 mx-auto md:mx-0">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="text-center md:text-left">
                    <h1 class="text-2xl md:text-3xl font-black mb-2">Reward Points</h1>
                    <p class="text-gray-600 text-sm md:text-base">Earn points with every transaction and referral!</p>
                </div>
            </div>
            
            <div class="flex items-center justify-center mb-6 md:mb-8">
                <div class="text-center">
                    <p class="text-4xl md:text-6xl font-black gradient-text mb-2"><?php echo number_format($rewardPoints); ?></p>
                    <p class="text-gray-600 text-base md:text-lg">Available Points</p>
                    <div class="mt-2">
                        <span class="tier-badge <?php 
                            if ($rewardPoints >= 5000) echo 'tier-gold';
                            elseif ($rewardPoints >= 1000) echo 'tier-silver';
                            else echo 'tier-bronze';
                        ?>">
                            <?php 
                                if ($rewardPoints >= 5000) echo '🏆 Gold Tier';
                                elseif ($rewardPoints >= 1000) echo '🥈 Silver Tier';
                                else echo '🥉 Bronze Tier';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mt-6 md:mt-8">
                <div class="text-center p-4 md:p-6 bg-blue-50 rounded-xl border border-blue-100">
                    <div class="feature-icon bg-blue-100 text-blue-600 mx-auto mb-3 md:mb-4">
                        <i class="fas fa-gift"></i>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base">Points Value</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-800"><?php echo formatCurrency($rewardPoints * 0.1); ?></p>
                </div>
                
                <div class="text-center p-4 md:p-6 bg-green-50 rounded-xl border border-green-100">
                    <div class="feature-icon bg-green-100 text-green-600 mx-auto mb-3 md:mb-4">
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base">Your Tier</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-800">
                        <?php 
                            if ($rewardPoints >= 5000) echo 'Gold';
                            elseif ($rewardPoints >= 1000) echo 'Silver';
                            else echo 'Bronze';
                        ?>
                    </p>
                </div>
                
                <div class="text-center p-4 md:p-6 bg-purple-50 rounded-xl border border-purple-100">
                    <div class="feature-icon bg-purple-100 text-purple-600 mx-auto mb-3 md:mb-4">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <p class="text-gray-600 text-sm md:text-base">Next Tier</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-800">
                        <?php 
                            if ($rewardPoints >= 5000) echo 'Max Level';
                            elseif ($rewardPoints >= 1000) echo number_format(5000 - $rewardPoints).' to Gold';
                            else echo number_format(1000 - $rewardPoints).' to Silver';
                        ?>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 md:gap-8">
            <!-- How to Earn Points -->
            <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                <div class="flex items-center gap-3 mb-6 md:mb-8">
                    <div class="feature-icon bg-yellow-100 text-yellow-600">
                        <i class="fas fa-medal"></i>
                    </div>
                    <div>
                        <h3 class="text-xl md:text-2xl font-bold text-gray-800">How to Earn Points</h3>
                        <p class="text-gray-600 text-sm md:text-base">Multiple ways to earn rewards</p>
                    </div>
                </div>
                <div class="space-y-4 md:space-y-6">
                    <div class="flex items-center justify-between p-4 md:p-6 bg-blue-50 rounded-xl border border-blue-200">
                        <div class="flex items-center">
                            <div class="feature-icon bg-blue-100 text-blue-600 mr-4">
                                <i class="fas fa-upload"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Gift Card Submission</p>
                                <p class="text-blue-600 text-sm">Submit any gift card</p>
                            </div>
                        </div>
                        <span class="text-lg md:text-xl font-bold text-blue-600">+<?php echo POINTS_PER_SUBMISSION; ?> pts</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 md:p-6 bg-green-50 rounded-xl border border-green-200">
                        <div class="flex items-center">
                            <div class="feature-icon bg-green-100 text-green-600 mr-4">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Successful Redemption</p>
                                <p class="text-green-600 text-sm">Completed transaction</p>
                            </div>
                        </div>
                        <span class="text-lg md:text-xl font-bold text-green-600">+<?php echo POINTS_PER_REDEMPTION; ?> pts</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 md:p-6 bg-purple-50 rounded-xl border border-purple-200">
                        <div class="flex items-center">
                            <div class="feature-icon bg-purple-100 text-purple-600 mr-4">
                                <i class="fas fa-user-friends"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Refer a Friend</p>
                                <p class="text-purple-600 text-sm">When they sign up</p>
                            </div>
                        </div>
                        <span class="text-lg md:text-xl font-bold text-purple-600">+<?php echo POINTS_PER_REFERRAL; ?> pts</span>
                    </div>
                    
                    <div class="flex items-center justify-between p-4 md:p-6 bg-yellow-50 rounded-xl border border-yellow-200">
                        <div class="flex items-center">
                            <div class="feature-icon bg-yellow-100 text-yellow-600 mr-4">
                                <i class="fas fa-birthday-cake"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Birthday Bonus</p>
                                <p class="text-yellow-600 text-sm">Annual celebration</p>
                            </div>
                        </div>
                        <span class="text-lg md:text-xl font-bold text-yellow-600">+100 pts</span>
                    </div>
                </div>
                
                <!-- Referral Section -->
                <div class="mt-6 md:mt-8 pt-6 md:pt-8 border-t border-gray-200">
                    <h4 class="text-lg md:text-xl font-bold text-gray-800 mb-4">Your Referral Code</h4>
                    <div class="flex items-center justify-between p-4 md:p-6 bg-gray-50 rounded-xl border border-gray-200">
                        <div>
                            <p class="font-mono text-lg font-bold text-gray-800">CSH<?php echo $userId; ?></p>
                            <p class="text-gray-600 text-sm">Share this code with friends</p>
                        </div>
                        <button onclick="copyReferralCode()" class="gradient-bg text-white px-4 md:px-6 py-2 md:py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 glow shadow-md hover:shadow-lg">
                            <i class="fas fa-copy mr-2"></i> Copy
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Points History -->
            <div class="glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6 md:mb-8">
                    <div class="flex items-center gap-3 mb-4 md:mb-0">
                        <div class="feature-icon bg-purple-100 text-purple-600">
                            <i class="fas fa-history"></i>
                        </div>
                        <div>
                            <h3 class="text-xl md:text-2xl font-bold text-gray-800">Points History</h3>
                            <p class="text-gray-600 text-sm md:text-base">Your recent point activities</p>
                        </div>
                    </div>
                    <span class="text-gray-500 text-sm">Last 50 transactions</span>
                </div>
                
                <div class="space-y-3 max-h-96 overflow-y-auto">
                    <?php if (empty($pointsHistory)): ?>
                        <div class="text-center py-8 md:py-12">
                            <div class="w-16 h-16 md:w-20 md:h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-star text-gray-400 text-2xl"></i>
                            </div>
                            <p class="text-gray-600 text-lg mb-2">No points history yet</p>
                            <p class="text-gray-500 text-sm">Start earning points by submitting gift cards</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pointsHistory as $point): ?>
                            <div class="history-item flex items-center justify-between p-3 md:p-4 rounded-lg">
                                <div class="flex items-center">
                                    <div class="feature-icon <?php echo $point['points_type'] === 'earned' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'; ?> mr-3 md:mr-4">
                                        <i class="fas <?php echo $point['points_type'] === 'earned' ? 'fa-plus' : 'fa-minus'; ?>"></i>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800 text-sm md:text-base"><?php echo htmlspecialchars($point['description'] ?: ucfirst(str_replace('_', ' ', $point['source_type']))); ?></p>
                                        <p class="text-gray-500 text-xs md:text-sm"><?php echo formatDate($point['created_at'], 'M d, Y H:i'); ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-lg md:text-xl <?php echo $point['points_type'] === 'earned' ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo $point['points_type'] === 'earned' ? '+' : '-'; ?><?php echo number_format($point['points']); ?>
                                    </p>
                                    <span class="points-badge <?php echo $point['points_type'] === 'earned' ? 'points-earned' : 'points-spent'; ?>">
                                        <?php echo ucfirst($point['points_type']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Points Summary -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <div class="grid grid-cols-2 gap-4 text-center">
                        <div class="bg-green-50 rounded-xl p-4 border border-green-200">
                            <p class="text-2xl md:text-3xl font-bold text-green-600">
                                <?php
                                    $earned = 0;
                                    foreach($pointsHistory as $p) {
                                        if($p['points_type'] === 'earned') $earned += $p['points'];
                                    }
                                    echo number_format($earned);
                                ?>
                            </p>
                            <p class="text-gray-600 text-sm">Total Earned</p>
                        </div>
                        <div class="bg-red-50 rounded-xl p-4 border border-red-200">
                            <p class="text-2xl md:text-3xl font-bold text-red-600">
                                <?php
                                    $spent = 0;
                                    foreach($pointsHistory as $p) {
                                        if($p['points_type'] === 'spent') $spent += $p['points'];
                                    }
                                    echo number_format($spent);
                                ?>
                            </p>
                            <p class="text-gray-600 text-sm">Total Spent</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Redeem Section -->
        <div class="mt-6 md:mt-8 glass-effect rounded-2xl md:rounded-3xl p-6 md:p-8 card-hover">
            <div class="flex items-center gap-3 mb-6 md:mb-8">
                <div class="feature-icon bg-purple-100 text-purple-600">
                    <i class="fas fa-gift"></i>
                </div>
                <div>
                    <h3 class="text-xl md:text-2xl font-bold text-gray-800">Redeem Your Points</h3>
                    <p class="text-gray-600 text-sm md:text-base">Convert your points into rewards</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                <div class="text-center p-4 md:p-6 bg-blue-50 rounded-xl border-2 border-blue-200">
                    <div class="feature-icon bg-blue-100 text-blue-600 mx-auto mb-4">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <h4 class="text-lg md:text-xl font-bold text-gray-800 mb-2">Cash Bonus</h4>
                    <p class="text-gray-600 text-sm mb-4">Convert points to cash</p>
                    <p class="text-blue-600 font-bold mb-4">1,000 pts = ₦100</p>
                    <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 md:py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg <?php echo $rewardPoints >= 1000 ? '' : 'opacity-50 cursor-not-allowed'; ?>">
                        Redeem Now
                    </button>
                </div>
                
                <div class="text-center p-4 md:p-6 bg-green-50 rounded-xl border-2 border-green-200">
                    <div class="feature-icon bg-green-100 text-green-600 mx-auto mb-4">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h4 class="text-lg md:text-xl font-bold text-gray-800 mb-2">Trade Bonus</h4>
                    <p class="text-gray-600 text-sm mb-4">Extra on your next trade</p>
                    <p class="text-green-600 font-bold mb-4">500 pts = +2% Bonus</p>
                    <button class="w-full bg-green-600 hover:bg-green-700 text-white py-2 md:py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg <?php echo $rewardPoints >= 500 ? '' : 'opacity-50 cursor-not-allowed'; ?>">
                        Redeem Now
                    </button>
                </div>
                
                <div class="text-center p-4 md:p-6 bg-purple-50 rounded-xl border-2 border-purple-200">
                    <div class="feature-icon bg-purple-100 text-purple-600 mx-auto mb-4">
                        <i class="fas fa-crown"></i>
                    </div>
                    <h4 class="text-lg md:text-xl font-bold text-gray-800 mb-2">VIP Upgrade</h4>
                    <p class="text-gray-600 text-sm mb-4">Unlock premium features</p>
                    <p class="text-purple-600 font-bold mb-4">5,000 pts = VIP Status</p>
                    <button class="w-full bg-purple-600 hover:bg-purple-700 text-white py-2 md:py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 shadow-md hover:shadow-lg <?php echo $rewardPoints >= 5000 ? '' : 'opacity-50 cursor-not-allowed'; ?>">
                        Upgrade Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Safe Area -->
    <div class="h-6 md:h-0"></div>

    <script>
        function copyReferralCode() {
            const referralCode = 'CSH<?php echo $userId; ?>';
            navigator.clipboard.writeText(referralCode).then(() => {
                // Show temporary feedback
                const button = event.target;
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check mr-2"></i> Copied!';
                button.classList.remove('gradient-bg');
                button.classList.add('bg-green-600');
                
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.classList.remove('bg-green-600');
                    button.classList.add('gradient-bg');
                }, 2000);
            }).catch(err => {
                alert('Failed to copy referral code');
            });
        }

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
