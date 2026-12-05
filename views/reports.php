<section id="reports" class="view" hidden style="display:none">
<header class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b-2 border-dyci-gold pb-5"><div><p class="mb-2 text-xs font-black uppercase tracking-[.18em] text-dyci-blue dark:text-blue-300">Reports &amp; records</p><h1 class="text-3xl font-black text-slate-900 dark:text-white">Reports &amp; Analytics</h1></div>
<?php if ($canManageRecords): ?><div class="flex flex-wrap gap-2"><a href="#college-waivers" class="rounded-xl border border-dyci-blue/25 px-4 py-3 text-sm font-semibold text-dyci-blue hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-slate-800">Waivers by college</a><a href="report-archive#saved-reports" class="rounded-xl border px-4 py-3 text-sm font-semibold">Saved reports</a><a href="report-archive#report-builder" class="rounded-xl bg-dyci-blue px-4 py-3 text-sm font-bold text-white">Build a report</a></div><?php endif; ?></header>
<?php if ($canManageRecords): ?>
<div class="mb-5 grid gap-4 md:grid-cols-3">
<?php
require_once __DIR__ . '/../includes/reports.php';
$reportSections = ACTIVE_REPORT_GROUPS;
?>
<?php $reportSectionIndex = 0; foreach ($reportSections as $heading => $links): ?>
<section class="rounded-2xl border border-t-4 <?= $reportSectionIndex++ % 2 ? 'border-t-dyci-gold' : 'border-t-dyci-blue' ?> bg-white p-4 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
    <h2 class="mb-2 font-bold text-dyci-blue dark:text-blue-300"><?= htmlspecialchars($heading) ?></h2>
    <?php foreach ($links as $key): ?>
    <a class="flex items-center justify-between gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-dyci-blue hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-slate-800" href="report-archive?preview=<?= $key ?>#report-preview"><?= htmlspecialchars(REPORT_TITLES[$key]) ?><span class="text-lg font-bold text-dyci-goldInk" aria-hidden="true">&rsaquo;</span></a>
    <?php endforeach; ?>
</section>
<?php endforeach; ?>
</div>
<?php endif; ?>
<div class="mb-5 rounded-2xl border border-dyci-blue/15 border-l-4 border-l-dyci-gold bg-white p-4 dark:border-slate-800 dark:border-l-dyci-gold dark:bg-slate-900">
<div class="mb-3 flex flex-col justify-between gap-2 md:flex-row md:items-center"><div><b class="text-dyci-blue dark:text-blue-300">Analytics filters</b><p class="text-xs text-slate-500">Narrow the charts by school year, semester, or scholarship.</p></div><button data-click="resetAnalyticsFilters" class="rounded-xl border px-3 py-2 text-xs font-bold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Reset filters</button></div>
<div class="grid gap-3 md:grid-cols-3">
<select id="analyticsYear" aria-label="School year" data-change="renderAnalytics" class="rounded-xl border bg-slate-50 px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="All">All School Years</option></select>
<select id="analyticsSemester" aria-label="Semester" data-change="renderAnalytics" class="rounded-xl border bg-slate-50 px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="All">All Semesters</option><option>1st Semester</option><option>2nd Semester</option></select>
<select id="analyticsScholarship" aria-label="Scholarship" data-change="renderAnalytics" class="rounded-xl border bg-slate-50 px-4 py-3 text-sm dark:border-slate-700 dark:bg-slate-800"><option value="">All Scholarships</option></select>
</div></div>
<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
<button type="button" disabled data-click="openReportMetric" data-metric="availments" aria-haspopup="dialog" aria-controls="reportMetricDialog" class="text-left transition-colors hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait dark:hover:bg-slate-800 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900"><span class="block text-sm text-slate-500">Scholarship availments</span><span id="reportTotalScholars" class="block mt-2 text-3xl font-black tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></span></button>
<button type="button" disabled data-click="openReportMetric" data-metric="students" aria-haspopup="dialog" aria-controls="reportMetricDialog" class="text-left transition-colors hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait dark:hover:bg-slate-800 rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900"><span class="block text-sm text-slate-500">Students covered</span><span id="reportApprovalRate" class="block mt-2 text-3xl font-black tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></span></button>
<button type="button" disabled data-click="openReportMetric" data-metric="programs" aria-haspopup="dialog" aria-controls="reportMetricDialog" class="text-left transition-colors hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait dark:hover:bg-slate-800 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900"><span class="block text-sm text-slate-500">Programs available</span><span id="reportProgramCount" class="block mt-2 text-3xl font-black tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></span></button>
<button type="button" disabled data-click="openReportMetric" data-metric="years" aria-haspopup="dialog" aria-controls="reportMetricDialog" class="text-left transition-colors hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-wait dark:hover:bg-slate-800 rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900"><span class="block text-sm text-slate-500">School years tracked</span><span id="reportActivityCount" class="block mt-2 text-3xl font-black tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></span></button>
</div>
<div class="grid gap-6 xl:grid-cols-2">
<div class="min-w-0 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-6 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
    <b class="text-dyci-blue dark:text-blue-300">Scholarship usage</b>
    <p id="scholarshipUsageSummary" class="mt-1 text-xs text-slate-600 dark:text-slate-400"></p>
    <div id="scholarshipUsagePlot" class="relative mt-4 h-72" hidden><canvas id="scholarshipPieChart"></canvas></div>
