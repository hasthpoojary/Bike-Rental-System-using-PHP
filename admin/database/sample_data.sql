-- Insert sample bike categories
INSERT INTO bike_categories (name, description, hourly_rate, daily_rate) VALUES
('Mountain Bikes', 'Durable bikes designed for off-road trails and rough terrain', 15.00, 75.00),
('Road Bikes', 'Lightweight bikes optimized for speed on paved roads', 12.00, 60.00),
('Hybrid Bikes', 'Versatile bikes suitable for both city and light trail riding', 10.00, 50.00),
('Electric Bikes', 'Power-assisted bikes for easier riding and longer distances', 20.00, 100.00),
('Kids Bikes', 'Smaller bikes designed for children', 8.00, 40.00);

-- Insert sample bikes
INSERT INTO bikes (name, category_id, description, image, status, mileage, registration_year, last_service_date, condition_rating, frame_size, color, serial_number, purchase_date, purchase_price, notes) VALUES
-- Mountain Bikes
('Trek X-Caliber 8', 1, 'High-performance mountain bike with 29" wheels and hydraulic disc brakes', 'trek_xcaliber.jpg', 'available', 1250.50, 2022, '2023-12-15', 'excellent', 'M', 'Matte Black', 'TRK-MTB-2022-001', '2022-01-15', 1299.99, 'Regular maintenance performed'),
('Giant Talon 2', 1, 'Entry-level mountain bike perfect for beginners', 'giant_talon.jpg', 'available', 850.75, 2023, '2024-01-10', 'good', 'L', 'Forest Green', 'GNT-MTB-2023-002', '2023-03-20', 899.99, 'New tires installed'),
('Specialized Rockhopper', 1, 'Versatile mountain bike with modern geometry', 'specialized_rockhopper.jpg', 'available', 2100.25, 2021, '2023-11-05', 'good', 'S', 'Blue', 'SPC-MTB-2021-003', '2021-06-10', 1099.99, 'Chain replaced recently'),

-- Road Bikes
('Trek Domane AL 2', 2, 'Aluminum road bike with endurance geometry', 'trek_domane.jpg', 'available', 3500.00, 2022, '2024-01-20', 'excellent', '54cm', 'Red', 'TRK-RD-2022-004', '2022-02-28', 999.99, 'Regular tune-ups'),
('Giant Contend 3', 2, 'Entry-level road bike with Shimano components', 'giant_contend.jpg', 'available', 2800.50, 2023, '2023-12-10', 'good', '56cm', 'White', 'GNT-RD-2023-005', '2023-04-15', 799.99, 'New brake pads'),
('Specialized Allez', 2, 'Lightweight road bike for racing and training', 'specialized_allez.jpg', 'available', 4200.75, 2021, '2024-01-05', 'excellent', '58cm', 'Black', 'SPC-RD-2021-006', '2021-08-20', 1199.99, 'Recently serviced'),

-- Hybrid Bikes
('Trek FX 2', 3, 'Comfortable hybrid bike for city commuting', 'trek_fx.jpg', 'available', 1800.25, 2023, '2023-11-20', 'good', 'M', 'Silver', 'TRK-HYB-2023-007', '2023-01-10', 699.99, 'Regular maintenance'),
('Giant Escape 2', 3, 'Versatile hybrid bike with upright riding position', 'giant_escape.jpg', 'available', 950.50, 2023, '2024-01-15', 'excellent', 'L', 'Blue', 'GNT-HYB-2023-008', '2023-05-20', 649.99, 'New grips installed'),
('Specialized Sirrus', 3, 'Lightweight hybrid bike for fitness and commuting', 'specialized_sirrus.jpg', 'available', 2200.00, 2022, '2023-12-05', 'good', 'S', 'Green', 'SPC-HYB-2022-009', '2022-07-15', 799.99, 'Chain cleaned and lubed'),

-- Electric Bikes
('Trek Verve+ 2', 4, 'Comfort electric bike with Bosch motor', 'trek_verve.jpg', 'available', 1200.75, 2023, '2024-01-10', 'excellent', 'M', 'Gray', 'TRK-EB-2023-010', '2023-02-15', 2999.99, 'Battery checked regularly'),
('Giant Explore E+', 4, 'Electric bike for adventure and touring', 'giant_explore.jpg', 'available', 850.25, 2023, '2023-12-20', 'good', 'L', 'Black', 'GNT-EB-2023-011', '2023-06-10', 3499.99, 'Motor serviced recently'),
('Specialized Turbo Vado', 4, 'High-performance electric bike for urban commuting', 'specialized_vado.jpg', 'available', 1500.50, 2022, '2024-01-05', 'excellent', '54cm', 'Red', 'SPC-EB-2022-012', '2022-09-20', 3999.99, 'Regular battery maintenance'),

-- Kids Bikes
('Trek Precaliber 24', 5, '24" wheel kids bike with adjustable seat', 'trek_precaliber.jpg', 'available', 300.25, 2023, '2023-11-15', 'excellent', '24"', 'Blue', 'TRK-KID-2023-013', '2023-03-10', 399.99, 'Perfect for 8-12 year olds'),
('Giant XTC Jr', 5, 'Kids mountain bike with 20" wheels', 'giant_xtc.jpg', 'available', 150.50, 2023, '2024-01-10', 'good', '20"', 'Green', 'GNT-KID-2023-014', '2023-07-20', 349.99, 'Training wheels available'),
('Specialized Riprock', 5, 'Durable kids bike with 16" wheels', 'specialized_riprock.jpg', 'available', 200.75, 2023, '2023-12-15', 'excellent', '16"', 'Red', 'SPC-KID-2023-015', '2023-05-15', 299.99, 'Perfect for 4-6 year olds'); 