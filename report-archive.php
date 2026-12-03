<?php
require __DIR__ . '/includes/security.php';
require __DIR__ . '/includes/audit.php';
require __DIR__ . '/includes/reports.php';
startRequest();

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    stopRequest(405, 'Method not allowed.');
}

try {
    $db = recordsDatabase();
    $account = currentAccount($db);
    if (!$account || !canManageRecords($account['role'])) {
        stopRequest(403, 'Staff or Administrator access is required.');
    }
    $isAdmin = $account['role'] === 'admin';
    $activeTypes = array_merge(...array_values(ACTIVE_REPORT_GROUPS));
    $reportTitles = REPORT_TITLES;
    if (!$isAdmin) unset($reportTitles['activity-history']);
    if (!requestLimit($db, 'report-archive', 60, 60)) {
        stopRequest(429, 'Too many requests. Try again shortly.');
    }

    $csrf = csrfToken();
    $selected = $snapshot = null;
    $isDraft = false;
    $formattedExport = $method === 'GET' && ($_GET['format'] ?? '') === 'formatted';
    if ($method === 'POST') {
        if (!validCsrf($_POST['csrf'] ?? null)) {
            stopRequest(403, 'Reload the page and try again.');
        }
        $type = $_POST['type'] ?? '';
        $year = $_POST['year'] ?? '';
        $semester = $_POST['semester'] ?? '';
        $college = $_POST['college'] ?? '';
        $groupBy = 'college-semester';
        $metrics = [];
        $scholarship = '';
        $intent = $_POST['intent'] ?? 'save';
        $draftPage = filter_var($_POST['preview_page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        if (!in_array($intent, ['preview', 'save', 'formatted', 'report-pack'], true)) stopRequest(400, 'Choose a valid report action.');
        if (!$isAdmin && $type === 'activity-history') {
            stopRequest(403, 'Audit logs require administrator access.');
        }
        $customTerms = array_column(availableSemesters($db), 'semester');
        $allTerms = array_values(array_unique([...SCHOLAR_SEMESTERS, ...$customTerms]));
        if (!is_string($type) || !in_array($type, $activeTypes, true) || !is_string($year) || strlen($year) > 64 ||
            !is_string($semester) || ($semester !== '' && !in_array($semester, $allTerms, true)) ||
            !is_string($college) || strlen($college) > 1024) {
            stopRequest(400, 'Choose valid report filters.');
        }
        if ($type === 'college-semester-summary' || isset(FIXED_SUMMARY_GROUPS[$type])) {
            $groupBy = FIXED_SUMMARY_GROUPS[$type] ?? ($_POST['group_by'] ?? 'college-semester');
            $metrics = $_POST['metrics'] ?? [];
            $scholarship = $_POST['scholarship'] ?? '';
            if (!is_string($groupBy) || !isset(SUMMARY_GROUPS[$groupBy]) || !is_array($metrics) || !$metrics ||
                count($metrics) > count(SUMMARY_METRICS) || !is_string($scholarship) || strlen($scholarship) > 1024) {
                stopRequest(400, 'Choose a valid grouping and at least one summary column.');
            }
            foreach ($metrics as $metric) {
                if (!is_string($metric) || !isset(SUMMARY_METRICS[$metric])) {
                    stopRequest(400, 'Choose valid summary columns.');
                }
            }
            $metrics = array_values(array_unique($metrics));
        }
        session_write_close();
        $previewRecords = $records = readRecords($db, $type === 'activity-history');
        $audit = $type === 'activity-history' ? latestAuditEvents($db) : [];
        $records['catalog'] = $reportCatalog = scholarshipCatalog($db);
        if ($intent === 'report-pack') {
            $sheetNames = [
                'department-term-matrix' => 'Department by semester',
                'school-year-matrix' => 'School year',
                'scholarship-usage-matrix' => 'Scholarship usage',
                'scholarship-group-matrix' => 'Scholarship groups',
            ];
            $sheets = [];
            $db->beginTransaction();
            $insert = $db->prepare('INSERT INTO report_archive (report_type, generated_by, generated_at, payload)
                VALUES (?, ?, UTC_TIMESTAMP(), ?)');
            foreach ($sheetNames as $reportType => $sheetName) {
                $pack = buildReportSnapshot($reportType, $records, [], canonicalReportYear($year), $semester, $college);
                $pack['chart'] = in_array($_POST['chart'] ?? '', ['bars', 'trend'], true) ? $_POST['chart'] : 'none';
                $insert->execute([$reportType, $account['id'], json_encode($pack, JSON_THROW_ON_ERROR)]);
                $sheets[] = ['name' => $sheetName, 'rows' => [$pack['columns'], ...$pack['rows']], 'sparkline' => $pack['chart']];
                if (!empty($pack['dataChecks'])) {
                    $checks = $pack['dataChecks'];
                }
            }
            $sheets[] = ['name' => 'Data checks', 'rows' => [['Check', 'Count'], ...array_map(
                static fn(string $label, int $count): array => [$label, $count], array_keys($checks ?? []), array_values($checks ?? [])
            )]];
            writeAuditEvent($db, $account, 'report.archived', ['Report' => 'Semester report pack', 'Reports' => count($sheetNames)]);
            $db->commit();
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['filename' => 'scholarhub-semester-report-pack.xlsx', 'sheets' => $sheets], JSON_THROW_ON_ERROR);
            exit;
        }
        $snapshot = buildReportSnapshot($type, $records, $audit, canonicalReportYear($year), $semester, $college, $groupBy, $metrics, $scholarship);
        if ($type === 'college-semester-summary' || isset(FIXED_SUMMARY_GROUPS[$type])) {
            $snapshot['group_by'] = $groupBy;
            $snapshot['metrics'] = $metrics;
            $snapshot['scholarship'] = $scholarship;
        }
        $snapshot['available_columns'] = $snapshot['columns'];
        if (($_POST['field_report'] ?? '') === $type) {
            $hidden = $_POST['omit'] ?? [];
            if (!is_array($hidden)) stopRequest(400, 'Choose valid report fields.');
            $indices = array_keys(array_diff($snapshot['columns'], array_filter($hidden, 'is_string')));
            if (!$indices) stopRequest(400, 'Include at least one field.');
            $project = static fn(array $row): array => array_map(static fn(int $i) => $row[$i], $indices);
            $snapshot['columns'] = $project($snapshot['columns']);
            $snapshot['rows'] = array_map($project, $snapshot['rows']);
        }
        $snapshot['chart'] = in_array($_POST['chart'] ?? '', ['bars', 'trend'], true) ? $_POST['chart'] : 'none';
        $formattedExport = $intent === 'formatted';
        if ($intent === 'save' && !isset($_POST['preview_page'])) {
            $db->beginTransaction();
            $insert = $db->prepare('INSERT INTO report_archive (report_type, generated_by, generated_at, payload)
                VALUES (?, ?, UTC_TIMESTAMP(), ?)');
            $insert->execute([$type, $account['id'], json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            $id = $db->lastInsertId();
            writeAuditEvent($db, $account, 'report.archived', ['Report' => REPORT_TITLES[$type], 'Archive ID' => $id]);
            $db->commit();
            header('Location: report-archive?id=' . $id, true, 303);
            exit;
        }
        $isDraft = true;
        $title = $reportTitles[$type];
    }

    if ($method === 'GET') session_write_close();
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            stopRequest(400, 'Choose a valid archived report.');
        }
        $lookup = $db->prepare('SELECT archive.*, accounts.email AS actor_email
            FROM report_archive archive LEFT JOIN accounts ON accounts.id = archive.generated_by
            WHERE archive.id = ?');
        $lookup->execute([$id]);
        $selected = $lookup->fetch(PDO::FETCH_ASSOC);
        if (!$selected || !isset($reportTitles[$selected['report_type']])) {
            stopRequest(404, 'Archived report not found.');
        }
        $snapshot = json_decode($selected['payload'], true, 512, JSON_THROW_ON_ERROR);
        $timestampColumn = match ($selected['report_type']) {
            'scholar-master-list' => array_search('Last updated', $snapshot['columns'], true),
            'activity-history' => array_search('Timestamp', $snapshot['columns'], true),
            default => false,
        };
        if ($timestampColumn !== false) {
            foreach ($snapshot['rows'] as &$row) {
                if (is_string($row[$timestampColumn] ?? null)) {
                    $row[$timestampColumn] = formatPhilippineTime($row[$timestampColumn]);
                }
            }
            unset($row);
        }
        if ($selected['report_type'] === 'activity-history') {
            $detailsColumn = array_search('Details', $snapshot['columns'], true);
            $eventColumn = array_search('Event', $snapshot['columns'], true);
            if ($detailsColumn !== false && $eventColumn !== false) {
                foreach ($snapshot['rows'] as &$row) {
                    $details = json_decode((string) ($row[$detailsColumn] ?? ''), true);
                    if (!is_array($details)) continue;
                    $row[$detailsColumn] = formatReportAuditDetails($details);
                    $row[$eventColumn] = formatReportAuditLabel($row[$eventColumn]);
                }
                unset($row);
            }
        }
        $title = REPORT_TITLES[$selected['report_type']];
        $previewQuery = 'id=' . $id;
    } elseif ($method === 'GET' && isset($_GET['preview'])) {
        $type = $_GET['preview'];
        if (!is_string($type) || !in_array($type, $activeTypes, true)) {
            stopRequest(404, 'Report not found.');
        }
        $previewRecords = readRecords($db, $type === 'activity-history');
        $audit = $type === 'activity-history' ? latestAuditEvents($db) : [];
        $reportRecords = $previewRecords;
        $reportRecords['catalog'] = $reportCatalog = scholarshipCatalog($db);
        $snapshot = buildReportSnapshot($type, $reportRecords, $audit, '', '');
        $title = $reportTitles[$type];
        $previewQuery = 'preview=' . rawurlencode($type);
    }
    if ($formattedExport && $snapshot === null) stopRequest(400, 'Choose a report to download.');
    if ($formattedExport) {
        writeAuditEvent($db, $account, 'report.downloaded', ['Report' => $title, 'Format' => 'Excel']);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'filename' => 'scholarhub-' . ($selected['report_type'] ?? $type) . '.xlsx',
            'rows' => [$snapshot['columns'], ...$snapshot['rows']],
            'sparkline' => str_ends_with($selected['report_type'] ?? $type, '-matrix') ? ($snapshot['chart'] ?? 'none') : 'none',
        ], JSON_THROW_ON_ERROR);
        exit;
    }
    if ($snapshot !== null) {
        $reportRowCount = count($snapshot['rows']);
        $reportPageSize = $formattedExport ? max(1, $reportRowCount) : 15;
        $reportPageCount = max(1, (int) ceil($reportRowCount / $reportPageSize));
        $requestedPage = $isDraft ? $draftPage : filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $reportPage = min($requestedPage ?: 1, $reportPageCount);
        $reportOffset = ($reportPage - 1) * $reportPageSize;
    }

    $visibleReports = " WHERE report_type <> 'requirement-report' AND (? = 1 OR report_type <> 'activity-history')";
    $count = $db->prepare('SELECT COUNT(*) FROM report_archive' . $visibleReports);
    $count->execute([(int) $isAdmin]);
    $archivePages = max(1, (int) ceil((int) $count->fetchColumn() / 15));
    $archivePage = min($archivePages, filter_var($_GET['archive_page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
    $archiveOffset = ($archivePage - 1) * 15;
    $list = $db->prepare('SELECT id, report_type, generated_at FROM report_archive' . $visibleReports
        . " ORDER BY id DESC LIMIT 15 OFFSET $archiveOffset");
    $list->execute([(int) $isAdmin]);
    $archives = $list->fetchAll(PDO::FETCH_ASSOC);
    $years = [];
    $collegeOptions = [];
    $scholarshipOptions = array_fill_keys(array_column($reportCatalog ?? scholarshipCatalog($db), 0), true);
    foreach ($previewRecords ?? readRecords($db, false) as $kind => $rows) {
        if ($kind === 'activities') continue;
        foreach ($rows as $row) {
            $year = canonicalReportYear($row['year'] ?? $row['period'] ?? '');
            if ($year !== '') $years[$year] = true;
            if (!empty($row['course'])) $collegeOptions[reportCollege($row['course'])] = true;
            foreach ($row['scholarships'] ?? [] as $name) $scholarshipOptions[$name] = true;
        }
    }
    krsort($years, SORT_NATURAL);
    ksort($collegeOptions, SORT_NATURAL | SORT_FLAG_CASE);
    ksort($scholarshipOptions, SORT_NATURAL | SORT_FLAG_CASE);
    $allSemesters = array_values(array_unique([...SCHOLAR_SEMESTERS, ...array_column(availableSemesters($db), 'semester')]));
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    stopRequest(503, databaseSetupMessage($error) ?? 'The report archive is temporarily unavailable.');
}

function reportText(string|int $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
$workspacePageTitle = 'Report workspace';
$workspaceActiveView = 'reports';
require __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <?php if ($formattedExport): ?>
    <title><?= reportText($title) ?></title>
    <style nonce="<?= cspNonce() ?>">
    body{font:14px/1.5 system-ui,sans-serif;color:#172742;margin:32px} h1{font-size:30px;margin:.2em 0} h2,h3{margin:.7em 0 .3em} header{border-top:6px solid #1a3b9c;border-bottom:1px solid #c7d3e5;padding:18px 0;margin-bottom:24px} header p{margin:4px 0;color:#465979} table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums} th,td{text-align:left;vertical-align:top;padding:8px 12px;border-bottom:1px solid #dbe3ef;overflow-wrap:anywhere} th{background:#1a3b9c;color:white} tbody tr:nth-child(even){background:#eef4ff} svg{display:block;width:min(100%,760px);color:#1a3b9c} meter{width:100%;max-width:500px} details{margin:16px 0} @media print{body{margin:0}thead{display:table-header-group}tr{break-inside:avoid}th,tbody tr{print-color-adjust:exact}}
    </style>
    <?php else: ?>
    <script nonce="<?= cspNonce() ?>">
        try { document.documentElement.classList.toggle("dark", localStorage.getItem("scholarhub_dark") === "true"); } catch {}
    </script>
    <?php require __DIR__ . '/includes/head.php'; ?>
    <?php endif; ?>
</head>
<body class="scholar-workspace bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100">
<?php if (!$formattedExport): ?>
<?php require __DIR__ . '/includes/sidebar.php'; ?>
<div id="overlay" class="fixed inset-0 z-40 hidden bg-black/40 lg:hidden"></div>
<main class="min-h-screen">
    <?php require __DIR__ . '/includes/header.php'; ?>
    <div class="space-y-6 p-4 md:p-8">
    <div class="space-y-4">
        <a href="index#reports" class="group inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-dyci-blue transition-colors hover:border-dyci-blue hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-900 dark:text-blue-300 dark:hover:bg-slate-800">
            <svg aria-hidden="true" class="h-4 w-4 transition-transform group-hover:-translate-x-0.5 group-focus-visible:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
            Reports &amp; Analytics overview
        </a>
        <h1 class="text-balance text-3xl font-black tracking-tight">Report workspace</h1>
    </div>
    <div class="grid items-start gap-5 lg:grid-cols-[minmax(18rem,23rem)_minmax(0,1fr)]"><section class="rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between gap-3"><h2 class="text-xl font-black text-dyci-blue dark:text-white">Build a report</h2><a href="#saved-reports" class="text-sm font-semibold text-dyci-blue dark:text-white">Saved reports &darr;</a></div>
        <p class="mt-1 text-sm text-slate-600">Changes update the preview automatically.</p>
        <form id="report-builder" method="post" action="report-archive#report-preview" class="mt-4 flex min-w-0 flex-col gap-4">
            <input type="hidden" name="csrf" value="<?= reportText($csrf) ?>">
            <label class="text-sm font-semibold">Report
                <select name="type" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <?php foreach (ACTIVE_REPORT_GROUPS as $group => $keys): ?>
                        <?php $visible = array_intersect($keys, array_keys($reportTitles)); if (!$visible) continue; ?>
                        <optgroup label="<?= reportText($group) ?>">
                            <?php foreach ($visible as $key): ?>
                                <option value="<?= reportText($key) ?>"<?= $key === ($selected['report_type'] ?? $type ?? '') ? ' selected' : '' ?>><?= reportText($reportTitles[$key]) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm font-semibold">School year
                <select name="year" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <option value="">All school years</option>
                    <?php foreach (array_keys($years) as $year): ?><option<?= $year === ($snapshot['year'] ?? '') ? ' selected' : '' ?>><?= reportText($year) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm font-semibold">Semester
                <select name="semester" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <option value="">All semesters</option>
                    <?php foreach ($allSemesters as $term): ?><option<?= $term === ($snapshot['semester'] ?? '') ? ' selected' : '' ?>><?= reportText($term) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm font-semibold">College / department
                <select name="college" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <option value="">All colleges</option>
                    <?php foreach (array_keys($collegeOptions) as $option): ?><option<?= $option === ($snapshot['college'] ?? '') ? ' selected' : '' ?>><?= reportText($option) ?></option><?php endforeach; ?>
                </select>
            </label>
            <fieldset class="rounded-xl border p-4 sm:col-span-2 lg:col-span-4 dark:border-slate-700">
                <legend class="px-2 text-sm font-semibold">Summary report options</legend>
                <label class="mb-3 block text-sm font-semibold">Scholarship
                    <select name="scholarship" class="mt-1 block w-full rounded-xl border px-3 py-2 sm:max-w-xs">
                        <option value="">All scholarships</option>
                        <?php foreach (array_keys($scholarshipOptions) as $name): ?>
                            <option<?= $name === ($snapshot['scholarship'] ?? '') ? ' selected' : '' ?>><?= reportText($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="block text-sm font-semibold">Group by
                    <select name="group_by" class="mt-1 block w-full rounded-xl border px-3 py-2 sm:max-w-xs">
                        <?php foreach (['college-semester' => 'College and semester', 'semester' => 'Semester', 'college' => 'College', 'year' => 'School year', 'scholarship' => 'Scholarship', 'total' => 'Overall totals'] as $value => $label): ?>
                            <option value="<?= reportText($value) ?>"<?= $value === ($snapshot['group_by'] ?? 'college-semester') ? ' selected' : '' ?>><?= reportText($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                    <?php foreach (SUMMARY_METRICS as $value => $label): ?>
                        <label class="flex items-center gap-2"><input type="checkbox" name="metrics[]" value="<?= reportText($value) ?>"<?= in_array($value, $snapshot['metrics'] ?? ['students', 'assignments', 'types'], true) ? ' checked' : '' ?>><?= reportText($label) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <?php if ($snapshot): ?>
            <details open data-fields-for="<?= reportText($selected['report_type'] ?? $type) ?>" class="rounded-xl border p-3">
                <summary class="cursor-pointer font-semibold">Choose report fields</summary>
                <input type="hidden" name="field_report" value="<?= reportText($selected['report_type'] ?? $type) ?>">
                <div class="mt-3 flex flex-wrap gap-4"><?php foreach ($snapshot['available_columns'] ?? $snapshot['columns'] as $field): ?>
                    <label><input type="checkbox" data-column="<?= reportText($field) ?>" <?= in_array($field, $snapshot['columns'], true) ? 'checked' : '' ?>> <?= reportText($field) ?></label>
                <?php endforeach; ?></div>
            </details>
            <?php endif; ?>
            <label class="text-sm font-semibold">Graph
                <select name="chart" class="mt-1 block w-full rounded-xl border px-3 py-2">
                <?php foreach (['none'=>'Table only','bars'=>'Bar chart','trend'=>'Time series with trendline'] as $key=>$label): ?>
                    <option value="<?= $key ?>" <?= ($snapshot['chart'] ?? 'none') === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?></select>
            </label>
            <div class="flex flex-wrap gap-2">
                <button id="manualPreview" type="submit" name="intent" value="preview" class="rounded-xl bg-dyci-blue px-4 py-2.5 text-sm font-bold text-white">Preview report</button>
                <button type="submit" name="intent" value="report-pack" class="rounded-xl border px-4 py-2.5 text-sm font-bold disabled:opacity-60">Archive and download summary pack</button>
                <button type="submit" name="intent" value="save" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Save report</button>
            </div>
            <p id="previewStatus" role="status" class="text-sm"></p></form>
    </section>
    <?php endif; ?>
    <?php if (!$formattedExport): ?><div id="liveReport" class="min-w-0"><?php endif; ?>
    <?php if ($snapshot !== null): ?>
        <section id="report-preview" class="scroll-mt-24 overflow-hidden rounded-2xl border bg-white dark:border-slate-800 dark:bg-slate-900">
            <?php if ($formattedExport): ?>
            <header>
                <strong>ScholarHub ? Dr. Yanga Colleges Inc.</strong>
                <h1><?= reportText($title) ?></h1>
                <p><?= reportText($snapshot['year'] ?: 'All school years') ?> ? <?= reportText($snapshot['semester'] ?: 'All semesters') ?> ? <?= reportText(($snapshot['college'] ?? '') ?: 'All colleges') ?></p>
                <?php if (!empty($snapshot['scholarship'])): ?><p>Scholarship <?= reportText($snapshot['scholarship']) ?></p><?php endif; ?>
                <p><?= $reportRowCount ?> report rows ? <?= reportText(date('M j, Y', $selected ? strtotime($selected['generated_at'] . ' UTC') : time())) ?></p>
            </header>
            <?php else: ?>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b p-5 dark:border-slate-800">
                <div>
                    <h2 class="text-xl font-bold"><?= reportText($title) ?></h2>
                    <?php if ($selected): ?>
                        <p class="mt-1 text-sm text-slate-600"><?= reportText(formatPhilippineTime($selected['generated_at'] . ' UTC')) ?> · <?= reportText($selected['actor_email'] ?? ('Account #' . $selected['generated_by'])) ?></p>
                    <?php elseif ($isDraft): ?>
                        <p class="mt-1 text-sm text-slate-600">Unsaved preview. Saving or exporting uses the current builder settings.</p>
                    <?php else: ?>
                        <p class="mt-1 text-sm text-slate-600">Live preview. The Excel download uses the latest data at download time.</p>
                    <?php endif; ?>
                    <p class="text-sm text-slate-600"><?= reportText($snapshot['year'] ?: 'All school years') ?> · <?= reportText($snapshot['semester'] ?: 'All semesters') ?> · <?= reportText(($snapshot['college'] ?? '') ?: 'All colleges') ?> · <?= count($snapshot['rows']) ?> rows</p>
                </div>
                <?php if (!$selected): ?>
                    <button type="submit" form="report-builder" name="intent" value="formatted" class="rounded-xl bg-dyci-blue px-4 py-2.5 text-sm font-bold text-white">Download Excel (.xlsx)</button>
                <?php else: ?>
                    <a data-report-excel data-fields="<?= reportText(json_encode($snapshot['columns'], JSON_THROW_ON_ERROR)) ?>" href="?<?= reportText($previewQuery . '&format=formatted') ?>" class="rounded-xl bg-dyci-blue px-4 py-2.5 text-sm font-bold text-white">Download Excel (.xlsx)</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($snapshot['dataChecks'])): ?>
                <details open class="border-b p-5 dark:border-slate-800">
                    <summary class="cursor-pointer font-semibold">Report data checks</summary>
                    <ul class="mt-2 space-y-1"><?php foreach ($snapshot['dataChecks'] as $label => $count): ?>
                        <li><?= reportText($label) ?> &middot; <?= (int) $count ?></li>
                    <?php endforeach; ?></ul>
                </details>
            <?php endif; ?>
            <?php
            $graphMetrics = [...array_values(SUMMARY_METRICS), 'Assignments', 'Availments', 'Approved', 'Pending', 'Not approved', 'Amount waived (PHP)', 'Internal percentage discounts (PHP)', 'Assessed fees (PHP)'];
            $graphColumns = array_intersect($snapshot['columns'], $graphMetrics);
            ?>
            <?php if (($snapshot['chart'] ?? '') === 'trend' && $snapshot['rows']):
                $yearIndex = array_search('School year', $snapshot['columns'], true);
                $termIndex = array_search('Semester', $snapshot['columns'], true);
                $dateIndex = array_search('Timestamp', $snapshot['columns'], true);
                $trendMetric = null;
                foreach (['Internal percentage discounts (PHP)', 'Scholarship assignments', 'Assignments', 'Availments', 'Unique students'] as $metric) {
                    $index = array_search($metric, $snapshot['columns'], true);
                    if ($index !== false) { $trendMetric = $index; break; }
                }
                $points = [];
                foreach ($snapshot['rows'] as $row) {
                    $period = $yearIndex !== false ? trim((string)$row[$yearIndex]) : '';
                    if ($period === 'Total') continue;
                    if ($period && $termIndex !== false) $period .= ' ' . $row[$termIndex];
                    if (!$period && $dateIndex !== false && ($time = strtotime($row[$dateIndex])) !== false) $period = date('Y-m', $time);
                    if ($period !== '') $points[$period] = ($points[$period] ?? 0) + ($trendMetric === null ? 1 : (float)$row[$trendMetric]);
                }
                ksort($points, SORT_NATURAL);
                ?>
                <div class="border-b p-5"><h3 class="font-bold"><?= reportText($trendMetric === null ? "Report rows" : $snapshot['columns'][$trendMetric]) ?> by period</h3>
                <?php if (count($points) < 2): ?><p>Include school year or timestamp and at least two reporting periods to draw a trendline.</p>
                <?php else:
                    $values = array_values($points); $n = count($values); $mean = array_sum($values) / $n;
                    $center = ($n - 1) / 2; $numerator = $denominator = 0;
                    foreach ($values as $i => $v) { $numerator += ($i-$center)*($v-$mean); $denominator += ($i-$center)**2; }
                    $slope = $numerator / $denominator;
                    $start = $mean - $slope*$center; $end = $mean + $slope*$center;
                    $floor = min(0,$start,$end); $peak = max(1,max($values),$start,$end);
                    $y = static fn($v) => round(94-88*($v-$floor)/($peak-$floor),2);
                    $coords = []; foreach ($values as $i=>$v) $coords[] = round(5+490*$i/($n-1),2).','.$y($v);
                ?>
                <svg viewBox="0 0 500 100" class="w-full max-w-3xl" role="img" aria-label="Values by period and dashed linear trendline">
                <polyline fill="none" stroke="currentColor" stroke-width="2" points="<?= implode(' ', $coords) ?>"/>
                <line x1="5" x2="495" y1="<?= $y($start) ?>" y2="<?= $y($end) ?>" stroke="currentColor" stroke-dasharray="5 4"/></svg>
                <p class="text-xs"><?= reportText(implode(' ? ', array_map(static fn($k,$v) => "$k ($v)", array_keys($points), $values))) ?></p>
                <?php endif; ?></div>
            <?php endif; ?>
            <?php if (($snapshot['chart'] ?? '') === 'bars' && !$graphColumns && $snapshot['rows']): ?>
                <div class="border-b p-5"><h3 class="font-bold">Row counts by <?= reportText($snapshot['columns'][0]) ?></h3>
                <?php $counts = array_count_values(array_map('strval',array_column($snapshot['rows'],0))); arsort($counts);
                foreach (array_slice($counts,0,10,true) as $label=>$count): ?>
                <p><?= reportText($label) ?> ? <?= $count ?> <meter value="<?= $count ?>" max="<?= max($counts) ?>"></meter></p>
                <?php endforeach; ?></div>
            <?php endif; ?>
            <?php if (($snapshot['chart'] ?? '') === 'bars' && $graphColumns && $snapshot['rows']): ?>
                <details open class="border-b p-5 dark:border-slate-800">
                    <summary class="cursor-pointer font-bold">Report graphs</summary>
                    <p class="mt-2 text-sm text-slate-500">Top 10 results for each numeric metric in this report.</p>
                    <div class="mt-4 grid gap-6 lg:grid-cols-2">
                        <?php foreach ($graphColumns as $column => $metric): ?>
                            <?php
                            $bars = [];
                            foreach ($snapshot['rows'] as $row) {
                                if (!is_numeric($row[$column] ?? null)) continue;
                                $labels = array_diff_key($row, $graphColumns);
                                if (in_array("Total", $labels, true) && count(array_filter($labels, static fn($v) => $v !== "")) === 1) continue;
                                $label = implode(' · ', array_slice($labels, 0, 3)) ?: 'Overall total';
                                $bars[] = ['label' => $label, 'value' => (float) $row[$column]];
                            }
                            usort($bars, static fn(array $a, array $b): int => $b['value'] <=> $a['value']);
                            $max = max(1, $bars[0]['value'] ?? 0);
                            ?>
                            <section>
                                <h3 class="text-sm font-semibold"><?= reportText($metric) ?></h3>
                                <?php if (!$bars): ?><p class="text-sm text-slate-500">No numeric values recorded.</p><?php endif; ?>
                                <?php foreach (array_slice($bars, 0, 10) as $bar): ?>
                                    <div class="mt-2 text-xs">
                                        <div class="flex justify-between gap-3"><span><?= reportText($bar['label']) ?></span><span class="tabular-nums"><?= reportText(number_format($bar['value'], str_contains($metric, '(PHP)') ? 2 : 0)) ?></span></div>
                                        <meter min="0" max="<?= reportText((string) $max) ?>" value="<?= reportText((string) $bar['value']) ?>" aria-label="<?= reportText($metric . ' for ' . $bar['label']) ?>" class="w-full"></meter>
                                    </div>
                                <?php endforeach; ?>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endif; ?>
            <div class="scholar-form-scroll max-h-[55dvh] overflow-auto" role="region" aria-label="Report preview rows" tabindex="0">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 bg-slate-50 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200"><tr><?php foreach ($snapshot['columns'] as $column): ?><th scope="col" class="px-4 py-3"><?= reportText($column) ?></th><?php endforeach; ?></tr></thead>
                    <tbody class="divide-y dark:divide-slate-800">
                        <?php if (!$snapshot['rows']): ?>
                            <tr><td colspan="<?= count($snapshot['columns']) ?>" class="p-5 text-slate-600">No records match these filters.</td></tr>
                        <?php endif; ?>
                        <?php foreach (array_slice($snapshot['rows'], $reportOffset, $reportPageSize) as $row): ?>
                            <tr><?php foreach ($row as $cell): ?><td class="min-w-24 px-4 py-3 align-top"><?= reportText($cell) ?></td><?php endforeach; ?></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($reportPageCount > 1): ?>
                <nav aria-label="Archived report pages" class="table-pagination text-slate-700 dark:text-slate-200">
                    <span class="tabular-nums">Rows <?= $reportOffset + 1 ?>&ndash;<?= min($reportOffset + $reportPageSize, $reportRowCount) ?> of <?= $reportRowCount ?> &middot; Page <?= $reportPage ?> of <?= $reportPageCount ?></span>
                    <div class="flex gap-2">
                        <?php if ($isDraft): ?>
                            <?php if ($reportPage > 1): ?><button form="report-builder" name="preview_page" value="<?= $reportPage - 1 ?>" class="rounded-lg border px-3 py-2 font-semibold">Previous</button><?php endif; ?>
                            <?php if ($reportPage < $reportPageCount): ?><button form="report-builder" name="preview_page" value="<?= $reportPage + 1 ?>" class="rounded-lg border px-3 py-2 font-semibold">Next</button><?php endif; ?>
                        <?php else: ?>
                        <?php if ($reportPage > 1): ?><a class="rounded-lg border px-3 py-2 font-semibold" href="?<?= reportText($previewQuery . '&page=' . ($reportPage - 1)) ?>#report-preview">Previous</a><?php endif; ?>
                        <?php if ($reportPage < $reportPageCount): ?><a class="rounded-lg border px-3 py-2 font-semibold" href="?<?= reportText($previewQuery . '&page=' . ($reportPage + 1)) ?>#report-preview">Next</a><?php endif; ?>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if (!$formattedExport): ?>
    </div></div><section id="saved-reports" class="scroll-mt-24 rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="mb-3 scroll-mt-24 font-bold">Saved reports</h2>
        <?php if (!$archives): ?><p class="text-sm text-slate-600">No reports on this page.</p><?php endif; ?>
        <ul class="divide-y dark:divide-slate-800">
            <?php foreach ($archives as $archive): ?>
                <li class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3 text-sm">
                    <a class="font-semibold text-dyci-blue hover:underline" href="report-archive?id=<?= reportText($archive['id']) ?>"><?= reportText(REPORT_TITLES[$archive['report_type']]) ?></a>
                    <time class="tabular-nums text-slate-600"><?= reportText(formatPhilippineTime($archive['generated_at'] . ' UTC')) ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
        <nav aria-label="Saved report pages" class="mt-3 flex items-center gap-4 text-sm">
            <span>Page <?= $archivePage ?> of <?= $archivePages ?></span>
            <?php if ($archivePage > 1): ?><a class="font-semibold underline" href="?archive_page=<?= $archivePage - 1 ?>#saved-reports">Previous</a><?php endif; ?>
            <?php if ($archivePage < $archivePages): ?><a class="font-semibold underline" href="?archive_page=<?= $archivePage + 1 ?>#saved-reports">Next</a><?php endif; ?>
        </nav>
    </section>
    </div>
</main>
<script nonce="<?= cspNonce() ?>" src="assets/js/core.js?v=<?= filemtime(__DIR__ . '/assets/js/core.js') ?>"></script>
<script nonce="<?= cspNonce() ?>" src="assets/js/roster-workbook.js?v=<?= filemtime(__DIR__ . '/assets/js/roster-workbook.js') ?>"></script>
<script nonce="<?= cspNonce() ?>">
const builder = document.getElementById("report-builder");
function updateReportControls() {
    const type = builder.elements.type.value;
    const fields = builder.querySelector("[data-fields-for]");
    if (fields) fields.hidden = fields.dataset.fieldsFor !== type;
    const summary = ["college-summary", "semester-summary", "college-semester-summary"].includes(type);
    const options = builder.querySelector("fieldset");
    options.hidden = !summary;
    options.disabled = !summary;
    for (const name of ["year", "semester", "college", "group_by"]) {
        const field = builder.elements[name];
        const visible = name === "group_by" ? type === "college-semester-summary" : type !== "activity-history";
        field.closest("label").hidden = !visible;
        field.closest("label").style.display = visible ? "" : "none";
        field.disabled = !visible;
    }
}
builder.addEventListener("submit", event => {
    builder.querySelectorAll('input[name="omit[]"]').forEach(input => input.remove());
    if (event.submitter?.value === "report-pack") return;
    const fields = builder.querySelector("[data-fields-for]");
    if (!fields || fields.hidden) return;
    if (!fields.querySelector("[data-column]:checked")) {
        event.preventDefault();
        fields.open = true;
        const first = fields.querySelector("[data-column]");
        first.setCustomValidity("Include at least one field.");
        first.reportValidity();
        first.setCustomValidity("");
        return;
    }
    for (const box of fields.querySelectorAll("[data-column]:not(:checked)")) {
        const input = document.createElement("input");
        input.type = "hidden"; input.name = "omit[]"; input.value = box.dataset.column;
        builder.append(input);
    }
});
const liveReport = document.getElementById("liveReport");
const previewStatus = document.getElementById("previewStatus");
const manualPreview = document.getElementById("manualPreview");
manualPreview.hidden = true;
let revision = 0;
let timer;
let request;
function refreshPreview(page = 1) {
    const current = ++revision;
    clearTimeout(timer);
    request?.abort();
    updateReportControls();
    const fields = builder.querySelector("[data-fields-for]");
    liveReport.hidden = true;
    if (fields && !fields.hidden && !fields.querySelector("[data-column]:checked")) {
        previewStatus.textContent = "Select at least one field to preview.";
        return;
    }
    previewStatus.textContent = "Updating preview…";
    timer = setTimeout(async () => {
        request = new AbortController();
        const data = new FormData(builder);
        data.set("intent", "preview");
        data.set("preview_page", page);
        data.delete("omit[]");
        if (fields && !fields.hidden) {
            for (const box of fields.querySelectorAll("[data-column]:not(:checked)")) data.append("omit[]", box.dataset.column);
        }
        try {
            const response = await fetch(builder.action, {method: "POST", body: data, signal: request.signal});
            if (!response.ok) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), "text/html");
            if (current !== revision) return;
            const preview = doc.querySelector("#report-preview");
            const nextFields = doc.querySelector("[data-fields-for]");
            if (!preview || !nextFields) throw new Error();
            if (!fields) builder.elements.chart.closest("label").before(nextFields);
            else if (fields.dataset.fieldsFor !== nextFields.dataset.fieldsFor ||
                JSON.stringify([...fields.querySelectorAll("[data-column]")].map(box => box.dataset.column)) !==
                JSON.stringify([...nextFields.querySelectorAll("[data-column]")].map(box => box.dataset.column))) fields.replaceWith(nextFields);
            liveReport.replaceChildren(preview);
            liveReport.hidden = false;
            previewStatus.textContent = "";
            manualPreview.hidden = true;
        } catch {
            if (current !== revision) return;
            previewStatus.textContent = "Preview unavailable. Try again.";
            manualPreview.hidden = false;
        }
    }, 300);
}
builder.addEventListener("change", () => refreshPreview());
liveReport.addEventListener("click", event => {
    const button = event.target.closest('button[name="preview_page"]');
    if (button) { event.preventDefault(); refreshPreview(button.value); }
});
updateReportControls();
if (!liveReport.querySelector("#report-preview")) refreshPreview();
async function downloadReportExcel(url, options, columns, button) {
    if (button) button.disabled = true;
    previewStatus.textContent = "Preparing Excel file?";
    try {
        const response = await fetch(url, options);
        if (!response.ok) throw new Error();
        const {filename, rows, sparkline, sheets} = await response.json();
        const file = sheets ? buildReportPackWorkbook(sheets) : buildRosterWorkbook(columns ? rows.map(row => columns.map(index => row[index])) : rows, "ScholarHub Report", sparkline);
        const link = document.createElement("a");
        link.href = URL.createObjectURL(file);
        link.download = filename;
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        previewStatus.textContent = "";
    } catch {
        previewStatus.textContent = "Excel export failed. Try again.";
    } finally {
        if (button) button.disabled = false;
    }
}
builder.addEventListener("submit", event => {
    if (event.defaultPrevented || !["formatted", "report-pack"].includes(event.submitter?.value)) return;
    event.preventDefault();
    const body = new FormData(builder);
    body.set("intent", event.submitter.value);
    downloadReportExcel(builder.action, {method: "POST", body}, undefined, event.submitter);
});
liveReport.addEventListener("click", event => {
    const link = event.target.closest("[data-report-excel]");
    if (!link) return;
    event.preventDefault();
    openExportDialog({
        title: "saved report", summary: "Choose columns for the workbook.",
        fields: JSON.parse(link.dataset.fields), format: "Excel (.xlsx)",
        download(columns) { downloadReportExcel(link.href, undefined, columns); }
    });
});
bindWorkspaceControls();
</script>
<?php include __DIR__ . '/includes/export-dialog.php'; ?>
<?php endif; ?>
</body>
</html>
