<?php

const REPORT_TITLES = [
    'department-term-matrix' => 'Departmental per-semester summary',
    'school-year-matrix' => 'School year summary',
    'scholarship-usage-matrix' => 'Scholarship usage summary',
    'scholarship-group-matrix' => 'Scholarship group summary',
    'scholar-master-list' => 'Scholar Master List',
    'scholarship-summary' => 'Scholarship Summary',
    'scholarship-types-summary' => 'Scholarship Types Summary',
    'internal-discounts' => 'Internal Scholarship Discounts',
    'external-grants' => 'External Grant Decisions',
    'college-summary' => 'College Summary',
    'semester-summary' => 'Per-Semester Summary',
    'enrollment-summary' => 'Current Enrollment Summary',
    'college-semester-summary' => 'College and Semester Summary',
    'activity-history' => 'Activity History',
];

const ACTIVE_REPORT_GROUPS = [
    'Academic summaries' => ['department-term-matrix', 'school-year-matrix', 'scholarship-usage-matrix', 'scholarship-group-matrix'],
    'Funding and decisions' => ['internal-discounts', 'external-grants'],
    'Student records' => ['scholar-master-list'],
];

const FIXED_SUMMARY_GROUPS = ['college-summary' => 'college', 'semester-summary' => 'semester'];

const SUMMARY_GROUPS = [
    'college-semester' => ['School year', 'Semester', 'College / department'],
    'semester' => ['School year', 'Semester'],
    'college' => ['College / department'],
    'year' => ['School year'],
    'scholarship' => ['Scholarship'],
    'total' => [],
];
const SUMMARY_METRICS = [
    'students' => 'Unique students',
    'assignments' => 'Scholarship assignments',
    'types' => 'Scholarship types',
    'Approved' => 'Approved assignments',
    'Pending' => 'Pending assignments',
    'Received' => 'Received assignments',
    'Not Approved' => 'Not approved assignments',
    'unknown' => 'Assignments with unknown status',
    'waived' => 'Approved recorded waivers (PHP)',
];

function reportFeeKey(string $value): string
{
    $key = preg_replace('/[^a-z0-9]/', '', strtolower($value));
    return match ($key) {
        'tuitionfee', 'tuitionfees' => 'tuition',
        'miscellaneousfee', 'miscellaneousfees', 'miscellanous', 'misc' => 'miscellaneous',
        'labfees', 'labfee', 'laboratoryfees' => 'laboratoryfee',
        'labperunit', 'laboratoryperunit', 'laboratoryperhour' => 'labperhour',
        'otherfee' => 'otherfees', default => $key
    };
}

function internalDiscountReport(array $records): Generator
{
    yield ['School year', 'Semester', 'College', 'Student terms', 'Assessed fees (PHP)', 'Internal percentage discounts (PHP)', 'Discount % of assessed fees', 'Terms using reference fees', 'Unpriced benefits'];
    $reference = json_decode(file_get_contents(__DIR__ . '/assessment-fees.json'), true, 512, JSON_THROW_ON_ERROR);
    $catalog = array_column($records['catalog'] ?? scholarshipCatalog(), null, 0);
    $students = array_column($records['scholars'], null, 'id');
    $terms = [];
    foreach ($records['discountHistory'] as $row) {
        $year = canonicalReportYear($row['year']);
        $key = serialize([$row['id'], $year, $row['semester']]);
        $terms[$key]['group'] ??= [$year, $row['semester'], reportCollege($row['course'] ?? $students[$row['id']]['course'] ?? '')];
        if (!empty($row['paymentAssessment'])) $terms[$key]['fees'] ??= $row['paymentAssessment'];
        foreach ($row['scholarships'] as $name) {
            if (in_array($name, ['TES', 'TDP'], true) || ($catalog[$name][1] ?? '') === 'External and Government Grants') continue;
            $terms[$key]['benefits'][$name] ??= $row['awardDetails'][$name] ?? [];
        }
    }
    $groups = [];
    $total = [0, 0, 0, 0, 0];
    foreach ($terms as $term) {
        if (empty($term['benefits'])) continue;
        $rates = [];
        $unpriced = 0;
        foreach ($term['benefits'] as $name => $detail) {
            $coverage = $detail['coverage'] ?? $catalog[$name][3] ?? '';
            $benefit = $detail['benefit'] ?? $catalog[$name][4] ?? '';
            if (!$coverage || !preg_match('/^(\d+(?:\.\d+)?)\s*%$/', trim($benefit), $m)) { $unpriced++; continue; }
            $rates[] = [(float)$m[1], array_map('reportFeeKey', preg_split('/[,?+;]/u', $coverage))];
        }
        $fees = $term['fees'] ?? $reference;
        $bases = [];
        foreach ($fees as $line) {
            $category = reportFeeKey($line['category']);
            $keys = [$category, reportFeeKey($line['name'])];
            if (in_array($category, ['labperhour','laboratoryfee'], true)) $keys[] = 'laboratory';
            $rate = 0;
            foreach ($rates as [$percentage, $covered]) if (array_intersect($keys, $covered)) $rate += $percentage;
            $rate = min(100, $rate);
            $bucket = $category . ':' . $rate;
            $bases[$bucket] = [($bases[$bucket][0] ?? 0) + $line['fee'], $rate];
        }
        $discount = 0;
        foreach ($bases as [$base, $rate]) $discount += (int)round($base * $rate / 100);
        $key = json_encode($term['group'], JSON_THROW_ON_ERROR);
        $values = [1, array_sum(array_column($fees, 'fee')), $discount, isset($term['fees']) ? 0 : 1, $unpriced];
        foreach ($values as $i => $value) {
            $groups[$key][$i] = ($groups[$key][$i] ?? 0) + $value;
            $total[$i] += $value;
        }
    }
    ksort($groups);
    if ($groups) $groups['["Total","",""]'] = $total;
    foreach ($groups as $key => [$termsCount, $fees, $discount, $estimated, $unpriced]) {
        yield [...json_decode($key, true), $termsCount, number_format($fees / 100, 2, '.', ''),
            number_format($discount / 100, 2, '.', ''), $fees ? round(100 * $discount / $fees, 2) : 0, $estimated, $unpriced];
    }
}

