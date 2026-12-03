<section id="scholars" class="view" hidden style="display:none">
<div class="mb-6 flex flex-wrap items-end justify-between gap-4 border-b-2 border-dyci-gold pb-5"><h1 class="text-3xl font-black text-slate-900 dark:text-white">Student scholarship records</h1><div class="flex flex-wrap gap-2"><button type="button" id="exportStudentRecords" disabled class="rounded-xl border px-5 py-3 text-sm font-bold disabled:opacity-50">Export records</button><?php if ($canManageRecords): ?><button type="button" data-click="openModal" title="Create a student record and assign scholarships" class="rounded-xl bg-dyci-blue px-5 py-3 text-sm font-bold text-white hover:bg-dyci-blueDark">Add scholar</button><?php endif; ?></div></div>
<div class="mb-5 rounded-2xl border bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-end gap-3"><label for="search" class="min-w-0 flex-1 text-sm font-semibold">Search student records
    <input id="search" type="search" data-input="renderScholars" class="mt-1 w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800" placeholder="Name, student ID, course, or scholarship"></label><button type="button" data-click="openScholarFilters" class="rounded-xl border px-4 py-2 text-sm font-bold dark:border-slate-700">Filters</button></div>
</div>
<dialog id="scholarFiltersDialog" aria-labelledby="scholarFiltersHeading" class="m-auto w-[calc(100%_-_2rem)] max-w-2xl overflow-hidden rounded-3xl border bg-white p-0 shadow-2xl backdrop:bg-slate-950/60 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100">
    <div class="border-b px-6 pb-5 pt-6 dark:border-slate-800"><div class="mb-4 h-1.5 w-16 rounded-full bg-dyci-blue/70"></div><div class="flex items-start justify-between gap-4"><div><h2 id="scholarFiltersHeading" class="flex items-center gap-3 text-2xl font-black"><span class="grid h-10 w-10 place-items-center rounded-xl bg-dyci-blue/10 text-dyci-blue" aria-hidden="true">☷</span>Filters</h2><p class="mt-2 text-sm text-slate-500">Narrow student records and choose their display order.</p></div><form method="dialog"><button type="submit" class="rounded-xl border px-3 py-2 text-sm font-semibold dark:border-slate-700">Close</button></form></div></div>
    <div class="space-y-5 overflow-y-auto px-6 py-6" style="max-height:min(65dvh, 38rem)">
        <section><h3 class="mb-3 text-xs font-black uppercase tracking-[0.18em] text-slate-400">Sort and order</h3><div class="grid gap-3 sm:grid-cols-2"><label class="rounded-2xl border bg-slate-50 p-4 text-xs font-bold uppercase tracking-wider dark:border-slate-700 dark:bg-slate-900">Sort by<select id="scholarSort" data-change="renderScholars" class="mt-2 block w-full rounded-xl border bg-white px-3 py-3 text-sm font-semibold normal-case tracking-normal dark:border-slate-700 dark:bg-slate-800"><option value="name">Student name</option><option value="id">Student ID</option><option value="updated" selected>Last updated</option><option value="year">School year</option><option value="status">Status</option></select></label><label class="rounded-2xl border bg-slate-50 p-4 text-xs font-bold uppercase tracking-wider dark:border-slate-700 dark:bg-slate-900">Order<select id="scholarOrder" data-change="renderScholars" class="mt-2 block w-full rounded-xl border bg-white px-3 py-3 text-sm font-semibold normal-case tracking-normal dark:border-slate-700 dark:bg-slate-800"><option value="asc">Ascending</option><option value="desc" selected>Descending</option></select></label></div></section>
        <section><h3 class="mb-3 flex items-center gap-2 text-xs font-black uppercase tracking-[0.18em] text-slate-400"><span class="grid h-8 w-8 place-items-center rounded-lg bg-dyci-blue/10 text-dyci-blue" aria-hidden="true">≡</span>Filters</h3><div class="grid gap-3 sm:grid-cols-2">
        <label class="text-sm font-semibold">School year
            <select id="scholarYear" data-change="renderScholars" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="">All school years</option></select>
        </label>
        <label class="text-sm font-semibold">Semester
            <select id="scholarSemester" data-change="renderScholars" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="">All semesters</option><?php foreach (SCHOLAR_SEMESTERS as $semester): ?><option><?= $semester ?></option><?php endforeach; ?></select>
        </label>
        <label class="min-w-0 text-sm font-semibold">College / department
            <select id="scholarDepartment" data-change="renderScholars" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="">All colleges / departments</option></select>
        </label>
        <label class="text-sm font-semibold">Status
            <select id="filter" data-change="renderScholars" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="All Status">All statuses</option><option>Approved</option><option>Pending</option></select>
        </label>
        <label class="text-sm font-semibold">Scholarship
            <select id="scholarshipFilter" data-change="renderScholars" class="mt-1 block w-full rounded-xl border bg-slate-50 px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-800"><option value="">All scholarships</option></select>
        </label>
            </div>
        </section>
    </div>
    <div class="flex flex-wrap justify-end gap-3 border-t px-6 py-4 dark:border-slate-800"><button type="button" data-click="resetScholarFilters" class="rounded-xl border px-5 py-3 text-sm font-bold dark:border-slate-700">Reset</button><form method="dialog"><button type="submit" class="rounded-xl bg-dyci-blue px-6 py-3 text-sm font-bold text-white hover:bg-dyci-blueDark">Apply filters</button></form></div>
