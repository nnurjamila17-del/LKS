-- =====================================================
-- KALA RASA Coffee & Bistro - Skema database
-- Cara pakai: phpMyAdmin > Import, atau
--   mysql -u root < database.sql
-- =====================================================
CREATE DATABASE IF NOT EXISTS kala_rasa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kala_rasa;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items, orders, promo_codes, products, categories, users, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Role ----------
CREATE TABLE roles (
    id   INT UNSIGNED PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO roles (id, name) VALUES
 (1,'owner'), (2,'cashier'), (3,'barista'), (4,'kitchen'), (5,'admin'), (6,'customer');

-- ---------- Pengguna ----------
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    email         VARCHAR(120) NOT NULL UNIQUE,
    phone         VARCHAR(20)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- Semua akun demo memakai password: kalarasa123  (GANTI sebelum dipakai sungguhan)
INSERT INTO users (role_id, name, username, email, phone, password_hash) VALUES
 (1,'Pemilik Kala Rasa','owner',    'owner@kalarasa.test',    '081100000001','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq'),
 (2,'Kasir Kala Rasa',  'kasir',    'kasir@kalarasa.test',    '081100000002','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq'),
 (3,'Barista Kala Rasa','barista',  'barista@kalarasa.test',  '081100000003','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq'),
 (4,'Dapur Kala Rasa',  'dapur',    'dapur@kalarasa.test',    '081100000004','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq'),
 (5,'Admin Menu',       'admin',    'admin@kalarasa.test',    '081100000005','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq'),
 (6,'Pelanggan Demo',   'pelanggan','pelanggan@kalarasa.test','081100000006','$2y$10$F6PZFvCQrrifzqM1LWOIUOb0a378PUlkzSMfMdxT/IL68hqiB.7gq');

-- ---------- Kategori & Menu ----------
CREATE TABLE categories (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(60) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO categories (id, name, sort_order) VALUES
 (1,'Kopi',1), (2,'Non-Kopi',2), (3,'Makanan Berat',3), (4,'Camilan & Dessert',4);

CREATE TABLE products (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id  INT UNSIGNED NOT NULL,
    name         VARCHAR(100) NOT NULL,
    description  VARCHAR(255) NULL,
    price        INT UNSIGNED NOT NULL,
    image_url    VARCHAR(500) NULL,
    station      ENUM('barista','kitchen') NOT NULL DEFAULT 'barista',  -- siapa yang membuat
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_cat FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

INSERT INTO products (category_id, name, description, price, image_url, station, is_available) VALUES
 (1,'Cappuccino','Perpaduan espresso dan susu yang lembut.',28000,'https://images.unsplash.com/photo-1570968915860-54d5c301fa9f?w=700','barista',1),
 (1,'Americano','Rasa kopi yang sederhana dan menyegarkan.',22000,'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?w=700','barista',1),
 (1,'Latte','Espresso dan susu yang nikmat.',30000,'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=700','barista',1),
 (1,'Kopi Susu Gula Aren','Kopi susu dengan gula aren khas Kala Rasa.',26000,NULL,'barista',1),
 (2,'Chocolate Ice','Cokelat dingin yang creamy.',27000,NULL,'barista',1),
 (2,'Matcha Latte','Matcha pilihan dengan susu segar.',29000,NULL,'barista',0),
 (3,'Nasi Goreng Kala Rasa','Nasi goreng spesial dengan telur dan ayam suwir.',38000,NULL,'kitchen',1),
 (3,'Chicken Katsu Rice','Ayam katsu renyah dengan saus homemade.',42000,NULL,'kitchen',1),
 (3,'Spaghetti Aglio Olio','Pasta bawang putih dengan cabai kering.',40000,NULL,'kitchen',1),
 (4,'French Fries','Kentang goreng renyah dengan saus.',22000,NULL,'kitchen',1),
 (4,'Croissant Butter','Croissant hangat berlapis mentega.',24000,NULL,'kitchen',1),
 (4,'Tiramisu Cake','Kue lembut rasa kopi dan krim mascarpone.',32000,NULL,'kitchen',1);

-- ---------- Kode promo (hadiah dari game) ----------
CREATE TABLE promo_codes (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(30) NOT NULL UNIQUE,
    user_id          INT UNSIGNED NOT NULL,
    discount_percent TINYINT UNSIGNED NOT NULL,
    source           VARCHAR(20) NOT NULL DEFAULT 'game',
    is_used          TINYINT(1) NOT NULL DEFAULT 0,
    used_order_id    INT UNSIGNED NULL,
    expires_at       DATETIME NOT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_promo_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Pesanan ----------
CREATE TABLE orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code     VARCHAR(20) NOT NULL UNIQUE,
    user_id        INT UNSIGNED NOT NULL,
    customer_name  VARCHAR(100) NOT NULL,
    order_type     ENUM('dine_in','takeaway') NOT NULL DEFAULT 'dine_in',
    table_number   VARCHAR(10) NULL,
    subtotal       INT UNSIGNED NOT NULL,
    discount       INT UNSIGNED NOT NULL DEFAULT 0,
    promo_code_id  INT UNSIGNED NULL,
    total_price    INT UNSIGNED NOT NULL,
    payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
    payment_method ENUM('cash','qris','transfer') NULL,
    order_status   ENUM('pending','processing','ready','completed','cancelled') NOT NULL DEFAULT 'pending',
    cashier_id     INT UNSIGNED NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    paid_at        DATETIME NULL,
    ready_at       DATETIME NULL,
    completed_at   DATETIME NULL,
    INDEX idx_orders_status (order_status, payment_status),
    INDEX idx_orders_created (created_at),
    CONSTRAINT fk_orders_user    FOREIGN KEY (user_id)    REFERENCES users(id),
    CONSTRAINT fk_orders_cashier FOREIGN KEY (cashier_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NULL,
    product_name VARCHAR(100) NOT NULL,      -- salinan nama saat dipesan
    price        INT UNSIGNED NOT NULL,      -- salinan harga saat dipesan
    qty          INT UNSIGNED NOT NULL,
    subtotal     INT UNSIGNED NOT NULL,
    station      ENUM('barista','kitchen') NOT NULL,
    note         VARCHAR(150) NULL,
    item_status  ENUM('pending','preparing','ready') NOT NULL DEFAULT 'pending',
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;