function referenceSummaryRows(string $type, array $records): Generator
{
    $matrix = [];
    $columns = [];
    $byGroup = $type === 'scholarship-group-matrix';
    $usage = $byGroup || $type === 'scholarship-usage-matrix';
    $byYear = $type === 'school-year-matrix';
    if ($usage) {
        $groups = [];
        foreach ($records['catalog'] ?? scholarshipCatalog() as $item) {
            $group = $byGroup ? (trim($item[8] ?? '') ?: 'Uncategorized') : $item[0];
            $groups[$item[0]] = $group;
            $matrix[$group] ??= [];
        }
        $students = array_column($records['scholars'], null, 'id');
        $seen = [];
        foreach ($records['discountHistory'] as $row) {
            $college = reportCollege($row['course'] ?? $students[$row['id']]['course'] ?? '') ?: 'Unknown department';
            $columns[$college] = true;
            foreach ($row['scholarships'] as $name) {
                $key = serialize([$row['id'], canonicalReportYear($row['year']), $row['semester'], $name]);
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $group = $groups[$name] ?? ($byGroup ? 'Uncategorized' : $name);
                $matrix[$group][$college] = ($matrix[$group][$college] ?? 0) + 1;
            }
        }
    } else {
        foreach (internalDiscountReport($records) as $index => $row) {
            if ($index === 0 || $row[0] === 'Total') continue;
            [$year, $semester, $college] = $row;
            $group = $byYear ? $year : $college;
            $column = $byYear ? $semester : trim("$year $semester");
            $columns[$column] = true;
            $matrix[$group][$column] = ($matrix[$group][$column] ?? 0) - (int)round((float)$row[5] * 100);
        }
    }
    ksort($matrix, SORT_NATURAL | SORT_FLAG_CASE);
    ksort($columns, SORT_NATURAL | SORT_FLAG_CASE);
    $label = $byGroup ? 'Group code' : ($usage ? 'Scholarship' : ($byYear ? 'School year' : 'College / department'));
    yield [$label, ...array_keys($columns), $usage ? 'Total assignments' : 'Total discount impact (PHP)'];
    foreach ($matrix as $group => $values) {
        $cells = [];
        foreach ($columns as $column => $_) $cells[] = $values[$column] ?? 0;
        $cells[] = array_sum($cells);
        if (!$usage) $cells = array_map(static fn($cents) => number_format($cents / 100, 2, '.', ''), $cells);
        yield [$group, ...$cells];
    }
}

