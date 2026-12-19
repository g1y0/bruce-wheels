
UPDATE users SET role = 'staff' WHERE email = 'staff1@gmail.com';
UPDATE users SET role = 'admin' WHERE email = 'admin1@gmail.com';
UPDATE users SET role = 'customer' WHERE email IN ('cx1@gmail.com', 'cx2@gmail.com');

SET @cx1   := (SELECT user_id FROM users WHERE email = 'cx1@gmail.com');
SET @cx2   := (SELECT user_id FROM users WHERE email = 'cx2@gmail.com');
SET @staff := (SELECT user_id FROM users WHERE email = 'staff1@gmail.com');

INSERT INTO makes (make_id, name) VALUES
  (1, 'Disney'),
  (2, 'Toyota'),
  (3, 'Porsche'),
  (4, 'McLaren'),
  (5, 'Hyundai'),
  (6, 'BYD'),
  (7, 'Isuzu');

INSERT INTO models (model_id, make_id, name, body_type) VALUES
  (1, 1, 'Lightning Mcqueen', 'Sedan'),
  (2, 2, 'Sprinter Trueno AE86', 'Coupe'),
  (3, 2, 'Corolla Altis', 'Sedan'),
  (4, 2, 'Innova', 'MPV'),
  (5, 3, '911', 'Coupe'),
  (6, 3, '718 Cayman', 'Coupe'),
  (7, 3, 'Panamera', 'Sedan'),
  (8, 4, 'Senna', 'Coupe'),
  (9, 4, '720S', 'Coupe'),
  (10, 4, 'Artura', 'Coupe'),
  (11, 5, 'Stargazer', 'MPV'),
  (12, 5, 'Santa Fe', 'SUV'),
  (13, 5, 'Tucson', 'SUV'),
  (14, 6, 'Atto 3', 'SUV'),
  (15, 6, 'Seal', 'Sedan'),
  (16, 6, 'Sealion 6', 'SUV'),
  (17, 7, 'D-Max', 'Pickup'),
  (18, 7, 'mu-X', 'SUV'),
  (19, 7, 'Traviz', 'Truck');

INSERT INTO variants (variant_id, model_id, name, engine, transmission, fuel_type, seats, base_price) VALUES
  (1, 1, 'Radiator Spring Ver.', 'V8 racing engine', 'Manual', 'Gasoline', 1, '15000000.00'),
  (3, 1, 'Radiator Springs Ver.', 'V8 racing engine', 'Manual', 'Gasoline', 1, '13000000.00'),
  (4, 2, 'GT Apex', '1.6L 4A-GE', 'Manual', 'Gasoline', 4, '850000.00'),
  (5, 3, '1.8 V', '1.8L 2ZR-FE', 'CVT', 'Gasoline', 5, '950000.00'),
  (6, 4, '2.8 V', '2.8L 1GD-FTV', 'Automatic', 'Diesel', 7, '1150000.00'),
  (7, 5, 'Turbo S', '3.8L Twin-Turbo Flat-Six', 'Automatic', 'Gasoline', 4, '18500000.00'),
  (8, 6, 'GT4 RS', '4.0L Naturally Aspirated Flat-Six', 'Automatic', 'Gasoline', 2, '15000000.00'),
  (9, 7, 'Turbo', '4.0L Twin-Turbo V8', 'Automatic', 'Gasoline', 4, '12500000.00'),
  (10, 8, 'Standard', '4.0L Twin-Turbo V8', 'Automatic', 'Gasoline', 2, '100000000.00'),
  (11, 9, 'Performance', '4.0L Twin-Turbo V8', 'Automatic', 'Gasoline', 2, '22000000.00'),
  (12, 10, 'Standard', '3.0L Twin-Turbo V6 Hybrid', 'Automatic', 'Hybrid', 2, '18000000.00'),
  (13, 11, 'GLS', '1.5L Smartstream MPI', 'CVT', 'Gasoline', 7, '950000.00'),
  (14, 12, 'GLS', '2.2L CRDi Diesel', 'Automatic', 'Diesel', 7, '1850000.00'),
  (15, 13, 'GLS', '2.0L CRDi Diesel', 'Automatic', 'Diesel', 5, '1350000.00'),
  (16, 14, 'Extended Range', '60.48 kWh Electric Motor', 'Automatic', 'Electric', 5, '1450000.00'),
  (17, 15, 'Premium', '82.56 kWh Electric Motor', 'Automatic', 'Electric', 5, '2300000.00'),
  (18, 16, 'DM-i Premium', '1.5L Plug-in Hybrid', 'Automatic', 'Hybrid', 5, '1650000.00'),
  (19, 17, 'LS-E', '3.0L 4JJ3-TCX Turbo Diesel', 'Automatic', 'Diesel', 5, '1650000.00'),
  (20, 18, 'LS-E', '3.0L 4JJ3-TCX Turbo Diesel', 'Automatic', 'Diesel', 7, '1950000.00'),
  (21, 19, 'S', '2.5L 4JA1 Diesel', 'Manual', 'Diesel', 3, '850000.00');

