<section id="scholars" class="view" hidden style="display:none">
<div class="mb-6 flex flex-col justify-between gap-4 border-b-2 border-dyci-gold pb-5 md:flex-row md:items-end"><div><p class="mb-2 text-xs font-black uppercase tracking-[.18em] text-dyci-blue dark:text-blue-300">Scholars &amp; discounts</p><h1 class="text-balance text-3xl font-black text-slate-900 dark:text-white">Student records</h1><p class="mt-1 text-sm text-slate-500">Search student profiles and manage their scholarships.</p></div><div class="flex flex-wrap gap-2"><button type="button" id="exportStudentRecords" disabled class="rounded-xl border px-5 py-3 text-sm font-bold disabled:opacity-50">Export records</button><?php if ($canManageRecords): ?><button type="button" data-click="openModal" title="Create a student record and assign scholarships" class="rounded-xl bg-dyci-blue px-5 py-3 text-sm font-bold text-white hover:bg-dyci-blueDark">Add scholar</button><?php endif; ?></div></div>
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
<details id="semesterRenewalPanel" class="mt-6 scroll-mt-24 overflow-hidden rounded-2xl border border-dyci-blue/20 bg-white dark:border-slate-800 dark:bg-slate-900">
    <summary class="flex cursor-pointer list-none items-center gap-4 border-l-4 border-dyci-gold px-5 py-4 font-bold text-dyci-blue hover:bg-blue-50/60 dark:text-blue-300 dark:hover:bg-slate-800">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-dyci-blue text-lg text-white" aria-hidden="true">↻</span>
        <span class="min-w-0 flex-1"><span class="block">Scholarship renewal workspace</span><span class="mt-0.5 block text-xs font-normal text-slate-500">Choose a term, select enrolled students, then review their scholarships.</span></span>
        <span id="renewalPendingBadge" class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold tabular-nums text-amber-800 dark:bg-amber-950 dark:text-amber-300">0 pending</span>
    </summary>
    <div class="grid gap-6 border-t p-4 sm:p-5">
<div class="rounded-xl bg-blue-50 p-4 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200"><p class="font-bold text-dyci-blue dark:text-blue-300">What would you like to do?</p><div class="mt-2 grid gap-3 md:grid-cols-3"><p><strong>Renew scholarships</strong><br>Select the target term and students below.</p><p><strong>Review pending requests</strong><br>Open the renewal queue at the bottom.</p><p><strong>Add student profiles</strong><br>Use the separate profile import when students are missing.</p></div></div>
<details class="rounded-xl border bg-slate-50/70 dark:border-slate-800 dark:bg-slate-800/40">
    <summary class="cursor-pointer px-4 py-3 font-bold text-dyci-blue dark:text-blue-300">Student profile import <span class="text-xs font-normal text-slate-500">? optional; does not confirm enrollment</span></summary>
    <div class="border-t px-4 pb-4 dark:border-slate-700">
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Use the Scholar Master List CSV as your column template. The import reads the first sheet and adds new student IDs.</p>
    <form data-submit="importScholarSpreadsheet" enctype="multipart/form-data" method="post" class="mt-3 flex flex-wrap items-end gap-3">
        <label class="text-sm font-semibold">Excel workbook or CSV
            <input name="spreadsheet" type="file" accept=".xlsx,.csv" required class="mt-1 block max-w-full text-sm">
        </label>
        <button type="submit" class="rounded-xl bg-dyci-blue px-4 py-2 text-sm font-bold text-white hover:bg-dyci-blueDark disabled:opacity-60">Import records</button>
    </form>
    </div>
