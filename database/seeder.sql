-- source /var/www/ITECA-12-Project/database/seeder.sql

UPDATE users SET user_type = "admin";

INSERT INTO categories (category_name) VALUES
('Clothing'),
('Shoes'),
('Accessories'),
('Electronics'),
('Home');

INSERT INTO products
(seller_id, category_id, product_name, description, price, stock_quantity, image_path)
VALUES
(1, 1, 'Denim Jacket', 'Light blue denim jacket in good condition.', 350.00, 1, 'assets/images/products/denim-jacket.jpg'),
(1, 1, 'Black Hoodie', 'Comfortable black hoodie, lightly used.', 220.00, 1, 'assets/images/products/black-hoodie.jpg'),
(1, 1, 'Summer Dress', 'Floral summer dress, perfect for casual wear.', 280.00, 1, 'assets/images/products/summer-dress.jpg'),
(1, 1, 'White T-Shirt Bundle', 'Bundle of three plain white t-shirts.', 180.00, 3, 'assets/images/products/white-tshirt-bundle.jpg'),
(1, 1, 'Formal Blazer', 'Navy formal blazer suitable for events or work.', 450.00, 1, 'assets/images/products/formal-blazer.jpg'),

(1, 2, 'Nike Running Shoes', 'Running shoes with minor wear.', 600.00, 1, 'assets/images/products/nike-running-shoes.jpg'),
(1, 2, 'Brown Leather Boots', 'Stylish brown boots in fair condition.', 500.00, 1, 'assets/images/products/brown-leather-boots.jpg'),
(1, 2, 'White Sneakers', 'Clean white sneakers, worn a few times.', 380.00, 1, 'assets/images/products/white-sneakers.jpg'),
(1, 2, 'Black School Shoes', 'Black formal school shoes.', 250.00, 1, 'assets/images/products/black-school-shoes.jpg'),

(1, 3, 'Leather Handbag', 'Brown leather handbag with plenty of space.', 320.00, 1, 'assets/images/products/leather-handbag.jpg'),
(1, 3, 'Silver Watch', 'Minimal silver watch with black strap.', 200.00, 1, 'assets/images/products/silver-watch.jpg'),
(1, 3, 'Sunglasses', 'Trendy sunglasses with protective case.', 150.00, 1, 'assets/images/products/sunglasses.jpg'),
(1, 3, 'Backpack', 'Large backpack suitable for school or travel.', 275.00, 1, 'assets/images/products/backpack.jpg'),

(1, 4, 'Bluetooth Speaker', 'Portable speaker with clear sound.', 300.00, 1, 'assets/images/products/bluetooth-speaker.jpg'),
(1, 4, 'Wireless Mouse', 'Black wireless mouse, fully working.', 120.00, 1, 'assets/images/products/wireless-mouse.jpg'),
(1, 4, 'Phone Charger', 'Fast charger with USB-C cable.', 100.00, 1, 'assets/images/products/phone-charger.jpg'),
(1, 4, 'Desk Lamp', 'LED desk lamp with adjustable brightness.', 230.00, 1, 'assets/images/products/desk-lamp.jpg'),

(1, 5, 'Coffee Table', 'Small wooden coffee table for a lounge.', 650.00, 1, 'assets/images/products/coffee-table.jpg'),
(1, 5, 'Wall Mirror', 'Round wall mirror with black frame.', 400.00, 1, 'assets/images/products/wall-mirror.jpg'),
(1, 5, 'Decorative Plant Pot', 'Ceramic plant pot for indoor plants.', 90.00, 1, 'assets/images/products/plant-pot.jpg');