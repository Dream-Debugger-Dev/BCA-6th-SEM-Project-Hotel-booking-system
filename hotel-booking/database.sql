-- =====================================================================
-- Online Hotel Room Booking System  (StayEase Hotels)
-- BCA Final Year Project (DCA3202) - Anshik Kewat
--
-- HOW TO IMPORT
--   1. Start Apache + MySQL in the XAMPP Control Panel
--   2. Open http://localhost/phpmyadmin
--   3. Click "Import" -> choose this file -> Go
--      (this script creates the database itself, no need to pre-create it)
-- =====================================================================

DROP DATABASE IF EXISTS hotel_booking;
CREATE DATABASE hotel_booking
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE hotel_booking;

-- ---------------------------------------------------------------------
-- Customers
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    phone         VARCHAR(20)   NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Administrators
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)   NOT NULL UNIQUE,
    name          VARCHAR(100)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Room categories / types
-- ---------------------------------------------------------------------
CREATE TABLE room_types (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL UNIQUE,
    description TEXT
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Rooms
--   quantity = how many identical rooms of this listing exist.
--   Availability = quantity - (overlapping active bookings)
-- ---------------------------------------------------------------------
CREATE TABLE rooms (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    type_id         INT            NOT NULL,
    room_number     VARCHAR(20)    NOT NULL UNIQUE,
    price_per_night DECIMAL(10, 2) NOT NULL,
    capacity        INT            NOT NULL DEFAULT 2,
    amenities       TEXT,
    description     TEXT,
    image           VARCHAR(255)   DEFAULT 'standard.svg',
    status          ENUM('available', 'maintenance') NOT NULL DEFAULT 'available',
    quantity        INT            NOT NULL DEFAULT 1,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rooms_type
        FOREIGN KEY (type_id) REFERENCES room_types (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Bookings
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT            NOT NULL,
    room_id      INT            NOT NULL,
    check_in     DATE           NOT NULL,
    check_out    DATE           NOT NULL,
    guests       INT            NOT NULL DEFAULT 1,
    total_amount DECIMAL(10, 2) NOT NULL,
    status       ENUM('pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled')
                 NOT NULL DEFAULT 'pending',
    created_at   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_room
        FOREIGN KEY (room_id) REFERENCES rooms (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- Payments  (simulated - no real payment gateway is used)
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT            NOT NULL UNIQUE,
    amount     DECIMAL(10, 2) NOT NULL,
    method     ENUM('card', 'pay_at_hotel') NOT NULL,
    status     ENUM('paid', 'pending')      NOT NULL DEFAULT 'pending',
    txn_ref    VARCHAR(50),
    created_at DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking
        FOREIGN KEY (booking_id) REFERENCES bookings (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB;

-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Default administrator  ->  username: admin      password: Admin@123
INSERT INTO admins (username, name, password_hash) VALUES
('admin', 'System Administrator',
 '$2y$10$X541sg5PDZ5n.9egcdRi9OrzYu41kUVWsdd/eFQrrK7lGuVvkuOe.');

-- Demo customer          ->  email: demo@example.com   password: Demo@123
INSERT INTO users (name, email, phone, password_hash) VALUES
('Demo Customer', 'demo@example.com', '9876543210',
 '$2y$10$YVqUNWskJ0WBycDn57QCxOimgBxzaPG1UUeU8pL7GHeIY4h1li3rq');

-- Room categories
INSERT INTO room_types (name, description) VALUES
('Standard', 'Comfortable rooms with all essential amenities for budget travellers.'),
('Deluxe',   'Spacious rooms with premium interiors and city views.'),
('Suite',    'Luxury suites with a separate living area and best-in-class comfort.'),
('Family',   'Large rooms designed for families, with extra beds available.');

-- Rooms
INSERT INTO rooms (type_id, room_number, price_per_night, capacity, amenities, description, image, status, quantity) VALUES
(1, 'S-101', 1500.00, 2, 'Air Conditioning, Free Wi-Fi, LED TV, Attached Bathroom, Room Service',
 'A cosy standard room with a queen bed, ideal for solo travellers and couples.', 'standard.svg', 'available', 5),
(1, 'S-102', 1650.00, 2, 'Air Conditioning, Free Wi-Fi, LED TV, Tea/Coffee Maker',
 'Standard room on a higher floor with a garden-facing window.', 'standard.svg', 'available', 4),
(1, 'S-103', 1400.00, 1, 'Air Conditioning, Free Wi-Fi, LED TV, Work Desk',
 'Compact single room with a dedicated work desk for business travellers.', 'standard.svg', 'available', 3),
(2, 'D-201', 2500.00, 2, 'Air Conditioning, Free Wi-Fi, Smart TV, Mini Fridge, City View, Breakfast Included',
 'Deluxe room with modern interiors, a king bed and a wide city view.', 'deluxe.svg', 'available', 4),
(2, 'D-202', 2750.00, 3, 'Air Conditioning, Free Wi-Fi, Smart TV, Mini Fridge, Balcony, Breakfast Included',
 'Deluxe room with a private balcony and an optional extra bed.', 'deluxe.svg', 'available', 3),
(2, 'D-203', 2650.00, 2, 'Air Conditioning, Free Wi-Fi, Smart TV, Mini Bar, Bathtub',
 'Deluxe room featuring a bathtub and premium bedding.', 'deluxe.svg', 'available', 2),
(3, 'SU-301', 4500.00, 4, 'Air Conditioning, Free Wi-Fi, Smart TV, Living Area, Mini Bar, Breakfast, Airport Pickup',
 'Executive suite with a separate living room and panoramic windows.', 'suite.svg', 'available', 2),
(3, 'SU-302', 5200.00, 4, 'Air Conditioning, Free Wi-Fi, Smart TV, Jacuzzi, Living Area, Breakfast, Airport Pickup',
 'Premium suite with a jacuzzi and complimentary airport transfers.', 'suite.svg', 'available', 1),
(4, 'F-401', 3200.00, 4, 'Air Conditioning, Free Wi-Fi, LED TV, Two Queen Beds, Kids Friendly',
 'Family room with two queen beds and ample space for children.', 'family.svg', 'available', 3),
(4, 'F-402', 3600.00, 6, 'Air Conditioning, Free Wi-Fi, LED TV, Three Beds, Dining Table, Kids Friendly',
 'Large family room that comfortably accommodates up to six guests.', 'family.svg', 'available', 2);