</div>
<div class="rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-6 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900"><b class="text-dyci-blue dark:text-blue-300">Scholarship availments over time</b><p class="mt-1 text-xs text-slate-500">Filtered assignment counts by school year and semester.</p><div class="chart-wrap mt-4"><canvas id="scholarshipLineChart"></canvas></div></div>
<section id="college-waivers" class="min-w-0 scroll-mt-24 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-6 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900 xl:col-span-2" tabindex="-1" aria-labelledby="collegeWaiverTitle">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div><h2 id="collegeWaiverTitle" class="font-bold text-dyci-blue dark:text-blue-300">Scholarship benefits / waivers by college</h2>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">External scholarship benefit amounts by college. Saved term benefits are used first; otherwise the current catalog benefit is shown.</p></div>
        <p id="collegeWaiverTotal" class="rounded-full bg-blue-50 px-3 py-1.5 text-sm font-bold tabular-nums text-dyci-blue dark:bg-slate-800 dark:text-blue-300"></p>
    </div>
    <div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm">
        <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:text-slate-400"><tr><th scope="col" class="py-2.5 pr-4">College</th><th scope="col" class="px-3 py-2.5 text-right">Waived amount</th><th scope="col" class="px-3 py-2.5 text-right">Share</th><th scope="col" class="py-2.5 pl-2 text-right"><span class="sr-only">View details</span></th></tr></thead>
        <tbody id="collegeWaiverRows"></tbody>
    </table></div>
</section>
<div class="min-w-0 rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-6 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900 xl:col-span-2">
    <h2 class="font-bold text-dyci-blue dark:text-blue-300">Trends by Department</h2>
    <p id="departmentTrendSummary" class="mt-1 text-xs text-slate-600 dark:text-slate-400"></p>
    <div id="departmentTrendPlot" class="relative mt-4 h-64" hidden><canvas id="departmentTrendChart"></canvas></div>