INSERT INTO vehicles (vehicle_id, variant_id, vin, year, color, mileage_km, vehicle_condition, price, description, status, is_deleted, created_at, updated_at) VALUES
  (1, 1, '28571047152963815', 2006, 'Ruby Red', 48999, 'used', '15000000.00', 'I''m American made, Bud Light, Chevrolet. Kachow!', 'available', 1, '2026-12-05 19:37:54', '2026-12-05 19:50:22'),
  (3, 3, '28571047152963812', 2006, 'Ruby Red', 31385, 'new', '13000000.00', 'I''m American made, Bud Light, Chevrolet. Ka-chow!', 'available', 0, '2026-12-05 19:56:23', '2026-12-05 20:26:24'),
  (4, 4, 'TESTTOYOTAAE86001', 1985, 'White / Black', 85000, 'used', '850000.00', 'Classic Toyota AE86 Sprinter Trueno GT Apex with a 1.6L 4A-GE engine and manual transmission.', 'available', 0, '2026-12-05 20:14:46', '2026-12-05 20:14:46'),
  (5, 5, 'TESTTOYOTAALTIS01', 2021, 'White', 32000, 'used', '950000.00', 'Comfortable midsize sedan with a 1.8L engine, spacious cabin, and CVT transmission.', 'available', 0, '2026-12-05 20:17:13', '2026-12-05 20:17:13'),
  (6, 6, 'TESTTOYOTAINNOVA0', 2021, 'White', 35000, 'new', '1150000.00', 'Spacious Toyota Innova MPV with a 2.8L diesel engine, automatic transmission, and comfortable seven-seat capacity.', 'available', 0, '2026-12-05 20:19:06', '2026-12-05 20:19:06'),
  (7, 7, 'TESTPORSCHE911T00', 2023, 'Guards Red', 12000, 'used', '18500000.00', 'Porsche 911 Turbo S featuring a 3.8L twin-turbo flat-six engine, all-wheel drive, and automatic transmission.', 'available', 0, '2026-12-05 20:20:26', '2026-12-05 20:20:26'),
  (8, 8, 'TESTPORSCHE718GT4', 2023, 'White', 8500, 'new', '15000000.00', 'Porsche 718 Cayman GT4 RS featuring a naturally aspirated 4.0L flat-six engine and track-focused performance.', 'available', 0, '2026-12-05 20:21:28', '2026-12-05 20:26:32'),
  (9, 9, 'TESTPORSCHEPANAM0', 2022, 'Black', 18000, 'used', '12500000.00', 'Porsche Panamera Turbo featuring a 4.0L twin-turbo V8 engine, luxurious interior, and high-performance automatic transmission.', 'available', 0, '2026-12-05 20:21:43', '2026-12-05 20:21:43'),
  (10, 10, 'TESTMCLARENSENNA0', 2019, 'McLaren Orange', 4500, 'new', '100000000.00', 'McLaren Senna featuring a 4.0L twin-turbocharged V8 engine, lightweight construction, and extreme track-focused aerodynamics.', 'available', 0, '2026-12-05 20:23:00', '2026-12-05 20:26:38'),
  (11, 11, 'TESTMCLAREN720S00', 2021, 'Blue', 12000, 'new', '22000000.00', 'McLaren 720S Performance featuring a 4.0L twin-turbo V8 engine, carbon-fiber construction, and advanced aerodynamic design.', 'available', 0, '2026-12-05 20:23:09', '2026-12-05 20:26:42'),
  (12, 12, 'TESTMCLARENARTURA', 2023, 'Silver', 6000, 'used', '18000000.00', 'McLaren Artura featuring a 3.0L twin-turbo V6 hybrid powertrain, lightweight carbon-fiber architecture, and advanced performance technology.', 'available', 0, '2026-12-05 20:23:21', '2026-12-05 20:23:21'),
  (13, 13, 'TESTHYUNDAISTAR00', 2024, 'White', 12000, 'used', '950000.00', 'Family-friendly Hyundai Stargazer GLS with a 1.5L gasoline engine, CVT transmission, spacious cabin, and seven-seat capacity.', 'available', 0, '2026-12-05 20:32:10', '2026-12-05 20:32:10'),
  (14, 14, 'TESTHYUNDAISFE000', 2023, 'Gray', 18000, 'used', '1850000.00', 'Comfortable Hyundai Santa Fe family SUV with a 2.2L CRDi diesel engine, automatic transmission, and spacious seven-seat interior.', 'available', 0, '2026-12-05 20:32:29', '2026-12-05 20:32:29'),
  (15, 15, 'TESTHYUNDAITUCSON', 2022, 'White', 22000, 'used', '1350000.00', 'Hyundai Tucson family SUV with a diesel engine, automatic transmission, modern safety features, and comfortable five-seat interior.', 'available', 0, '2026-12-05 20:32:38', '2026-12-05 20:32:38'),
  (16, 16, 'TESTBYDATTO300000', 2024, 'White', 8000, 'used', '1450000.00', 'BYD Atto 3 Extended Range fully electric SUV featuring a 60.48 kWh battery, spacious five-seat interior, and modern technology.', 'available', 0, '2026-12-05 20:34:09', '2026-12-05 20:34:09'),
  (17, 17, 'TESTBYDSEAL000000', 2024, 'Blue', 6000, 'used', '2300000.00', 'BYD Seal Premium electric sedan featuring an 82.56 kWh battery, sleek aerodynamic design, and spacious five-seat interior.', 'available', 0, '2026-12-05 20:34:17', '2026-12-05 20:34:17'),
  (18, 18, 'TESTBYDSEALION000', 2025, 'White', 3000, 'used', '1650000.00', 'BYD Sealion 6 DM-i plug-in hybrid family SUV combining a 1.5L gasoline engine with electric drive technology and a spacious five-seat cabin.', 'available', 0, '2026-12-05 20:34:26', '2026-12-05 20:34:26'),
  (19, 19, 'TESTISUZUDMAX0000', 2024, 'White', 12000, 'used', '1650000.00', 'Isuzu D-Max LS-E double cab pickup featuring a 3.0L turbo diesel engine, automatic transmission, and versatile utility.', 'available', 0, '2026-12-05 20:35:53', '2026-12-05 20:35:53'),
  (20, 20, 'TESTISUZUMUX00000', 2023, 'Black', 18000, 'used', '1950000.00', 'Isuzu mu-X LS-E family SUV featuring a 3.0L turbo diesel engine, automatic transmission, and spacious seven-seat interior.', 'available', 0, '2026-12-05 20:36:01', '2026-12-05 20:36:01'),
  (21, 21, 'TESTISUZUTRAVIZ00', 2022, 'White', 28000, 'used', '850000.00', 'Isuzu Traviz S light commercial truck featuring a reliable diesel engine, manual transmission, and practical cargo capacity.', 'available', 0, '2026-12-05 20:36:10', '2026-12-05 20:36:10');


