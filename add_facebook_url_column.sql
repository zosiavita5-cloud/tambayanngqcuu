-- Run this once in phpMyAdmin after selecting the tambayan_qcu database.
-- Adds an optional Messenger/Facebook Page link for each food establishment.
ALTER TABLE places
ADD COLUMN facebook_url VARCHAR(255) NULL DEFAULT NULL;
