-- =====================================================================
-- MWO Optical - initial seed data (run once, right after schema.sql)
--
-- Default login:  username: admin   password: Admin@123
-- The admin is forced to choose a new password on first login.
-- =====================================================================
USE opticalshop;
SET NAMES utf8mb4;

-- Default branch
INSERT INTO branches (id, code, name, address, phone, phone2, receipt_footer, active) VALUES
  (1, 'MWO1', 'Mogadisho Watch & Optical – Main', 'Mogadishu, Somalia', NULL, NULL, NULL, 1);

-- Default admin (password: Admin@123, must change on first login)
INSERT INTO users (id, branch_id, full_name, username, password_hash, role, active, must_change_password) VALUES
  (1, 1, 'System Administrator', 'admin',
   '$2y$10$ouW4zGNzza/i8QQhfn.QCein6uyVym32QBIP6mFihmlZ39bVR.JZm', 'admin', 1, 1);

-- Product categories
INSERT INTO categories (name, sku_prefix, track_stock, is_lens, sort_order) VALUES
  ('Frames',         'FRM', 1, 0, 1),
  ('Lenses',         'LNS', 1, 1, 2),
  ('Contact Lenses', 'CTL', 1, 0, 3),
  ('Sunglasses',     'SUN', 1, 0, 4),
  ('Accessories',    'ACC', 1, 0, 5),
  ('Services',       'SRV', 0, 0, 6);

-- Payment methods
INSERT INTO payment_methods (name, sort_order) VALUES
  ('Cash', 1), ('EVC Plus', 2), ('eDahab', 3), ('Bank', 4);

-- Global settings (edit in Settings screen)
INSERT INTO settings (setting_key, setting_value) VALUES
  ('shop_name',      'Mogadisho Watch & Optical'),
  ('shop_phones',    ''),
  ('shop_address',   'Mogadishu, Somalia'),
  ('shop_logo',      ''),
  ('exam_fee',       '0.00'),
  ('receipt_footer', 'Thank you for your business!');
