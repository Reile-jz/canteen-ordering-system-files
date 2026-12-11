

-- 1. USERS (Buyers at Sellers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    -- added 'admin' role for the Admin Dashboard
    role ENUM('buyer', 'seller', 'admin') NOT NULL DEFAULT 'buyer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. SHOPS (Canteen 1 & Canteen 2)
CREATE TABLE shops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    shop_name VARCHAR(100) NOT NULL,
    description TEXT,
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    qr_image VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. SHOP ITEMS (Menu & Inventory)
CREATE TABLE shop_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 20,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. ORDERS
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    buyer_id INT NOT NULL,
    shop_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    pickup_time VARCHAR(50) NOT NULL,
    payment_method ENUM('Counter', 'E-Wallet') NOT NULL DEFAULT 'Counter',
    payment_status ENUM('Unpaid', 'For Verification', 'Paid') NOT NULL DEFAULT 'Unpaid',
    payment_proof VARCHAR(255) DEFAULT NULL,
    order_status ENUM('Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. ORDER ITEMS (Snapshot ng items per order)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NULL,
    item_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES shop_items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ==========================================
-- INQUIRIES (buyer -> seller messages, read by seller/inquiries.php)
-- ==========================================
CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                 -- buyer account that sent the message
    shop_id INT NOT NULL,                 -- stall the message was sent to
    sender_name VARCHAR(120) NOT NULL,    -- copied from users.full_name when sent
    sender_email VARCHAR(160) NOT NULL,   -- copied from users.email when sent
    message TEXT NOT NULL,
    status ENUM('pending', 'processed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- SEED DATA (Default password: "password")
-- ==========================================

INSERT INTO users (id, full_name, email, password, role) VALUES
(1, 'Canteen 1 Owner', 'canteen1@qcu.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller'),
(2, 'Canteen 2 Owner', 'canteen2@qcu.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller'),
(3, 'Juan Dela Cruz', 'student@qcu.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'buyer'),
(4, 'System Admin', 'admin@qcu.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

INSERT INTO shops (id, owner_id, shop_name, description, is_open) VALUES
(1, 1, 'Canteen 1', 'Rice meals, merienda, breakfast, at tinapay para sa mga QCUians.', 1),
(2, 2, 'Canteen 2', 'Budget rice meals, pancit canton, at pasta classics.', 1);

-- Canteen 1 Menu
INSERT INTO shop_items (shop_id, item_name, category, description, price, stock, is_available) VALUES
(1, 'Burger Steak', 'Lunch Meals', 'Rice included', 40.00, 20, 1),
(1, 'Embotido', 'Lunch Meals', 'Rice included', 40.00, 20, 1),
(1, 'Skinless (2pcs)', 'Lunch Meals', 'Rice included', 40.00, 20, 1),
(1, 'Chicken Siomai', 'Lunch Meals', 'Rice included', 35.00, 25, 1),
(1, 'Egg', 'Lunch Meals', 'Rice included', 35.00, 25, 1),
(1, 'Spaghetti', 'Lunch Meals', 'Classic Filipino style', 35.00, 20, 1),
(1, 'Pansit', 'Lunch Meals', 'Savory pancit bihon/canton', 35.00, 20, 1),
(1, 'Palabok', 'Lunch Meals', 'With rich sauce and toppings', 35.00, 20, 1),
(1, 'Champorado', 'Breakfast', 'Warm chocolate rice porridge', 25.00, 15, 1),
(1, 'Chocolate', 'Tinapay', 'Soft bread with chocolate filling', 25.00, 20, 1),
(1, 'Munggo', 'Tinapay', 'Sweet munggo-filled bread', 25.00, 20, 1),
(1, 'Tuna Roll', 'Tinapay', 'Savory tuna bread roll', 25.00, 20, 1),
(1, 'Ham and Cheese', 'Tinapay', 'Classic ham and cheese bread', 25.00, 20, 1);

-- Canteen 2 Menu
INSERT INTO shop_items (shop_id, item_name, category, description, price, stock, is_available) VALUES
(2, 'Fried Egg', 'Budget Rice Meal', 'All with rice', 25.00, 25, 1),
(2, 'Burger Steak', 'Budget Rice Meal', 'All with rice', 25.00, 20, 1),
(2, 'Ham', 'Budget Rice Meal', 'All with rice', 25.00, 20, 1),
(2, 'Half Footlong', 'Budget Rice Meal', 'All with rice', 25.00, 20, 1),
(2, 'Bossing Hotdog', 'Budget Rice Meal', 'All with rice', 30.00, 20, 1),
(2, 'Chicken Franks', 'Budget Rice Meal', 'All with rice', 35.00, 20, 1),
(2, 'Pork Siomai', 'Budget Rice Meal', 'All with rice', 35.00, 25, 1),
(2, 'Kasalo', 'Pancit Canton', 'Shared pack size', 35.00, 20, 1),
(2, 'Yakisoba', 'Pancit Canton', 'Savory Japanese-style noodles', 25.00, 20, 1),
(2, 'Cup Noodles', 'Pancit Canton', 'Hot instant cup noodles', 40.00, 20, 1),
(2, 'Carbonara', 'All ₱25', 'Creamy white sauce pasta', 25.00, 20, 1),
(2, 'Macaroni', 'All ₱25', 'Baked/cheesy macaroni', 25.00, 20, 1),
(2, 'Palabok', 'All ₱25', 'Classic palabok serving', 25.00, 20, 1),
(2, 'Pansit', 'All ₱25', 'Classic pansit serving', 25.00, 20, 1);