</dialog>
<div class="overflow-hidden rounded-2xl border bg-white dark:border-slate-800 dark:bg-slate-900"><div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200"><tr><th class="px-5 py-4">Student</th><th class="px-5 py-4">Course / Year</th><th class="px-5 py-4">Scholarship</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Updated</th><th class="px-5 py-4">Action</th></tr></thead><tbody id="scholarRows"></tbody></table></div><p id="scholarMatchCount" role="status" class="border-t px-5 py-3 text-sm tabular-nums text-slate-500 dark:border-slate-800" hidden></p><nav id="scholarPagination" aria-label="Student record pages" class="table-pagination" hidden></nav></div>

<?php if ($canManageRecords): ?>
<details id="semesterRenewalPanel" class="mt-6 scroll-mt-24 rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
    <summary class="flex cursor-pointer list-none items-center gap-4 border-l-4 border-dyci-gold px-5 py-4 font-bold text-dyci-blue hover:bg-blue-50/60 dark:text-blue-300 dark:hover:bg-slate-800">
        <span>Enrollment and scholarship renewals</span>
        <span id="renewalPendingBadge" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-amber-800 dark:bg-amber-950 dark:text-amber-300">0 pending</span>
    </summary>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Confirm Regular enrollment for the active term. Open a selected student to review their scholarships and choose scholarships for the new term.</p>

    <div class="mt-5 grid gap-5">
<details class="mb-5 rounded-2xl border bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
    <summary class="cursor-pointer font-bold text-dyci-blue dark:text-blue-300">Import a Scholar Master List (Excel or CSV)</summary>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Use the Scholar Master List CSV as your column template. The import reads the first sheet and adds new student IDs.</p>
    <form data-submit="importScholarSpreadsheet" enctype="multipart/form-data" method="post" class="mt-3 flex flex-wrap items-end gap-3">
        <label class="text-sm font-semibold">Excel workbook or CSV
            <input name="spreadsheet" type="file" accept=".xlsx,.csv" required class="mt-1 block max-w-full text-sm">
        </label>
        <button type="submit" class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white hover:bg-dyci-blueDark disabled:opacity-60">Import records</button>
    </form>
