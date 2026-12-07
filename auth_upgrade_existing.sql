-- Run ONCE if tb_users already exists and does not yet have a role column.
ALTER TABLE tb_users ADD COLUMN role ENUM('customer','admin') NOT NULL DEFAULT 'customer' AFTER password_hash;
