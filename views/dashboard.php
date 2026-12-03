    <section id="dashboard" class="view active">
        <header class="mb-6 flex flex-col justify-between gap-4 border-b-2 border-dyci-gold pb-3 md:flex-row md:items-end">
            <div><p class="mb-2 text-xs font-black uppercase tracking-[.18em] text-dyci-blue dark:text-blue-300">Dashboard <span class="mx-1 text-dyci-gold" aria-hidden="true">•</span><?= htmlspecialchars(currentSchoolYear($db), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($systemSettings['activeSemester'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
            <h1 class="text-balance text-3xl font-black text-slate-900 dark:text-white"><?= $isAdmin ? 'Scholarship administration' : 'Scholar records workspace' ?></h1></div>
            <div class="flex flex-wrap items-center gap-2">
            <?php if ($isAdmin): ?><button type="button" data-view="reports" class="rounded-xl border border-dyci-blue/25 px-5 py-3 text-sm font-bold text-dyci-blue hover:bg-blue-50 dark:text-blue-300">Open reports</button><?php endif; ?>
            <?php if ($canManageRecords): ?>
            <button type="button" data-click="openModal" class="rounded-xl bg-dyci-blue px-5 py-3 text-sm font-bold text-white hover:bg-dyci-blueDark" title="Create a student profile and assign scholarships">Add scholar</button>
            <?php endif; ?>
            </div>
        </header>
        <div id="dashboardLockBanner" class="mb-4 hidden rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm dark:border-amber-700 dark:bg-amber-950" role="status"></div>
        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <button type="button" data-click="dashboardCardNav" data-target="scholars" class="dashboard-card rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-5 text-left transition-colors hover:bg-blue-50 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900 dark:hover:bg-slate-800" title="View all student scholars">
                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Student scholars</span>
                <div id="statScholars" class="mt-2 text-3xl font-bold tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></div>
                <p class="mt-1 text-xs text-slate-400">Distinct students with scholarship records</p>
            </button>
            <button type="button" data-click="dashboardCardNav" data-target="scholarships" class="dashboard-card rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 text-left transition-colors hover:bg-blue-50 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900 dark:hover:bg-slate-800" title="View scholarship library">
                <span class="text-sm font-medium text-slate-600 dark:text-slate-300">Scholarship programs</span>
                <div id="dashboardScholarshipCount" class="mt-2 text-3xl font-bold tabular-nums text-dyci-blue dark:text-blue-300"><span class="sr-only">Loading</span><span class="skeleton" aria-hidden="true"></span></div>
                <p class="mt-1 text-xs text-slate-400">Available scholarship and discount types</p>
            </button>
            <nav aria-label="Dashboard shortcuts" class="rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900 sm:col-span-2 lg:col-span-1">
                <h2 class="mb-2 font-bold text-dyci-blue dark:text-blue-300"><?= $isAdmin ? 'Administration' : 'Record tools' ?></h2>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <?php if ($canManageRecords): ?><button type="button" data-click="openScholarshipRenewals" class="block w-full whitespace-nowrap rounded-lg border px-3 py-2 text-center text-sm font-semibold">Renewals</button><?php endif; ?>
                    <?php if ($isAdmin): ?>
                    <button type="button" data-view="activity" class="block w-full whitespace-nowrap rounded-lg border px-3 py-2 text-center text-sm font-semibold">Audit logs</button>
                    <button type="button" data-view="system-settings" class="block w-full whitespace-nowrap rounded-lg border px-3 py-2 text-center text-sm font-semibold">System settings</button>
                    <?php else: ?><button type="button" data-view="reports" class="block w-full whitespace-nowrap rounded-lg border px-3 py-2 text-center text-sm font-semibold">Reports</button><?php endif; ?>
                </div>
            </nav>
        </div>
        <div class="flex flex-col gap-5">
        <div class="grid gap-4 md:grid-cols-2 <?= $isAdmin ? 'order-1' : 'order-2' ?>">
            <section class="dashboard-chart-card min-w-0 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
                <h2 class="font-bold text-dyci-blue dark:text-blue-300">Scholar decisions</h2>
                <p id="dashboardStatusSummary" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p>
                <p class="mt-1 text-xs font-medium text-slate-400">Source: current student scholar records</p>
                <div id="dashboardStatusPlot" class="relative mt-5 h-60" hidden><canvas id="dashboardStatusChart" aria-hidden="true"></canvas></div>
            </section>
            <section class="dashboard-chart-card min-w-0 rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
                <h2 class="font-bold text-dyci-blue dark:text-blue-300">Most-used scholarships</h2>
                <p id="dashboardUsageSummary" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p>
                <p class="mt-1 text-xs font-medium text-slate-400">Source: scholarship availment records</p>
                <div id="dashboardUsagePlot" class="relative mt-5 h-72" hidden><canvas id="dashboardUsageChart" aria-hidden="true"></canvas></div>
            </section>
        </div>
        <div id="dashboardMoreInsights" class="order-3 grid gap-4 md:grid-cols-2">
            <section class="dashboard-chart-card min-w-0 rounded-2xl border border-t-4 border-t-dyci-blue bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
                <h2 class="font-bold text-dyci-blue dark:text-blue-300">Scholars by department</h2>
                <p id="dashboardDeptSummary" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p>
                <p class="mt-1 text-xs font-medium text-slate-400">Source: current student scholar records</p>
                <div id="dashboardDeptPlot" class="relative mt-5 h-72" hidden><canvas id="dashboardDeptChart" aria-hidden="true"></canvas></div>
            </section>
            <section class="dashboard-chart-card min-w-0 rounded-2xl border border-t-4 border-t-dyci-gold bg-white p-5 dark:border-slate-800 dark:border-t-dyci-gold dark:bg-slate-900">
                <h2 class="font-bold text-dyci-blue dark:text-blue-300">Coverage breakdown</h2>
                <p id="dashboardCoverageSummary" class="mt-1 text-sm text-slate-600 dark:text-slate-300"></p>
                <div id="dashboardCoveragePlot" class="relative mt-5 h-60" hidden><canvas id="dashboardCoverageChart" aria-hidden="true"></canvas></div>
            </section>
        </div>
        <div class="<?= $isAdmin ? 'order-4' : 'order-1' ?> overflow-hidden rounded-2xl border bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b p-5 dark:border-slate-800">
                <h2 class="text-xl font-bold">Recent scholar records</h2>
                <button type="button" data-view="scholars" class="text-sm font-bold text-dyci-blue hover:underline dark:text-blue-300">View all scholars</button>
            </div>
            <div id="recentTable" aria-live="polite"></div>
        </div>
        </div>
        <dialog id="dashboardChartDialog" class="w-[min(94vw,58rem)] rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-slate-950/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 p-5 dark:border-slate-700">
                <div><h2 id="dashboardChartDialogTitle" class="text-xl font-bold"></h2><p id="dashboardChartDialogSummary" class="mt-1 text-sm text-slate-500 dark:text-slate-300"></p></div>
                <button type="button" data-click="closeDashboardChartDetails" class="rounded-lg border px-3 py-1.5 text-sm font-semibold">Close</button>
            </div>
            <div id="dashboardChartDialogBody" class="max-h-[65vh] overflow-auto p-5"></div>
        </dialog>
    </section>
