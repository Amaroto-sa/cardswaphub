-- Add bank_code column to bank_accounts table
-- Run this SQL update if the column doesn't exist

ALTER TABLE bank_accounts 
ADD COLUMN IF NOT EXISTS bank_code VARCHAR(10) DEFAULT NULL AFTER bank_name,
ADD COLUMN IF NOT EXISTS paystack_recipient_code VARCHAR(100) DEFAULT NULL AFTER account_number;

-- Add index for faster lookups
ALTER TABLE bank_accounts 
ADD INDEX IF NOT EXISTS idx_bank_code (bank_code);

-- Optional: Update existing records with default bank codes based on bank name
UPDATE bank_accounts SET bank_code = '044' WHERE bank_name = 'Access Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '023' WHERE bank_name = 'Citibank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '070' WHERE bank_name = 'Ecobank Nigeria' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '011' WHERE bank_name = 'First Bank of Nigeria' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '214' WHERE bank_name = 'First City Monument Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '058' WHERE bank_name = 'Guaranty Trust Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '030' WHERE bank_name = 'Heritage Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '082' WHERE bank_name = 'Keystone Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '101' WHERE bank_name = 'Providus Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '076' WHERE bank_name = 'Polaris Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '221' WHERE bank_name = 'Stanbic IBTC Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '068' WHERE bank_name = 'Standard Chartered Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '232' WHERE bank_name = 'Sterling Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '032' WHERE bank_name = 'Union Bank of Nigeria' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '033' WHERE bank_name = 'United Bank For Africa' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '215' WHERE bank_name = 'Unity Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '035' WHERE bank_name = 'Wema Bank' AND bank_code IS NULL;
UPDATE bank_accounts SET bank_code = '057' WHERE bank_name = 'Zenith Bank' AND bank_code IS NULL;

ALTER TABLE withdrawals
ADD COLUMN IF NOT EXISTS paystack_transfer_code VARCHAR(100) DEFAULT NULL AFTER admin_notes,
ADD COLUMN IF NOT EXISTS paystack_transfer_reference VARCHAR(100) DEFAULT NULL AFTER paystack_transfer_code,
ADD COLUMN IF NOT EXISTS paystack_transfer_status VARCHAR(50) DEFAULT NULL AFTER paystack_transfer_reference,
ADD COLUMN IF NOT EXISTS paystack_transfer_response TEXT DEFAULT NULL AFTER paystack_transfer_status;

