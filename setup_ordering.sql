-- Run this SQL in phpMyAdmin using your existing Tam-Bayan database.
-- It assumes your existing `places` table has an integer primary key named `id`.

CREATE TABLE IF NOT EXISTS cafe_menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    place_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_menu_place (place_id),
    CONSTRAINT fk_menu_place
        FOREIGN KEY (place_id) REFERENCES places(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cafe_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    place_id INT NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    contact_number VARCHAR(40) NOT NULL,
    pickup_note VARCHAR(500) NULL,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending','Accepted','Preparing','Ready','Completed','Cancelled')
        NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_orders_place (place_id),
    INDEX idx_orders_created (created_at),
    CONSTRAINT fk_order_place
        FOREIGN KEY (place_id) REFERENCES places(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cafe_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NULL,
    item_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_order_item_order
        FOREIGN KEY (order_id) REFERENCES cafe_orders(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_item_menu
        FOREIGN KEY (menu_item_id) REFERENCES cafe_menu_items(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- SAMPLE MENU ITEMS:
-- Replace 1 with the actual `places.id` of the café.
-- Add one INSERT row per food/drink item.
INSERT INTO cafe_menu_items (place_id, name, description, price, image)
VALUES
(1, 'Iced Spanish Latte', 'Espresso with milk and a sweet creamy finish.', 120.00, NULL),
(1, 'Iced Americano', 'Espresso served over ice.', 95.00, NULL),
(1, 'Classic Cheesecake', 'Creamy cheesecake slice.', 150.00, NULL);
