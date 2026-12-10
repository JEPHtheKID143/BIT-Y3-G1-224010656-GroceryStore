-- ============================================================
-- Online Grocery Store System  |  IGISUBIZO JOSEPH | 224010656
-- schema.sql  (MySQL 5.7+ / MariaDB 10.3+, InnoDB, utf8mb4)
-- Run FIRST, then seed.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS grocery_store
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE grocery_store;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

-- 1) users : accounts for customers and admins (passwords are hashed)
CREATE TABLE users (
  user_id       INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)   NOT NULL UNIQUE,
  email         VARCHAR(120)  NOT NULL UNIQUE,
  password_hash VARCHAR(255)  NOT NULL,
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2) products : grocery catalogue managed by the admin
CREATE TABLE products (
  product_id INT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120)   NOT NULL,
  category   VARCHAR(60)    NOT NULL,
  price      DECIMAL(10,2)  NOT NULL CHECK (price > 0),
  stock      INT UNSIGNED   NOT NULL DEFAULT 0,
  unit       VARCHAR(20)    NOT NULL DEFAULT 'piece',
  image_path VARCHAR(255)   NULL,
  INDEX idx_products_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3) orders : one row per checkout (belongs to one customer)
CREATE TABLE orders (
  order_id         INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  customer_id      INT UNSIGNED  NOT NULL,
  order_date       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total            DECIMAL(12,2) NOT NULL DEFAULT 0,
  delivery_address VARCHAR(255)  NOT NULL,
  status           ENUM('Pending','Processing','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  INDEX idx_orders_customer (customer_id),
  INDEX idx_orders_status (status),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES users(user_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4) order_items : the lines of an order (resolves orders N:M products)
CREATE TABLE order_items (
  item_id    INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED  NOT NULL,
  product_id INT UNSIGNED  NOT NULL,
  quantity   INT UNSIGNED  NOT NULL CHECK (quantity > 0),
  unit_price DECIMAL(10,2) NOT NULL,   -- price at the time of purchase
  UNIQUE KEY uq_order_product (order_id, product_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id)
    REFERENCES orders(order_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id)
    REFERENCES products(product_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
