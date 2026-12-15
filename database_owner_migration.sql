-- Run this once on an existing vendor_stall_db database.
USE vendor_stall_db;

-- Convert existing staff accounts to owner accounts.
UPDATE users SET role = 'owner' WHERE role = 'staff';

ALTER TABLE users
MODIFY role ENUM('admin', 'owner', 'vendor') NOT NULL DEFAULT 'vendor';

INSERT INTO stall_owners (user_id, owner_name, contact_no)
SELECT u.user_id,
       CONCAT(TRIM(CONCAT_WS(' ', u.first_name, u.middle_name, u.last_name))),
       NULL
FROM users u
LEFT JOIN stall_owners o ON o.user_id = u.user_id
WHERE u.role = 'owner' AND o.owner_id IS NULL;

CREATE TABLE IF NOT EXISTS stall_owners (
    owner_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL UNIQUE,
    owner_name  VARCHAR(100) NOT NULL,
    contact_no  VARCHAR(20)  NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_stall_owners_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE stalls
ADD COLUMN owner_id INT NULL AFTER type_id,
ADD CONSTRAINT fk_stalls_owner
    FOREIGN KEY (owner_id) REFERENCES stall_owners(owner_id)
    ON DELETE SET NULL;

UPDATE stalls s
JOIN stall_owners o ON o.owner_id = (
    SELECT MIN(owner_id) FROM stall_owners
)
SET s.owner_id = o.owner_id
WHERE s.owner_id IS NULL;
