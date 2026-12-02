-- Remove second-semester records for the tagged renewal demo in the test database.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;
UPDATE record_write_lock SET id = id WHERE id = 1;

-- Use byte comparisons for identifiers shared by columns and JSON payloads.
SET @demo_batch = BINARY 'scholarhub-renewal-demo-2026-2027';
SET @demo_year = BINARY '20262027';
SET @demo_term = BINARY '2nd Semester';

DELETE a
FROM scholarship_assignments AS a
JOIN records AS demo ON demo.kind = 'scholars' AND demo.student_id = BINARY a.student_id
WHERE JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$._sampleBatch')) = @demo_batch
  AND REPLACE(REPLACE(REPLACE(a.school_year, '-', ''), '–', ''), '—', '') = @demo_year
  AND a.semester = @demo_term;

-- Restore first-semester scholarship details for demo profiles advanced by renewal.
UPDATE records AS demo
JOIN records AS previous_term ON previous_term.kind = 'discountHistory'
    AND demo.student_id = BINARY JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$.id'))
    AND JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$._sampleBatch')) = @demo_batch
    AND REPLACE(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$.year')), '-', ''), '–', ''), '—', '') = @demo_year
    AND JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$.semester')) = BINARY '1st Semester'
SET demo.payload = JSON_SET(JSON_REMOVE(demo.payload, '$.verifiedEnrollment'),
    '$.period', JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$.year')),
    '$.semester', '1st Semester',
    '$.scholarship', JSON_EXTRACT(previous_term.payload, '$.scholarships'),
    '$.status', JSON_UNQUOTE(JSON_EXTRACT(previous_term.payload, '$.status')),
    '$.enrollmentStatus', 'Not enrolled')
WHERE demo.kind = 'scholars'
  AND JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$._sampleBatch')) = @demo_batch
  AND REPLACE(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$.period')), '-', ''), '–', ''), '—', '') = @demo_year
  AND JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$.semester')) = @demo_term;

DELETE term_row
FROM records AS term_row
JOIN records AS demo ON demo.kind = 'scholars'
    AND demo.student_id = BINARY JSON_UNQUOTE(JSON_EXTRACT(term_row.payload, '$.id'))
WHERE term_row.kind = 'discountHistory'
  AND JSON_UNQUOTE(JSON_EXTRACT(demo.payload, '$._sampleBatch')) = @demo_batch
  AND REPLACE(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(term_row.payload, '$.year')), '-', ''), '–', ''), '—', '') = @demo_year
  AND JSON_UNQUOTE(JSON_EXTRACT(term_row.payload, '$.semester')) = @demo_term;

-- Clear second-semester enrollment confirmations on tagged demo profiles.
UPDATE records
SET payload = JSON_SET(JSON_REMOVE(payload, '$.verifiedEnrollment'), '$.enrollmentStatus', 'Not enrolled')
WHERE kind = 'scholars'
  AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$._sampleBatch')) = @demo_batch
  AND REPLACE(REPLACE(REPLACE(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.verifiedEnrollment.year')), '-', ''), '–', ''), '—', '') = @demo_year
  AND JSON_UNQUOTE(JSON_EXTRACT(payload, '$.verifiedEnrollment.semester')) = @demo_term;

COMMIT;
