DROP DATABASE IF EXISTS water_station;
CREATE DATABASE water_station;
USE water_station;
CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY,
 fullname VARCHAR(100) NOT NULL,
 email VARCHAR(100) UNIQUE,
 phone VARCHAR(20) NOT NULL UNIQUE,
 address VARCHAR(255) NOT NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('user','admin') DEFAULT 'user',
 verified TINYINT DEFAULT 0,
 otp_hash VARCHAR(255) NULL,
 otp_expires INT DEFAULT 0,
 otp_attempts INT DEFAULT 0,
 otp_sent_at INT DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE products(
 id INT AUTO_INCREMENT PRIMARY KEY,
 category VARCHAR(60) NOT NULL,
 name VARCHAR(100) NOT NULL,
 price DECIMAL(8,2) NOT NULL,
 active TINYINT DEFAULT 1,
 image VARCHAR(100) DEFAULT 'refill.svg'
);
CREATE TABLE orders(
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 total DECIMAL(10,2) NOT NULL,
 address VARCHAR(255) NOT NULL,
 status ENUM('Pending','Out for Delivery','Delivered','Cancelled') DEFAULT 'Pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE order_items(
 id INT AUTO_INCREMENT PRIMARY KEY,
 order_id INT NOT NULL,
 name VARCHAR(100) NOT NULL,
 price DECIMAL(8,2) NOT NULL,
 qty INT NOT NULL,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
);
INSERT INTO products(category,name,price) VALUES
('Regular Refill (5 gal)','Mineral Water',20),
('Regular Refill (5 gal)','Purified Water',25),
('Regular Refill (5 gal)','Alkaline Water',30),
('5 Gallons Round Container','Mineral (with water)',200),
('5 Gallons Round Container','Purified / Alkaline (with water)',210),
('5 Gallons Round Container','Empty Round Jug',185),
('5 Gallons Slim Container','Mineral (with water)',235),
('5 Gallons Slim Container','Purified / Alkaline (with water)',240),
('5 Gallons Slim Container','Empty Slim Jug',210),
('Bottled Water','350ml Cold Mineral Water',10),
('Bottled Water','350ml Half Case (12 pcs)',90),
('Bottled Water','350ml 1 Case (24 pcs)',180),
('Bottled Water','500ml Cold Mineral Water',12),
('Bottled Water','500ml Half Case (12 pcs)',100),
('Bottled Water','500ml 1 Case (24 pcs)',200),
('Replacement Caps','Round Umbrella Cap',10),
('Replacement Caps','Faucet',35),
('Replacement Caps','Slim Small Mouth Cap',12),
('Replacement Caps','Slim Big Mouth Cap',20),
('Replacement Caps','Slim White Secure Lid',15);

UPDATE products SET image='refill.svg' WHERE category LIKE 'Regular Refill%';
UPDATE products SET image='round-jug.jpg' WHERE category LIKE '5 Gallons Round%';
UPDATE products SET image='slim-jug.jpg' WHERE category LIKE '5 Gallons Slim%';
UPDATE products SET image='bottle.jpg' WHERE category='Bottled Water';
UPDATE products SET image='caps.svg' WHERE category='Replacement Caps';
UPDATE products SET image='faucet.svg' WHERE name='Faucet';
