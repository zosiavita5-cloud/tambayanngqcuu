-- Run while the tambayan_qcu database is selected.
-- This creates the SHOP catalog and order tables. Café orders are not included.

CREATE TABLE IF NOT EXISTS store_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS store_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_user_id INT NULL,
    customer_name VARCHAR(120) NOT NULL,
    contact_number VARCHAR(40) NOT NULL,
    fulfillment_method ENUM('Pickup','Delivery') NOT NULL DEFAULT 'Pickup',
    delivery_address TEXT NULL,
    order_note VARCHAR(500) NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending','Accepted','Preparing','Ready for Pickup','Shipped','Out for Delivery','Delivered','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_store_orders_status (status),
    INDEX idx_store_orders_created (created_at),
    CONSTRAINT fk_store_order_user FOREIGN KEY (customer_user_id) REFERENCES tb_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS store_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_store_line_order FOREIGN KEY (order_id) REFERENCES store_orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_store_line_product FOREIGN KEY (product_id) REFERENCES store_products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample products only. Prices and descriptions must be reviewed before launch.
INSERT INTO store_products (name, description, price, image)
SELECT 'Iced Caramel Latte', 'Chilled espresso and milk with caramel sweetness.', 110.00, 'iced_caramel_latte.jpg'
WHERE NOT EXISTS (SELECT 1 FROM store_products WHERE name = 'Iced Caramel Latte');
INSERT INTO store_products (name, description, price, image)
SELECT 'Strawberry Milk', 'Creamy strawberry milk served over ice.', 100.00, 'strawberry_milk.jpg'
WHERE NOT EXISTS (SELECT 1 FROM store_products WHERE name = 'Strawberry Milk');
INSERT INTO store_products (name, description, price, image)
SELECT 'Iced Matcha Latte', 'Smooth matcha and milk over ice.', 105.00, 'iced_matcha_latte.jpg'
WHERE NOT EXISTS (SELECT 1 FROM store_products WHERE name = 'Iced Matcha Latte');
INSERT INTO store_products (name, description, price, image)
SELECT 'Chocolate Frappe', 'Blended chocolate drink topped with cream and chocolate drizzle.', 120.00, 'chocolate_frappe.jpg'
WHERE NOT EXISTS (SELECT 1 FROM store_products WHERE name = 'Chocolate Frappe');