</details>
        <?php if ($isAdmin): ?>
        <section class="rounded-xl border border-dyci-blue/15 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
            <div class="mb-4 border-l-4 border-dyci-gold pl-3"><h2 class="text-xl font-bold text-dyci-blue dark:text-blue-300">Renew scholarships for enrolled students</h2><p class="mt-1 text-sm text-slate-500">Complete the three steps below. Existing enrollment and scholarship rules still apply.</p></div>
            <form data-submit="submitEnrollmentRenewals" class="mt-4 grid gap-3">
                <h3 class="mt-2 font-bold text-dyci-blue dark:text-blue-300">1. Choose the target term</h3><p class="text-sm text-slate-500">Select the school year and semester you are renewing into.</p><div class="grid gap-3 sm:grid-cols-2">
                    <label class="text-sm font-semibold">School year
                        <input id="renewalRosterYear" data-input="renderRenewalStudentMatches" name="year" required value="<?= htmlspecialchars(currentSchoolYear($db), ENT_QUOTES, 'UTF-8') ?>" pattern="[0-9]{4}(?:-|–|—)[0-9]{4}" placeholder="2026-2027" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    </label>
                    <label class="text-sm font-semibold">Semester
                        <select id="renewalRosterSemester" data-change="renderRenewalStudentMatches" name="semester" required class="mt-1 block w-full rounded-xl border px-3 py-2">
                            <?php foreach (SCHOLAR_SEMESTERS as $semester): ?><option<?= $semester === ($systemSettings['activeSemester'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($semester, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <h3 class="mt-4 font-bold text-dyci-blue dark:text-blue-300">2. Add enrolled students</h3><p class="text-sm text-slate-500">Search and select students, or upload a roster. Use only one method per submission.</p><details class="rounded-xl border p-3"><summary class="cursor-pointer text-sm font-semibold">Upload a roster instead <span class="text-xs font-normal text-slate-500">(CSV or JSON)</span></summary><label class="mt-3 block text-sm font-semibold">Enrollment export (CSV or JSON)
                    <input type="file" name="roster" accept=".csv,.json" class="mt-1 block w-full rounded-xl border px-3 py-2">
                    <span class="mt-1 block text-xs font-normal text-slate-500">Imports Regular enrollments for the selected term. Include first_name, last_name, department, and year_level to create new profiles.</span>
                </label>
                </details>
                <details id="renewalImportReviewPanel" class="rounded-xl border bg-amber-50/50 dark:border-slate-700 dark:bg-slate-800/50">
                    <summary class="flex cursor-pointer items-center gap-2 px-3 py-3 text-sm font-bold"><span class="flex-1">Imported students needing scholarships</span></summary>
                    <div class="space-y-2 border-t px-3 pb-3 pt-2 dark:border-slate-700"><p id="renewalImportReviewCount" class="text-sm text-slate-600 dark:text-slate-300" role="status"></p><div id="renewalImportReview" class="max-h-64 space-y-2 overflow-y-auto"></div></div>
                </details>
                <details open class="rounded-xl border dark:border-slate-700">
                    <summary class="cursor-pointer px-3 py-3 text-sm font-semibold">Find and select students</summary>
                    <div class="space-y-3 border-t p-3 dark:border-slate-700">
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
                    </div>
                </details>
                <h3 class="mt-4 font-bold text-dyci-blue dark:text-blue-300">3. Review scholarships and confirm</h3><p class="text-sm text-slate-500">Previous scholarships are kept by default. Open a selected student to choose individual scholarships, or use the optional batch settings.</p><details class="rounded-xl border p-3 dark:border-slate-700">
                    <summary class="cursor-pointer text-sm font-semibold">Change scholarships for the selected group <span class="text-xs font-normal text-slate-500">(optional)</span></summary>
                    <label class="mt-3 block text-sm">Scholarship action
                        <select name="awardDecision" class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-slate-900">
                            <option value="">Keep each student's previous scholarships (roster uses standard checks)</option>
                            <option value="change">Use selected scholarships</option>
                        </select>
                    </label>
                    <label class="mt-3 block text-sm">Replacement scholarships
                        <select id="renewalAwards" name="renewalAwards" multiple size="5" class="mt-1 block w-full rounded-xl border px-3 py-2 dark:bg-slate-900"></select>
                    </label>
                    <p class="mt-2 text-xs text-slate-500">Keep renews each student's own previous scholarships. Use selected scholarships applies the same set to every student you added manually. Individual scholarship choices override this setting.</p>
                </details>
                <label class="flex items-start gap-2 rounded-lg bg-blue-50 p-3 text-sm dark:bg-slate-800"><input type="checkbox" name="verified" required class="mt-1 accent-dyci-gold">I verified that these students are enrolled as Regular for this term.</label>
                <button type="submit" class="justify-self-start rounded-xl bg-dyci-blue px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-dyci-blueDark disabled:opacity-60">Confirm enrollment &amp; submit renewals</button>
            </form>
            <div id="enrollmentRenewalResult" class="mt-3 text-sm" aria-live="polite"></div>
        </section>
        <?php endif; ?>

        <details class="rounded-xl border dark:border-slate-800">
            <summary class="flex cursor-pointer items-center gap-3 px-4 py-3"><span class="font-bold text-dyci-blue dark:text-blue-300">Pending renewal decisions &amp; history</span><span class="text-xs text-slate-500">Review requests after enrollment is submitted</span></summary>
            <section class="border-t bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-800/40">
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
        </details>
    </div>
</details>
<?php endif; ?>
</section>
