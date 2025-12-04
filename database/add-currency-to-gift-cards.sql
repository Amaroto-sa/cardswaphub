-- Add currency field to gift_cards table for standard cards
-- This allows storing the currency selected by the user for standard cards

ALTER TABLE gift_cards
ADD COLUMN currency VARCHAR(10) DEFAULT NULL AFTER original_amount;

-- Add index for better query performance
ALTER TABLE gift_cards
ADD INDEX idx_currency (currency);

