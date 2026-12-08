-- E-PRO Catalog Seed Data (includes generated product images in assets/images/products/)
UPDATE products SET mrp = 4500.00 WHERE name = 'E-Pro Stylish Hoody' AND mrp IS NULL;

INSERT INTO products (name, price, mrp, image, category, is_special)
SELECT * FROM (
    SELECT 'E-Pro Stylish Hoody' AS name, 3500.00 AS price, 4500.00 AS mrp, 'product2.png' AS image, 'Clothing' AS category, 1 AS is_special
    UNION ALL SELECT 'E-Pro Mechanical RGB Keyboard', 2999.00, 4499.00, 'gaming_keyboard.jpg', 'Electronics', 1
    UNION ALL SELECT 'E-Pro Titanium AMOLED Smartwatch', 4999.00, 6999.00, 'titanium_smartwatch.jpg', 'Wearables', 1
    UNION ALL SELECT 'E-Pro True Wireless Earbuds', 1999.00, 3499.00, 'wireless_earbuds.jpg', 'Audio', 1
    UNION ALL SELECT 'E-Pro Urban Tech Backpack', 1799.00, 2499.00, 'tech_backpack.jpg', 'Accessories', 0
    UNION ALL SELECT 'E-Pro ANC Studio Headphones', 3499.00, 4999.00, 'wireless_headphones.jpg', 'Audio', 1
    UNION ALL SELECT 'E-Pro Studio DSLR Camera', 28999.00, 34999.00, 'DSLR camera.png', 'Electronics', 1
    UNION ALL SELECT 'E-Pro ProBook Ultrabook Laptop', 54999.00, 64999.00, 'laptop.png', 'Electronics', 0
    UNION ALL SELECT 'E-Pro Studio Wireless Headphones', 2499.00, 3499.00, 'product3/product3.png', 'Audio', 0
    UNION ALL SELECT 'E-Pro Classic Travel Backpack', 1499.00, 1999.00, 'bag.png', 'Accessories', 0
    UNION ALL SELECT 'E-Pro Velocity Running Shoes', 2199.00, 2999.00, 'shoes.png', 'Footwear', 0
    UNION ALL SELECT 'E-Pro Street Pro Sneakers', 1899.00, 2599.00, 'sneaker.png', 'Footwear', 0
    UNION ALL SELECT 'E-Pro Aero Knit Trainers', 2399.00, 3199.00, 'shoes2.png', 'Footwear', 0
    UNION ALL SELECT 'E-Pro Casual Oxford Shirt', 1199.00, 1599.00, 'shirt.png', 'Clothing', 0
    UNION ALL SELECT 'Blue Hoodie', 1499.00, 1999.00, 'product4/product4.png', 'Clothing', 0
    UNION ALL SELECT 'Red Hoodie', 599.00, 999.00, 'product4/red.png', 'Clothing', 0
    UNION ALL SELECT 'Perfume', 1299.00, 1799.00, 'product1/product1d.png', 'Fragrance', 0
    UNION ALL SELECT 'Trimmer', 1450.00, 1999.00, 'product1/trim.png', 'Grooming', 0
    UNION ALL SELECT 'Hair Dryer', 2200.00, 2999.00, 'product1/hair.png', 'Appliances', 0
    UNION ALL SELECT 'Smart ring', 12500.00, 15999.00, 'product1/ring.png', 'Wearables', 0
    UNION ALL SELECT 'E-Pro Obsidian Bomber Jacket', 2799.00, 3999.00, 'bomber_jacket.jpg', 'Clothing', 1
    UNION ALL SELECT 'E-Pro Studio Slate Tablet & Stylus', 24999.00, 29999.00, 'tablet_stylus.jpg', 'Electronics', 1
    UNION ALL SELECT 'E-Pro Neon Surge Runners', 2899.00, 3999.00, 'running_sneakers.jpg', 'Footwear', 1
    UNION ALL SELECT 'E-Pro Titanium Polarized Aviators', 1499.00, 2299.00, 'polarized_aviators.jpg', 'Accessories', 0
    UNION ALL SELECT 'E-Pro Noir Reserve Eau De Parfum', 2199.00, 3299.00, 'luxury_perfume.jpg', 'Fragrance', 1
    UNION ALL SELECT 'E-Pro ProBlade Grooming Kit', 1899.00, 2799.00, 'grooming_kit.jpg', 'Grooming', 0
    UNION ALL SELECT 'E-Pro PureAura Smart Air Purifier', 5999.00, 7999.00, 'smart_purifier.jpg', 'Appliances', 1
    UNION ALL SELECT 'E-Pro Pulse Sport Smartwatch', 3499.00, 4999.00, 'smart 2.jpg', 'Wearables', 0
    UNION ALL SELECT 'E-Pro Streetwear Capsule Set', 2299.00, 3199.00, 'clothes.png', 'Clothing', 0
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM products p WHERE p.name = seed.name
);