INSERT INTO vehicle_photos (vehicle_id, file_path, is_primary, sort_order) VALUES
  (3, 'vehicles/3/01.jpg', 1, 0),
  (3, 'vehicles/3/02.jpg', 0, 1),
  (3, 'vehicles/3/03.jpg', 0, 2),
  (4, 'vehicles/4/01.jpg', 1, 0),
  (4, 'vehicles/4/02.jpg', 0, 1),
  (4, 'vehicles/4/03.jpg', 0, 2),
  (5, 'vehicles/5/01.jpg', 1, 0),
  (5, 'vehicles/5/02.jpg', 0, 1),
  (5, 'vehicles/5/03.jpg', 0, 2),
  (6, 'vehicles/6/01.jpg', 1, 0),
  (6, 'vehicles/6/02.jpg', 0, 1),
  (6, 'vehicles/6/03.jpg', 0, 2),
  (7, 'vehicles/7/01.jpg', 1, 0),
  (7, 'vehicles/7/02.jpg', 0, 1),
  (7, 'vehicles/7/03.jpg', 0, 2),
  (8, 'vehicles/8/01.jpg', 1, 0),
  (8, 'vehicles/8/02.jpg', 0, 1),
  (8, 'vehicles/8/03.jpg', 0, 2),
  (9, 'vehicles/9/01.jpg', 1, 0),
  (9, 'vehicles/9/02.jpg', 0, 1),
  (9, 'vehicles/9/03.jpg', 0, 2),
  (10, 'vehicles/10/01.jpg', 1, 0),
  (10, 'vehicles/10/02.jpg', 0, 1),
  (10, 'vehicles/10/03.jpg', 0, 2),
  (11, 'vehicles/11/01.jpg', 1, 0),
  (11, 'vehicles/11/02.jpg', 0, 1),
  (11, 'vehicles/11/03.jpg', 0, 2),
  (12, 'vehicles/12/01.jpg', 1, 0),
  (12, 'vehicles/12/02.jpg', 0, 1),
  (12, 'vehicles/12/03.jpg', 0, 2),
  (13, 'vehicles/13/01.jpg', 1, 0),
  (13, 'vehicles/13/02.jpg', 0, 1),
  (13, 'vehicles/13/03.jpg', 0, 2),
  (14, 'vehicles/14/01.jpg', 1, 0),
  (14, 'vehicles/14/02.jpg', 0, 1),
  (14, 'vehicles/14/03.jpg', 0, 2),
  (15, 'vehicles/15/01.jpg', 1, 0),
  (15, 'vehicles/15/02.jpg', 0, 1),
  (15, 'vehicles/15/03.jpg', 0, 2),
  (16, 'vehicles/16/01.jpg', 1, 0),
  (16, 'vehicles/16/02.jpg', 0, 1),
  (16, 'vehicles/16/03.jpg', 0, 2),
  (17, 'vehicles/17/01.jpg', 1, 0),
  (17, 'vehicles/17/02.jpg', 0, 1),
  (17, 'vehicles/17/03.jpg', 0, 2),
  (18, 'vehicles/18/01.jpg', 1, 0),
  (18, 'vehicles/18/02.jpg', 0, 1),
  (18, 'vehicles/18/03.jpg', 0, 2),
  (19, 'vehicles/19/01.jpg', 1, 0),
  (19, 'vehicles/19/02.jpg', 0, 1),
  (19, 'vehicles/19/03.jpg', 0, 2),
  (20, 'vehicles/20/01.jpg', 1, 0),
  (20, 'vehicles/20/02.jpg', 0, 1),
  (20, 'vehicles/20/03.jpg', 0, 2),
  (21, 'vehicles/21/01.jpg', 1, 0),
  (21, 'vehicles/21/02.jpg', 0, 1),
  (21, 'vehicles/21/03.jpg', 0, 2);

INSERT INTO reservations (user_id, vehicle_id, status, handled_by) VALUES
  (@cx1, 5,  'pending',   NULL),
  (@cx1, 7,  'confirmed', @staff),
  (@cx2, 13, 'cancelled', @staff),
  (@cx2, 16, 'sold',      @staff),
  (@cx2, 9,  'pending',   NULL);

SET @res_sold := (SELECT reservation_id FROM reservations WHERE user_id = @cx2 AND vehicle_id = 16);

INSERT INTO sales (vehicle_id, customer_id, sold_by, reservation_id, sale_price) VALUES
  (16, @cx2, @staff, @res_sold, 1420000.00),
  (21, @cx1, @staff, NULL,       840000.00);

UPDATE vehicles SET status = 'reserved' WHERE vehicle_id = 7;
UPDATE vehicles SET status = 'sold'     WHERE vehicle_id IN (16, 21);

INSERT INTO wishlists (user_id, vehicle_id) VALUES
  (@cx1, 4), (@cx1, 10), (@cx1, 12),
  (@cx2, 7), (@cx2, 17), (@cx2, 18), (@cx2, 19);