function reportRows(string $report, array $records, array $audit, string $groupBy = 'college-semester', array $metrics = [], string $scholarshipFilter = ''): Generator
{
    switch ($report) {
        case 'department-term-matrix':
        case 'school-year-matrix':
        case 'scholarship-usage-matrix':
        case 'scholarship-group-matrix':
            yield from referenceSummaryRows($report, $records);
            break;
        case 'scholar-master-list':
            yield ['Student ID', 'Student name', 'Course / year', 'School year', 'Semester', 'Scholarships', 'Status', 'Last updated'];
            foreach ($records['scholars'] as $scholar) {
                yield [$scholar['id'], $scholar['name'], $scholar['course'], $scholar['period'] ?? '', $scholar['semester'] ?? '',
                    implode(', ', $scholar['scholarship']), $scholar['status'], formatPhilippineTime($scholar['updated'])];
            }
            break;
        case 'scholarship-summary':
            yield ['Scholarship', 'School year', 'Semester', 'Assignments', 'Unique students'];
            $groups = [];
            foreach ($records['discountHistory'] as $discount) {
                foreach (array_unique($discount['scholarships']) as $scholarship) {
                    $key = json_encode([$scholarship, $discount['year'], $discount['semester']], JSON_THROW_ON_ERROR);
                    $groups[$key] ??= ['count' => 0, 'students' => []];
                    $groups[$key]['count']++;
                    $groups[$key]['students'][$discount['id']] = true;
                }
            }
            ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($groups as $key => $group) {
                yield [...json_decode($key, true, 512, JSON_THROW_ON_ERROR), $group['count'], count($group['students'])];
            }
            break;
        case 'internal-discounts':
            yield from internalDiscountReport($records);
            break;
        case 'external-grants':
            yield ['Student ID', 'Student', 'School year', 'Semester', 'Grant', 'Status', 'Recorded amount (PHP)'];
            $seen = [];
            foreach ($records['discountHistory'] as $row) {
                foreach (array_intersect(['TES', 'TDP'], $row['scholarships']) as $name) {
                    $key = serialize([$row['id'], canonicalReportYear($row['year']), $row['semester'], $name]);
                    if (isset($seen[$key])) continue;
                    $seen[$key] = true;
                    yield [$row['id'], $row['name'], $row['year'], $row['semester'], $name,
                        $row['awardDetails'][$name]['status'] ?? $row['status'] ?? 'Unknown',
                        $row['waivedAmount'] ?? 'Not recorded'];
                }
            }
            break;
        case 'enrollment-summary':
            yield ['School year', 'Semester', 'College', 'Enrollment status', 'Unique students'];
            $groups = [];
            foreach ($records['scholars'] as $student) {
                $key = json_encode([$student['period'] ?? '', $student['semester'] ?? '',
                    reportCollege($student['course'] ?? ''), ($student['enrollmentStatus'] ?? '') ?: 'Not recorded'], JSON_THROW_ON_ERROR);
                $groups[$key][$student['id']] = true;
            }
            ksort($groups, SORT_NATURAL);
            foreach ($groups as $key => $students) yield [...json_decode($key, true), count($students)];
            break;
        case 'college-summary':
        case 'semester-summary':
        case 'college-semester-summary':
            $groupBy = FIXED_SUMMARY_GROUPS[$report] ?? $groupBy;
            $metrics = $metrics ?: ['students', 'assignments', 'types'];
            yield [...SUMMARY_GROUPS[$groupBy], ...array_map(static fn(string $metric): string => SUMMARY_METRICS[$metric], $metrics)];
            $scholars = array_column($records['scholars'], null, 'id');
            $groups = [];
            foreach ($records['discountHistory'] as $row) {
                $scholar = $scholars[$row['id']] ?? [];
                $college = reportCollege($row['course'] ?? $scholar['course'] ?? '');
                $year = canonicalReportYear($row['year']);
                $status = $row['status'] ?? (
                    canonicalReportYear($scholar['period'] ?? '') === $year &&
                    ($scholar['semester'] ?? '') === $row['semester'] ? ($scholar['status'] ?? '') : ''
                );
                $status = in_array($status, ['Approved', 'Pending', 'Received', 'Not Approved'], true) ? $status : 'unknown';
                $grants = array_intersect(['TES', 'TDP'], $row['scholarships']);
                foreach (array_unique($row['scholarships']) as $name) {
                    if ($scholarshipFilter !== '' && $name !== $scholarshipFilter) continue;
                    $awardStatus = in_array($name, ['TES', 'TDP'], true)
                        ? ($row['awardDetails'][$name]['status'] ?? $status) : 'Approved';
                    $dimensions = match ($groupBy) {
                        'semester' => [$year, $row['semester']],
                        'college' => [$college],
                        'year' => [$year],
                        'scholarship' => [$name],
                        'total' => [],
                        default => [$year, $row['semester'], $college],
                    };
                    $key = json_encode($dimensions, JSON_THROW_ON_ERROR);
                    $groups[$key]['students'][$row['id']] = true;
                    $assignment = json_encode([$row['id'], $name, $year, $row['semester']], JSON_THROW_ON_ERROR);
                    $groups[$key]['assignments'][$assignment] ??= $awardStatus;
                    $groups[$key]['types'][$name] = true;
                    if (in_array($awardStatus, ['Approved','Received'], true) && count($grants) === 1 && in_array($name, $grants, true) &&
                        isset($row['waivedAmount']) && is_numeric($row['waivedAmount'])) {
                        $groups[$key]['waived'][$assignment] ??= (float) $row['waivedAmount'];
                    }
                }
            }
            ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($groups as $key => $group) {
                yield [...json_decode($key, true, 512, JSON_THROW_ON_ERROR),
                    ...array_map(static fn(string $metric): int|string => match ($metric) {
                        'students', 'assignments', 'types' => count($group[$metric]),
                        'waived' => isset($group['waived']) ? number_format(array_sum($group['waived']), 2, '.', '') : 'Not recorded',
                        default => count(array_keys($group['assignments'], $metric, true)),
                    }, $metrics)];
            }
            break;
        case 'scholarship-types-summary':
            yield ['Scholarship type', 'Category', 'Coverage', 'Benefit / rate', 'Availments', 'Unique students', 'Approved', 'Pending', 'Received', 'Not approved', 'Amount waived (PHP)'];
            $catalog = array_column($records['catalog'] ?? scholarshipCatalog(), null, 0);
            $scholarsById = array_column($records['scholars'], null, 'id');
            $summary = [];
            foreach ($records['discountHistory'] as $discount) {
                $status = $scholarsById[$discount['id']]['status'] ?? 'Pending';
                $waived = (float) ($discount['waivedAmount'] ?? 0);
                $list = array_unique($discount['scholarships']);
                foreach ($list as $scholarship) {
                    $summary[$scholarship] ??= ['count' => 0, 'students' => [], 'Approved' => 0, 'Pending' => 0, 'Received' => 0, 'Not Approved' => 0, 'waived' => 0.0];
                    $summary[$scholarship]['count']++;
                    $summary[$scholarship]['students'][$discount['id']] = true;
                    $external = in_array($scholarship, ['TES', 'TDP'], true);
                    $decision = $external ? ($discount['awardDetails'][$scholarship]['status'] ?? $discount['status'] ?? $status) : 'Approved';
                    if (isset($summary[$scholarship][$decision])) {
                        $summary[$scholarship][$decision]++;
                    }
                    if ($external && in_array($decision, ['Approved','Received'], true)) $summary[$scholarship]['waived'] += $waived;
                }
            }
            ksort($summary, SORT_NATURAL | SORT_FLAG_CASE);
            foreach ($summary as $name => $row) {
                $meta = $catalog[$name] ?? [$name, 'Custom / Other', '—', '—', '—'];
                yield [
                    $name,
                    $meta[1],
                    $meta[3],
                    $meta[4],
                    $row['count'],
                    count($row['students']),
                    $row['Approved'],
                    $row['Pending'],
                    $row['Received'],
                    $row['Not Approved'],
                    number_format($row['waived'], 2, '.', ''),
                ];
            }
            break;
        case 'activity-history':
            yield ['Timestamp', 'Event', 'Actor', 'Details'];
            foreach ($audit as $event) {
                $actor = (int) $event['actor_id'] === 0 ? 'Unauthenticated' : accountRoleLabel($event['actor_role']) . ' #' . $event['actor_id'];
                yield [formatPhilippineTime($event['occurred_at'] . ' UTC'), formatReportAuditLabel($event['action']), $actor,
                    formatReportAuditDetails($event['details'])];
            }
            foreach ($records['activities'] as $activity) {
                yield [$activity[0], $activity[1], '', $activity[2]];
            }
            break;
    }
}

