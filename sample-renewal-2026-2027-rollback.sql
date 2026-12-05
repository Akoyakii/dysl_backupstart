-- Run against the test database to remove the tagged demo profiles and their renewal records.
SET NAMES utf8mb4;
START TRANSACTION;
UPDATE record_write_lock SET id = id WHERE id = 1;

DELETE assignment
FROM scholarship_assignments AS assignment
JOIN records AS demo ON demo.kind = 'scholars' AND demo.student_id = BINARY assignment.student_id
WHERE JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$._sampleBatch')) = 'scholarhub-renewal-demo-2026-2027';

DELETE demo_history
FROM records AS demo_history
JOIN records AS demo ON demo.kind = 'scholars'
    AND demo.student_id = BINARY JSON_UNQUOTE(JSON_EXTRACT(demo_history.payload, '$.id'))
WHERE demo_history.kind = 'discountHistory'
  AND JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$._sampleBatch')) = 'scholarhub-renewal-demo-2026-2027';

DELETE FROM records
WHERE kind IN ('scholars', 'discountHistory')
  AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$._sampleBatch')) = 'scholarhub-renewal-demo-2026-2027';
COMMIT;