</div>
<button type="button" id="exportUsageSummary" disabled class="rounded-lg border px-3 py-2 text-sm font-semibold disabled:opacity-50">Export Excel</button>
<details id="reportMoreDetails" class="overflow-hidden rounded-2xl border border-dyci-blue/15 bg-white dark:border-slate-800 dark:bg-slate-900 xl:col-span-2">
    <summary class="flex cursor-pointer list-none items-center gap-3 border-l-4 border-l-dyci-gold px-5 py-4"><span class="flex-1"><span class="block font-bold text-dyci-blue dark:text-blue-300">More report details</span><span class="mt-0.5 block text-xs text-slate-500">Scholarship usage lists</span></span><span aria-hidden="true" class="text-sm text-slate-500">＋</span></summary>
    <div class="border-t p-4 dark:border-slate-800">
        <div class="mb-4"><h2 class="font-bold text-dyci-blue dark:text-blue-300">Scholarship Usage Details</h2>
            <p class="mt-1 text-xs text-slate-500">Search and review student counts for each scholarship.</p></div>
        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,16rem)]">
            <input id="scholarshipUsageDetailsSearch" type="search" aria-label="Search scholarship usage" data-input="renderScholarshipUsageDetails"
                placeholder="Search scholarships by name" class="w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
            <select id="scholarshipUsageCategory" aria-label="Scholarship category" data-change="renderScholarshipUsageDetails"
                class="w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                <option value="">All categories</option>
            </select>
        </div>
        <div id="scholarshipAnalytics" class="mt-5 space-y-3"></div>
        <nav id="scholarshipUsagePagination" aria-label="Scholarship usage pages" class="table-pagination mt-4" hidden></nav>
    </div>
</details>
</div>
<style>#reportMetricDialog:modal{overscroll-behavior:contain}#reportMetricDialog::backdrop{overflow:hidden;overscroll-behavior:contain}</style>
<dialog id="reportMetricDialog" aria-labelledby="reportMetricHeading" aria-describedby="reportMetricDescription" class="m-auto w-[calc(100%_-_2rem)] max-w-4xl overflow-hidden rounded-2xl border bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex items-start justify-between gap-3 border-b p-4 sm:px-6 dark:border-slate-700">
        <div><h1 id="reportMetricHeading" class="text-xl font-bold text-dyci-blue dark:text-blue-300"></h1><p id="reportMetricDescription" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p></div>
        <form method="dialog"><button type="submit" class="rounded-lg border px-3 py-2 text-sm font-semibold dark:border-slate-600">Close</button></form>
    </div>
    <div class="flex flex-wrap items-center gap-3 border-b p-4 dark:border-slate-700"><input id="reportMetricSearch" type="search" autofocus aria-label="Search summary details" placeholder="Search these records" data-input="renderReportMetric" class="min-w-0 flex-auto rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><p id="reportMetricCount" role="status" class="text-sm tabular-nums text-slate-500"></p></div>
    <div tabindex="0" aria-label="Summary records" class="scholar-form-scroll max-h-[55dvh] overflow-auto"><table class="w-full text-left text-sm"><thead id="reportMetricColumns" class="sticky top-0 bg-slate-50 dark:bg-slate-800"></thead><tbody id="reportMetricRows"></tbody></table></div>
    <nav id="reportMetricPages" aria-label="Summary record pages" class="table-pagination" hidden></nav>
</dialog>
<dialog id="scholarshipUsageDialog" aria-labelledby="scholarshipUsageHeading" aria-describedby="scholarshipUsageRosterCount"
    class="m-auto w-[calc(100%_-_2rem)] max-w-4xl overflow-hidden rounded-2xl border bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex items-start justify-between gap-3 border-b p-4 sm:px-6 dark:border-slate-700">
        <div class="min-w-0">
            <h2 id="scholarshipUsageHeading" class="break-words text-xl font-bold"></h2>
            <p id="scholarshipUsageRosterCount" class="mt-1 text-sm tabular-nums text-slate-600 dark:text-slate-300"></p>
        </div>
        <form method="dialog"><button type="submit" class="rounded-lg border px-3 py-2 text-sm font-semibold dark:border-slate-600">Close</button></form>
    </div>
    <div class="flex flex-wrap items-center gap-3 border-b px-4 py-3 sm:px-6 dark:border-slate-700">
        <input id="scholarshipUsageSearch" type="search" autofocus aria-label="Search roster" data-input="renderScholarshipUsageRoster"
            placeholder="Search name, student ID, course, or status" class="min-w-0 flex-auto rounded-lg border px-3 py-2 text-sm dark:border-slate-700">
        <button type="button" id="exportScholarshipUsage" data-click="exportScholarshipUsage" disabled
            class="rounded-lg bg-dyci-blue px-3 py-2 text-sm font-semibold text-white hover:bg-dyci-blueDark disabled:opacity-50">Export CSV</button>
    </div>
    <div id="scholarshipUsageRosterScroll" tabindex="0" aria-label="Scholarship students" class="scholar-form-scroll max-h-[60dvh] overflow-auto">
        <table class="w-full text-left text-sm">
            <thead class="sticky top-0 bg-slate-50 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                <tr><th scope="col" class="px-4 py-3">Student</th><th scope="col" class="px-4 py-3">Course / year</th><th scope="col" class="px-4 py-3">School year</th><th scope="col" class="px-4 py-3">Semester</th><th scope="col" class="px-4 py-3">Current status</th></tr>
            </thead>
            <tbody id="scholarshipUsageRoster"></tbody>
        </table>
    </div>
    <nav id="scholarshipUsageRosterPages" aria-label="Scholarship student pages" class="table-pagination" hidden></nav>