function formatReportAuditLabel(string $action): string
{
    $parts = explode('.', $action, 2);
    return count($parts) === 2
        ? ucfirst($parts[0]) . ' · ' . ucfirst(str_replace('_', ' ', $parts[1]))
        : ucfirst(str_replace('_', ' ', $action));
}

function formatReportAuditDetails(array $details): string
{
    $items = [];
    foreach ($details as $label => $value) {
        $text = is_array($value)
            ? (array_is_list($value) ? implode(', ', $value) : formatReportAuditDetails($value))
            : ($value === null ? 'None' : (is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value));
        $items[] = ucfirst((string) $label) . ': ' . (is_array($value) && !array_is_list($value) ? '(' . $text . ')' : $text);
    }
    return implode(' | ', $items);
}

function reportExportColumns(mixed $value, int $count): ?array
{
    if ($value === null) return null;
    if (!is_string($value) || strlen($value) > 100 || !preg_match('/\A\d+(?:,\d+)*\z/', $value)) {
        throw new InvalidArgumentException('Select at least one valid export field.');
    }
    $columns = array_map('intval', explode(',', $value));
    if (max($columns) >= $count || count(array_unique($columns)) !== count($columns)) {
        throw new InvalidArgumentException('Select valid export fields.');
    }
    return $columns;
}

