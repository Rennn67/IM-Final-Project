-- =====================================================
-- Vendor Stall Booking & Management System
-- Requires MySQL 8.0.16+ (CHECK constraints are enforced)
-- =====================================================

DROP DATABASE IF EXISTS vendor_stall_db;
CREATE DATABASE vendor_stall_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE vendor_stall_db;

-- -----------------------------------------------------
-- USERS: login and identity
-- -----------------------------------------------------
CREATE TABLE users (
    user_id        INT AUTO_INCREMENT PRIMARY KEY,
    first_name     VARCHAR(50)  NOT NULL,
    middle_name    VARCHAR(50)  NULL,
    last_name      VARCHAR(50)  NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    google_id      VARCHAR(30)  NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('admin', 'owner', 'vendor') NOT NULL DEFAULT 'vendor',
    is_active      BOOLEAN      NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- VENDORS: business profile (1 user : 0..1 vendor)
-- -----------------------------------------------------
CREATE TABLE vendors (
    vendor_id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id            INT          NOT NULL UNIQUE,
    business_name      VARCHAR(100) NOT NULL,
    contact_no         VARCHAR(20)  NULL,
    business_category  VARCHAR(50)  NULL,
    permit_no          VARCHAR(50)  NULL,
    status             ENUM('pending', 'approved', 'suspended') NOT NULL DEFAULT 'pending',
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vendors_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- STALL OWNERS: users who own and manage physical stalls
-- -----------------------------------------------------
CREATE TABLE stall_owners (
    owner_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL UNIQUE,
    owner_name  VARCHAR(100) NOT NULL,
    contact_no  VARCHAR(20)  NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_stall_owners_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- STALL_TYPES: pricing lookup
-- -----------------------------------------------------
CREATE TABLE stall_types (
    type_id      INT AUTO_INCREMENT PRIMARY KEY,
    type_name    VARCHAR(50)    NOT NULL UNIQUE,
    daily_rate   DECIMAL(10,2)  NOT NULL CHECK (daily_rate >= 0),
    description  VARCHAR(255)   NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- STALLS: physical stalls (status = physical state only)
-- -----------------------------------------------------
CREATE TABLE stalls (
    stall_id    INT AUTO_INCREMENT PRIMARY KEY,
    type_id     INT          NOT NULL,
    owner_id    INT          NULL,
    stall_code  VARCHAR(20)  NOT NULL UNIQUE,
    location    VARCHAR(100) NULL,
    size        VARCHAR(30)  NULL,
    status      ENUM('active', 'maintenance', 'inactive') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_stalls_type
        FOREIGN KEY (type_id) REFERENCES stall_types(type_id)
        ON UPDATE CASCADE,
    CONSTRAINT fk_stalls_owner
        FOREIGN KEY (owner_id) REFERENCES stall_owners(owner_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- BOOKINGS
-- -----------------------------------------------------
CREATE TABLE bookings (
    booking_id    INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id     INT           NOT NULL,
    stall_id      INT           NOT NULL,
    start_date    DATE          NOT NULL,
    end_date      DATE          NOT NULL,
    daily_rate    DECIMAL(10,2) NOT NULL,           -- price snapshot
    total_amount  DECIMAL(10,2) NOT NULL,
    status        ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed')
                  NOT NULL DEFAULT 'pending',
    approved_by   INT           NULL,
    approved_at   DATETIME      NULL,
    cancel_reason VARCHAR(255)  NULL,
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_booking_dates CHECK (end_date >= start_date),
    CONSTRAINT fk_bookings_vendor
        FOREIGN KEY (vendor_id) REFERENCES vendors(vendor_id),
    CONSTRAINT fk_bookings_stall
        FOREIGN KEY (stall_id) REFERENCES stalls(stall_id),
    CONSTRAINT fk_bookings_approver
        FOREIGN KEY (approved_by) REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_bookings_stall_dates (stall_id, start_date, end_date),
    INDEX idx_bookings_vendor (vendor_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- BOOKING_DAYS: one row per booked day; blocks double-booking
-- -----------------------------------------------------
CREATE TABLE booking_days (
    booking_id    INT  NOT NULL,
    stall_id      INT  NOT NULL,
    booking_date  DATE NOT NULL,
    PRIMARY KEY (booking_id, booking_date),
    UNIQUE KEY uq_stall_date (stall_id, booking_date),
    CONSTRAINT fk_days_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_days_stall
        FOREIGN KEY (stall_id) REFERENCES stalls(stall_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- PAYMENTS
-- -----------------------------------------------------
CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    booking_id      INT           NOT NULL,
    amount          DECIMAL(10,2) NOT NULL CHECK (amount > 0),
    payment_method  ENUM('cash', 'gcash', 'card', 'bank') NOT NULL,
    payment_type    ENUM('deposit', 'full', 'refund')     NOT NULL DEFAULT 'full',
    reference_no    VARCHAR(50)   NULL,
    status          ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
    paid_at         DATETIME      NULL,
    recorded_by     INT           NULL,
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id),
    CONSTRAINT fk_payments_recorder
        FOREIGN KEY (recorded_by) REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_payments_booking (booking_id)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- FEEDBACK: one review per booking
-- -----------------------------------------------------
CREATE TABLE feedback (
    feedback_id  INT AUTO_INCREMENT PRIMARY KEY,
    booking_id   INT       NOT NULL UNIQUE,
    rating       TINYINT   NOT NULL,
    comment      TEXT      NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_feedback_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- STALL_RENTALS: a vendor sublets part of a booking
-- -----------------------------------------------------
CREATE TABLE stall_rentals (
    rental_id      INT AUTO_INCREMENT PRIMARY KEY,
    booking_id     INT           NOT NULL,           -- owner's booking
    renter_id      INT           NOT NULL,           -- vendor renting it
    start_date     DATE          NOT NULL,
    end_date       DATE          NOT NULL,
    rental_amount  DECIMAL(10,2) NOT NULL CHECK (rental_amount >= 0),
    status         ENUM('pending', 'approved', 'rejected', 'ended') NOT NULL DEFAULT 'pending',
    approved_by    INT           NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rental_dates CHECK (end_date >= start_date),
    CONSTRAINT fk_rentals_booking
        FOREIGN KEY (booking_id) REFERENCES bookings(booking_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_rentals_renter
        FOREIGN KEY (renter_id) REFERENCES vendors(vendor_id),
    CONSTRAINT fk_rentals_approver
        FOREIGN KEY (approved_by) REFERENCES users(user_id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- VIEW: stalls with their type and rate
-- -----------------------------------------------------
CREATE VIEW v_stall_details AS
SELECT s.stall_id, s.stall_code, s.location, s.size, s.status,
       t.type_name, t.daily_rate
FROM stalls s
JOIN stall_types t ON t.type_id = s.type_id;

-- =====================================================
-- SAMPLE DATA
-- =====================================================
INSERT INTO users (first_name, middle_name, last_name, email, password_hash, role) VALUES
('Ana',   'Reyes', 'Cruz',   'admin@example.com',  '$2y$10$chvWCUmLdKq40TjNJIeLPerjRzszfc8FqUaRX2j/atHXwiqUj829i', 'admin'),
('Carla', 'Lim',   'Diaz',   'carla@example.com',  '$2y$10$chvWCUmLdKq40TjNJIeLPerjRzszfc8FqUaRX2j/atHXwiqUj829i', 'vendor'),
('Dante', NULL,    'Ramos',  'dante@example.com',  '$2y$10$chvWCUmLdKq40TjNJIeLPerjRzszfc8FqUaRX2j/atHXwiqUj829i', 'vendor'),
('Maria', NULL,    'Flores', 'owner@example.com',  '$2y$10$chvWCUmLdKq40TjNJIeLPerjRzszfc8FqUaRX2j/atHXwiqUj829i', 'owner');

INSERT INTO vendors (user_id, business_name, contact_no, business_category, status) VALUES
(2, 'Carla''s Kitchen',  '09171234567', 'Food',    'approved'),
(3, 'Dante Crafts',      '09181234567', 'Handicraft', 'approved');

INSERT INTO stall_owners (user_id, owner_name, contact_no) VALUES
(4, 'Flores Stall Properties', '09191234567');

INSERT INTO stall_types (type_name, daily_rate, description) VALUES
('Small',  300.00, 'Compact stall for light goods'),
('Medium', 500.00, 'Standard stall'),
('Large',  800.00, 'Large stall with extra space');

INSERT INTO stalls (type_id, owner_id, stall_code, location, size, status) VALUES
(1, 1, 'A-01', 'Zone A', '2x2 m', 'active'),
(2, 1, 'B-01', 'Zone B', '3x3 m', 'active'),
(3, 1, 'C-01', 'Zone C', '4x4 m', 'active');

-- Example approved booking: Carla books B-01 for 3 days
INSERT INTO bookings
    (vendor_id, stall_id, start_date, end_date, daily_rate, total_amount, status, approved_by, approved_at)
VALUES
    (1, 2, '2026-12-05', '2026-12-07', 500.00, 1500.00, 'approved', 1, NOW());

INSERT INTO booking_days (booking_id, stall_id, booking_date) VALUES
(1, 2, '2026-12-05'),
(1, 2, '2026-12-06'),
(1, 2, '2026-12-07');

INSERT INTO payments (booking_id, amount, payment_method, payment_type, reference_no, status, paid_at, recorded_by) VALUES
(1, 1500.00, 'gcash', 'full', 'GC-0001', 'paid', NOW(), 2);

-- Stalls available for a date range (replace dates):
 SELECT s.*
 FROM stalls s
 WHERE s.status = 'active'
   AND s.stall_id NOT IN (
       SELECT stall_id FROM booking_days
       WHERE booking_date BETWEEN '2026-12-05' AND '2026-12-07'
   );