</dialog>
<dialog id="collegeWaiverDialog" aria-labelledby="collegeWaiverHeading" aria-describedby="collegeWaiverDescription"
    class="m-auto w-[calc(100%_-_2rem)] max-w-4xl overflow-hidden rounded-2xl border bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
    <div class="flex items-start justify-between gap-3 border-b p-4 sm:px-6 dark:border-slate-700">
        <div class="min-w-0"><h2 id="collegeWaiverHeading" class="break-words text-xl font-bold text-dyci-blue dark:text-blue-300"></h2>
            <p id="collegeWaiverDescription" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p></div>
        <form method="dialog"><button type="submit" class="rounded-lg border px-3 py-2 text-sm font-semibold dark:border-slate-600">Close</button></form>
    </div>
    <div id="collegeWaiverBreakdown" class="grid gap-3 border-b bg-slate-50/70 px-4 py-3 text-sm sm:grid-cols-3 sm:px-6 dark:border-slate-700 dark:bg-slate-800/40"></div>
    <div class="flex flex-wrap items-center gap-3 border-b px-4 py-3 sm:px-6 dark:border-slate-700">
        <input id="collegeWaiverSearch" type="search" aria-label="Search college waiver records" data-input="renderCollegeWaiverRoster"
            placeholder="Search student name, ID, program, or term" class="min-w-0 flex-auto rounded-lg border px-3 py-2 text-sm dark:border-slate-700">
        <label class="text-xs font-semibold">School year<select id="collegeWaiverYear" data-change="renderCollegeWaiverRoster" class="mt-1 block rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><option value="">All years</option></select></label>
        <label class="text-xs font-semibold">Semester<select id="collegeWaiverSemester" data-change="renderCollegeWaiverRoster" class="mt-1 block rounded-lg border px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"><option value="">All semesters</option><option>1st Semester</option><option>2nd Semester</option></select></label>
        <span id="collegeWaiverRosterCount" class="text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400"></span>
    </div>
    <div id="collegeWaiverRosterScroll" tabindex="0" aria-label="College waiver records" class="scholar-form-scroll max-h-[55dvh] overflow-auto">
        <table class="w-full text-left text-sm"><thead class="sticky top-0 bg-slate-50 text-slate-700 dark:bg-slate-800 dark:text-slate-200">
            <tr><th scope="col" class="px-4 py-3">Student</th><th scope="col" class="px-4 py-3">Course / year</th><th scope="col" class="px-4 py-3">Scholarship</th><th scope="col" class="px-4 py-3">Term</th><th scope="col" class="px-4 py-3 text-right">Waived amount</th></tr>
        </thead><tbody id="collegeWaiverRoster"></tbody></table>
    </div>
    <nav id="collegeWaiverPages" aria-label="College waiver record pages" class="table-pagination" hidden></nav>
</dialog>
</section>
