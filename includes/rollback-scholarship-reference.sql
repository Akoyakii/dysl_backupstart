-- Restore the pre-migration catalog snapshot. Requires backup-scholarship-reference.sql.
-- Run before staff use newly introduced catalog entries.
-- Student records and the widened code column are left in place.
SET NAMES utf8mb4;
START TRANSACTION;

DELETE current_type
FROM scholarship_types AS current_type
LEFT JOIN scholarship_reference_backup AS backup_type ON backup_type.name = current_type.name
WHERE backup_type.name IS NULL AND current_type.name IN (
    'TES',
    'TDP',
    'EMP 1',
    'EMP 2',
    'EMP 3',
    'DYH 4',
    'DYH 5',
    'ENT 1',
    'ENT 2',
    'ENT 3',
    'Full Acad',
    'Half Acad',
    'PWD',
    'SA',
    'Solo Parent',
    'Sibling Discount',
    'DISSF 1',
    'DISSF 2',
    'DISSF 2 (Fixed Amount)',
    'DISSF 3',
    'DISSF 4 Misc',
    'DISSF 4 Tuition',
    'DISSF 5',
    'DISSF 6',
    'DISSF 7',
    'DISSF 8',
    'DISSF 9',
    'DISSF 10',
    'DISSF 11',
    'DISSF 12',
    'DISSF 13',
    'DISSF 14',
    'DISSF 15',
    'DISSF 16',
    'DISSF 17',
    'DISSF 18',
    'DISSF 19',
    'DISSF 20',
    'DISSF 21',
    'DISSF 22',
    'DISSF 23',
    'DISSF 24',
    'DISSF 25',
    'DISSF 26',
    'DISSF 27',
    'DISSF 28',
    'DISSF 29',
    'DISSF 30',
    'DISSF 31',
    'District — Participant',
    'District — 3rd Place',
    'District — 2nd Place',
    'District — 1st Place',
    'Provincial — Participant',
    'Provincial — 3rd Place',
    'Provincial — 2nd Place',
    'Provincial — 1st Place',
    'International — Participant',
    'International — 3rd Place',
    'International — 2nd Place',
    'International — 1st Place',
    'AUTH 1',
    'AUTH 2',
    'AUTH 3',
    'AUTH 4',
    'AUTH 5'
);

INSERT INTO scholarship_types (name, code, category, description, coverage, benefit, disabled)
SELECT name, code, category, description, coverage, benefit, disabled
FROM scholarship_reference_backup
ON DUPLICATE KEY UPDATE
    code = VALUES(code),
    category = VALUES(category),
    description = VALUES(description),
    coverage = VALUES(coverage),
    benefit = VALUES(benefit),
    disabled = VALUES(disabled);

COMMIT;
