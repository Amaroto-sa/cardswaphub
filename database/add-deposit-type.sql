-- Add 'deposit' to transaction_type ENUM
-- Run this SQL to update existing databases

ALTER TABLE transactions 
MODIFY COLUMN transaction_type ENUM('redemption', 'withdrawal', 'adjustment', 'reward', 'deposit') NOT NULL;

