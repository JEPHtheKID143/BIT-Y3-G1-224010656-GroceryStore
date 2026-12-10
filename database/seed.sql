-- ============================================================
-- seed.sql  (run AFTER schema.sql)
-- Demo logins:  admin / Admin@123    alice_m / Customer@123    eric_k / Customer@123
-- ============================================================
USE grocery_store;

INSERT INTO users (user_id, username, email, password_hash, role) VALUES
(1, 'admin',   'admin@grocery.test', '$2y$10$UJGvVcItYgcubs/7WoRpbe/agZ.Di03gBgP/AitlCTqaJmdnyeLgO', 'admin'),
(2, 'alice_m', 'alice@grocery.test', '$2y$10$Z738WsuiZvAf7n4hFafvQerUyWKwAuOCpGeNVycLFRiGAYo1loirS',  'customer'),
(3, 'eric_k',  'eric@grocery.test',  '$2y$10$Z738WsuiZvAf7n4hFafvQerUyWKwAuOCpGeNVycLFRiGAYo1loirS',  'customer');

INSERT INTO products (product_id, name, category, price, stock, unit, image_path) VALUES
(1,  'Bananas',            'Fruits',     800.00,  120, 'kg', 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=700&q=85'),
(2,  'Tomatoes',           'Vegetables', 1200.00, 80,  'kg', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?w=700&q=85'),
(3,  'Irish Potatoes',     'Vegetables', 600.00,  200, 'kg', 'https://images.unsplash.com/photo-1518977676601-b53f82aba655?w=700&q=85'),
(4,  'Carrots',            'Vegetables', 900.00,  60,  'kg', 'https://images.unsplash.com/photo-1445282768818-728615cc910a?w=700&q=85'),
(5,  'Onions',             'Vegetables', 1000.00, 90,  'kg', 'https://images.unsplash.com/photo-1518843875459-f738682238a6?w=700&q=85'),
(6,  'Avocado',            'Fruits',     300.00,  150, 'piece', 'https://images.unsplash.com/photo-1523049673857-eb18f1d7b578?w=700&q=85'),
(7,  'Pineapple',          'Fruits',     1500.00, 40,  'piece', 'https://images.unsplash.com/photo-1550258987-190a2d41a8ba?w=700&q=85'),
(8,  'Fresh Milk',         'Dairy',      1100.00, 75,  'litre', 'https://images.unsplash.com/photo-1563636619-e9143da7973b?w=700&q=85'),
(9,  'Eggs (tray of 12)',  'Dairy',      3600.00, 30,  'dozen', 'https://images.unsplash.com/photo-1506976785307-8732e854ad03?w=700&q=85'),
(10, 'Bread Loaf',         'Bakery',     1500.00, 25,  'piece', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=700&q=85'),
(11, 'Rice (5 kg bag)',    'Grains',     8500.00, 40,  'pack', 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=700&q=85'),
(12, 'Maize Flour (2 kg)', 'Pantry',     2200.00, 55,  'pack', 'https://images.unsplash.com/photo-1574323347407-f5e1ad6d020b?w=700&q=85'),
(13, 'Beans',              'Grains',     1400.00, 100, 'kg', 'https://images.unsplash.com/photo-1551754655-cd27e38d2076?w=700&q=85'),
(14, 'Cooking Oil',        'Pantry',     3000.00, 8,   'litre', 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=700&q=85'),
(15, 'Sugar',              'Pantry',     1800.00, 0,   'kg', 'https://images.unsplash.com/photo-1587049352851-8d4e89133924?w=700&q=85'),
(16, 'Salt (500 g)',       'Pantry',     500.00,  200, 'pack', 'https://images.unsplash.com/photo-1621406682182-9f2e6c9b7d8a?w=700&q=85'),
(17, 'Mineral Water 1.5 L','Beverages',  900.00,  5,   'piece', 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=700&q=85'),
(18, 'Orange Juice',       'Beverages',  2500.00, 35,  'litre', 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=700&q=85'),
(19, 'Chicken',            'Meat',       5500.00, 20,  'kg', 'https://images.unsplash.com/photo-1604503468506-a8da13d82791?w=700&q=85'),
(20, 'Laundry Soap Bar',   'Household',  1200.00, 70,  'pack', 'https://images.unsplash.com/photo-1585238342024-78d387f4a707?w=700&q=85');

INSERT INTO orders (order_id, customer_id, order_date, total, delivery_address, status) VALUES
(1, 2, '2026-11-02 10:15:00', 13100.00, 'KG 11 Ave, Kimironko, Kigali', 'Delivered'),
(2, 3, '2026-11-10 14:30:00', 8900.00,  'KK 15 Rd, Kicukiro, Kigali',   'Processing'),
(3, 2, '2026-11-14 09:05:00', 8700.00,  'KG 11 Ave, Kimironko, Kigali', 'Pending'),
(4, 3, '2026-10-28 18:45:00', 5000.00,  'KK 15 Rd, Kicukiro, Kigali',   'Cancelled');

INSERT INTO order_items (item_id, order_id, product_id, quantity, unit_price) VALUES
(1, 1, 11, 1, 8500.00),
(2, 1, 8,  2, 1100.00),
(3, 1, 1,  3, 800.00),
(4, 2, 19, 1, 5500.00),
(5, 2, 2,  2, 1200.00),
(6, 2, 5,  1, 1000.00),
(7, 3, 9,  2, 3600.00),
(8, 3, 10, 1, 1500.00),
(9, 4, 18, 2, 2500.00);
