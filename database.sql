CREATE DATABASE IF NOT EXISTS ethiopian_flight;
USE ethiopian_flight;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin', 'staff') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_location VARCHAR(100) NOT NULL,
    to_location VARCHAR(100) NOT NULL,
    departure_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    economy_price DECIMAL(10, 2) NOT NULL,
    business_price DECIMAL(10, 2) NOT NULL,
    first_class_price DECIMAL(10, 2) NOT NULL,
    economy_seats INT NOT NULL DEFAULT 80,
    business_seats INT NOT NULL DEFAULT 15,
    first_class_seats INT NOT NULL DEFAULT 5,
    economy_available INT NOT NULL DEFAULT 80,
    business_available INT NOT NULL DEFAULT 15,
    first_class_available INT NOT NULL DEFAULT 5,
    status ENUM('active', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS flights_template (
    id INT AUTO_INCREMENT PRIMARY KEY,
    from_location VARCHAR(100) NOT NULL,
    to_location VARCHAR(100) NOT NULL,
    departure_time TIME NOT NULL,
    economy_price DECIMAL(10, 2) NOT NULL,
    business_price DECIMAL(10, 2) NOT NULL,
    first_class_price DECIMAL(10, 2) NOT NULL,
    economy_seats INT NOT NULL DEFAULT 80,
    business_seats INT NOT NULL DEFAULT 15,
    first_class_seats INT NOT NULL DEFAULT 5,
    days_available VARCHAR(50) NOT NULL -- e.g., 'Mon,Wed,Fri'
);

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pnr VARCHAR(10) UNIQUE,
    user_id INT NOT NULL,
    flight_id INT NOT NULL,
    class ENUM('Economy', 'Business', 'First Class') NOT NULL DEFAULT 'Economy',
    price_paid DECIMAL(10, 2) NOT NULL,
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    checked_in BOOLEAN DEFAULT FALSE,
    baggage_info VARCHAR(255) DEFAULT NULL,
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS trip_flights (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    flight_id INT NOT NULL,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'), -- password: password
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

INSERT INTO cities (name) VALUES 
('Addis Ababa'),
('Dire Dawa'),
('Mekelle'),
('Gondar'),
('Bahir Dar'),
('Hawassa'),
('Jimma'),
('Bishoftu');

INSERT INTO flights_template (from_location, to_location, departure_time, price, total_seats, days_available) VALUES 
('Addis Ababa', 'Dire Dawa', '08:00:00', 150.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'),
('Dire Dawa', 'Addis Ababa', '10:30:00', 150.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'),
('Addis Ababa', 'Mekelle', '09:00:00', 180.00, 100, 'Mon,Wed,Fri,Sun'),
('Mekelle', 'Addis Ababa', '11:30:00', 180.00, 100, 'Mon,Wed,Fri,Sun'),
('Addis Ababa', 'Bahir Dar', '07:30:00', 160.00, 100, 'Tue,Thu,Sat'),
('Bahir Dar', 'Addis Ababa', '10:00:00', 160.00, 100, 'Tue,Thu,Sat'),
('Addis Ababa', 'Gondar', '08:45:00', 175.00, 100, 'Mon,Wed,Sat'),
('Gondar', 'Addis Ababa', '11:15:00', 175.00, 100, 'Mon,Wed,Sat'),
('Addis Ababa', 'Hawassa', '14:00:00', 140.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'),
('Hawassa', 'Addis Ababa', '16:30:00', 140.00, 100, 'Mon,Tue,Wed,Thu,Fri,Sat,Sun'),
('Addis Ababa', 'Jimma', '13:00:00', 155.00, 100, 'Wed,Fri,Sun'),
('Jimma', 'Addis Ababa', '15:30:00', 155.00, 100, 'Wed,Fri,Sun'),
('Addis Ababa', 'Bishoftu', '10:00:00', 90.00, 100, 'Sat,Sun'),
('Bishoftu', 'Addis Ababa', '17:00:00', 90.00, 100, 'Sat,Sun');
