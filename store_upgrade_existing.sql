-- Run ONCE if store_orders was already created using the older store_setup.sql.
-- Back up your database first. This migrates existing Shop orders without deleting them.
ALTER TABLE store_orders
  ADD COLUMN customer_user_id INT NULL AFTER id,
  ADD COLUMN fulfillment_method ENUM('Pickup','Delivery') NOT NULL DEFAULT 'Pickup' AFTER contact_number,
  ADD COLUMN delivery_address TEXT NULL AFTER fulfillment_method,
  ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

ALTER TABLE store_orders
  MODIFY status ENUM('Pending','Accepted','Preparing','Ready for Pickup','Shipped','Out for Delivery','Delivered','Completed','Cancelled') NOT NULL DEFAULT 'Pending';

ALTER TABLE store_orders
  ADD INDEX idx_store_orders_status (status),
  ADD INDEX idx_store_orders_created (created_at),
  ADD CONSTRAINT fk_store_order_user FOREIGN KEY (customer_user_id) REFERENCES tb_users(id) ON DELETE SET NULL;
