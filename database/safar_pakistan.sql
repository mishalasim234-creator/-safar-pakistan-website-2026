
-- =========================================
-- SAFAR PAKISTAN DATABASE
-- =========================================

CREATE DATABASE IF NOT EXISTS safar_pakistan
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

USE safar_pakistan;

-- =========================================
-- 1. USERS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================
-- 2. CITIES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS cities (
    city_id INT AUTO_INCREMENT PRIMARY KEY,
    city_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255)
);

-- =========================================
-- 3. BUSES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS buses (
    bus_id INT AUTO_INCREMENT PRIMARY KEY,
    bus_name VARCHAR(100) NOT NULL,
    bus_number VARCHAR(30) NOT NULL UNIQUE,
    bus_type VARCHAR(50),
    total_seats INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================
-- 4. ROUTES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS routes (
    route_id INT AUTO_INCREMENT PRIMARY KEY,
    departure_city INT NOT NULL,
    destination_city INT NOT NULL,
    distance_km DECIMAL(8,2),
    duration VARCHAR(50),
    FOREIGN KEY (departure_city) REFERENCES cities(city_id),
    FOREIGN KEY (destination_city) REFERENCES cities(city_id)
);

-- =========================================
-- 5. SCHEDULES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS schedules (
    schedule_id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    route_id INT NOT NULL,
    departure_time DATETIME NOT NULL,
    arrival_time DATETIME NOT NULL,
    ticket_price DECIMAL(10,2) NOT NULL,
    status ENUM('scheduled', 'cancelled', 'completed')
        DEFAULT 'scheduled',
    FOREIGN KEY (bus_id) REFERENCES buses(bus_id),
    FOREIGN KEY (route_id) REFERENCES routes(route_id)
);

-- =========================================
-- 6. SEATS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS seats (
    seat_id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    seat_number VARCHAR(10) NOT NULL,
    seat_type VARCHAR(30) DEFAULT 'Standard',
    FOREIGN KEY (bus_id) REFERENCES buses(bus_id),
    UNIQUE (bus_id, seat_number)
);

-- =========================================
-- 7. BOOKINGS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(20) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    booking_status ENUM('confirmed', 'cancelled')
        DEFAULT 'confirmed',
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id)
);

-- =========================================
-- 8. BOOKING SEATS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS booking_seats (
    booking_seat_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    schedule_id INT NOT NULL,
    seat_id INT NOT NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id),
    FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id),
    FOREIGN KEY (seat_id) REFERENCES seats(seat_id),
    UNIQUE (schedule_id, seat_id)
);

-- =========================================
-- 9. PAYMENTS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'paid', 'failed', 'refunded')
        DEFAULT 'pending',
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
);

-- =========================================
-- 10. REVIEWS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    rating INT NOT NULL,
    comment TEXT,
    review_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- =========================================
-- INSERT SAMPLE CITIES
-- =========================================

INSERT IGNORE INTO cities (city_name, description, image) VALUES
('Islamabad', 'The beautiful capital city of Pakistan.', 'islamabad.jpg'),
('Lahore', 'A historic city famous for culture and food.', 'lahore.jpg'),
('Karachi', 'The largest metropolitan city of Pakistan.', 'karachi.jpg'),
('Peshawar', 'A historic city known for its rich heritage.', 'peshawar.jpg'),
('Multan', 'The city of saints.', 'multan.jpg'),
('Faisalabad', 'An important industrial city.', 'faisalabad.jpg'),
('Murree', 'A popular hill station.', 'murree.jpg'),
('Skardu', 'A beautiful mountain destination.', 'skardu.jpg'),
('Hunza', 'A scenic valley in northern Pakistan.', 'hunza.jpg'),
('Swat', 'A beautiful valley known for its natural scenery.', 'swat.jpg'),
('Quetta', 'The capital of Balochistan.', 'quetta.jpg'),
('Gilgit', 'A mountain city in northern Pakistan.', 'gilgit.jpg');

-- =========================================
-- INSERT SAMPLE BUSES
-- =========================================

INSERT IGNORE INTO buses
(bus_name, bus_number, bus_type, total_seats) VALUES
('Royal Express', 'LEA-1001', 'Business Class', 40),
('Luxury Travels', 'LEA-1002', 'Executive Class', 36),
('Green Line Express', 'LEA-1003', 'Standard Class', 45),
('Northern Star', 'LEA-1004', 'Luxury Class', 32),
('Comfort Travels', 'LEA-1005', 'Economy Class', 40),
('Pakistan Express', 'LEA-1006', 'Business Class', 36);

