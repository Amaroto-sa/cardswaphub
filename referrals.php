<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

Security::requireLogin();

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];

// Get user referral code (using user ID as code)
$referralCode = 'CSH' . str_pad($userId, 6, '0', STR_PAD_LEFT);
$referralLink = APP_URL . '/register.php?ref=' . $referralCode;

// Get referral statistics
$stmt = $db->prepare("
    SELECT COUNT(*) as total_referrals, SUM(reward_points_awarded) as total_points 
    FROM referrals 
    WHERE referrer_id = ?
");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

// Get recent referrals
$stmt = $db->prepare("
    SELECT r.*, u.email as referred_email, u.first_name, u.last_name 
    FROM referrals r
    JOIN users u ON r.referred_id = u.id
    WHERE r.referrer_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$referrals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referrals - CardSwapHub</title>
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
            position: relative;
            overflow-x: hidden;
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
            z-index: -1;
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

        .referral-item {
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .referral-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .social-share {
            transition: all 0.3s ease;
        }

        .social-share:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body class="text-white">
    <!-- Floating background elements -->
    <div class="absolute -top-10 -left-10 w-64 h-40 bg-white/5 rounded-2xl transform rotate-6 floating" style="animation-delay: 0s;"></div>
    <div class="absolute -bottom-10 -right-10 w-64 h-40 bg-purple-500/10 rounded-2xl transform -rotate-6 floating" style="animation-delay: 1s;"></div>
    
    <?php include 'includes/navbar.php'; ?>
    
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 relative z-10">
        <!-- Header Section -->
        <div class="text-center mb-12">
            <h2 class="text-5xl font-black mb-4">Referral <span class="gradient-text">Program</span></h2>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Invite friends to CardSwapHub and earn <?php echo POINTS_PER_REFERRAL; ?> points for each successful referral!
            </p>
        </div>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="glass-effect rounded-2xl p-6 card-hover text-center">
                <div class="w-16 h-16 bg-blue-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-users text-blue-400 text-2xl"></i>
                </div>
                <p class="text-gray-300 text-sm mb-1">Total Referrals</p>
                <p class="text-4xl font-bold text-white"><?php echo number_format($stats['total_referrals']); ?></p>
                <p class="text-blue-400 text-xs mt-2">
                    <i class="fas fa-trending-up mr-1"></i> People joined with your code
                </p>
            </div>
            
            <div class="glass-effect rounded-2xl p-6 card-hover text-center">
                <div class="w-16 h-16 bg-purple-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-star text-purple-400 text-2xl"></i>
                </div>
                <p class="text-gray-300 text-sm mb-1">Points Earned</p>
                <p class="text-4xl font-bold text-white"><?php echo number_format($stats['total_points'] ?? 0); ?></p>
                <p class="text-purple-400 text-xs mt-2">
                    <i class="fas fa-gift mr-1"></i> Total rewards collected
                </p>
            </div>
            
            <div class="glass-effect rounded-2xl p-6 card-hover text-center">
                <div class="w-16 h-16 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-money-bill-wave text-green-400 text-2xl"></i>
                </div>
                <p class="text-gray-300 text-sm mb-1">Estimated Value</p>
                <p class="text-4xl font-bold text-white"><?php echo formatCurrency(($stats['total_points'] ?? 0) * 0.1); ?></p>
                <p class="text-green-400 text-xs mt-2">
                    <i class="fas fa-coins mr-1"></i> Points converted to cash
                </p>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Referral Code Section -->
            <div class="glass-effect rounded-2xl p-6 card-hover">
                <h3 class="text-2xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-user-friends text-blue-400 mr-3"></i>
                    Your Referral Code
                </h3>
                
                <div class="bg-white/5 rounded-xl p-6 border-2 border-dashed border-white/20 text-center mb-6">
                    <p class="text-3xl font-black text-white mb-2 font-mono"><?php echo $referralCode; ?></p>
                    <p class="text-gray-300 mb-4">Share this code with friends to earn <?php echo POINTS_PER_REFERRAL; ?> points for each successful referral!</p>
                    
                    <div class="flex flex-col sm:flex-row gap-3 justify-center">
                        <button id="copyLinkBtn" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 glow shine-effect flex items-center justify-center">
                            <i class="fas fa-link mr-2"></i> Copy Referral Link
                        </button>
                        <button id="copyCodeBtn" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 glow shine-effect flex items-center justify-center">
                            <i class="fas fa-copy mr-2"></i> Copy Code
                        </button>
                    </div>
                </div>
                
                <input type="hidden" id="referralLink" value="<?php echo htmlspecialchars($referralLink); ?>">
                <input type="hidden" id="referralCode" value="<?php echo htmlspecialchars($referralCode); ?>">
                
                <!-- Share on Social Media -->
                <div class="mt-6 pt-6 border-t border-white/10">
                    <h4 class="text-lg font-bold text-white mb-4">Share on Social Media</h4>
                    <div class="flex justify-center gap-4">
                        <button onclick="shareOnWhatsApp()" class="social-share w-12 h-12 bg-green-500/20 rounded-full flex items-center justify-center text-green-400 hover:bg-green-500/30">
                            <i class="fab fa-whatsapp text-xl"></i>
                        </button>
                        <button onclick="shareOnTelegram()" class="social-share w-12 h-12 bg-blue-500/20 rounded-full flex items-center justify-center text-blue-400 hover:bg-blue-500/30">
                            <i class="fab fa-telegram text-xl"></i>
                        </button>
                        <button onclick="shareOnTwitter()" class="social-share w-12 h-12 bg-sky-500/20 rounded-full flex items-center justify-center text-sky-400 hover:bg-sky-500/30">
                            <i class="fab fa-twitter text-xl"></i>
                        </button>
                        <button onclick="shareOnFacebook()" class="social-share w-12 h-12 bg-indigo-500/20 rounded-full flex items-center justify-center text-indigo-400 hover:bg-indigo-500/30">
                            <i class="fab fa-facebook text-xl"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- How It Works -->
            <div class="glass-effect rounded-2xl p-6 card-hover">
                <h3 class="text-2xl font-bold text-white mb-6 flex items-center">
                    <i class="fas fa-info-circle text-purple-400 mr-3"></i>
                    How It Works
                </h3>
                
                <div class="space-y-4">
                    <div class="flex items-start p-4 bg-white/5 rounded-lg">
                        <div class="w-10 h-10 bg-blue-500/20 rounded-full flex items-center justify-center mr-4 flex-shrink-0 mt-1">
                            <span class="text-blue-400 font-bold">1</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-white mb-1">Share Your Code</h4>
                            <p class="text-gray-300 text-sm">Share your unique referral code or link with friends</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start p-4 bg-white/5 rounded-lg">
                        <div class="w-10 h-10 bg-green-500/20 rounded-full flex items-center justify-center mr-4 flex-shrink-0 mt-1">
                            <span class="text-green-400 font-bold">2</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-white mb-1">Friends Sign Up</h4>
                            <p class="text-gray-300 text-sm">Your friends use your code when creating their account</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start p-4 bg-white/5 rounded-lg">
                        <div class="w-10 h-10 bg-purple-500/20 rounded-full flex items-center justify-center mr-4 flex-shrink-0 mt-1">
                            <span class="text-purple-400 font-bold">3</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-white mb-1">Earn Points</h4>
                            <p class="text-gray-300 text-sm">Get <?php echo POINTS_PER_REFERRAL; ?> points when they complete their first transaction</p>
                        </div>
                    </div>
                </div>
                
                <!-- Rewards Info -->
                <div class="mt-6 p-4 bg-gradient-to-r from-purple-500/20 to-pink-500/20 rounded-lg border border-purple-500/30">
                    <h4 class="font-bold text-white mb-2 flex items-center">
                        <i class="fas fa-gift text-purple-400 mr-2"></i>
                        Bonus Rewards
                    </h4>
                    <p class="text-gray-300 text-sm">
                        Refer 5+ friends and get an extra 500 points! Refer 10+ friends for 1,500 bonus points!
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Recent Referrals -->
        <div class="glass-effect rounded-2xl p-6 card-hover">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-white flex items-center">
                    <i class="fas fa-history text-green-400 mr-3"></i>
                    Recent Referrals
                </h3>
                <span class="text-gray-300 text-sm">Last 10 referrals</span>
            </div>
            
            <div class="space-y-3">
                <?php if (empty($referrals)): ?>
                    <div class="text-center py-8">
                        <div class="w-16 h-16 bg-gray-700/50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-user-plus text-gray-400 text-xl"></i>
                        </div>
                        <p class="text-gray-400 text-lg mb-2">No referrals yet</p>
                        <p class="text-gray-500 text-sm">Start sharing your code to earn rewards!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($referrals as $referral): ?>
                        <div class="referral-item flex items-center justify-between p-4 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-green-500/20 rounded-full flex items-center justify-center mr-4">
                                    <i class="fas fa-user text-green-400"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-white">
                                        <?php echo htmlspecialchars($referral['first_name'] . ' ' . $referral['last_name']); ?>
                                    </p>
                                    <p class="text-gray-400 text-sm"><?php echo htmlspecialchars($referral['referred_email']); ?></p>
                                    <p class="text-gray-500 text-xs"><?php echo formatDate($referral['created_at'], 'M d, Y'); ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-lg text-green-400">+<?php echo number_format($referral['reward_points_awarded']); ?> pts</p>
                                <span class="px-2 py-1 text-xs bg-green-500/20 text-green-400 rounded-full">
                                    <i class="fas fa-check mr-1"></i> Completed
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Referral Leaderboard Preview -->
        <div class="mt-8 glass-effect rounded-2xl p-6 card-hover">
            <h3 class="text-2xl font-bold text-white mb-6 flex items-center">
                <i class="fas fa-trophy text-yellow-400 mr-3"></i>
                Top Referrers This Month
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
                <div class="p-4">
                    <div class="w-16 h-16 bg-yellow-500/20 rounded-full flex items-center justify-center mx-auto mb-3 relative">
                        <i class="fas fa-crown text-yellow-400 text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-6 h-6 bg-yellow-500 rounded-full text-xs flex items-center justify-center font-bold">1</span>
                    </div>
                    <p class="font-bold text-white">James O.</p>
                    <p class="text-gray-400 text-sm">42 referrals</p>
                </div>
                <div class="p-4">
                    <div class="w-16 h-16 bg-gray-500/20 rounded-full flex items-center justify-center mx-auto mb-3 relative">
                        <i class="fas fa-medal text-gray-400 text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-6 h-6 bg-gray-500 rounded-full text-xs flex items-center justify-center font-bold">2</span>
                    </div>
                    <p class="font-bold text-white">Sarah T.</p>
                    <p class="text-gray-400 text-sm">28 referrals</p>
                </div>
                <div class="p-4">
                    <div class="w-16 h-16 bg-orange-500/20 rounded-full flex items-center justify-center mx-auto mb-3 relative">
                        <i class="fas fa-award text-orange-400 text-xl"></i>
                        <span class="absolute -top-1 -right-1 w-6 h-6 bg-orange-500 rounded-full text-xs flex items-center justify-center font-bold">3</span>
                    </div>
                    <p class="font-bold text-white">Michael K.</p>
                    <p class="text-gray-400 text-sm">19 referrals</p>
                </div>
            </div>
            <div class="mt-4 text-center">
                <p class="text-gray-400 text-sm">Your rank: 
                    <span class="text-white font-bold">
                        <?php echo $stats['total_referrals'] >= 15 ? 'Top 10' : ($stats['total_referrals'] >= 5 ? 'Top 25' : 'Rising'); ?>
                    </span>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Security badges -->
    <div class="absolute bottom-6 left-0 right-0 flex justify-center space-x-6 text-white/70 text-sm z-10">
        <div class="flex items-center">
            <i class="fas fa-shield-alt text-green-400 mr-2"></i>
            <span>Secure Referrals</span>
        </div>
        <div class="flex items-center">
            <i class="fas fa-bolt text-yellow-400 mr-2"></i>
            <span>Instant Rewards</span>
        </div>
    </div>

    <script>
        // Copy Referral Link
        document.getElementById('copyLinkBtn').addEventListener('click', function() {
            const link = document.getElementById('referralLink').value;
            navigator.clipboard.writeText(link).then(() => {
                const button = this;
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check mr-2"></i> Copied!';
                button.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                button.classList.add('bg-green-600');
                
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.classList.remove('bg-green-600');
                    button.classList.add('bg-blue-600', 'hover:bg-blue-700');
                }, 2000);
            }).catch(err => {
                alert('Failed to copy referral link');
            });
        });
        
        // Copy Referral Code
        document.getElementById('copyCodeBtn').addEventListener('click', function() {
            const code = document.getElementById('referralCode').value;
            navigator.clipboard.writeText(code).then(() => {
                const button = this;
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-check mr-2"></i> Copied!';
                button.classList.remove('bg-purple-600', 'hover:bg-purple-700');
                button.classList.add('bg-green-600');
                
                setTimeout(() => {
                    button.innerHTML = originalHTML;
                    button.classList.remove('bg-green-600');
                    button.classList.add('bg-purple-600', 'hover:bg-purple-700');
                }, 2000);
            }).catch(err => {
                alert('Failed to copy referral code');
            });
        });
        
        // Social Sharing Functions
        function shareOnWhatsApp() {
            const text = `Join CardSwapHub using my referral code ${document.getElementById('referralCode').value} and get amazing rates for your gift cards! ${document.getElementById('referralLink').value}`;
            window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, '_blank');
        }
        
        function shareOnTelegram() {
            const text = `Join CardSwapHub using my referral code ${document.getElementById('referralCode').value} and get amazing rates for your gift cards! ${document.getElementById('referralLink').value}`;
            window.open(`https://t.me/share/url?url=${encodeURIComponent(document.getElementById('referralLink').value)}&text=${encodeURIComponent(text)}`, '_blank');
        }
        
        function shareOnTwitter() {
            const text = `Join CardSwapHub using my referral code ${document.getElementById('referralCode').value} and get amazing rates for your gift cards!`;
            window.open(`https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(document.getElementById('referralLink').value)}`, '_blank');
        }
        
        function shareOnFacebook() {
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(document.getElementById('referralLink').value)}`, '_blank');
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
    </script>
</body>
</html>