function writeReportCsv($stream, iterable $rows, ?array $columns = null): void
{
    foreach ($rows as $row) {
        if ($columns !== null) $row = array_map(static fn(int $column) => $row[$column] ?? '', $columns);
        // Keep spreadsheet applications from evaluating stored text as formulas.
        $cells = array_map(static function ($value) {
            return is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value)
                ? "'" . $value : $value;
        }, $row);
        fputcsv($stream, $cells, ',', '"', '', "\r\n");
    }
}

function canonicalReportYear(string $year): string
{
    return preg_replace('/^(\d{4})\s*[-–—]\s*(\d{4})$/u', '$1–$2', trim($year));
}

function reportCollege(string $course): string
{
    return trim(preg_replace('/\s*[\x{00b7}\x{2022}\x{2013}\x{2014}-]\s*\d+(?:st|nd|rd|th)\s+Year\s*$/iu', '', $course)) ?: 'Unknown college';
}

function buildReportSnapshot(string $type, array $records, array $audit, string $year, string $semester, string $college = '',
    string $groupBy = 'college-semester', array $metrics = [], string $scholarshipFilter = ''): array
{
    if ($type === 'activity-history') $college = '';
    if ($college !== '') {
        $scholars = array_column($records['scholars'], null, 'id');
        $records['discountHistory'] = array_filter($records['discountHistory'], static fn(array $row): bool =>
            reportCollege($row['course'] ?? $scholars[$row['id']]['course'] ?? '') === $college);
        $records['scholars'] = array_filter($records['scholars'], static fn(array $row): bool =>
            reportCollege($row['course'] ?? '') === $college);
    }
    $summaryScholars = $records['scholars'];
    if ($type === 'activity-history') {
        $year = $semester = '';
    } elseif ($year !== '' || $semester !== '') {
        $historyById = [];
        foreach ($records['discountHistory'] as $row) {
            $historyById[$row['id']][] = $row;
        }
        $matches = static fn(string $period, string $term): bool =>
            ($year === '' || canonicalReportYear($period) === $year) && ($semester === '' || $term === $semester);
        $records['discountHistory'] = array_filter($records['discountHistory'],
            static fn(array $row): bool => $matches($row['year'], $row['semester']));
        $records['scholars'] = array_filter($records['scholars'], static function (array $row) use ($matches, $historyById): bool {
            $period = canonicalReportYear($row['period'] ?? '');
            $term = $row['semester'] ?? '';
            if ($period === '' || $term === '') {
                $periods = [];
                foreach ($historyById[$row['id']] ?? [] as $history) {
                    $historyYear = canonicalReportYear($history['year']);
                    if (($period === '' || $period === $historyYear) && ($term === '' || $term === $history['semester'])) {
                        $periods[$historyYear . ':' . $history['semester']] = [$historyYear, $history['semester']];
                    }
                }
                if (count($periods) === 1) {
                    [$period, $term] = reset($periods);
                }
            }
            return $matches($period, $term);
        });
    }
    if (in_array($type, ['department-term-matrix', 'school-year-matrix', 'scholarship-usage-matrix', 'scholarship-group-matrix', 'internal-discounts'], true) || $type === 'college-semester-summary' || isset(FIXED_SUMMARY_GROUPS[$type])) {
        $records['scholars'] = $summaryScholars;
    }
    $rows = iterator_to_array(reportRows($type, $records, $audit, $groupBy, $metrics, $scholarshipFilter), false);
    $columns = array_shift($rows);
    $snapshot = ['year' => $year, 'semester' => $semester, 'college' => $college, 'columns' => $columns, 'rows' => $rows];
    if (in_array($type, ['department-term-matrix', 'school-year-matrix', 'internal-discounts'], true)) {
        $discounts = $type === 'internal-discounts' ? $rows : iterator_to_array(internalDiscountReport($records), false);
        $total = end($discounts);
        $snapshot['dataChecks'] = [
            'Student terms without a saved assessment (estimated using reference fees)' => ($total[0] ?? '') === 'Total' ? $total[7] : 0,
            'Internal benefits excluded from the discount calculation' => ($total[0] ?? '') === 'Total' ? $total[8] : 0,
        ];
    }
    return $snapshot;
}
