-- Phase 1 check for MySQL 8. Read-only: it changes nothing.
-- Run within 30 minutes after `php artisan migrate:fresh --seed`:
--   mysql -u root -p pharmaconnect --table --default-character-set=utf8mb4 < database/checks/phase1.sql
-- Every row of the first table must say OK.

SET NAMES utf8mb4;
SET time_zone = '+02:00';   -- same zone as APP_TIMEZONE=Africa/Khartoum

SELECT name, found, expected, IF(found = expected, 'OK', 'PROBLEM') AS result
FROM (
    SELECT 'mysql version is 8.0.16+' AS name,
           (VERSION() NOT LIKE '%Maria%' AND (SUBSTRING_INDEX(VERSION(), '.', 1) + 0) >= 8) AS found, 1 AS expected
    UNION ALL SELECT 'check constraints', (SELECT COUNT(*) FROM information_schema.table_constraints
        WHERE table_schema = DATABASE() AND constraint_type = 'CHECK'), 11
    UNION ALL SELECT 'audit log triggers', (SELECT COUNT(*) FROM information_schema.triggers
        WHERE trigger_schema = DATABASE() AND event_object_table = 'inventory_logs'), 2
    UNION ALL SELECT 'full-text search index', (SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND index_name = 'medicines_search_fulltext' AND index_type = 'FULLTEXT'), 1
    UNION ALL SELECT 'pharmacies', (SELECT COUNT(*) FROM pharmacies), 9
    UNION ALL SELECT 'medicines', (SELECT COUNT(*) FROM medicines), 18
    UNION ALL SELECT 'batches whose log does not add up', (SELECT COUNT(*) FROM (
        SELECT b.id FROM stock_batches b JOIN inventory_logs l ON l.stock_batch_id = b.id
        GROUP BY b.id, b.quantity HAVING SUM(l.quantity_change) <> b.quantity) AS x), 0
    UNION ALL SELECT 'alternatives of Panadol 500', (SELECT COUNT(*) FROM medicines a JOIN medicines b
        ON a.composition_key = b.composition_key AND a.id <> b.id WHERE a.name_en = 'Panadol 500'), 1
    -- PROBLEM here means config/app.php still says 'UTC': holds would expire two hours off.
    UNION ALL SELECT 'time zone is Africa/Khartoum', (SELECT ABS(TIMESTAMPDIFF(MINUTE, MAX(created_at), NOW())) <= 60
        FROM search_logs), 1
) AS checks;

-- What a patient may see. Panadol in the first pharmacy: 50 on the shelf, 42 available.
SELECT p.name_ar AS pharmacy, m.name_en AS medicine, s.shelf, s.valid_units, s.held,
       GREATEST(s.valid_units - s.held, 0) AS available,
       CASE
           WHEN NOT m.is_active THEN 'medicine_inactive'
           WHEN p.review_status <> 'approved' THEN 'pharmacy_not_approved'
           WHEN p.operational_status <> 'operating' THEN 'pharmacy_closed'
           WHEN s.valid_units = 0 AND s.shelf > 0 THEN 'expired'
           WHEN s.valid_units - s.held <= 0 THEN 'out_of_stock'
           ELSE '' END AS hidden_because
FROM pharmacy_medicine pm
JOIN pharmacies p ON p.id = pm.pharmacy_id
JOIN medicines m ON m.id = pm.medicine_id
JOIN (
    SELECT i.id,
           (SELECT COALESCE(SUM(quantity), 0) FROM stock_batches b WHERE b.pharmacy_medicine_id = i.id) AS shelf,
           (SELECT COALESCE(SUM(quantity), 0) FROM stock_batches b
             WHERE b.pharmacy_medicine_id = i.id AND b.expiry_date >= CURDATE()) AS valid_units,
           (SELECT COALESCE(SUM(quantity), 0) FROM reservations r
             WHERE r.pharmacy_medicine_id = i.id AND r.status = 'active' AND r.expires_at > NOW()) AS held
    FROM pharmacy_medicine i
) AS s ON s.id = pm.id
ORDER BY p.id, m.name_en;

-- Misspelled Arabic: the medicine we meant should be at or near the top.
SELECT name_ar, name_en, MATCH(search_text) AGAINST('بنادل' IN NATURAL LANGUAGE MODE) AS score
FROM medicines WHERE MATCH(search_text) AGAINST('بنادل' IN NATURAL LANGUAGE MODE)
ORDER BY score DESC LIMIT 5;
