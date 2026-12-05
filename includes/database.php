<?php

class DatabaseConfigurationException extends RuntimeException {}

const SCHOLAR_SEMESTERS = ['1st Semester', '2nd Semester'];

function formatPhilippineTime(string $timestamp): string
{
    if (!preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})? UTC\z/', $timestamp, $match)) {
        return $timestamp;
    }
    $format = isset($match[1]) ? '!Y-m-d H:i:s \U\T\C' : '!Y-m-d H:i \U\T\C';
    $date = DateTimeImmutable::createFromFormat($format, $timestamp, new DateTimeZone('UTC'));
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) return $timestamp;
    return $date->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y g:i A') . ' PHT';
}

function privateSettings(): array
{
    $file = __DIR__ . '/database.local.php';
    $config = is_file($file) ? require $file : [];
    if (!is_array($config)) {
        throw new DatabaseConfigurationException('includes/database.local.php must return a PHP settings array.');
    }
    return $config;
}

function recordsDatabase(): PDO
{
    $config = privateSettings();
    $setting = static function (string $key, string $fallback = '') use ($config): string {
        $value = getenv('SCHOLARHUB_DB_' . strtoupper($key));
        return $value === false ? (string) ($config[$key] ?? $fallback) : $value;
    };
    $host = $setting('host');
    $port = $setting('port', '3306');
    $name = $setting('name');
    $user = $setting('user');
    $password = $setting('password');
    if ($host === '' || $name === '' || $user === '') {
        throw new DatabaseConfigurationException(is_file(__DIR__ . '/database.local.php')
            ? 'Database settings are incomplete. Check the host, name, and user in includes/database.local.php.'
            : 'Database settings are missing. Copy includes/database.example.php to includes/database.local.php on the deployed site and fill in your VistaPanel MySQL values.');
    }

    return new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function normalizeCourseYearLabel(string $course): string
{
    return preg_replace('/\h+\?\h+(?=\d+(?:st|nd|rd|th)\h+Year\h*$)/i', " \u{00B7} ", $course);
}

function receivedScholarshipRecord(array $record, string $kind, array $catalog): array
{
    $external = static function (array $names) use ($catalog): bool {
        foreach ($names as $name) if (in_array($name, ['TES', 'TDP'], true) || ($catalog[$name][1] ?? '') === 'External and Government Grants') return true;
        return false;
    };
    $names = (array) ($record[$kind === 'scholars' ? 'scholarship' : 'scholarships'] ?? []);
    if ($external($names)) {
        if (($record['status'] ?? '') === 'Approved') $record['status'] = 'Received';
    } elseif (in_array($record['status'] ?? '', ['Pending','Received'], true)) $record['status'] = 'Approved';
    foreach ($record['awardDetails'] ?? [] as $name => $detail) {
        if (!is_array($detail)) continue;
        if ($external([$name])) {
            if (($detail['status'] ?? '') === 'Approved') $record['awardDetails'][$name]['status'] = 'Received';
        } elseif (in_array($detail['status'] ?? '', ['Pending','Received'], true)) $record['awardDetails'][$name]['status'] = 'Approved';
    }
    return $record;
}

function readRecords(PDO $db, bool $includeActivities = true): array
{
    $records = ['scholars' => [], 'discountHistory' => [], 'activities' => []];
    $statusCatalog = array_column(scholarshipCatalog($db), null, 0);
    $query = 'SELECT kind, payload FROM records' . ($includeActivities ? '' : " WHERE kind <> 'activities'");
    foreach ($db->query($query . ' ORDER BY record_id DESC') as $row) {
        $record = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        if (is_string($record['course'] ?? null)) $record['course'] = normalizeCourseYearLabel($record['course']);
        if (in_array($row['kind'], ['scholars', 'discountHistory'], true)) $record = receivedScholarshipRecord($record, $row['kind'], $statusCatalog);
        $records[$row['kind']][] = $record;
    }
    $settings = readSystemSettings($db);
    $activeYear = (int) substr($settings['activeSchoolYear'] ?: currentSchoolYear(), 0, 4);
    $latest = [];
    foreach ($records['discountHistory'] as $row) {
        $id = $row['id'];
        if ([(int) substr($row['year'], 0, 4), $row['semester']] > [(int) substr($latest[$id]['year'] ?? '', 0, 4), $latest[$id]['semester'] ?? '']) {
            $latest[$id] = $row;
        }
    }
    foreach ($records['scholars'] as &$student) {
        $term = $latest[$student['id']] ?? [];
        $year = (int) substr($student['period'] ?? '', 0, 4);
        $semester = $student['semester'] ?? '';
        $course = $student['course'];
        $historyYear = (int) substr($term['year'] ?? '', 0, 4);
        if ([$historyYear, $term['semester'] ?? ''] >= [$year, $semester]) {
            $year = $historyYear;
            $semester = $term['semester'] ?? '';
            $course = $term['course'] ?? $course;
        }
        if ($year > 0 && $year < $activeYear && $semester === '2nd Semester'
            && preg_match('/\b4th Year\s*$/i', $course)
            && (int) substr($student['verifiedEnrollment']['year'] ?? '', 0, 4) <= $year) {
            $student['enrollmentStatus'] = 'Graduated';
        }
    }
    unset($student);
    return $records;
}

function insertRecord(PDOStatement $insert, string $kind, array $record): void
{
    $insert->execute([$kind, $kind === 'scholars' ? $record['id'] : null, json_encode($record, JSON_THROW_ON_ERROR)]);
}

function validateRecord(string $kind, array $record): array
{
    if (in_array($kind, ['scholars','discountHistory'], true) && in_array($record['status'] ?? '', ['Pending','Approved','Received'], true)) $record = receivedScholarshipRecord($record, $kind, array_column(scholarshipCatalog(), null, 0));
    $fields = [
        'scholars' => ['id', 'name', 'course', 'status', 'updated'],
        'discountHistory' => ['id', 'name', 'year', 'semester'],
        'activities' => [0, 1, 2],
    ];
    foreach ($fields[$kind] as $key) {
        if (!is_string($record[$key] ?? null) || trim($record[$key]) === '' ||
            strlen($record[$key]) > 1024 || preg_match('/[\x00-\x1F\x7F]/', $record[$key])) {
            throw new InvalidArgumentException('A record is missing a required field.');
        }
    }
    if ($kind === 'scholars' && isset($record['period']) &&
        (!is_string($record['period']) || strlen($record['period']) > 64 || preg_match('/[\x00-\x1F\x7F]/', $record['period']))) {
        throw new InvalidArgumentException('The school year is invalid.');
    }
    if ($kind === 'scholars' && strlen($record['id']) > 255) {
        throw new InvalidArgumentException('The student ID exceeds 255 bytes.');
    }
    if ($kind !== 'activities') {
        $field = $kind === 'scholars' ? 'scholarship' : 'scholarships';
        $names = $record[$field] ?? null;
        if (!is_array($names) || !array_is_list($names) || count($names) > 100) {
            throw new InvalidArgumentException('The scholarship list is invalid.');
        }
        foreach ($names as $name) {
            if (!is_string($name) || trim($name) === '' || strlen($name) > 255 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
                throw new InvalidArgumentException('A scholarship name is invalid.');
            }
        }
        $fields[$kind][] = $field;
    }
    if ($kind === 'scholars') {
        $fields[$kind][] = 'period';
        if (array_key_exists('semester', $record)) {
            if (!is_string($record['semester']) || trim($record['semester']) === '' || strlen($record['semester']) > 64) {
                throw new InvalidArgumentException('Choose a valid semester.');
            }
            $fields[$kind][] = 'semester';
        }
        if (array_key_exists('program', $record) && $record['program'] !== '') {
            if (!is_string($record['program']) || strlen($record['program']) > 64 || preg_match('/[\x00-\x1F\x7F]/', $record['program'])) {
                throw new InvalidArgumentException('The program is invalid.');
            }
            $fields[$kind][] = 'program';
        }
    }
    if ($kind === 'scholars') {
        foreach (['suffix', 'email', 'phone', 'address'] as $field) {
            if (array_key_exists($field, $record)) {
                if (!is_string($record[$field]) || strlen($record[$field]) > 255 || preg_match('/[\x00-\x1F\x7F]/', $record[$field])) {
                    throw new InvalidArgumentException('The student contact information is invalid.');
                }
                $fields[$kind][] = $field;
            }
        }
    }
    if (isset($record['suffix']) && (!is_string($record['suffix']) || preg_match('/\A.{0,24}\z/us', $record['suffix']) !== 1)) throw new InvalidArgumentException('Enter a suffix of up to 24 characters.');
    if ($kind === 'scholars' && array_key_exists('enrollmentStatus', $record)) {
        if (!in_array($record['enrollmentStatus'], ['', 'Regular', 'Not enrolled', 'Irregular', 'Transferee', 'Returning', 'Graduated', 'Inactive'], true)) {
            throw new InvalidArgumentException('Choose a valid enrollment status.');
        }
        $fields[$kind][] = 'enrollmentStatus';
    }
    if ($kind !== 'activities' && array_key_exists('waivedAmount', $record) && $record['waivedAmount'] !== null && $record['waivedAmount'] !== '') {
        if (!is_numeric($record['waivedAmount']) || (float) $record['waivedAmount'] < 0 || (float) $record['waivedAmount'] > 10000000) {
            throw new InvalidArgumentException('Enter a valid waived amount.');
        }
        $record['waivedAmount'] = round((float) $record['waivedAmount'], 2);
        $fields[$kind][] = 'waivedAmount';
    }
    return array_intersect_key($record, array_flip($fields[$kind]));
}

function scholarshipCatalog(?PDO $db = null): array
{
    $catalog = json_decode(file_get_contents(__DIR__ . '/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
    $byName = array_column($catalog, null, 0);
    foreach ($byName as &$entry) {
        if (!isset($entry[5])) $entry[5] = '';
        $entry[6] = false;
    }
    unset($entry);
    if ($db) {
        $dbCatalog = [];
        foreach ($db->query('SELECT * FROM scholarship_types ORDER BY name') as $row) {
            $original = $byName[$row['name']] ?? null;
            $description = trim((string) ($row['description'] ?? '')) !== ''
                ? $row['description']
                : ($original && $original[3] === $row['coverage'] && $original[4] === $row['benefit'] ? $original[2] : $row['coverage']);
            $dbCatalog[$row['name']] = [
                $row['name'],
                $row['category'],
                $description,
                $row['coverage'],
                $row['benefit'],
                $original[5] ?? '',
                (bool) $row['disabled'],
            ];
            $dbCatalog[$row['name']][7] = $row['code'] ?: preg_replace('/\s+.*$/', '', $row['name']);
            $dbCatalog[$row['name']][8] = $row['group_code'] ?? '';
            $dbCatalog[$row['name']][9] = $row['display_name'] ?? '';
        }
        if ($dbCatalog) return array_values($dbCatalog);
    }
    return array_values($byName);
}

function dataEntryLockStatus(PDO $db): array
{
    $row = $db->query('SELECT data_entry_locked, lock_reason FROM record_write_lock WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    return [
        'locked' => (bool) ($row['data_entry_locked'] ?? false),
        'reason' => (string) ($row['lock_reason'] ?? ''),
    ];
}

function setDataEntryLock(PDO $db, bool $locked, string $reason): array
{
    $cleanReason = trim($reason);
    if (strlen($cleanReason) > 255 || preg_match('/[\x00-\x1F\x7F]/', $cleanReason)) {
        throw new InvalidArgumentException('Enter a lock reason up to 255 characters.');
    }
    $stmt = $db->prepare('UPDATE record_write_lock SET data_entry_locked = ?, lock_reason = ? WHERE id = 1');
    $stmt->execute([$locked ? 1 : 0, $locked ? $cleanReason : '']);
    return ['locked' => $locked, 'reason' => $locked ? $cleanReason : ''];
}

function availableSemesters(PDO $db): array
{
    $rows = $db->query("SELECT school_year, semester FROM semesters WHERE LOWER(TRIM(semester)) <> 'summer' ORDER BY school_year DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    return $rows;
}


function toggleScholarshipTypeDisabled(PDO $db, string $name, bool $disabled): array
{
    $catalog = array_column(scholarshipCatalog($db), null, 0);
    $item = $catalog[$name] ?? null;
    if (!$item) {
        throw new DomainException('The scholarship type could not be found.');
    }
    $stmt = $db->prepare('INSERT INTO scholarship_types (name, code, category, description, coverage, benefit, disabled) VALUES (?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE disabled = ?');
    $flag = $disabled ? 1 : 0;
    $stmt->execute([$item[0], $item[7] ?? preg_replace('/\s+.*$/', '', $item[0]), $item[1], $item[2], $item[3], $item[4], $flag, $flag]);
    return ['Scholarship' => $item[0], 'Status' => $disabled ? 'Disabled' : 'Enabled'];
}

function deleteScholarshipType(PDO $db, string $name): void
{
    $catalog = array_column(scholarshipCatalog($db), null, 0);
    if (!isset($catalog[$name])) {
        throw new DomainException('The scholarship type could not be found.');
    }
    $check = $db->prepare("SELECT 1 FROM records WHERE kind IN ('scholars', 'discountHistory')
        AND (JSON_CONTAINS(payload, JSON_QUOTE(?), '$.scholarship') OR JSON_CONTAINS(payload, JSON_QUOTE(?), '$.scholarships')) LIMIT 1");
    $check->execute([$name, $name]);
    if ($check->fetchColumn()) {
        throw new DomainException('This scholarship type is linked to existing student or discount records. Disable it instead of deleting.');
    }
    $del = $db->prepare('DELETE FROM scholarship_types WHERE name = ?');
    $del->execute([$name]);
    if ($del->rowCount() === 0) {
        throw new DomainException('Built-in scholarship types cannot be deleted. Disable it instead.');
    }
}

function validateScholarshipRules(array $names, array $catalog, array $existingHistory = [], string $targetYear = '', int $maxResidency = 5): void
{
    $byName = array_column($catalog, null, 0);
    $external = 0;
    $inHouse = 0;
    $athletic = 0;
    $hasFull = false;
    $combinedRate = 0;
    foreach ($names as $name) {
        $item = $byName[$name] ?? null;
        if (!$item) continue;
        $cat = $item[1];
        $benefit = $item[4];
        $isExternal = hasTesOrTdp([$name]) || $cat === 'External and Government Grants';
        if (!$isExternal && preg_match('/^(\d+(?:\.\d+)?)\s*%$/', trim($benefit), $match)) {
            $combinedRate += (float) $match[1];
        }
        if (!$isExternal && preg_match('/^100(?:\.0+)?%$/', trim($benefit))) $hasFull = true;
        if ($isExternal) {
            $external++;
        } elseif (in_array(strtoupper($cat), ['DISTRICT', 'PROVINCIAL', 'INTERNATIONAL'], true)) {
            $athletic++;
        } else {
            $inHouse++;
        }
    }
    if ($combinedRate > 100) {
        throw new InvalidArgumentException('Internal and athletic scholarship rates combined cannot exceed 100%.');
    }
    if ($hasFull && $athletic && $inHouse) {
        throw new InvalidArgumentException('A full internal scholarship and an athletic scholarship cannot be combined.');
    }
    if ($external > 1) {
        throw new InvalidArgumentException('A student may receive at most one external scholarship.');
    }
    if ($athletic > 1) {
        throw new InvalidArgumentException('A student may receive at most one athletic scholarship.');
    }
    if ($inHouse > 1) {
        throw new InvalidArgumentException('A student may receive at most one in-house scholarship.');
    }
    foreach (['TES', 'TDP'] as $grant) {
        if (!in_array($grant, $names, true)) continue;
        $years = [];
        foreach ($existingHistory as $row) {
            if (in_array($grant, $row['scholarships'] ?? [], true)) {
                $y = canonicalReportYear($row['year'] ?? '');
                if ($y !== '') $years[$y] = true;
            }
        }
        if ($targetYear !== '') $years[canonicalReportYear($targetYear)] = true;
        if (count($years) > $maxResidency) {
            throw new InvalidArgumentException("$grant has a maximum residency of $maxResidency years.");
        }
    }
}

function hasTesOrTdp(array $names): bool
{
    return (bool) array_intersect(['TES', 'TDP'], $names);
}

function validateScholarshipStatus(array $names, string $status): void
{
    if (!in_array($status, ['Approved', 'Pending', 'Received'], true)) {
        throw new InvalidArgumentException('Choose a valid scholarship status.');
    }
    if (!hasTesOrTdp($names) && $status !== 'Approved') {
        throw new InvalidArgumentException('Only TES and TDP can be Pending. Other scholarships are Approved.');
    }
}

function saveScholarshipType(PDO $db, array $type, bool $editing = false): ?array
{
    $values = [];
    foreach (['name' => 120, 'code' => 64, 'category' => 80, 'description' => 1000, 'coverage' => 255, 'benefit' => 100, 'group_code' => 64, 'display_name' => 255] as $field => $limit) {
        $value = is_string($type[$field] ?? null) ? trim($type[$field]) : '';
        if (!preg_match('/\A[^\x00-\x1F\x7F]{1,' . $limit . '}\z/u', $value) ||
            ($field === 'name' && strlen($value) > 255)) {
            throw new InvalidArgumentException('Enter a valid scholarship ' . $field . '.');
        }
        $values[$field] = $value;
    }
    $catalog = scholarshipCatalog($db);
    $originalName = is_string($type['originalName'] ?? null) ? trim($type['originalName']) : $values['name'];
    $original = array_column($catalog, null, 0)[$originalName] ?? null;
    if ($editing && !$original) {
        throw new DomainException('The scholarship type could not be found.');
    }
    foreach ($catalog as $item) {
        if (strcasecmp($item[0], $values['name']) === 0 && (!$editing || strcasecmp($item[0], $originalName) !== 0)) {
            throw new DomainException('A scholarship with that name already exists.');
        }
    }
    if ($editing) {
        $before = ['Code' => $original[7] ?? preg_replace('/\s+.*$/', '', $original[0]), 'Category' => $original[1], 'Description' => $original[2], 'Coverage' => $original[3], 'Benefit' => $original[4]];
        $before += ['Group code' => $original[8] ?? '', 'Display name' => $original[9] ?? ''];
        $after = ['Code' => $values['code'], 'Category' => $values['category'], 'Description' => $values['description'], 'Coverage' => $values['coverage'], 'Benefit' => $values['benefit'], 'Group code' => $values['group_code'], 'Display name' => $values['display_name']];
        if ($before === $after) return null;
        $save = $db->prepare('UPDATE scholarship_types SET name = ?, code = ?, category = ?, description = ?, coverage = ?, benefit = ?, group_code = ?, display_name = ? WHERE name = ?');
        $save->execute([...array_values($values), $originalName]);
        return ['Scholarship' => $values['name'], 'before' => $before, 'after' => $after];
    }
    $save = $db->prepare('INSERT INTO scholarship_types (name, code, category, description, coverage, benefit, group_code, display_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $save->execute(array_values($values));
    return $values;
}

function decidePendingScholar(PDO $db, array $request): array
{
    $id = $request['id'] ?? null;
    $status = $request['status'] ?? null;
    if (!is_string($id) || trim($id) === '' || strlen($id) > 255 ||
        !in_array($status, ['Received'], true)) {
        throw new InvalidArgumentException('Choose a student and a valid decision.');
    }
    $select = $db->prepare("SELECT payload FROM records WHERE kind = 'scholars' AND student_id = ? FOR UPDATE");
    $select->execute([$id]);
    $payload = $select->fetchColumn();
    if ($payload === false) {
        throw new DomainException('The student record could not be found.');
    }
    $scholar = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
    if ($scholar['status'] !== 'Pending') {
        throw new DomainException('This record has already been decided. Refresh records to see its current status.');
    }
    if (!hasTesOrTdp((array) ($scholar['scholarship'] ?? []))) {
        throw new DomainException('In-house scholarships do not require approval.');
    }
    $scholar['status'] = $status;
    $scholar['updated'] = gmdate('Y-m-d H:i') . ' UTC';
    $update = $db->prepare("UPDATE records SET payload = ? WHERE kind = 'scholars' AND student_id = ?");
    $update->execute([json_encode($scholar, JSON_THROW_ON_ERROR), $id]);
    $saveHistory = $db->prepare("UPDATE records SET payload = ? WHERE record_id = ?");
    updateScholarDiscountHistory($db, $saveHistory, $scholar, true);
    $assignment = $db->prepare("UPDATE scholarship_assignments SET status = 'Received', updated_at = UTC_TIMESTAMP()
        WHERE student_id = ? AND school_year = ? AND semester = ? AND scholarship IN ('TES', 'TDP') AND status = 'Pending'");
    $assignment->execute([$id, canonicalReportYear($scholar['period'] ?? ''), $scholar['semester'] ?? '']);
    return ['reference' => $id, 'before' => ['Status' => 'Pending'], 'after' => ['Status' => $status]];
}

function currentSchoolYear(?PDO $db = null): string
{
    if ($db) {
        $settings = readSystemSettings($db);
        if ($settings['activeSchoolYear'] !== '') {
            return $settings['activeSchoolYear'];
        }
    }
    $year = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format('Y');
    return $year . '–' . ($year + 1);
}

function defaultSystemSettings(): array
{
    return [
        'activeSchoolYear' => '',
        'activeSemester' => '1st Semester',
        'pageSize' => '15',
        'maxResidencyYears' => '5',
        'inHouseDefaultStatus' => 'Approved',
        'externalRequiresApproval' => '1',
        'workspaceSubtitle' => 'Dr. Yanga Colleges Inc. · Internal scholarship records',
    ];
}

function readSystemSettings(PDO $db): array
{
    $settings = defaultSystemSettings();
    try {
        foreach ($db->query('SELECT setting_key, setting_value FROM system_settings') as $row) {
            if (array_key_exists($row['setting_key'], $settings)) {
                $settings[$row['setting_key']] = (string) $row['setting_value'];
            }
        }
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1146) {
            throw $error;
        }
    }
    if (strcasecmp(trim($settings['activeSemester']), 'summer') === 0) {
        $settings['activeSemester'] = defaultSystemSettings()['activeSemester'];
    }
    $settings['externalRequiresApproval'] = '1';
    $settings['inHouseDefaultStatus'] = 'Approved';
    return $settings;
}

function academicLists(PDO $db): array
{
    $coverageFees = [];
    $deletedCoverageFees = [];
    $coverageGroups = ['Tuition', 'Laboratory', 'Miscellaneous', 'Other Fees'];
    try {
        $fees = $db->query("SELECT setting_value FROM system_settings WHERE setting_key LIKE 'coverage-fee:%' ORDER BY setting_value");
        foreach ($fees as $row) {
            $fee = json_decode($row['setting_value'], true);
            if (!is_array($fee) || !is_string($fee['group'] ?? null)) continue;
            if (!empty($fee['deleted'])) { $deletedCoverageFees[] = $fee; continue; }
            if (($fee['name'] ?? null) === '') {
                $coverageGroups[] = $fee['group'];
            } elseif (is_string($fee['name'])) {
                $coverageFees[] = $fee;
            }
        }
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1146) throw $error;
    }
    try {
        $departments = $db->query('SELECT id, name, disabled FROM college_departments ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        $programs = $db->query('SELECT id, code, name, department_id, disabled FROM academic_programs ORDER BY code')->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1146) return ['departments' => [], 'programs' => [], 'coverageFees' => $coverageFees, 'coverageGroups' => $coverageGroups, 'deletedCoverageFees' => $deletedCoverageFees];
        throw $error;
    }
    return ['departments' => $departments, 'programs' => $programs, 'coverageFees' => $coverageFees, 'coverageGroups' => $coverageGroups, 'deletedCoverageFees' => $deletedCoverageFees];
}

function saveAcademicListItem(PDO $db, string $kind, array $input): array
{
    if ($kind === 'coverage' || $kind === 'coverage-group') {
        $name = is_string($input['value'] ?? null) ? trim($input['value']) : '';
        $groups = academicLists($db)['coverageGroups'];
        $isGroup = $kind === 'coverage-group';
        if (!preg_match('/\A[^\x00-\x1F\x7F,·+:]{1,80}\z/u', $name)) {
            throw new InvalidArgumentException('Enter a valid coverage name of up to 80 characters.');
        }
        $group = $isGroup ? $name : ($input['group'] ?? '');
        if ($isGroup && in_array(strtolower($group), array_map('strtolower', $groups), true)) {
            throw new DomainException('That coverage group already exists.');
        }
        if (!$isGroup && !in_array($group, $groups, true)) {
            throw new InvalidArgumentException('Choose an existing coverage group.');
        }
        $fee = ['group' => $group, 'name' => $isGroup ? '' : $name];
        $key = 'coverage-fee:' . sha1(strtolower($group . ':' . $fee['name']));
        $db->prepare("DELETE FROM system_settings WHERE setting_key=? AND JSON_EXTRACT(setting_value, '$.deleted')=true")->execute([$key]);
        $stmt = $db->prepare('INSERT IGNORE INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, UTC_TIMESTAMP())');
        $stmt->execute([$key, json_encode($fee, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
        if (!$stmt->rowCount()) throw new DomainException('That coverage option already exists.');
        return ['type' => $kind, 'group' => $group, 'value' => $name];
    }
    $value = trim((string) ($input['value'] ?? ''));
    if ($kind === 'department') {
        if ($value === '' || strlen($value) > 160) throw new InvalidArgumentException('Enter a college or department name up to 160 characters.');
        $stmt = $db->prepare('INSERT INTO college_departments (name, created_at) VALUES (?, UTC_TIMESTAMP())');
        $stmt->execute([$value]);
        return ['type' => 'department', 'value' => $value];
    }
    $code = strtoupper(trim((string) ($input['code'] ?? '')));
    if ($code === '' || !preg_match('/\A[A-Z0-9][A-Z0-9-]{1,31}\z/', $code) || $value === '' || strlen($value) > 160) {
        throw new InvalidArgumentException('Enter a valid program code and name.');
    }
    $departmentId = filter_var($input['department_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $department = $db->prepare('SELECT name FROM college_departments WHERE id = ? AND disabled = 0');
    $department->execute([$departmentId ?: 0]);
    if ($department->fetchColumn() === false) throw new InvalidArgumentException('Choose an active college department.');
    $stmt = $db->prepare('INSERT INTO academic_programs (code, name, department_id, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())');
    $stmt->execute([$code, $value, $departmentId]);
    return ['type' => 'program', 'value' => $code . ' — ' . $value];
}

function toggleAcademicListItem(PDO $db, string $kind, int $id, bool $disabled): void
{
    $table = $kind === 'department' ? 'college_departments' : 'academic_programs';
    if (!in_array($kind, ['department', 'program'], true) || $id < 1) throw new InvalidArgumentException('Choose a valid academic item.');
    $stmt = $db->prepare("UPDATE $table SET disabled = ? WHERE id = ?");
    $stmt->execute([$disabled ? 1 : 0, $id]);
    if ($stmt->rowCount() === 0) throw new DomainException('The academic item could not be found.');
}

function deleteAcademicListItem(PDO $db, string $kind, int $id): void
{
    if (!in_array($kind, ['department', 'program'], true) || $id < 1) throw new InvalidArgumentException('Choose a valid academic item.');
    $table = $kind === 'department' ? 'college_departments' : 'academic_programs';
    $column = $kind === 'department' ? 'name' : 'code';
    $find = $db->prepare("SELECT $column FROM $table WHERE id = ?");
    $find->execute([$id]);
    $value = $find->fetchColumn();
    if ($value === false) throw new DomainException('The academic item could not be found.');
    $used = $db->prepare("SELECT 1 FROM records WHERE kind = 'scholars' AND (JSON_UNQUOTE(JSON_EXTRACT(payload, '$.program')) = ? OR JSON_UNQUOTE(JSON_EXTRACT(payload, '$.course')) LIKE CONCAT(?, ' %') OR JSON_UNQUOTE(JSON_EXTRACT(payload, '$.course')) = ?) LIMIT 1");
    $used->execute([(string) $value, (string) $value, (string) $value]);
    if ($used->fetchColumn()) throw new DomainException('This item is used by student records. Disable it instead of removing it.');
    $remove = $db->prepare("DELETE FROM $table WHERE id = ?");
    $remove->execute([$id]);
}

function deleteCoverageFee(PDO $db, array $input): void
{
    $group = $input['group'] ?? null; $name = $input['name'] ?? null;
    if (!is_string($group) || !is_string($name) || trim($group) === '' || trim($name) === '' || strlen($group) > 320 || strlen($name) > 320) throw new InvalidArgumentException('Choose a valid coverage fee.');
    $group = trim($group); $name = trim($name);
    $key = 'coverage-fee:' . sha1(strtolower($group . ':' . $name));
    // Hide bundled options durably while preserving saved scholarship records.
    $db->prepare('INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), updated_at=UTC_TIMESTAMP()')->execute([$key, json_encode(['group'=>$group,'name'=>$name,'deleted'=>true], JSON_THROW_ON_ERROR)]);
}

function saveSystemSettings(PDO $db, array $input): array
{
    $defaults = defaultSystemSettings();
    $year = preg_replace('/^(\d{4})\s*[-–—]\s*(\d{4})$/u', '$1–$2', trim((string) ($input['activeSchoolYear'] ?? '')));
    if ($year !== '' && (!preg_match('/^(\d{4})\x{2013}(\d{4})$/uD', $year, $m) || (int) $m[2] !== (int) $m[1] + 1)) {
        throw new InvalidArgumentException('Enter an active school year such as 2025-2026, or leave blank for automatic.');
    }
    $semester = trim((string) ($input['activeSemester'] ?? $defaults['activeSemester']));
    $validTerms = array_values(array_unique([...SCHOLAR_SEMESTERS, ...array_column(availableSemesters($db), 'semester')]));
    if (!in_array($semester, $validTerms, true)) {
        throw new InvalidArgumentException('Choose a valid active semester.');
    }
    $pageSize = (string) ($input['pageSize'] ?? $defaults['pageSize']);
    if (!in_array($pageSize, ['10', '15', '25', '50'], true)) {
        throw new InvalidArgumentException('Choose 10, 15, 25, or 50 rows per page.');
    }
    $residency = filter_var($input['maxResidencyYears'] ?? $defaults['maxResidencyYears'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 10],
    ]);
    if ($residency === false) {
        throw new InvalidArgumentException('TES / TDP maximum residency must be between 1 and 10 years.');
    }
    $subtitle = trim((string) ($input['workspaceSubtitle'] ?? ''));
    if ($subtitle === '' || strlen($subtitle) > 120 || preg_match('/[\x00-\x1F\x7F]/', $subtitle)) {
        throw new InvalidArgumentException('Enter a workspace subtitle up to 120 characters.');
    }

    $values = [
        'activeSchoolYear' => $year,
        'activeSemester' => $semester,
        'pageSize' => $pageSize,
        'maxResidencyYears' => (string) $residency,
        'inHouseDefaultStatus' => 'Approved',
        'externalRequiresApproval' => '1',
        'workspaceSubtitle' => $subtitle,
    ];
    $before = readSystemSettings($db);
    $stmt = $db->prepare('INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()');
    foreach ($values as $key => $val) {
        $stmt->execute([$key, $val]);
    }
    $automaticYear = currentSchoolYear();
    if ($before['activeSemester'] !== $semester ||
        ($before['activeSchoolYear'] ?: $automaticYear) !== ($year ?: $automaticYear)) {
        $graduate = $db->prepare("UPDATE records SET payload = JSON_SET(JSON_REMOVE(payload, '$.verifiedEnrollment'), '$.enrollmentStatus', 'Graduated') WHERE kind = 'scholars' AND student_id = ?");
        foreach (readRecords($db, false)['scholars'] as $student) {
            if (($student['enrollmentStatus'] ?? '') === 'Graduated') $graduate->execute([$student['id']]);
        }
        $db->exec("UPDATE records SET payload = JSON_SET(JSON_REMOVE(payload, '$.verifiedEnrollment'),
            '$.enrollmentStatus', 'Not enrolled') WHERE kind = 'scholars'
            AND COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload, '$.enrollmentStatus')), '') NOT IN ('Graduated', 'Inactive')");
    }
    return ['before' => $before, 'after' => $values];
}

function editScholarAssignments(PDO $db, array $request): ?array
{
    $id = $request['id'] ?? null;
    if (!is_string($id) || trim($id) === '' || strlen($id) > 255) {
        throw new InvalidArgumentException('Choose a valid student.');
    }
    $select = $db->prepare("SELECT record_id, payload FROM records WHERE kind = 'scholars' AND student_id = ? FOR UPDATE");
    $select->execute([$id]);
    $row = $select->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new DomainException('The student record could not be found.');

    $scholar = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
    $originalNames = (array) ($scholar['scholarship'] ?? []);
    $updated = array_replace($scholar, [
        'id' => $id,
        'name' => array_key_exists('name', $request) ? $request['name'] : $scholar['name'],
        'scholarship' => $request['scholarship'] ?? null,
        'status' => $request['status'] ?? null,
        'updated' => gmdate('Y-m-d H:i') . ' UTC',
    ]);
    foreach (['suffix', 'email', 'phone', 'address'] as $field) {
        if (!array_key_exists($field, $request)) continue;
        if (!is_string($request[$field])) throw new InvalidArgumentException('The student contact information is invalid.');
        $updated[$field] = trim($request[$field]);
        if ($field === 'email' && $updated[$field] !== '' && !filter_var($updated[$field], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid student email address.');
        }
    }
    $external = array_intersect(['TES', 'TDP'], (array) $updated['scholarship']);
    $sameGrant = $external && array_intersect($external, $originalNames);
    $updated['status'] = !$updated['scholarship'] ? 'Not assigned' : ($external ? ($sameGrant && in_array($scholar['status'], ['Approved','Received'], true) ? 'Received' : 'Pending') : 'Approved');
    if (!$sameGrant) unset($updated['waivedAmount']);
    if (array_key_exists('enrollmentStatus', $request)) $updated['enrollmentStatus'] = $request['enrollmentStatus'];
    if (array_key_exists('waivedAmount', $request)) {
        $updated['waivedAmount'] = $request['waivedAmount'];
    }
    if (array_key_exists('newId', $request) && $request['newId'] !== $id) {
        throw new InvalidArgumentException('Student ID cannot be changed.');
    }
    $validated = validateRecord('scholars', $updated);
    $names = $validated['scholarship'];
    $assignmentsChanged = (bool) (array_diff($names, $originalNames) || array_diff($originalNames, $names));
    $statusChanged = $updated['status'] !== $scholar['status'];
    if ($assignmentsChanged || $statusChanged || array_key_exists('waivedAmount', $request)) {
        $catalog = scholarshipCatalog($db);
        $allowed = array_merge($originalNames, array_column($catalog, 0));
        if (!$names || array_diff($names, $allowed) || count(array_unique($names)) !== count($names) ||
            !in_array($validated['status'], ['Approved', 'Pending', 'Received'], true)) {
            throw new InvalidArgumentException('Choose valid scholarships and a status.');
        }
        $historyStmt = $db->prepare("SELECT payload FROM records WHERE kind = 'discountHistory' AND BINARY JSON_UNQUOTE(JSON_EXTRACT(payload, '$.id')) = ?");
        $historyStmt->execute([$id]);
        $existingHistory = array_map(static fn($p) => json_decode($p, true, 512, JSON_THROW_ON_ERROR), $historyStmt->fetchAll(PDO::FETCH_COLUMN));
        $maxResidency = $db ? (int) (readSystemSettings($db)['maxResidencyYears'] ?? 5) : 5;
        validateScholarshipRules($names, $catalog, $existingHistory, $scholar['period'] ?? '', $maxResidency);
        validateScholarshipStatus($names, $validated['status']);
        if (array_key_exists('waivedAmount', $updated) && $updated['waivedAmount'] !== null && $updated['waivedAmount'] !== '' && !hasTesOrTdp($names)) {
            throw new InvalidArgumentException('Amount waived is available only for TES or TDP records.');
        }
    }
    $identityChanged = $updated['name'] !== $scholar['name'];
    $profileChanged = false;
    foreach (['suffix', 'email', 'phone', 'address', 'enrollmentStatus', 'waivedAmount'] as $field) {
        if (($updated[$field] ?? '') !== ($scholar[$field] ?? '')) $profileChanged = true;
    }
    if (!$assignmentsChanged && !$identityChanged && !$statusChanged && !$profileChanged) return null;
    $historyId = "BINARY JSON_UNQUOTE(JSON_EXTRACT(payload, '$.id'))";
    $save = $db->prepare('UPDATE records SET student_id = ?, payload = ? WHERE record_id = ?');
    if (!$assignmentsChanged) $updated['scholarship'] = $originalNames;
    $save->execute([$updated['id'], json_encode($updated, JSON_THROW_ON_ERROR), $row['record_id']]);
    if ($assignmentsChanged || $statusChanged || array_key_exists('waivedAmount', $request)) {
        $saveHistory = $db->prepare('UPDATE records SET payload = ? WHERE record_id = ?');
        updateScholarDiscountHistory($db, $saveHistory, array_replace($updated, ['id' => $id]));
    }
    if ($identityChanged) {
        $rename = $db->prepare("UPDATE records SET payload = JSON_SET(payload, '$.id', ?, '$.name', ?)
            WHERE kind = 'discountHistory' AND $historyId = ?");
        $rename->execute([$updated['id'], $updated['name'], $id]);
    }
    return [
        'reference' => $id,
        'before' => ['Student ID' => $id, 'Status' => $scholar['status'], 'Scholarships' => implode('; ', $originalNames)],
        'after' => ['Student ID' => $updated['id'], 'Name changed' => $updated['name'] !== $scholar['name'] ? 'Yes' : 'No',
            'Status' => $updated['status'], 'Scholarships' => implode('; ', $updated['scholarship'])],
    ];
}

function updateScholarDiscountHistory(PDO $db, PDOStatement $save, array $scholar, bool $approveGrant = false): void
{
    $history = $db->prepare("SELECT record_id, payload FROM records WHERE kind = 'discountHistory'
        AND BINARY JSON_UNQUOTE(JSON_EXTRACT(payload, '$.id')) = ? FOR UPDATE");
    $history->execute([$scholar['id']]);
    $year = canonicalReportYear($scholar['period'] ?? '');
    $semester = $scholar['semester'] ?? '';
    $matching = [];
    $periods = [];
    foreach ($history->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $historyYear = canonicalReportYear($payload['year']);
        if (($year !== '' && $historyYear !== $year) || ($semester !== '' && $payload['semester'] !== $semester)) continue;
        $periods[$historyYear][$payload['semester']] = true;
        $matching[$row['record_id']] = $payload;
    }
    if (count($periods) > 1 || ($periods && count(reset($periods)) > 1)) {
        throw new DomainException('This student has more than one matching school period. The assignments were not changed.');
    }
    foreach ($matching as $recordId => $payload) {
        if ($approveGrant) {
            foreach (array_intersect(['TES', 'TDP'], $payload['scholarships'] ?? []) as $grant) {
                if (!in_array($grant, $scholar['scholarship'], true)) continue;
                $payload['status'] = 'Received';
                $payload['awardDetails'][$grant]['status'] = 'Received';
            }
        } else {
            $payload['scholarships'] = $scholar['scholarship'];
            $payload['status'] = $scholar['status'];
            $payload['awardDetails'] = array_intersect_key($payload['awardDetails'] ?? [], array_flip($scholar['scholarship']));
            foreach ($scholar['scholarship'] as $name) {
                $payload['awardDetails'][$name]['status'] = hasTesOrTdp([$name]) ? $scholar['status'] : 'Approved';
            }
            unset($payload['waivedAmount']);
            if (isset($scholar['waivedAmount'])) $payload['waivedAmount'] = $scholar['waivedAmount'];
        }
        $save->execute([json_encode($payload, JSON_THROW_ON_ERROR), $recordId]);
    }
    if (!$matching) {
        if ($year === '' || $semester === '') {
            throw new DomainException('This student has no matching school period. The assignments were not changed.');
        }
        $payload = [
            'id' => $scholar['id'], 'name' => $scholar['name'], 'year' => $year,
            'semester' => $semester, 'scholarships' => $scholar['scholarship'],
        ];
        $payload['status'] = $scholar['status'];
        if (isset($scholar['waivedAmount'])) $payload['waivedAmount'] = $scholar['waivedAmount'];
        if (isset($scholar['_sampleBatch'])) $payload['_sampleBatch'] = $scholar['_sampleBatch'];
        $insert = $db->prepare('INSERT INTO records (kind, student_id, payload) VALUES (?, ?, ?)');
        insertRecord($insert, 'discountHistory', $payload);
    }
}

function savePaymentAssessment(PDO $db, array $request): array
{
    $id = $request['id'] ?? null;
    $year = $request['year'] ?? null;
    $semester = $request['semester'] ?? null;
    $source = $request['rows'] ?? null;
    if (!is_string($id) || !is_string($year) || !is_string($semester) ||
        !is_string($source) || strlen($source) > 40000 || trim($source) === '') {
        throw new InvalidArgumentException('Choose a student semester and enter assessment rows.');
    }
    $year = canonicalReportYear($year);
    $lines = [];
    $currentCategory = '';
    foreach (preg_split('/\r\n|\r|\n/', trim($source, "\r\n")) as $index => $row) {
        if (trim($row) === '') continue;
        $columns = array_map('trim', explode("\t", $row));
        $label = preg_replace('/\s+$/u', '', $columns[0]);
        if (in_array(strtolower($label), ['fee', 'total', 'grand total'], true) && count($columns) !== 6) continue;
        if ($label !== '' && count(array_filter(array_slice($columns, 1), static fn($value) => $value !== '')) === 0) {
            $currentCategory = $label;
            continue;
        }
        if ($currentCategory !== '' && count($columns) === 5) {
            [$feeName, $original, $payments, $adjustments] = $columns;
            $columns = [$currentCategory, $feeName, '', $original, $payments, $adjustments];
        }
        if (count($columns) !== 6 || $columns[0] === '' || $columns[1] === '' || count($lines) >= 200) {
            throw new InvalidArgumentException('Use up to 200 rows, each with six spreadsheet columns and a category and fee name.');
        }
        [$category, $name, $note, $fee, $paid, $adjustment] = $columns;
        $amounts = [];
        foreach ([$fee, $paid, $adjustment] as $position => $value) {
            $value = str_replace(',', '', $value);
            if ($position > 0 && $value === '') $value = '0';
            if (!preg_match('/^-?\d{1,9}(?:\.\d{1,2})?$/D', $value) || ($position < 2 && (float) $value < 0)) {
                throw new InvalidArgumentException('Check the amounts on row ' . ($index + 1) . '.');
            }
            $amounts[] = (int) round((float) $value * 100);
        }
        $lines[] = ['category' => $category, 'name' => $name, 'note' => $note,
            'fee' => $amounts[0], 'paid' => $amounts[1], 'adjustment' => $amounts[2]];
    }
    if (!$lines) throw new InvalidArgumentException('Enter at least one fee row.');
    $history = $db->prepare("SELECT record_id, payload FROM records
        WHERE kind = 'discountHistory' AND BINARY student_id = ? ORDER BY record_id FOR UPDATE");
    $history->execute([$id]);
    $save = $db->prepare('UPDATE records SET payload = ? WHERE record_id = ?');
    $saved = false;
    foreach ($history->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $payload = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        if (canonicalReportYear($payload['year']) !== $year || $payload['semester'] !== $semester) continue;
        if (!$saved) $payload['paymentAssessment'] = $lines;
        else unset($payload['paymentAssessment']);
        $save->execute([json_encode($payload, JSON_THROW_ON_ERROR), $row['record_id']]);
        $saved = true;
    }
    if (!$saved) throw new DomainException('Save a scholarship record for this semester before adding its payment assessment.');
    return ['Student ID' => $id, 'School year' => $year, 'Semester' => $semester, 'Fee rows' => count($lines)];
}

function newScholarRecords(array $scholar, ?PDO $db = null): array
{
    if (!is_string($scholar['id'] ?? null) || !preg_match('/\A[0-9]{4}-[0-9]{5}\z/', $scholar['id'])) {
        throw new InvalidArgumentException('Enter a student ID in the format 2026-00125.');
    }
    $updated = gmdate('Y-m-d H:i') . ' UTC';
    if ($db) {
        $duplicate = $db->prepare("SELECT payload FROM records WHERE kind = 'scholars' AND student_id = ? LIMIT 1");
        $duplicate->execute([$scholar['id']]);
        $existingPayload = $duplicate->fetchColumn();
        if ($existingPayload !== false) {
            $existing = json_decode($existingPayload, true, 512, JSON_THROW_ON_ERROR);
            throw new DomainException('Student ID ' . $scholar['id'] . ' is already used by ' . ($existing['name'] ?? 'another student') . '.');
        }
    }
    $scholar['updated'] = $updated;
    $enteredPeriod = $scholar['period'] ?? '';
    if (!is_string($enteredPeriod)) throw new InvalidArgumentException('Enter a valid school year.');
    $period = trim($enteredPeriod) === '' ? currentSchoolYear($db) : canonicalReportYear($enteredPeriod);
    if (!preg_match('/\A([0-9]{4})–([0-9]{4})\z/u', $period, $years) || (int) $years[2] !== (int) $years[1] + 1) {
        throw new InvalidArgumentException('Enter two consecutive years, such as 2026-2027.');
    }
    $scholar['period'] = $period;
    $scholar['status'] = hasTesOrTdp((array) ($scholar['scholarship'] ?? [])) ? 'Pending' : 'Approved';
    $scholar = validateRecord('scholars', $scholar);
    $names = $scholar['scholarship'];
    $catalog = scholarshipCatalog($db);
    $knownNames = array_column(array_filter($catalog, static fn($item) => empty($item[6])), 0);
    if (!$names || array_diff($names, $knownNames) || count(array_unique($names)) !== count($names) ||
        !in_array($scholar['status'], ['Approved', 'Pending', 'Received'], true)) {
        throw new InvalidArgumentException('Choose valid, active scholarships and a status.');
    }
    $maxResidency = $db ? (int) (readSystemSettings($db)['maxResidencyYears'] ?? 5) : 5;
    validateScholarshipRules($names, $catalog, [], $period, $maxResidency);
    validateScholarshipStatus($names, $scholar['status']);
    if (isset($scholar['waivedAmount']) && !hasTesOrTdp($names)) {
        throw new InvalidArgumentException('Amount waived is available only for TES or TDP records.');
    }
    $historyEntry = [
        'id' => $scholar['id'], 'name' => $scholar['name'], 'year' => $period,
        'semester' => $scholar['semester'] ?? '1st Semester', 'scholarships' => $names, 'status' => $scholar['status'],
    ];
    foreach ($catalog as $item) {
        if (in_array($item[0], $names, true)) {
            $historyEntry['awardDetails'][$item[0]] = ['coverage' => $item[3], 'benefit' => $item[4],
                'status' => hasTesOrTdp([$item[0]]) ? 'Pending' : 'Approved'];
        }
    }
    if (isset($scholar['waivedAmount'])) {
        $historyEntry['waivedAmount'] = $scholar['waivedAmount'];
    }
    return [
        'scholars' => [$scholar],
        'discountHistory' => [$historyEntry],
        'activities' => [],
    ];
}

function readRenewals(PDO $db): array
{
    try {
        $rows = $db->query('SELECT id, student_id, student_name, course, scholarship, school_year, semester,
            status, source_year, source_semester,
            DATE_FORMAT(updated_at, "%Y-%m-%d %H:%i UTC") AS updated
            FROM scholarship_assignments
            ORDER BY updated_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
        $statusCatalog = array_column(scholarshipCatalog($db), null, 0);
        foreach ($rows as &$row) {
            if (in_array($row['status'], ['Pending', 'Approved', 'Received'], true)) {
                $record = receivedScholarshipRecord(['scholarship'=>[$row['scholarship']], 'status'=>$row['status']], 'scholars', $statusCatalog);
                $row['status'] = $record['status'];
            }
            $row['id'] = (int) $row['id'];
            $row['course'] = normalizeCourseYearLabel($row['course']);
        }
        return $rows;
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) === 1146) {
            return [];
        }
        throw $error;
    }
}

function regularRosterIds(string $text, string $format, string $year, string $term, array &$profiles = []): array
{
    if (strlen($text) > 256000) throw new InvalidArgumentException('The enrollment export is too large.');
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    $fields = ['student_id', 'school_year', 'semester', 'enrollment_status'];
    if ($format === 'json') {
        $rows = json_decode($text, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($rows) || !array_is_list($rows)) throw new InvalidArgumentException('Use a JSON array of enrollment records.');
    } elseif ($format === 'csv') {
        $lines = preg_split('/\r\n|\r|\n/', trim($text));
        $headers = array_map(static fn($value) => strtolower(trim((string) $value)), str_getcsv(array_shift($lines), ',', '"', ''));
        if (array_diff($fields, $headers) || count($headers) !== count(array_unique($headers))) {
            throw new InvalidArgumentException('The CSV header must include student_id, school_year, semester, and enrollment_status.');
        }
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $cells = str_getcsv($line, ',', '"', '');
            if (count($cells) !== count($headers)) throw new InvalidArgumentException('A CSV row does not match its header.');
            $rows[] = array_combine($headers, $cells);
        }
    } else {
        throw new InvalidArgumentException('Choose a CSV or JSON enrollment export.');
    }
    $statuses = [];
    foreach ($rows as $row) {
        foreach ($fields as $field) {
            if (!is_array($row) || !is_string($row[$field] ?? null) || trim($row[$field]) === '') {
                throw new InvalidArgumentException('Each enrollment row must include all four fields as text.');
            }
        }
        if (canonicalReportYear($row['school_year']) !== $year || trim($row['semester']) !== $term) continue;
        $id = trim($row['student_id']);
        $regular = strcasecmp(trim($row['enrollment_status']), 'Regular') === 0;
        if (isset($statuses[$id]) && $statuses[$id] !== $regular) {
            throw new InvalidArgumentException('The enrollment export has conflicting statuses for the same student and term.');
        }
        $statuses[$id] = $regular;
        if ($regular) $profiles[$id] ??= $row;
    }
    return array_map('strval', array_keys(array_filter($statuses)));
}

// Roster details never overwrite scholarship decisions, term history or payment records.
function enrollmentRosterProfile(array $student, array $profile): array
{
    $field = static fn(string $key): string => is_scalar($profile[$key] ?? null) ? trim((string) $profile[$key]) : '';
    $next = $student;
    if ($field('first_name') !== '' || $field('last_name') !== '') {
        if ($field('first_name') === '' || $field('last_name') === '') throw new InvalidArgumentException('Provide both first_name and last_name to update a name.');
        $next['name'] = $field('last_name') . ', ' . trim($field('first_name') . ' ' . $field('middle_name'));
    }
    if ($field('department') !== '' || $field('year_level') !== '') {
        $level = filter_var($field('year_level'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($field('department') === '' || $level === false) throw new InvalidArgumentException('Provide department and a numeric year_level to update the course.');
        $ordinal = match ($level) {1 => '1st', 2 => '2nd', 3 => '3rd', default => $level . 'th'};
        $next['course'] = $field('department') . " \u{00B7} " . $ordinal . ' Year';
    }
    foreach (['suffix' => 'suffix', 'contact' => 'phone'] as $source => $target) if ($field($source) !== '') $next[$target] = $field($source);
    if ($field('email') !== '') {
        if (!filter_var($field('email'), FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
        $next['email'] = $field('email');
    }
    if ($field('program_code') !== '' || $field('program') !== '') $next['program'] = $field('program_code') ?: $field('program');
    validateRecord('scholars', $next);
    return $next;
}

function completedFinalRenewalTerm(array $student, array $history, string $year, string $semester): bool
{
    $termKey = static fn(string $y, string $s): int => (int) substr($y, 0, 4) * 10 + ($s === '2nd Semester' ? 2 : 1);
    $target = $termKey($year, $semester);
    foreach ([...$history, ['year' => $student['period'] ?? '', 'semester' => $student['semester'] ?? '', 'course' => $student['course'] ?? '']] as $row) {
        if (($row['semester'] ?? '') === '2nd Semester' &&
            preg_match('/\b4th Year\s*$/i', $row['course'] ?? $student['course'] ?? '') &&
            (int) substr($row['year'] ?? '', 0, 4) > 0 &&
            $termKey($row['year'], $row['semester']) < $target) return true;
    }
    return false;
}

function renewVerifiedEnrollment(PDO $db, array $request): array
{
    if (($request['verified'] ?? null) !== true) throw new InvalidArgumentException('Confirm the official enrollment roster before renewing.');
    $settings = readSystemSettings($db);
    $year = canonicalReportYear(currentSchoolYear($db));
    $term = $settings['activeSemester'];
    if (!in_array($term, SCHOLAR_SEMESTERS, true) || canonicalReportYear((string) ($request['year'] ?? '')) !== $year ||
        ($request['semester'] ?? '') !== $term) {
        throw new DomainException('The enrollment roster must match the active school year and semester.');
    }
    $ids = $request['studentIds'] ?? null;
    $rosterProfiles = [];
    $imported = array_key_exists('roster', $request);
    if ($imported) {
        if ($ids || !is_string($request['roster']) || !is_string($request['rosterFormat'] ?? null)) {
            throw new InvalidArgumentException('Choose one enrollment file or enter student IDs.');
        }
        $ids = regularRosterIds($request['roster'], $request['rosterFormat'], $year, $term, $rosterProfiles);
    }
    if (!is_array($ids) || !$ids || count($ids) > 500) {
        throw new InvalidArgumentException('Provide 1–500 verified students for the active term.');
    }
    foreach ($ids as $id) {
        if (!is_string($id) || !preg_match('/\\A[0-9]{4}-[0-9]{5}\\z/', $id)) {
            throw new InvalidArgumentException('Use student IDs in the format 2026-00125.');
        }
    }
    $catalog = scholarshipCatalog($db);
    $byName = array_column($catalog, null, 0);
    $decision = $request['awardDecision'] ?? '';
    $replacement = $request['replacementAwards'] ?? [];
    if (!in_array($decision, ['', 'keep', 'change'], true) ||
        ($decision !== '' && $imported)) {
        throw new InvalidArgumentException('Select students manually to keep or change scholarships together.');
    }
    $individual = $request['studentAwards'] ?? [];
    if (!is_array($individual) || ($imported && $individual) || array_diff(array_keys($individual), $ids)) {
        throw new InvalidArgumentException('Choose scholarships only for manually selected students.');
    }
    $awardSets = array_values($individual);
    if ($decision === 'change') $awardSets[] = $replacement;
    foreach ($awardSets as $set) {
        if (!is_array($set) || !$set || count($set) > 3) {
            throw new InvalidArgumentException('Choose between one and three scholarships.');
        }
        foreach ($set as $name) {
            if (!is_string($name) || !isset($byName[$name]) || !empty($byName[$name][6])) {
                throw new InvalidArgumentException('Choose active scholarships.');
            }
        }
    }
    $previousYear = $term === '1st Semester'
        ? ((int) substr($year, 0, 4) - 1) . "–" . (int) substr($year, 0, 4) : $year;
    $previousTerm = $term === '1st Semester' ? '2nd Semester' : '1st Semester';
    $records = readRecords($db, false);
    $students = array_column($records['scholars'], null, 'id');
    $historyById = [];
    foreach ($records['discountHistory'] as $row) $historyById[$row['id']][] = $row;
    $existing = $db->prepare('SELECT 1 FROM scholarship_assignments WHERE student_id = ? AND school_year = ? AND semester = ? LIMIT 1');
    $insert = $db->prepare('INSERT INTO scholarship_assignments
        (student_id, student_name, course, scholarship, school_year, semester, status, source_year, source_semester, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
    $insertHistory = $db->prepare('INSERT INTO records (kind, student_id, payload) VALUES (?, ?, ?)');
    $saveEnrollment = $db->prepare("UPDATE records SET payload = ? WHERE kind = 'scholars' AND student_id = ?");
    $result = ['regular' => 0, 'newStudents' => 0, 'updatedProfiles' => 0, 'created' => 0, 'alreadyPresent' => 0, 'review' => [], 'targetYear' => $year, 'targetSemester' => $term];
    foreach (array_unique($ids) as $id) {
        $student = $students[$id] ?? null;
        if (in_array($student['enrollmentStatus'] ?? '', ['Graduated', 'Inactive'], true)) {
            $result['review'][] = "$id: Reactivate the student profile before renewing.";
            continue;
        }
        if ($student && completedFinalRenewalTerm($student, $historyById[$id] ?? [], $year, $term)) {
            $result['review'][] = "$id: Fourth-year second semester is complete; renewal into a later term is not allowed.";
            continue;
        }
        $newStudent = !$student;
        if ($newStudent) {
            $profile = $rosterProfiles[$id] ?? [];
            $field = static fn(string $key): string => is_scalar($profile[$key] ?? null) ? trim((string) $profile[$key]) : '';
            $first = $field('first_name');
            $last = $field('last_name');
            $department = $field('department');
            $level = filter_var($field('year_level'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($first === '' || $last === '' || $department === '' || $level === false) {
                $result['review'][] = "$id: Include first_name, last_name, department, and numeric year_level to add a new student.";
                continue;
            }
            $ordinal = match ($level) { 1 => '1st', 2 => '2nd', 3 => '3rd', default => $level . 'th' };
            $student = [
                'id' => $id, 'name' => $last . ', ' . trim($first . ' ' . $field('middle_name')),
                'suffix' => $field('suffix'),
                'course' => $department . " \u{00B7} " . $ordinal . ' Year', 'program' => $field('program_code') ?: $field('program'),
                'period' => $year, 'semester' => $term, 'scholarship' => [], 'status' => 'Not assigned',
                'updated' => gmdate('Y-m-d H:i') . ' UTC',
                'email' => filter_var($field('email'), FILTER_VALIDATE_EMAIL) ?: '', 'phone' => $field('contact'),
            ];
            try {
                $student = validateRecord('scholars', $student);
            } catch (InvalidArgumentException $error) {
                $result['review'][] = "$id: " . $error->getMessage();
                continue;
            }
        }
        if (!$newStudent && $imported) {
            try {
                $updatedProfile = enrollmentRosterProfile($student, $rosterProfiles[$id] ?? []);
            } catch (InvalidArgumentException $error) {
                $result['review'][] = "$id: " . $error->getMessage();
                continue;
            }
            if ($updatedProfile !== $student) {
                $student = $updatedProfile;
                $student['updated'] = gmdate('Y-m-d H:i') . ' UTC';
                $result['updatedProfiles']++;
            }
        }
        $student['enrollmentStatus'] = 'Regular';
        $student['verifiedEnrollment'] = ['year' => $year, 'semester' => $term,
            'source' => $imported || (($student['verifiedEnrollment']['source'] ?? '') === 'Enrollment export' &&
                ($student['verifiedEnrollment']['year'] ?? '') === $year && ($student['verifiedEnrollment']['semester'] ?? '') === $term)
                ? 'Enrollment export' : 'Administrator confirmation',
            'verifiedAt' => gmdate('Y-m-d H:i:s') . ' UTC'];
        if ($newStudent) {
            insertRecord($insertHistory, 'scholars', $student);
            $result['newStudents']++;
            $result['review'][] = "$id: Profile created. Select this student manually to assign scholarships.";
        } else {
            $saveEnrollment->execute([json_encode($student, JSON_THROW_ON_ERROR), $id]);
        }
        $result['regular']++;
        if ($newStudent) continue;
        $history = $historyById[$id] ?? [];
        $existing->execute([$id, $year, $term]);
        $hasAssignment = (bool) $existing->fetchColumn();
        $existing->closeCursor();
        $atTarget = static fn(array $row): bool =>
            canonicalReportYear($row['year'] ?? '') === $year && ($row['semester'] ?? '') === $term;
        if ($hasAssignment || array_filter($history, $atTarget) || (!empty($student['scholarship']) && $atTarget(['year' => $student['period'] ?? '', 'semester' => $student['semester'] ?? '']))) {
            $result['alreadyPresent']++;
            continue;
        }
        $names = [];
        $needsReview = false;
        foreach ($history as $row) {
            if (canonicalReportYear($row['year'] ?? '') !== $previousYear || ($row['semester'] ?? '') !== $previousTerm) continue;
            $currentIsSource = canonicalReportYear($student['period'] ?? '') === $previousYear && ($student['semester'] ?? '') === $previousTerm;
            foreach ($row['scholarships'] ?? [] as $name) {
                $oldStatus = !hasTesOrTdp([$name]) ? 'Approved' : ($row['awardDetails'][$name]['status'] ?? $row['status'] ??
                    ($currentIsSource && in_array($name, $student['scholarship'] ?? [], true) ? $student['status'] : ''));
                if ($oldStatus !== 'Approved' || !isset($byName[$name]) || !empty($byName[$name][6]) ||
                    ($decision === '' && !hasTesOrTdp([$name]))) {
                    $needsReview = true;
                    continue;
                }
                $names[$name] = true;
            }
        }
        if (isset($individual[$id]) || $decision === 'change') {
            $names = array_fill_keys($individual[$id] ?? $replacement, true);
            $needsReview = false;
        }
        if ($needsReview || !$names) {
            $result['review'][] = "$id: Verify the previous approval and reassess scholarship eligibility for this term.";
            continue;
        }
        $names = array_keys($names);
        try {
            validateScholarshipRules($names, $catalog, $history, $year, (int) $settings['maxResidencyYears']);
        } catch (InvalidArgumentException $error) {
            $result['review'][] = "$id: " . $error->getMessage();
            continue;
        }
        $details = [];
        foreach ($names as $name) {
            $status = hasTesOrTdp([$name])
                ? 'Pending' : 'Approved';
            $insert->execute([$id, $student['name'], $student['course'], $name, $year, $term, $status, $previousYear, $previousTerm]);
            $details[$name] = ['status' => $status, 'coverage' => $byName[$name][3], 'benefit' => $byName[$name][4]];
            $result['created']++;
        }
        if (empty($student['scholarship']) && $atTarget(['year' => $student['period'] ?? '', 'semester' => $student['semester'] ?? ''])) {
            $student['scholarship'] = $names;
            $student['status'] = in_array('Pending', array_column($details, 'status'), true) ? 'Pending' : 'Approved';
            $student['updated'] = gmdate('Y-m-d H:i') . ' UTC';
            $saveEnrollment->execute([json_encode($student, JSON_THROW_ON_ERROR), $id]);
        }
        insertRecord($insertHistory, 'discountHistory', [
            'id' => $id, 'name' => $student['name'], 'course' => $student['course'], 'year' => $year, 'semester' => $term,
            'scholarships' => $names, 'awardDetails' => $details,
            'enrollmentVerifiedAt' => gmdate('Y-m-d H:i:s') . ' UTC', 'enrollmentSource' => $imported ? 'Enrollment export' : 'Official roster',
        ]);
    }
    return $result;
}

function decideRenewal(PDO $db, array $request): array
{
    $id = filter_var($request['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = $request['status'] ?? null;
    if ($id === false || !in_array($status, ['Received'], true)) {
        throw new InvalidArgumentException('Choose a valid renewal record and decision.');
    }
    $select = $db->prepare('SELECT * FROM scholarship_assignments WHERE id = ? FOR UPDATE');
    $select->execute([$id]);
    $row = $select->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new DomainException('The renewal record could not be found.');
    }
    if ($row['status'] !== 'Pending') {
        throw new DomainException('This renewal has already been decided. Refresh records to see its current status.');
    }
    if (!hasTesOrTdp([(string) $row['scholarship']])) {
        throw new DomainException('In-house scholarship renewals do not require approval.');
    }
    $update = $db->prepare('UPDATE scholarship_assignments SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?');
    $update->execute([$status, $id]);

    if ($status === 'Received') {
        $history = $db->prepare("SELECT record_id, payload FROM records WHERE kind = 'discountHistory'
            AND BINARY JSON_UNQUOTE(JSON_EXTRACT(payload, '$.id')) = ? FOR UPDATE");
        $history->execute([$row['student_id']]);
        $matchedRecordId = null;
        $matchedPayload = null;
        foreach ($history->fetchAll(PDO::FETCH_ASSOC) as $histRow) {
            $payload = json_decode($histRow['payload'], true, 512, JSON_THROW_ON_ERROR);
            $histYear = preg_replace('/^(\d{4})\s*[-–—]\s*(\d{4})$/u', '$1–$2', trim((string) ($payload['year'] ?? '')));
            if ($histYear === $row['school_year'] && ($payload['semester'] ?? '') === $row['semester']) {
                $matchedRecordId = $histRow['record_id'];
                $matchedPayload = $payload;
                break;
            }
        }
        if ($matchedRecordId !== null) {
            $scholarships = (array) ($matchedPayload['scholarships'] ?? []);
            if (!in_array($row['scholarship'], $scholarships, true)) {
                $scholarships[] = $row['scholarship'];
                $matchedPayload['scholarships'] = $scholarships;
            }
            $matchedPayload['awardDetails'][$row['scholarship']]['status'] = $status;
            $saveHist = $db->prepare('UPDATE records SET payload = ? WHERE record_id = ?');
            $saveHist->execute([json_encode($matchedPayload, JSON_THROW_ON_ERROR), $matchedRecordId]);
        } else {
            $insertHist = $db->prepare('INSERT INTO records (kind, student_id, payload) VALUES (?, ?, ?)');
            insertRecord($insertHist, 'discountHistory', [
                'id' => $row['student_id'],
                'name' => $row['student_name'],
                'year' => $row['school_year'],
                'semester' => $row['semester'],
                'scholarships' => [$row['scholarship']],
                'status' => 'Received',
            ]);
        }
    }

    return [
        'reference' => $row['student_id'],
        'Scholarship' => $row['scholarship'],
        'Term' => $row['school_year'] . ' · ' . $row['semester'],
        'before' => ['Status' => 'Pending'],
        'after' => ['Status' => $status],
    ];
}
