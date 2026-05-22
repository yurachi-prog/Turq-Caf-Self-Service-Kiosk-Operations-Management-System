-- ============================================================
-- Turq Café Self-Service Kiosk and Operations Management System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS torki_cafe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE torki_cafe;

-- ============================================================
-- TABLE: employees
-- ============================================================
CREATE TABLE IF NOT EXISTS employees (
    employee_id   INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(150) NOT NULL,
    role          ENUM('Owner','Supervisor','Barista','Cashier','Chef') NOT NULL DEFAULT 'Barista',
    username      VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: customers
-- ============================================================
CREATE TABLE IF NOT EXISTS customers (
    customer_id      INT AUTO_INCREMENT PRIMARY KEY,
    session_id       VARCHAR(100) NOT NULL,
    order_date       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    feedback_rating  TINYINT NULL CHECK (feedback_rating BETWEEN 1 AND 5),
    feedback_comment TEXT NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: products
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    product_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(150) NOT NULL,
    category     ENUM('Beverages','Food','Pastries','Desserts','Add-ons') NOT NULL DEFAULT 'Beverages',
    price        DECIMAL(10,2) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    description  TEXT NULL,
    image        VARCHAR(255) NULL DEFAULT 'default.jpg',
    is_deleted   TINYINT(1) NOT NULL DEFAULT 0,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: inventory (ingredients)
-- ============================================================
CREATE TABLE IF NOT EXISTS inventory (
    inventory_id      INT AUTO_INCREMENT PRIMARY KEY,
    ingredient_name   VARCHAR(150) NOT NULL,
    unit_of_measure   VARCHAR(30) NOT NULL DEFAULT 'pcs',
    current_stock     DECIMAL(12,3) NOT NULL DEFAULT 0,
    reorder_threshold DECIMAL(12,3) NOT NULL DEFAULT 10,
    last_updated      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: product_ingredients (links products to ingredients)
-- ============================================================
CREATE TABLE IF NOT EXISTS product_ingredients (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT NOT NULL,
    inventory_id  INT NOT NULL,
    quantity_used DECIMAL(12,3) NOT NULL DEFAULT 1,
    FOREIGN KEY (product_id)   REFERENCES products(product_id)   ON DELETE CASCADE,
    FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: orders
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    order_id        INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT NOT NULL,
    order_datetime  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_amount    DECIMAL(10,2) NOT NULL DEFAULT 0,
    payment_method  ENUM('Cash','GCash','Card') NOT NULL DEFAULT 'Cash',
    order_status    ENUM('Pending','Preparing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    cancel_reason   VARCHAR(255) NULL DEFAULT NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: order_items
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    product_id    INT NOT NULL,
    quantity      INT NOT NULL DEFAULT 1,
    unit_price    DECIMAL(10,2) NOT NULL,
    subtotal      DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
    FOREIGN KEY (order_id)   REFERENCES orders(order_id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: sales_reports (auto-generated daily snapshots)
-- ============================================================
CREATE TABLE IF NOT EXISTS sales_reports (
    report_id    INT AUTO_INCREMENT PRIMARY KEY,
    report_date  DATE NOT NULL UNIQUE,
    total_sales  DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_orders INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA: Employees (password: Admin@1234 -> bcrypt)
-- ============================================================
INSERT INTO employees (full_name, role, username, password_hash, is_active) VALUES
('Sharon Cercado',    'Owner',      'sharon',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Maria Santos',      'Supervisor', 'maria',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Juan dela Cruz',    'Barista',    'juan',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Ana Reyes',         'Cashier',    'ana',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Carlo Mendoza',     'Chef',       'carlo',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- ============================================================
-- SEED DATA: Products (Beverages)
-- ============================================================
INSERT INTO products (product_name, category, price, is_available, description, image) VALUES
('Caramel Macchiato',    'Beverages', 180.00, 1, 'Espresso layered with vanilla syrup, milk, and caramel drizzle.',  'caramel_macchiato.jpg'),
('Iced Americano',       'Beverages', 140.00, 1, 'Strong espresso shots over ice with cold water.',                   'iced_americano.jpg'),
('Matcha Latte',         'Beverages', 165.00, 1, 'Premium Japanese matcha with steamed oat milk.',                    'matcha_latte.jpg'),
('Classic Cappuccino',   'Beverages', 150.00, 1, 'Double espresso topped with steamed milk foam.',                   'cappuccino.jpg'),
('Spanish Latte',        'Beverages', 175.00, 1, 'Espresso combined with condensed milk and fresh milk.',             'spanish_latte.jpg'),
('Hot Chocolate',        'Beverages', 130.00, 1, 'Rich Belgian chocolate blend with steamed milk.',                   'hot_chocolate.jpg'),
('Taro Milk Tea',        'Beverages', 160.00, 1, 'Creamy taro blend with chewy pearl toppings.',                     'taro_milk_tea.jpg'),
('Mango Smoothie',       'Beverages', 145.00, 1, 'Fresh mango blended with milk and a hint of vanilla.',              'mango_smoothie.jpg'),

-- Food
('Bacon Egg Croissant',  'Food',      220.00, 1, 'Flaky butter croissant with crispy bacon and a fried egg.',         'bacon_croissant.jpg'),
('Club Sandwich',        'Food',      250.00, 1, 'Triple-layered sandwich with chicken, ham, egg, and veggies.',      'club_sandwich.jpg'),
('Pasta Aglio e Olio',   'Food',      280.00, 1, 'Spaghetti tossed in garlic, olive oil, and parmesan.',              'pasta_aglio.jpg'),
('Chicken Rice Bowl',    'Food',      260.00, 1, 'Grilled chicken thigh on steamed rice with house sauce.',            'chicken_rice.jpg'),

-- Pastries
('Blueberry Muffin',     'Pastries',  90.00,  1, 'Moist muffin bursting with real blueberries.',                     'blueberry_muffin.jpg'),
('Butter Croissant',     'Pastries',  85.00,  1, 'Classic French-style flaky butter croissant.',                     'butter_croissant.jpg'),
('Cinnamon Roll',        'Pastries',  110.00, 1, 'Soft roll glazed with cream cheese frosting.',                     'cinnamon_roll.jpg'),

-- Desserts
('Chocolate Lava Cake',  'Desserts',  180.00, 1, 'Warm dark chocolate cake with a molten center.',                   'lava_cake.jpg'),
('Strawberry Cheesecake','Desserts',  195.00, 1, 'New York-style cheesecake with fresh strawberry coulis.',           'cheesecake.jpg'),
('Matcha Parfait',       'Desserts',  170.00, 1, 'Layered matcha cream, granola, and red bean.',                     'matcha_parfait.jpg'),

-- Add-ons
('Extra Espresso Shot',  'Add-ons',   30.00,  1, 'Add an extra shot to any beverage.',                               'espresso_shot.jpg'),
('Pearl Topping',        'Add-ons',   20.00,  1, 'Chewy tapioca pearls for milk teas.',                              'pearl_topping.jpg');

-- ============================================================
-- SEED DATA: Inventory (Ingredients)
-- ============================================================
INSERT INTO inventory (ingredient_name, unit_of_measure, current_stock, reorder_threshold) VALUES
('Espresso Beans',       'grams',   5000.000, 500.000),
('Fresh Milk',           'ml',      15000.000, 2000.000),
('Oat Milk',             'ml',      8000.000,  1000.000),
('Condensed Milk',       'ml',      3000.000,  500.000),
('Vanilla Syrup',        'ml',      2000.000,  300.000),
('Caramel Syrup',        'ml',      2000.000,  300.000),
('Matcha Powder',        'grams',   1000.000,  150.000),
('Belgian Chocolate',    'grams',   3000.000,  400.000),
('Taro Powder',          'grams',   2000.000,  300.000),
('Mango Puree',          'ml',      3000.000,  500.000),
('Tapioca Pearls',       'grams',   5000.000,  600.000),
('Ice',                  'grams',   50000.000, 5000.000),
('Butter',               'grams',   3000.000,  400.000),
('All-Purpose Flour',    'grams',   10000.000, 1000.000),
('Eggs',                 'pcs',     200.000,   30.000),
('Bacon',                'grams',   2000.000,  300.000),
('Chicken Breast',       'grams',   5000.000,  600.000),
('Spaghetti',            'grams',   5000.000,  500.000),
('Olive Oil',            'ml',      2000.000,  250.000),
('Blueberries',          'grams',   1500.000,  200.000),
('Cream Cheese',         'grams',   2000.000,  300.000),
('Cinnamon',             'grams',   500.000,   80.000),
('Dark Chocolate',       'grams',   3000.000,  400.000),
('Strawberries',         'grams',   1500.000,  200.000),
('Granola',              'grams',   2000.000,  300.000),
('Red Bean Paste',       'grams',   1000.000,  150.000),
('Steamed Rice',         'grams',   10000.000, 1000.000),
('Parmesan Cheese',      'grams',   1000.000,  150.000);

-- ============================================================
-- SEED DATA: Product Ingredients (linking table)
-- ============================================================
-- 1: Caramel Macchiato (Espresso Beans 18g, Milk 200ml, Vanilla Syrup 15ml, Caramel Syrup 10ml)
INSERT INTO product_ingredients (product_id, inventory_id, quantity_used) VALUES
(1, 1,  18.000), (1, 2,  200.000), (1, 5, 15.000), (1, 6, 10.000),

-- 2: Iced Americano (Espresso Beans 18g, Ice 200g)
(2, 1,  18.000), (2, 12, 200.000),

-- 3: Matcha Latte (Matcha Powder 10g, Oat Milk 250ml)
(3, 7,  10.000), (3, 3,  250.000),

-- 4: Classic Cappuccino (Espresso Beans 18g, Milk 150ml)
(4, 1,  18.000), (4, 2,  150.000),

-- 5: Spanish Latte (Espresso Beans 18g, Milk 180ml, Condensed Milk 30ml)
(5, 1,  18.000), (5, 2,  180.000), (5, 4, 30.000),

-- 6: Hot Chocolate (Belgian Chocolate 30g, Milk 250ml)
(6, 8,  30.000), (6, 2,  250.000),

-- 7: Taro Milk Tea (Taro Powder 20g, Milk 200ml, Tapioca Pearls 30g, Ice 150g)
(7, 9,  20.000), (7, 2,  200.000), (7, 11, 30.000), (7, 12, 150.000),

-- 8: Mango Smoothie (Mango Puree 150ml, Milk 100ml, Ice 150g)
(8, 10, 150.000), (8, 2,  100.000), (8, 12, 150.000),

-- 9: Bacon Egg Croissant (Flour 80g, Butter 20g, Eggs 1pc, Bacon 50g)
(9, 14, 80.000), (9, 13, 20.000), (9, 15, 1.000), (9, 16, 50.000),

-- 10: Club Sandwich (Chicken Breast 80g, Eggs 1pc, Flour 40g)
(10, 17, 80.000), (10, 15, 1.000), (10, 14, 40.000),

-- 11: Pasta Aglio e Olio (Spaghetti 150g, Olive Oil 20ml, Parmesan 20g)
(11, 18, 150.000), (11, 19, 20.000), (11, 28, 20.000),

-- 12: Chicken Rice Bowl (Chicken Breast 150g, Rice 200g)
(12, 17, 150.000), (12, 27, 200.000),

-- 13: Blueberry Muffin (Flour 100g, Butter 30g, Eggs 1pc, Blueberries 50g)
(13, 14, 100.000), (13, 13, 30.000), (13, 15, 1.000), (13, 20, 50.000),

-- 14: Butter Croissant (Flour 80g, Butter 50g, Eggs 1pc)
(14, 14, 80.000), (14, 13, 50.000), (14, 15, 1.000),

-- 15: Cinnamon Roll (Flour 100g, Butter 30g, Cinnamon 5g, Cream Cheese 30g)
(15, 14, 100.000), (15, 13, 30.000), (15, 22, 5.000), (15, 21, 30.000),

-- 16: Chocolate Lava Cake (Dark Chocolate 50g, Butter 30g, Eggs 2pcs, Flour 30g)
(16, 23, 50.000), (16, 13, 30.000), (16, 15, 2.000), (16, 14, 30.000),

-- 17: Strawberry Cheesecake (Cream Cheese 80g, Strawberries 60g, Butter 20g)
(17, 21, 80.000), (17, 24, 60.000), (17, 13, 20.000),

-- 18: Matcha Parfait (Matcha Powder 8g, Granola 40g, Red Bean Paste 30g)
(18, 7,  8.000), (18, 25, 40.000), (18, 26, 30.000),

-- 19: Extra Espresso Shot (Espresso Beans 9g)
(19, 1, 9.000),

-- 20: Pearl Topping (Tapioca Pearls 30g)
(20, 11, 30.000);

-- ============================================================
-- SAMPLE ORDERS for demo/reports
-- ============================================================
INSERT INTO customers (session_id, order_date, feedback_rating, feedback_comment) VALUES
('sess_demo_001', '2026-05-08 09:15:00', 5, 'Amazing coffee and great service!'),
('sess_demo_002', '2026-05-08 10:30:00', 4, 'Good food, will come back again.'),
('sess_demo_003', '2026-05-09 11:00:00', 5, 'Best matcha latte in Tagum!'),
('sess_demo_004', '2026-05-09 14:20:00', 3, 'A bit slow during lunch rush.'),
('sess_demo_005', '2026-05-10 08:45:00', 5, 'Love the ambiance and the croissants!');

INSERT INTO orders (customer_id, order_datetime, total_amount, payment_method, order_status) VALUES
(1, '2026-05-08 09:15:00', 360.00, 'GCash', 'Completed'),
(2, '2026-05-08 10:30:00', 530.00, 'Cash',  'Completed'),
(3, '2026-05-09 11:00:00', 165.00, 'Card',  'Completed'),
(4, '2026-05-09 14:20:00', 480.00, 'Cash',  'Completed'),
(5, '2026-05-10 08:45:00', 265.00, 'GCash', 'Completed');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1,  1, 180.00),
(1, 3,  1, 165.00),
(2, 9,  1, 220.00),
(2, 5,  1, 175.00),
(2, 13, 1,  90.00),
(2, 19, 1,  30.00),
(3, 3,  1, 165.00),
(4, 10, 1, 250.00),
(4, 2,  1, 140.00),
(4, 17, 1, 195.00),
(5, 14, 2,  85.00),
(5, 4,  1, 150.00);

-- ============================================================
-- SEED SALES REPORTS
-- ============================================================
INSERT INTO sales_reports (report_date, total_sales, total_orders) VALUES
('2026-05-08', 890.00,  2),
('2026-05-09', 645.00,  2),
('2026-05-10', 265.00,  1);
