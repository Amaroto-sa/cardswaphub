-- Add bill payment profit and metadata fields to transactions table
-- These fields are nullable to maintain backward compatibility

ALTER TABLE transactions 
ADD COLUMN IF NOT EXISTS bill_type VARCHAR(20) DEFAULT NULL COMMENT 'AIRTIME, MOBILEDATA, CABLE, ELECTRICITY',
ADD COLUMN IF NOT EXISTS cost_price DECIMAL(10, 2) DEFAULT NULL COMMENT 'Amount sent to Flutterwave',
ADD COLUMN IF NOT EXISTS selling_price DECIMAL(10, 2) DEFAULT NULL COMMENT 'Amount charged to user',
ADD COLUMN IF NOT EXISTS profit DECIMAL(10, 2) DEFAULT NULL COMMENT 'Profit made (selling_price - cost_price)',
ADD COLUMN IF NOT EXISTS item_code VARCHAR(50) DEFAULT NULL COMMENT 'Flutterwave item code',
ADD COLUMN IF NOT EXISTS biller_code VARCHAR(50) DEFAULT NULL COMMENT 'Flutterwave biller code',
ADD COLUMN IF NOT EXISTS product_name VARCHAR(100) DEFAULT NULL COMMENT 'Product name from Flutterwave';

-- Add index for bill_type for faster queries
CREATE INDEX IF NOT EXISTS idx_bill_type ON transactions(bill_type);

