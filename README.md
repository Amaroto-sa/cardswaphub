# CardSwapHub Platform

A comprehensive gift card buy, sell, and redeem platform with real-time bank account validation, reward points system, and admin management panel.

## Features

### User Features
- **User Registration & Authentication**
  - Email-based registration with verification
  - Secure login with password hashing
  - Two-Factor Authentication (2FA) support
  - Password reset functionality

- **Profile Management**
  - Personal information management
  - Profile picture upload
  - Bank account management with NUBAN API validation
  - Multiple bank account support

- **Gift Card Redemption**
  - Submit gift cards via image upload or code entry
  - Support for multiple gift card types (iTunes, Google Play, Amazon, etc.)
  - Real-time exchange rate calculation
  - Transaction history tracking

- **Withdrawal System**
  - Request withdrawals to bank, PayPal, or crypto wallets
  - Real-time bank account validation
  - Withdrawal request tracking

- **Reward Points System**
  - Earn points for submissions and redemptions
  - View points balance
  - Redeem points for rewards

### Admin Features
- **User Management**
  - View and manage user accounts
  - Deactivate/activate users
  - View user transaction history

- **Gift Card Management**
  - Review pending gift card submissions
  - Approve or reject gift cards
  - Adjust redemption amounts
  - View all gift card transactions

- **Withdrawal Management**
  - Review pending withdrawal requests
  - Approve or reject withdrawals
  - Process payments

- **Exchange Rate Management**
  - Set and update exchange rates for different gift card types
  - Activate/deactivate rates

- **Security & Monitoring**
  - Fraud detection and alerts
  - Transaction monitoring
  - Suspicious activity tracking

## Tech Stack

### Frontend
- HTML5
- TailwindCSS (via CDN)
- JavaScript (Vanilla JS with AJAX)
- Responsive design

### Backend
- PHP 7.4+
- MySQL/PostgreSQL
- PDO for database operations

### Security
- Bcrypt password hashing
- AES-256 encryption for sensitive data
- Secure session management
- CSRF protection
- SQL injection prevention (prepared statements)
- XSS protection

### API Integrations
- NUBAN API (Bank account validation)
- Email service (SMTP)
- Payment gateways (PayPal, Stripe, Coinbase) - Ready for integration

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7+ or PostgreSQL
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (for local development)

### Setup Instructions

1. **Clone or download the project**
   ```bash
   cd C:\xampp\htdocs\cardswaphubs
   ```

2. **Create the database**
   - Open phpMyAdmin or your database management tool
   - Import the schema file: `database/schema.sql`
   - This will create the database and all required tables

3. **Configure the application**
   - Open `config/config.php`
   - Update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'cardswaphub');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```
   - Update encryption key:
     ```php
     define('ENCRYPTION_KEY', 'your-32-character-secret-key-here');
     ```
   - Configure email settings (SMTP)
   - Add NUBAN API key:
     ```php
     define('NUBAN_API_KEY', 'your-nuban-api-key');
     define('NUBAN_API_URL', 'https://nubapi.com/api/verify');
     ```

4. **Set up file permissions**
   - Ensure `uploads/` directory is writable
   - Create subdirectories: `uploads/giftcards/`

5. **Access the application**
   - Open browser: `http://localhost/cardswaphubs`
   - Default admin credentials:
     - Email: `admin@cardswaphub.com`
     - Password: `admin123` (Change immediately after first login!)

## Project Structure

```
cardswaphubs/
├── api/
│   ├── auth/
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── logout.php
│   │   └── password_reset.php
│   ├── user/
│   │   ├── profile.php
│   │   └── bank_account.php
│   ├── giftcards/
│   │   ├── submit.php
│   │   └── list.php
│   ├── withdrawals/
│   │   └── request.php
│   ├── admin/
│   │   ├── giftcards/
│   │   │   └── approve.php
│   │   ├── withdrawals/
│   │   │   └── approve.php
│   │   └── exchange_rates.php
│   └── nuban_validate.php
├── admin/
│   ├── dashboard.php
│   ├── giftcards.php
│   ├── withdrawals.php
│   └── exchange-rates.php
├── config/
│   ├── config.php
│   └── database.php
├── database/
│   └── schema.sql
├── includes/
│   ├── security.php
│   ├── functions.php
│   ├── 2fa.php
│   └── navbar.php
├── uploads/
│   └── giftcards/
├── dashboard.php
├── login.php
├── register.php
├── profile.php
├── submit-giftcard.php
├── withdraw.php
├── reset-password.php
├── verify-email.php
└── README.md
```