-- =========================================
-- INSERT SAMPLE ROUTES
-- =========================================

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Lahore'),
    375, '4 hours 30 minutes'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Lahore')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Lahore'),
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    375, '4 hours 30 minutes'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Lahore')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Peshawar'),
    185, '2 hours 45 minutes'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Peshawar')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Lahore'),
    (SELECT city_id FROM cities WHERE city_name = 'Multan'),
    340, '4 hours'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Lahore')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Multan')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Lahore'),
    (SELECT city_id FROM cities WHERE city_name = 'Karachi'),
    1210, '16 hours'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Lahore')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Karachi')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Murree'),
    65, '1 hour 30 minutes'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Murree')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Skardu'),
    630, '12 hours'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Skardu')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Hunza'),
    600, '12 hours'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Hunza')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Lahore'),
    (SELECT city_id FROM cities WHERE city_name = 'Faisalabad'),
    185, '2 hours 30 minutes'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Lahore')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Faisalabad')
);

INSERT INTO routes
(departure_city, destination_city, distance_km, duration)
SELECT
    (SELECT city_id FROM cities WHERE city_name = 'Islamabad'),
    (SELECT city_id FROM cities WHERE city_name = 'Swat'),
    250, '4 hours'
WHERE NOT EXISTS (
    SELECT 1 FROM routes
    WHERE departure_city = (SELECT city_id FROM cities WHERE city_name = 'Islamabad')
    AND destination_city = (SELECT city_id FROM cities WHERE city_name = 'Swat')
);

-- =========================================
-- INSERT SAMPLE SCHEDULES
-- =========================================

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 08:00:00', '2026-12-05 12:30:00', 2500
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1001'
AND c1.city_name = 'Islamabad'
AND c2.city_name = 'Lahore'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 08:00:00'
);

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 10:00:00', '2026-12-05 14:30:00', 3000
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1002'
AND c1.city_name = 'Lahore'
AND c2.city_name = 'Islamabad'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 10:00:00'
);

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 09:00:00', '2026-12-05 11:45:00', 1800
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1003'
AND c1.city_name = 'Islamabad'
AND c2.city_name = 'Peshawar'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 09:00:00'
);

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 07:00:00', '2026-12-05 08:30:00', 1500
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1004'
AND c1.city_name = 'Islamabad'
AND c2.city_name = 'Murree'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 07:00:00'
);

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 13:00:00', '2026-12-05 17:00:00', 2200
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1005'
AND c1.city_name = 'Lahore'
AND c2.city_name = 'Multan'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 13:00:00'
);

INSERT INTO schedules
(bus_id, route_id, departure_time, arrival_time, ticket_price)
SELECT b.bus_id, r.route_id,
'2026-12-05 18:00:00', '2026-12-06 10:00:00', 5500
FROM buses b
JOIN routes r
JOIN cities c1 ON r.departure_city = c1.city_id
JOIN cities c2 ON r.destination_city = c2.city_id
WHERE b.bus_number = 'LEA-1006'
AND c1.city_name = 'Lahore'
AND c2.city_name = 'Karachi'
AND NOT EXISTS (
    SELECT 1 FROM schedules s
    WHERE s.bus_id = b.bus_id
    AND s.departure_time = '2026-12-05 18:00:00'
);

-- =========================================
-- GENERATE SEATS FOR ALL BUSES
-- =========================================

INSERT IGNORE INTO seats (bus_id, seat_number, seat_type)
SELECT
    b.bus_id,
    CONCAT('S', numbers.n),
    CASE
        WHEN numbers.n <= 4 THEN 'Premium'
        ELSE 'Standard'
    END
FROM buses b
CROSS JOIN (
    SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3
    UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12
    UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
    UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18
    UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21
    UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24
    UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
    UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
    UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33
    UNION ALL SELECT 34 UNION ALL SELECT 35 UNION ALL SELECT 36
    UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39
    UNION ALL SELECT 40 UNION ALL SELECT 41 UNION ALL SELECT 42
    UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
) AS numbers
WHERE numbers.n <= b.total_seats;
-- =========================================
-- 11. CONTACT MESSAGES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);