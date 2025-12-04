-- Add 'bill_payment' and 'deposit' to transaction_type enum
-- Note: 'deposit' may already exist from previous migration

ALTER TABLE transactions 
MODIFY COLUMN transaction_type ENUM('redemption', 'withdrawal', 'adjustment', 'reward', 'deposit', 'bill_payment') NOT NULL;

