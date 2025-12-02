-- Add vendor-specific fields to users table
ALTER TABLE users
ADD COLUMN business_name VARCHAR(100) NULL AFTER full_name,
ADD COLUMN business_address TEXT NULL AFTER business_name,
ADD COLUMN phone VARCHAR(20) NULL AFTER business_address,
ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1; 