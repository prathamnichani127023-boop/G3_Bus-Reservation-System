-- Bus Reservation System (Advanced) - database schema + sample data
-- NOTE: this script DROPS and re-creates the database. Re-import = fresh start.
DROP DATABASE IF EXISTS bus_reservation;
CREATE DATABASE bus_reservation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bus_reservation;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(15) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  gender ENUM('Male','Female','Other') NOT NULL,
  dob DATE NOT NULL,
  address VARCHAR(255) NOT NULL,
  photo VARCHAR(80) NULL,
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  mobile_verified TINYINT(1) NOT NULL DEFAULT 0,
  two_factor TINYINT(1) NOT NULL DEFAULT 0,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  mobile VARCHAR(15) NOT NULL,
  photo VARCHAR(80) NULL,
  password VARCHAR(255) NOT NULL,
  two_factor TINYINT(1) NOT NULL DEFAULT 0,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL
) ENGINE=InnoDB;

-- "Remember me" tokens (only a SHA-256 hash of the secret is stored)
CREATE TABLE remember_tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('user','admin') NOT NULL,
  account_id INT NOT NULL,
  selector CHAR(18) NOT NULL UNIQUE,
  validator_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  INDEX idx_acct (role, account_id)
) ENGINE=InnoDB;

CREATE TABLE buses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bus_number VARCHAR(30) NOT NULL UNIQUE,
  bus_type ENUM('AC','Non-AC') NOT NULL DEFAULT 'AC',
  total_seats INT NOT NULL CHECK (total_seats > 0)
) ENGINE=InnoDB;

CREATE TABLE routes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  source VARCHAR(80) NOT NULL,
  destination VARCHAR(80) NOT NULL,
  distance_km INT NOT NULL,
  UNIQUE KEY uq_route (source, destination)
) ENGINE=InnoDB;

CREATE TABLE schedules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bus_id INT NOT NULL,
  route_id INT NOT NULL,
  travel_date DATE NOT NULL,
  departure_time TIME NOT NULL,
  arrival_time TIME NOT NULL,
  fare DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (bus_id) REFERENCES buses(id),
  FOREIGN KEY (route_id) REFERENCES routes(id),
  INDEX idx_search (route_id, travel_date)
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pnr VARCHAR(12) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  schedule_id INT NOT NULL,
  total_seats INT NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
  booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  cancelled_at DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (schedule_id) REFERENCES schedules(id)
) ENGINE=InnoDB;

CREATE TABLE passengers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  age INT NOT NULL,
  gender ENUM('Male','Female','Other') NOT NULL,
  seat_no INT NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('Card','UPI','NetBanking') NOT NULL,
  transaction_id VARCHAR(30) NOT NULL UNIQUE,
  status ENUM('Paid','Refunded') NOT NULL DEFAULT 'Paid',
  paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Default admin  -> username: admin   password: Admin@123   (change after first login)
INSERT INTO admin (username, name, email, mobile, password)
VALUES ('admin', 'Administrator', 'admin@busbook.test', '9999999999', '$2y$10$qDfS2Noug9ZLGUk13/Kfbe3HDHIG8kKGPbdR7R1h65L6IDMEktQ9m');

-- Demo user      -> username: demo    password: Demo@1234
INSERT INTO users (name, username, email, phone, password, gender, dob, address, email_verified, mobile_verified)
VALUES ('Demo User', 'demo', 'demo@example.com', '9876543210', '$2y$10$LSZIu5EB5vDjaG6opwixwelS0N3U38zjsF3TeEurbHqP5w4WmNOke', 'Male', '2000-01-15', '12, Demo Street, Rajkot, Gujarat', 1, 1);

-- Sample data
INSERT INTO buses (bus_number, bus_type, total_seats) VALUES
 ('GJ-03-AB-1234','AC',40), ('GJ-03-CD-5678','Non-AC',36), ('GJ-01-EF-9012','AC',32);
INSERT INTO routes (source, destination, distance_km) VALUES
 ('Rajkot','Ahmedabad',216), ('Ahmedabad','Rajkot',216), ('Rajkot','Surat',380), ('Surat','Mumbai',284);
INSERT INTO schedules (bus_id, route_id, travel_date, departure_time, arrival_time, fare)
SELECT 1, 1, CURDATE() + INTERVAL d DAY, '07:00', '11:30', 350 FROM (SELECT 1 d UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) x;
INSERT INTO schedules (bus_id, route_id, travel_date, departure_time, arrival_time, fare)
SELECT 2, 1, CURDATE() + INTERVAL d DAY, '15:00', '20:00', 250 FROM (SELECT 1 d UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) x;
INSERT INTO schedules (bus_id, route_id, travel_date, departure_time, arrival_time, fare)
SELECT 3, 3, CURDATE() + INTERVAL d DAY, '21:00', '05:00', 650 FROM (SELECT 1 d UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) x;
INSERT INTO schedules (bus_id, route_id, travel_date, departure_time, arrival_time, fare)
SELECT 1, 2, CURDATE() + INTERVAL d DAY, '17:00', '21:30', 350 FROM (SELECT 1 d UNION SELECT 2 UNION SELECT 3) x;