</details>
        <?php if ($isAdmin): ?>
        <section class="rounded-2xl border bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
            <h2 class="font-bold">Enroll students for the active term</h2>
            <form data-submit="submitEnrollmentRenewals" class="mt-4 grid gap-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-sm font-semibold">Roster school year
                        <input id="renewalRosterYear" data-input="renderRenewalStudentMatches" name="year" required value="<?= htmlspecialchars(currentSchoolYear($db), ENT_QUOTES, 'UTF-8') ?>" pattern="[0-9]{4}(?:-|–|—)[0-9]{4}" placeholder="2026-2027" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    </label>
                    <label class="text-sm font-semibold">Roster semester
                        <select id="renewalRosterSemester" data-change="renderRenewalStudentMatches" name="semester" required class="mt-1 block w-full rounded-xl border px-3 py-2">
                            <?php foreach (SCHOLAR_SEMESTERS as $semester): ?><option<?= $semester === ($systemSettings['activeSemester'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($semester, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <details class="rounded-xl border p-3"><summary class="cursor-pointer text-sm font-semibold">Import an enrollment roster</summary><label class="mt-3 block text-sm font-semibold">Enrollment export (CSV or JSON)
                    <input type="file" name="roster" accept=".csv,.json" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <span class="mt-1 block text-xs font-normal text-slate-500">Imports Regular enrollments for the selected term. Include first_name, last_name, department, and year_level to create new profiles.</span>
                </label>
                </details>
                <fieldset class="space-y-2 rounded-xl border p-3 dark:border-slate-700">
                    <legend class="px-1 text-sm font-bold">Imported students needing scholarships</legend>
                    <p id="renewalImportReviewCount" class="text-sm text-slate-600 dark:text-slate-300" role="status"></p>
                    <div id="renewalImportReview" class="max-h-64 space-y-2 overflow-y-auto"></div>
                </fieldset>
                <fieldset class="space-y-3 rounded-xl border p-3 dark:border-slate-700">
                    <legend class="px-1 text-sm font-semibold">Select students manually</legend>
                    <label class="block text-sm font-semibold">Search by name or student ID
                        <input id="renewalStudentSearch" type="search" data-input="renderRenewalStudentMatches"
                            placeholder="e.g. 2025-01xxx or Dela Cruz" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    </label>
                    <div id="renewalStudentMatches" class="max-h-52 space-y-1 overflow-y-auto text-sm" aria-live="polite"></div>
                    <details><summary class="cursor-pointer text-sm">Paste or remove student IDs</summary><label class="block text-sm font-semibold">Selected student IDs
                        <textarea name="students" data-input="renderRenewalStudentMatches" rows="4" placeholder="Add students above or enter one ID per line" class="mt-1 block w-full rounded-xl border px-3 py-2"></textarea>
                    </label>
                    </details>
                    <div id="renewalStudentReview" class="grid gap-2"></div>
                </fieldset>
                <details class="rounded-xl border p-3 dark:border-slate-700">
                    <summary class="cursor-pointer text-sm font-semibold">Batch scholarship settings</summary>
                    <label class="mt-3 block text-sm">Decision
                        <select name="awardDecision" class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-slate-900">
                            <option value="">Keep previous scholarships (roster imports use standard checks)</option>
                            <option value="change">Use selected scholarships</option>
                        </select>
                    </label>
                    <label class="mt-3 block text-sm">Replacement scholarships
                        <select id="renewalAwards" name="renewalAwards" multiple size="5" class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-slate-900"></select>
                    </label>
                    <p class="mt-2 text-xs text-slate-500">Keep renews each student's own previous scholarships. Use selected scholarships applies the same set to every student you added manually. Individual scholarship choices override this setting.</p>
                </details>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="verified" required class="mt-1">I verified the export or confirmed that the manually selected students are enrolled as Regular for this term.</label>
                <button type="submit" class="justify-self-start rounded-xl bg-dyci-blue px-4 py-2.5 text-sm font-bold text-white disabled:opacity-60">Confirm enrollment and renew</button>
            </form>
            <div id="enrollmentRenewalResult" class="mt-3 text-sm" aria-live="polite"></div>
        </section>
        <?php endif; ?>

        <section class="rounded-2xl border bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
            <h2 class="font-bold">Renewal queue</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-xs font-semibold">Target year
                    <select id="renewalQueueYear" data-change="renderRenewalQueue" class="mt-1 block w-full rounded-xl border bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900"><option value="">All years</option></select>
                </label>
                <label class="text-xs font-semibold">Target semester
                    <select id="renewalQueueSemester" data-change="renderRenewalQueue" class="mt-1 block w-full rounded-xl border bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900"><option value="">All semesters</option><?php foreach (SCHOLAR_SEMESTERS as $semester): ?><option><?= $semester ?></option><?php endforeach; ?></select>
                </label>
                <label class="text-xs font-semibold">Status
                    <select id="renewalQueueStatus" data-change="renderRenewalQueue" class="mt-1 block w-full rounded-xl border bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900"><option value="Pending" selected>Pending</option><option value="">All statuses</option><option>Approved</option></select>
                </label>
                <label class="text-xs font-semibold">Search queue
                    <input id="renewalQueueSearch" type="search" data-input="renderRenewalQueue" placeholder="Name, ID, scholarship" class="mt-1 block w-full rounded-xl border bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900">
                </label>
            </div>
            <div class="mt-3 overflow-hidden rounded-xl border bg-white dark:border-slate-700 dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <tr><th class="px-3 py-3">Student</th><th class="px-3 py-3">Scholarship</th><th class="px-3 py-3">Target term</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Action</th></tr>
                        </thead>
                        <tbody id="renewalQueueRows"></tbody>
                    </table>
                </div>
                <nav id="renewalPagination" aria-label="Renewal queue pages" class="table-pagination" hidden></nav>
            </div>
        </section>
    </div>
</details>
<?php endif; ?>
</section>
