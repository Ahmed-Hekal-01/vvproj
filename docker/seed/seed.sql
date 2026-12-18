-- Controlled test data. Idempotent: running it again resets the shop.
-- Loaded at start-up and by "./vv reset". Dates are relative to today.
SET sql_mode = '';

-- 1. Remove everything earlier tests created -------------------------------
TRUNCATE oc_cart;
TRUNCATE oc_session;
TRUNCATE `oc_order`;
TRUNCATE oc_order_history;
TRUNCATE oc_order_option;
TRUNCATE oc_order_product;
TRUNCATE oc_order_subscription;
TRUNCATE oc_order_total;
TRUNCATE oc_coupon;
TRUNCATE oc_coupon_category;
TRUNCATE oc_coupon_history;
TRUNCATE oc_coupon_product;
TRUNCATE oc_customer;
TRUNCATE oc_customer_activity;
TRUNCATE oc_customer_ip;
TRUNCATE oc_customer_login;
TRUNCATE oc_customer_authorize;
TRUNCATE oc_address;
TRUNCATE oc_user_login;
UPDATE oc_statistics SET value = 0;

-- 2. Products --------------------------------------------------------------
-- 40 iPhone       : stock 10, the product used for quantity boundaries
-- 43 MacBook      : 500.00, no shipping needed, plenty of stock
-- 28 HTC Touch HD : stock 1, used for "last unit" tests
-- 49 Galaxy Tab   : stock 0
UPDATE oc_product SET quantity = 1000;
UPDATE oc_product SET quantity = 10, price = 100.0000, minimum = 1 WHERE product_id = 40;
UPDATE oc_product SET quantity = 100, price = 500.0000 WHERE product_id = 43;
UPDATE oc_product SET quantity = 1, price = 100.0000 WHERE product_id = 28;
UPDATE oc_product SET quantity = 0 WHERE product_id = 49;

-- 3. Coupons (BR-02) -------------------------------------------------------
INSERT INTO oc_coupon
  (coupon_id, name, code, type, discount, logged, shipping, total, date_start, date_end, uses_total, uses_customer, status, date_added)
VALUES
  (1, 'Valid 10 percent, min 100', 'SAVE10',   'P', 10, 0, 0, 100, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 30 DAY, 0, 0, 1, NOW()),
  (2, 'Valid 20 off, min 200',     'FIXED20',  'F', 20, 0, 0, 200, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 30 DAY, 0, 0, 1, NOW()),
  (3, 'Disabled',                  'DISABLED', 'P', 10, 0, 0, 100, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 30 DAY, 0, 0, 0, NOW()),
  (4, 'Expired',                   'EXPIRED',  'P', 10, 0, 0, 100, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 1 DAY,  0, 0, 1, NOW()),
  (5, 'Not started',               'FUTURE',   'P', 10, 0, 0, 100, CURDATE() + INTERVAL 1 DAY,  CURDATE() + INTERVAL 30 DAY, 0, 0, 1, NOW()),
  (6, 'Last valid day is today',   'LASTDAY',  'P', 10, 0, 0, 100, CURDATE() - INTERVAL 30 DAY, CURDATE(),                   0, 0, 1, NOW()),
  (7, 'Single use',                'ONCE',     'P', 10, 0, 0, 100, CURDATE() - INTERVAL 30 DAY, CURDATE() + INTERVAL 30 DAY, 1, 1, 1, NOW());

-- 4. Customer: customer@example.com / Passw0rd! ----------------------------
INSERT INTO oc_customer
  (customer_id, customer_group_id, store_id, language_id, firstname, lastname, email, telephone, password, custom_field, newsletter, ip, status, safe, commenter, date_added)
VALUES
  (1, 1, 0, 1, 'Test', 'Customer', 'customer@example.com', '0100000000', '$2y$10$bJLo9Nf.qS1U.nLVcWIwae6QmMUoirX0746TeMeraJoAkc/LtXnzy', '[]', 0, '127.0.0.1', 1, 0, 0, NOW());
INSERT INTO oc_address
  (address_id, customer_id, firstname, lastname, company, address_1, address_2, city, postcode, country_id, zone_id, custom_field, `default`)
VALUES
  (1, 1, 'Test', 'Customer', '', '1 Test Street', '', 'London', 'SW1A 1AA', 222, 3563, '[]', 1);

-- 5. Settings that would block an automated browser -------------------------
UPDATE oc_setting SET value = '' WHERE `key` = 'config_captcha';
