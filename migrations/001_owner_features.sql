ALTER TABLE bookings
    ADD COLUMN rejection_reason TEXT NULL AFTER cancel_reason;
