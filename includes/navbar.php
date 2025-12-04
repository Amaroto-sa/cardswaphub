<nav class="glass-effect shadow-lg mb-8 relative z-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo -->
            <div class="flex items-center">
                <a href="dashboard.php" class="text-2xl font-black gradient-text shine-effect">CardSwapHub</a>
            </div>
            
            <!-- Navigation Links -->
            <div class="flex items-center space-x-1">
                <a href="dashboard.php" class="nav-link group">
                    <i class="fas fa-tachometer-alt mr-2"></i>
                    <span>Dashboard</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="transactions.php" class="nav-link group">
                    <i class="fas fa-history mr-2"></i>
                    <span>Transactions</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="rewards.php" class="nav-link group">
                    <i class="fas fa-gift mr-2"></i>
                    <span>Rewards</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="referrals.php" class="nav-link group">
                    <i class="fas fa-users mr-2"></i>
                    <span>Referrals</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="submit-giftcard.php" class="nav-link group">
                    <i class="fas fa-credit-card mr-2"></i>
                    <span>Submit Card</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="withdraw.php" class="nav-link group">
                    <i class="fas fa-wallet mr-2"></i>
                    <span>Withdraw</span>
                    <div class="nav-underline"></div>
                </a>
                
                <a href="profile.php" class="nav-link group">
                    <i class="fas fa-user mr-2"></i>
                    <span>Profile</span>
                    <div class="nav-underline"></div>
                </a>
                
                <?php if (Security::isAdmin()): ?>
                    <a href="admin/dashboard.php" class="nav-link group">
                        <i class="fas fa-cog mr-2"></i>
                        <span>Admin</span>
                        <div class="nav-underline"></div>
                    </a>
                <?php endif; ?>
                
                <!-- Logout Button -->
                <a href="api/auth/logout.php" class="logout-btn shine-effect">
                    <i class="fas fa-sign-out-alt mr-2"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>
    
    <!-- Mobile Menu Button (Hidden on desktop) -->
    <div class="md:hidden absolute top-4 right-4">
        <button id="mobileMenuButton" class="text-white p-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <!-- Mobile Menu (Hidden by default) -->
    <div id="mobileMenu" class="hidden md:hidden absolute top-16 left-0 right-0 glass-effect border-t border-white/10 p-4 space-y-2">
        <a href="dashboard.php" class="mobile-nav-link">
            <i class="fas fa-tachometer-alt mr-3"></i>
            Dashboard
        </a>
        <a href="transactions.php" class="mobile-nav-link">
            <i class="fas fa-history mr-3"></i>
            Transactions
        </a>
        <a href="rewards.php" class="mobile-nav-link">
            <i class="fas fa-gift mr-3"></i>
            Rewards
        </a>
        <a href="referrals.php" class="mobile-nav-link">
            <i class="fas fa-users mr-3"></i>
            Referrals
        </a>
        <a href="submit-giftcard.php" class="mobile-nav-link">
            <i class="fas fa-credit-card mr-3"></i>
            Submit Card
        </a>
        <a href="withdraw.php" class="mobile-nav-link">
            <i class="fas fa-wallet mr-3"></i>
            Withdraw
        </a>
        <a href="profile.php" class="mobile-nav-link">
            <i class="fas fa-user mr-3"></i>
            Profile
        </a>
        <?php if (Security::isAdmin()): ?>
            <a href="admin/dashboard.php" class="mobile-nav-link">
                <i class="fas fa-cog mr-3"></i>
                Admin
            </a>
        <?php endif; ?>
        <a href="api/auth/logout.php" class="mobile-logout-btn">
            <i class="fas fa-sign-out-alt mr-3"></i>
            Logout
        </a>
    </div>
</nav>

<style>
    /* Navbar Styles */
    .nav-link {
        @apply relative flex items-center px-4 py-2 text-gray-300 rounded-lg transition-all duration-300 hover:text-white hover:bg-white/5;
    }

    .nav-link.active {
        @apply text-white bg-white/10;
    }

    .nav-underline {
        @apply absolute bottom-0 left-1/2 w-0 h-0.5 bg-gradient-to-r from-purple-500 to-pink-500 transition-all duration-300 transform -translate-x-1/2;
    }

    .nav-link:hover .nav-underline {
        @apply w-3/4;
    }

    .nav-link.active .nav-underline {
        @apply w-3/4;
    }

    .logout-btn {
        @apply flex items-center px-4 py-2 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-lg font-semibold transition-all duration-300 transform hover:scale-105 hover:shadow-lg hover:from-red-500 hover:to-pink-500 ml-2;
    }

    /* Mobile Styles */
    .mobile-nav-link {
        @apply flex items-center px-4 py-3 text-gray-300 rounded-lg transition-all duration-300 hover:text-white hover:bg-white/5;
    }

    .mobile-logout-btn {
        @apply flex items-center px-4 py-3 bg-gradient-to-r from-red-600 to-pink-600 text-white rounded-lg font-semibold transition-all duration-300 justify-center mt-2;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .nav-link span {
            display: none;
        }
        
        .nav-link {
            @apply px-3;
        }
        
        .logout-btn span {
            display: none;
        }
        
        .logout-btn {
            @apply px-3;
        }
    }
</style>

<script>
    // Mobile menu functionality
    document.addEventListener('DOMContentLoaded', function() {
        const mobileMenuButton = document.getElementById('mobileMenuButton');
        const mobileMenu = document.getElementById('mobileMenu');
        
        if (mobileMenuButton && mobileMenu) {
            mobileMenuButton.addEventListener('click', function() {
                mobileMenu.classList.toggle('hidden');
                
                // Toggle menu icon
                const icon = mobileMenuButton.querySelector('i');
                if (mobileMenu.classList.contains('hidden')) {
                    icon.className = 'fas fa-bars';
                } else {
                    icon.className = 'fas fa-times';
                }
            });
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('#mobileMenu') && !event.target.closest('#mobileMenuButton')) {
                mobileMenu.classList.add('hidden');
                const icon = mobileMenuButton.querySelector('i');
                icon.className = 'fas fa-bars';
            }
        });
        
        // Set active link based on current page
        const currentPage = window.location.pathname.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link, .mobile-nav-link');
        
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href && href.includes(currentPage)) {
                link.classList.add('active');
            }
        });
    });
</script>