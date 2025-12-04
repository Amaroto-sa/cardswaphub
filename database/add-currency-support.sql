-- Add currency support to gift card types
-- This migration adds currency field and custom card support

-- Add currency column to gift_card_types
ALTER TABLE gift_card_types 
ADD COLUMN currency VARCHAR(10) DEFAULT 'USD' AFTER description,
ADD COLUMN is_custom BOOLEAN DEFAULT FALSE AFTER currency;

-- Add custom card fields to gift_cards table
ALTER TABLE gift_cards
ADD COLUMN custom_card_name VARCHAR(255) DEFAULT NULL AFTER gift_card_type_id,
ADD COLUMN custom_currency VARCHAR(10) DEFAULT NULL AFTER custom_card_name,
ADD COLUMN custom_original_amount DECIMAL(10, 2) DEFAULT NULL AFTER custom_currency,
ADD COLUMN admin_set_amount DECIMAL(10, 2) DEFAULT NULL AFTER calculated_amount;

-- Update exchange_rates to support multiple currencies per gift card type
-- (Already has currency field, but ensure it's properly indexed)
ALTER TABLE exchange_rates
ADD INDEX idx_currency (currency);

-- Insert 50 world currencies as gift card types (if they don't exist)
-- These will be used for standard cards, custom cards will be created on submission

-- Note: We'll create a separate table for available currencies
CREATE TABLE IF NOT EXISTS supported_currencies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    symbol VARCHAR(10),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert 50 world currencies
INSERT INTO supported_currencies (code, name, symbol) VALUES
('USD', 'US Dollar', '$'),
('EUR', 'Euro', '€'),
('GBP', 'British Pound', '£'),
('JPY', 'Japanese Yen', '¥'),
('AUD', 'Australian Dollar', 'A$'),
('CAD', 'Canadian Dollar', 'C$'),
('CHF', 'Swiss Franc', 'CHF'),
('CNY', 'Chinese Yuan', '¥'),
('INR', 'Indian Rupee', '₹'),
('SGD', 'Singapore Dollar', 'S$'),
('HKD', 'Hong Kong Dollar', 'HK$'),
('NZD', 'New Zealand Dollar', 'NZ$'),
('SEK', 'Swedish Krona', 'kr'),
('NOK', 'Norwegian Krone', 'kr'),
('DKK', 'Danish Krone', 'kr'),
('ZAR', 'South African Rand', 'R'),
('BRL', 'Brazilian Real', 'R$'),
('MXN', 'Mexican Peso', '$'),
('ARS', 'Argentine Peso', '$'),
('CLP', 'Chilean Peso', '$'),
('COP', 'Colombian Peso', '$'),
('PEN', 'Peruvian Sol', 'S/'),
('TRY', 'Turkish Lira', '₺'),
('RUB', 'Russian Ruble', '₽'),
('PLN', 'Polish Zloty', 'zł'),
('CZK', 'Czech Koruna', 'Kč'),
('HUF', 'Hungarian Forint', 'Ft'),
('RON', 'Romanian Leu', 'lei'),
('BGN', 'Bulgarian Lev', 'лв'),
('HRK', 'Croatian Kuna', 'kn'),
('ILS', 'Israeli Shekel', '₪'),
('AED', 'UAE Dirham', 'د.إ'),
('SAR', 'Saudi Riyal', 'ر.س'),
('QAR', 'Qatari Riyal', 'ر.ق'),
('KWD', 'Kuwaiti Dinar', 'د.ك'),
('BHD', 'Bahraini Dinar', '.د.ب'),
('OMR', 'Omani Rial', 'ر.ع'),
('JOD', 'Jordanian Dinar', 'د.ا'),
('EGP', 'Egyptian Pound', '£'),
('NGN', 'Nigerian Naira', '₦'),
('GHS', 'Ghanaian Cedi', '₵'),
('KES', 'Kenyan Shilling', 'KSh'),
('UGX', 'Ugandan Shilling', 'USh'),
('TZS', 'Tanzanian Shilling', 'TSh'),
('ZMW', 'Zambian Kwacha', 'ZK'),
('THB', 'Thai Baht', '฿'),
('MYR', 'Malaysian Ringgit', 'RM'),
('IDR', 'Indonesian Rupiah', 'Rp'),
('PHP', 'Philippine Peso', '₱'),
('VND', 'Vietnamese Dong', '₫')
ON DUPLICATE KEY UPDATE name=name;

