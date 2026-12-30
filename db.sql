-- Saabzi.pk wholesale market schema (MySQL). Customer fields encrypted.
CREATE TABLE vendors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  area VARCHAR(150) NOT NULL,
  commission_percent DECIMAL(5,2) NOT NULL DEFAULT 8.00,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  category ENUM('vegetable','fruit','grocery') NOT NULL,
  unit ENUM('kg','dozen','crate','sack','piece') NOT NULL,
  min_qty INT NOT NULL DEFAULT 1,
  price_pkr INT NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (vendor_id) REFERENCES vendors(id)
);
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendor_id INT NOT NULL,
  customer_name_enc TEXT NOT NULL,
  customer_phone_enc TEXT NOT NULL,
  delivery_address_enc TEXT NOT NULL,
  items_json JSON NOT NULL,
  subtotal_pkr INT NOT NULL,
  delivery_fee_pkr INT NOT NULL,
  service_fee_pkr INT NOT NULL,
  total_pkr INT NOT NULL,
  payment_method VARCHAR(20) NOT NULL DEFAULT 'COD',
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  cod_collected_pkr INT NOT NULL DEFAULT 0,
  cash_dropped TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (vendor_id) REFERENCES vendors(id)
);
CREATE TABLE vendor_ledger (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  vendor_id INT NOT NULL,
  gross_pkr INT NOT NULL,
  commission_pkr INT NOT NULL,
  payout_pkr INT NOT NULL,
  payout_status VARCHAR(30) NOT NULL DEFAULT 'pending_next_day',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (vendor_id) REFERENCES vendors(id)
);
-- Seed pilot vendor and sample wholesale catalogue. Replace prices/stock
-- with real vendor rates before live launch; do not launch on sample prices.
INSERT INTO vendors (name, area) VALUES ('Pilot Wholesale Vendor', 'Johar Town, Lahore');
INSERT INTO products (vendor_id, name, category, unit, min_qty, price_pkr, stock) VALUES
(1, 'Potato', 'vegetable', 'sack', 1, 2800, 100),
(1, 'Onion', 'vegetable', 'sack', 1, 4200, 100),
(1, 'Tomato', 'vegetable', 'crate', 1, 1800, 100),
(1, 'Banana', 'fruit', 'dozen', 5, 180, 500),
(1, 'Apple', 'fruit', 'crate', 1, 6500, 50),
(1, 'Rice Basmati', 'grocery', 'sack', 1, 14500, 50),
(1, 'Cooking Oil', 'grocery', 'piece', 6, 620, 300);
