ALTER TABLE stalls
    ADD COLUMN daily_rate DECIMAL(10,2) NULL AFTER size,
    ADD COLUMN image_path VARCHAR(255) NULL AFTER daily_rate;

-- Preserve each stall's current type-based price as its initial per-stall price.
UPDATE stalls s
JOIN stall_types t ON t.type_id = s.type_id
SET s.daily_rate = t.daily_rate
WHERE s.daily_rate IS NULL;