## Security Features

1. **Password Security**
   - Bcrypt hashing with cost factor 12
   - Minimum 8 character requirement
   - Password reset via secure tokens

2. **Session Management**
   - Secure session cookies
   - Session expiration
   - Automatic logout on inactivity
   - Session token storage in database

3. **Data Encryption**
   - AES-256 encryption for sensitive data (bank accounts)
   - Encrypted storage of account numbers

4. **Two-Factor Authentication**
   - Google Authenticator compatible
   - TOTP-based 2FA
   - Optional for users

5. **Fraud Detection**
   - Multiple failed login attempt tracking
   - Unusual withdrawal pattern detection
   - Real-time fraud alerts for admins

6. **Input Validation**
   - SQL injection prevention (prepared statements)
   - XSS protection (htmlspecialchars)
   - CSRF token validation
   - Email validation
   - File upload validation

## API Endpoints

### Authentication
- `POST /api/auth/register.php` - User registration
- `POST /api/auth/login.php` - User login
- `POST /api/auth/logout.php` - User logout
- `POST /api/auth/password_reset.php` - Password reset

### User
- `GET /api/user/profile.php` - Get user profile
- `PUT /api/user/profile.php` - Update user profile
- `POST /api/user/bank_account.php` - Add bank account
- `GET /api/user/bank_account.php` - Get bank accounts

### Gift Cards
- `POST /api/giftcards/submit.php` - Submit gift card
- `GET /api/giftcards/list.php` - List gift cards

### Withdrawals
- `POST /api/withdrawals/request.php` - Request withdrawal

### Admin
- `POST /api/admin/giftcards/approve.php` - Approve/reject gift card
- `POST /api/admin/withdrawals/approve.php` - Approve/reject withdrawal
- `GET /api/admin/exchange_rates.php` - Get exchange rates
- `POST /api/admin/exchange_rates.php` - Create exchange rate
- `PUT /api/admin/exchange_rates.php` - Update exchange rate

## Configuration

### Required Configuration
1. Database connection settings
2. Encryption key (32+ characters)
3. Email SMTP settings
4. NUBAN API credentials
5. Application URL

### Optional Configuration
- Session lifetime
- File upload limits
- Reward points values
- 2FA settings

## Development Notes

### Adding New Gift Card Types
1. Insert into `gift_card_types` table
2. Create exchange rate in `exchange_rates` table
3. Update frontend dropdowns

### Payment Gateway Integration
The withdrawal system is ready for payment gateway integration. Update `api/admin/withdrawals/approve.php` to add actual payment processing.

### Email Templates
Email templates are basic. Consider using a templating system for production.

## Testing

1. **User Registration Flow**
   - Register new user
   - Verify email
   - Complete profile setup

2. **Gift Card Submission**
   - Submit gift card
   - Admin approval process
   - Balance update verification

3. **Withdrawal Process**
   - Add bank account
   - Request withdrawal
   - Admin approval
   - Balance deduction

4. **Security Testing**
   - Test password reset
   - Test 2FA (if enabled)
   - Test session expiration
   - Test CSRF protection

## Production Deployment

1. **Security Checklist**
   - Change default admin password
   - Update encryption key
   - Enable HTTPS (SSL/TLS)
   - Set `COOKIE_SECURE` to true
   - Disable error display
   - Set proper file permissions

2. **Performance Optimization**
   - Enable PHP OPcache
   - Use database indexing
   - Implement caching
   - Optimize images

3. **Monitoring**
   - Set up error logging
   - Monitor fraud alerts
   - Track transaction volumes
   - Monitor API usage

## Support

For issues or questions, please refer to the project documentation or contact the development team.

## License

This project is proprietary software. All rights reserved.

---

**Note**: This is a comprehensive platform. Make sure to:
- Test all features thoroughly
- Configure all API keys and credentials
- Set up proper email service
- Implement payment gateway integrations
- Set up SSL/TLS certificates for production
- Regular security audits
- Backup database regularly

