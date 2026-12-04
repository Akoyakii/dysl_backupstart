<section id="system-settings" class="view" hidden style="display:none">
    <header class="mb-6 border-b-2 border-dyci-gold pb-5">
        <h1 class="text-balance text-3xl font-black tracking-tight text-slate-900 dark:text-white">System Settings</h1>
        <p class="mt-1 text-sm text-slate-500">Configure academic periods, student record options, and scholarship coverage.</p>
    </header>
    <section class="mb-6 rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-6">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white">Academic and workspace defaults</h2>
        <form id="systemSettingsForm" data-submit="submitSystemSettings" class="mt-5">
            <div class="grid items-start gap-4 lg:grid-cols-3">
                <fieldset class="min-w-0 space-y-3 rounded-xl border border-dyci-blue/15 p-4 dark:border-slate-700">
                    <legend class="px-2 text-sm font-bold text-dyci-blue dark:text-blue-300">Academic period</legend>
                    <label class="block text-sm font-semibold">Active school year<input name="activeSchoolYear" pattern="(\d{4}[-–]\d{4})?" placeholder="Auto (e.g. 2025-2026)" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal tabular-nums dark:border-slate-700 dark:bg-slate-800"></label>
                    <label class="block text-sm font-semibold">Active semester<select id="settingsActiveSemester" name="activeSemester" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><?php foreach (SCHOLAR_SEMESTERS as $semester): ?><option><?= htmlspecialchars($semester, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
                </fieldset>
                <fieldset class="min-w-0 space-y-3 rounded-xl border border-dyci-blue/15 p-4 dark:border-slate-700">
                    <legend class="px-2 text-sm font-bold text-dyci-blue dark:text-blue-300">Scholarship rules</legend>
                    <label class="block text-sm font-semibold">TES / TDP max residency<input name="maxResidencyYears" type="number" min="1" max="10" required class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal tabular-nums dark:border-slate-700 dark:bg-slate-800"></label>


                </fieldset>
                <fieldset class="min-w-0 space-y-3 rounded-xl border border-dyci-blue/15 p-4 dark:border-slate-700">
                    <legend class="px-2 text-sm font-bold text-dyci-blue dark:text-blue-300">Workspace display</legend>
                    <label class="block text-sm font-semibold">Workspace subtitle<input name="workspaceSubtitle" required maxlength="120" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"></label>
                    <label class="block text-sm font-semibold">Rows per page<select name="pageSize" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="10">10 rows</option><option value="15">15 rows</option><option value="25">25 rows</option><option value="50">50 rows</option></select></label>
                </fieldset>
            </div>
            <div class="mt-5 flex flex-wrap gap-3 border-t border-slate-200 pt-4 dark:border-slate-700"><button type="submit" class="rounded-xl bg-dyci-blue px-4 py-2.5 text-sm font-bold text-white transition hover:bg-dyci-blueDark">Save system settings</button><button type="button" data-click="resetSystemSettings" class="rounded-xl border border-dyci-blue/20 px-4 py-2.5 text-sm font-bold text-dyci-blue transition hover:bg-blue-50 dark:border-slate-700 dark:text-blue-300 dark:hover:bg-slate-800">Reset defaults</button></div>
        </form>
    </section>
    <h2 class="mb-4 border-b border-dyci-gold pb-2 text-lg font-bold text-slate-900 dark:text-white">Colleges and programs</h2>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:p-5"><div class="flex items-start justify-between gap-3"><div><h3 class="font-bold text-dyci-blue dark:text-blue-300">College departments</h3><p class="mt-1 text-xs text-slate-500">Select a college to view its programs.</p></div></div><details class="mt-3"><summary class="cursor-pointer text-sm font-semibold text-dyci-blue hover:underline dark:text-blue-300">Add a college</summary><form id="departmentForm" data-submit="submitAcademicItem" class="mt-3 flex flex-wrap gap-2"><input type="hidden" name="kind" value="department"><input name="value" required maxlength="160" placeholder="e.g. College of Engineering" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"><button class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white transition hover:bg-dyci-blueDark">Add college</button></form></details><div id="departmentList" class="mt-3 divide-y divide-slate-100 dark:divide-slate-800"></div><nav id="departmentListPages" aria-label="Department pages" class="table-pagination mt-3" hidden></nav></section>
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:p-5"><div><h3 class="font-bold text-dyci-blue dark:text-blue-300">Programs and courses</h3><p id="programBrowseSummary" class="mt-1 text-sm text-slate-500" aria-live="polite">Choose a college to view its programs.</p></div><details class="mt-3"><summary class="cursor-pointer text-sm font-semibold text-dyci-blue hover:underline dark:text-blue-300">Add a program</summary><form id="programForm" data-submit="submitAcademicItem" class="mt-3 grid gap-2 sm:grid-cols-[8rem_1fr_auto]"><input type="hidden" name="kind" value="program"><label class="text-sm font-semibold sm:col-span-3">College department<select id="programDepartment" name="department_id" data-change="selectProgramDepartmentOption" required class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"><option value="">Select a department</option></select></label><input name="code" required maxlength="32" placeholder="Program code (e.g. BSIT)" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm uppercase dark:border-slate-700 dark:bg-slate-800"><input name="value" required maxlength="160" placeholder="Program name" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"><button class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white transition hover:bg-dyci-blueDark">Add program</button></form></details><div id="programList" class="mt-3 divide-y divide-slate-100 dark:divide-slate-800"></div><nav id="programListPages" aria-label="Program pages" class="table-pagination mt-3" hidden></nav></section>
    </div>
    <h2 class="mb-4 mt-6 border-b border-dyci-gold pb-2 text-lg font-bold text-slate-900 dark:text-white">Scholarship coverage fees</h2>
    <div class="grid items-start gap-6 xl:grid-cols-2">
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <h3 class="font-bold text-dyci-blue dark:text-blue-300">Coverage groups</h3><p class="mt-1 text-xs text-slate-500">Select a group to view its fees.</p>
            <details class="mt-3"><summary class="cursor-pointer text-sm font-semibold text-dyci-blue hover:underline dark:text-blue-300">Add a group</summary>
                <form data-submit="submitAcademicItem" class="mt-3 flex flex-wrap gap-2"><input type="hidden" name="kind" value="coverage-group"><input name="value" required maxlength="80" aria-label="New coverage group" placeholder="e.g. Student services" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"><button type="submit" class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white hover:bg-dyci-blueDark">Add group</button></form>
            </details>
            <div id="coverageGroupList" class="mt-3 divide-y divide-slate-100 dark:divide-slate-800"></div><nav id="coverageGroupPages" aria-label="Coverage group pages" class="table-pagination mt-3" hidden></nav>
        </section>
        <section class="min-w-0 rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900 sm:p-5">
            <h3 class="font-bold text-dyci-blue dark:text-blue-300">Coverage fees</h3><p id="coverageBrowseSummary" class="mt-1 text-sm text-slate-500" aria-live="polite">Choose a group to view its fees.</p>
            <details class="mt-3"><summary class="cursor-pointer text-sm font-semibold text-dyci-blue hover:underline dark:text-blue-300">Add a fee</summary>
                <form data-submit="submitAcademicItem" class="mt-3 grid gap-2 sm:grid-cols-[1fr_auto]"><input type="hidden" name="kind" value="coverage"><label class="text-sm font-semibold sm:col-span-2">Coverage group<select id="coverageFeeGroup" data-change="selectCoverageGroupOption" name="group" required class="mt-1 block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-700 dark:bg-slate-800"><option value="">Select a group</option></select></label><input name="value" required maxlength="80" aria-label="Fee name" placeholder="Search existing fees or enter a new fee" list="coverageFeeSuggestions" class="min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800"><button type="submit" class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white hover:bg-dyci-blueDark">Add fee</button></form>
            </details>
            <datalist id="coverageFeeSuggestions"></datalist>
            <ul id="coverageFeeList" class="mt-3 divide-y divide-slate-100 dark:divide-slate-800"></ul><nav id="coverageFeePages" aria-label="Coverage fee pages" class="table-pagination mt-3" hidden></nav>
        </section>
    </div>
</section>
