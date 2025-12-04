<?php
/**
 * CardSwapHub Configuration (ENV Powered)
 */

require_once __DIR__ . '/env_loader.php';
loadEnv(__DIR__ . '/../.env');

// Database Configuration
define('DB_HOST', getenv('DB_HOST'));
define('DB_NAME', getenv('DB_NAME'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('DB_CHARSET', getenv('DB_CHARSET'));

// Application Configuration
define('APP_NAME', getenv('APP_NAME'));
define('APP_URL', getenv('APP_URL'));
define('APP_TIMEZONE', getenv('APP_TIMEZONE'));

// Security
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY'));
define('SESSION_LIFETIME', (int)getenv('SESSION_LIFETIME'));
define('SESSION_NAME', getenv('SESSION_NAME'));
define('COOKIE_SECURE', getenv('COOKIE_SECURE') === 'true');
define('COOKIE_HTTPONLY', getenv('COOKIE_HTTPONLY') === 'true');
define('COOKIE_SAMESITE', getenv('COOKIE_SAMESITE'));

// Passwords
define('PASSWORD_MIN_LENGTH', (int)getenv('PASSWORD_MIN_LENGTH'));
define('BCRYPT_COST', (int)getenv('BCRYPT_COST'));

// Email
define('SMTP_HOST', getenv('SMTP_HOST'));
define('SMTP_PORT', (int)getenv('SMTP_PORT'));
define('SMTP_USER', getenv('SMTP_USER'));
define('SMTP_PASS', getenv('SMTP_PASS'));
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL'));
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME'));

// Paystack
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY'));
define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY'));
define('PAYSTACK_RESOLVE_URL', getenv('PAYSTACK_RESOLVE_URL'));

// Flutterwave
define('FLUTTERWAVE_SECRET_KEY', getenv('FLUTTERWAVE_SECRET_KEY'));
define('FLUTTERWAVE_PUBLIC_KEY', getenv('FLUTTERWAVE_PUBLIC_KEY'));
define('FLUTTERWAVE_API_URL', getenv('FLUTTERWAVE_API_URL'));

// Uploads
define('UPLOAD_DIR', getenv('UPLOAD_DIR'));
define('UPLOAD_MAX_SIZE', (int)getenv('UPLOAD_MAX_SIZE'));
define('ALLOWED_IMAGE_TYPES', explode(',', getenv('ALLOWED_IMAGE_TYPES')));

// Reward Points
define('POINTS_PER_SUBMISSION', (int)getenv('POINTS_PER_SUBMISSION'));
define('POINTS_PER_REDEMPTION', (int)getenv('POINTS_PER_REDEMPTION'));
define('POINTS_PER_REFERRAL', (int)getenv('POINTS_PER_REFERRAL'));

// Two-Factor
define('TFA_ISSUER', getenv('TFA_ISSUER'));

// Bill Payment Markup
define('BILL_FIXED_MARKUP', (float)getenv('BILL_FIXED_MARKUP'));
define('BILL_PERCENTAGE_MARKUP', (float)getenv('BILL_PERCENTAGE_MARKUP'));
define('BILL_MARKUP_ENABLED', getenv('BILL_MARKUP_ENABLED') === 'true');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set(APP_TIMEZONE);
