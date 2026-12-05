const philippineDateTime = new Intl.DateTimeFormat("en-PH", {
    dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Manila"
});

function formatPhilippineTime(value) {
    const parts = /^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}(?::\d{2})?) UTC$/.exec(value);
    if (!parts) return value;
    const date = new Date(parts[1] + "T" + parts[2] + "Z");
    return Number.isNaN(date.getTime()) ? value : philippineDateTime.format(date) + " PHT";
}

function tablePage(id, rows, filters, render) {
    const pager = document.getElementById(id);
    const pageSize = Number(window._systemSettings?.pageSize) || 15;
    const key = JSON.stringify(filters);
    const lastPage = Math.max(1, Math.ceil(rows.length / pageSize));
    const savedPage = Number(pager.dataset.page);
    const page = pager.dataset.filters === key && Number.isInteger(savedPage) ? Math.max(1, Math.min(savedPage, lastPage)) : 1;
    pager.dataset.filters = key;
    pager.dataset.page = page;
    const start = (page - 1) * pageSize;
    const end = Math.min(start + pageSize, rows.length);
    const button = 'rounded-lg border px-3 py-2 font-semibold dark:border-slate-700 disabled:opacity-50';
    pager.innerHTML = `<span class="tabular-nums" aria-live="polite">Rows ${rows.length ? start + 1 : 0}\u2013${end} of ${rows.length} \u00b7 Page ${page} of ${lastPage}</span>
        <div class="flex flex-wrap items-center gap-2"><button type="button" data-page="${page-1}" class="${button}" ${page === 1 ? 'disabled' : ''}>Previous</button><label class="flex items-center gap-2 text-sm">Page<input type="number" inputmode="numeric" min="1" max="${lastPage}" step="1" value="${page}" aria-label="Page number" title="Type a page number and press Enter" class="w-16 rounded-lg border bg-white px-2 py-2 text-center tabular-nums dark:border-slate-700 dark:bg-slate-900"><span>of ${lastPage}</span></label><button type="button" data-page="${page+1}" class="${button}" ${page === lastPage ? 'disabled' : ''}>Next</button></div>`;
    pager.querySelectorAll('button[data-page]').forEach(control => control.addEventListener('click', () => {
        if (control.disabled) return;
        pager.dataset.page = control.dataset.page;
        render();
    }));
    const pageInput = pager.querySelector('input');
    const jump = () => {
        const requested = Number(pageInput.value);
        if (pageInput.value.trim() === '' || !Number.isInteger(requested)) { pageInput.value = page; return; }
        const target = Math.max(1, Math.min(requested, lastPage));
        pageInput.value = target;
        if (target === page) return;
        pager.dataset.page = target;
        render();
    };
    pageInput.addEventListener('change', jump);
    pageInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') { event.preventDefault(); jump(); pager.querySelector('input')?.focus(); }
    });
    pager.hidden = rows.length <= pageSize;
    return rows.slice(start, end);
}

function bindRecordControls() {
    const actions = {
        click: {
            selectCoverageGroup: (_event, button) => selectCoverageGroup(button.dataset.group),
            deleteCoverageFee: (_event, button) => deleteCoverageFee(button),
            chooseBackup: () => document.getElementById("backupFile").click(),
            clearScholarshipSelection, closeModal, closeViewModal, importBrowserRecords,
            loadAuditLog, resetAnalyticsFilters,
            loadDatabaseRecords: () => loadDatabaseRecords(true),
            openModal: () => openModal(),
            decideScholar: (_event, button) => decideScholar(button.dataset.status),
            editScholarshipType: (_event, button) => editScholarshipType(button.dataset.scholarshipName),
            openScholarshipCreate,
            resetScholarshipType,
            editScholar: (_event, button) => openModal(button.dataset.studentId),
            openRecentScholar: (_event, button) => openRecentScholar(button.dataset.studentId),
            openScholarshipUsage: (_event, button) => openScholarshipUsage(button.dataset.scholarshipName),
            openScholarFilters,
            openScholarshipRenewals,
            addRenewalStudent: (_event, button) => addRenewalStudent(button),
            resetScholarFilters,
            openAuditDetails: (_event, button) => openAuditDetails(Number(button.dataset.auditIndex), button.dataset.auditLabel),
            exportScholarshipUsage,
            openViewModal: (_event, button) => openViewModal(button.dataset.studentId),
            editViewScholar,
            cancelViewEdit,
            saveViewEdit,
            dashboardCardNav: (_event, button) => dashboardCardNav(button.dataset.target, button.dataset.filter),
            openReportMetric: (_event, button) => openReportMetric(button.dataset.metric),
            openCollegeWaivers: (_event, button) => openCollegeWaivers(Number(button.dataset.collegeIndex)),
            closeDashboardChartDetails: () => document.getElementById("dashboardChartDialog")?.close(),
            selectProgramDepartment: (_event, button) => selectProgramDepartment(button.dataset.departmentId),
            toggleAcademicItem: (_event, button) => toggleAcademicItem(button.dataset.kind, button.dataset.id, button.dataset.disabled === "true"),
            deleteAcademicItem: (_event, button) => deleteAcademicItem(button.dataset.kind, button.dataset.id),
            setScholarshipView: (_event, button) => setScholarshipView(button.dataset.mode),
            toggleDataLock,
            toggleScholarshipDisabled: (_event, button) => toggleScholarshipDisabled(button.dataset.scholarshipName, button.dataset.disabled === "true"),
            deleteScholarship: (_event, button) => deleteScholarship(button.dataset.scholarshipName),
            decideRenewal: (_event, button) => decideRenewal(Number(button.dataset.renewalId), button.dataset.status),
            resetSystemSettings,
        },
        change: {
            selectCoverageGroupOption: (_event, select) => selectCoverageGroup(select.value),
            renderCoverageFeeSuggestions,
            renderCollegeWaiverRoster,
            renderRenewalStudentMatches,
            renderAnalytics, renderActivity, renderScholars, renderScholarships, updateSelectedScholarships, updateScholarshipBenefitInput,
            renderScholarshipUsageDetails: () => renderScholarshipUsageDetails(),
            selectProgramDepartmentOption: (_event, select) => selectProgramDepartment(select.value),
            updateProgramOptions,
            restoreBackup: (_event, input) => restoreBackup(input),
            renderRenewalQueue,
        },
        input: {
            renderReportMetric,
            renderRenewalStudentMatches,
            renderActivity, renderScholars, renderScholarshipPicker, renderScholarships,
            renderScholarshipUsageRoster,
            renderCollegeWaiverRoster,
            renderScholarshipUsageDetails: () => renderScholarshipUsageDetails(),
            formatStudentId: (_event, input) => formatStudentId(input),
            renderRenewalQueue,
        },
        submit: {submitScholar, submitScholarshipType, confirmDeleteScholarship, importScholarSpreadsheet, submitEnrollmentRenewals, submitSystemSettings, submitAcademicItem}
    };
    Object.entries(actions).forEach(([type, handlers]) => {
        document.addEventListener(type, event => {
            const control = event.target.closest(`[data-${type}]`);
            const action = control?.dataset[type];
            if (action && Object.hasOwn(handlers, action)) handlers[action](event, control);
        });
    });
    bindWorkspaceControls();
}

function bindWorkspaceControls() {
    const theme = document.getElementById("themeToggle");
    theme.setAttribute("aria-pressed", String(document.documentElement.classList.contains("dark")));
    theme.addEventListener("click", toggleDark);
    document.getElementById("sidebarToggle").addEventListener("click", toggleSidebar);
    document.getElementById("overlay").addEventListener("click", closeSidebar);
    const sidebar = document.getElementById("sidebar");
    const edge = document.getElementById("sidebarEdge");
    let closeTimer;
    const scheduleClose = () => {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(() => {
            if (!sidebarPinned) closeSidebar();
        }, 250);
    };
    edge.addEventListener("pointerenter", () => {
        clearTimeout(closeTimer);
        setSidebarOpen(true);
    });
    edge.addEventListener("pointerleave", scheduleClose);
    sidebar.addEventListener("pointerenter", () => clearTimeout(closeTimer));
    sidebar.addEventListener("pointerleave", scheduleClose);
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && sidebar.classList.contains("open")) closeSidebar();
    });
}

async function importScholarSpreadsheet(event) {
    event.preventDefault();
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');
    if (button.disabled) return;
    const file = form.elements.namedItem("spreadsheet").files[0];
    if (!file || file.size > 5 * 1024 * 1024) {
        showToast("Choose an XLSX or CSV file up to 5 MB.");
        return;
    }
    button.disabled = true;
    try {
        await requestRecords(new FormData(form));
        form.reset();
        showToast("Spreadsheet imported. Reports now include the new records.");
    } catch (error) {
        showToast(error.message);
    } finally {
        button.disabled = false;
    }
}

function formatStudentId(input, updateAddForm = true) {
    const beforeCaret = input.value.slice(0, input.selectionStart).replace(/[^0-9]/g, "").length;
    const digits = input.value.replace(/[^0-9]/g, "").slice(0, 9);
    const formatted = digits.length > 4 ? digits.slice(0, 4) + "-" + digits.slice(4) : digits;
    if (formatted !== input.value) {
        input.value = formatted;
        const caret = Math.min(formatted.length, beforeCaret + (beforeCaret > 4 ? 1 : 0));
        input.setSelectionRange(caret, caret);
    }
    if (updateAddForm) {
        checkStudentIdDuplicate(input);
        updateYearLevelFromStudentId(input.value);
    }
}

function checkStudentIdDuplicate(input) {
    const warning = document.getElementById("studentIdDuplicateWarning");
    if (!warning) return;
    const value = input.value.trim();
    const editingId = document.getElementById("scholarForm")?.dataset.editId || "";
    const match = value.length === 10 ? scholars.find(student => student.id === value && student.id !== editingId) : null;
    warning.textContent = match ? `Student ID ${value} is already used by ${match.name}.` : "";
    warning.classList.toggle("hidden", !match);
    input.setCustomValidity(match ? "This student ID is already in use." : "");
}

function updateYearLevelFromStudentId(value) {
    const yearSelect = document.querySelector('#scholarForm select[name="year"]');
    const period = document.querySelector('#scholarForm input[name="period"]')?.value || "";
    const match = /^(\d{4})-\d{5}$/.exec(value.trim());
    const currentYear = Number((/^(\d{4})/.exec(period) || [])[1]);
    if (!yearSelect || !match || !currentYear) return;
    const level = currentYear - Number(match[1]) + 1;
    if (level >= 1 && level <= 4) yearSelect.value = `${level}${level === 1 ? "st" : level === 2 ? "nd" : level === 3 ? "rd" : "th"} Year`;
}

async function submitScholar(e) {
    e.preventDefault();
    const form = e.target;
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    const f = new FormData(form);
    const selected = [...new Set(f.getAll("scholarship[]"))];
    const editId = form.dataset.editId;
    if (editId) {
        const name = (f.get("editName") || "").trim();
        if (!name) {
            showToast("Enter the student's full name.");
            form.elements.namedItem("editName").focus();
            return;
        }
        if (!selected.length) {
            showToast("Select at least one scholarship.");
            return;
        }
        button.disabled = true;
        const label = button.textContent;
        button.textContent = "Saving\u2026";
        try {
            const student = scholars.find(scholar => scholar.id === editId);
            const status = selected.some(n => ["TES", "TDP"].includes(n)) ? "Pending" : "Approved";
            const payload = {action: "edit-scholar", id: editId, name, scholarship: selected, status};
            await requestRecords(payload,
                student ? {...student, name, scholarship: selected, status} : undefined);
            if (form.dataset.editId === editId) closeModal();
            showToast("Student record saved.");
        } catch (error) {
            showToast(error.message);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
        return;
    }
    
    // 1. Validate Required Fields
    let firstName = (f.get("firstName") || "").trim();
    let middleName = (f.get("middleName") || "").trim();
    let lastName = (f.get("lastName") || "").trim();
    let studentId = (f.get("id") || "").trim();
    let course = (f.get("course") || "").trim();
    let program = (f.get("program") || "").trim();
    let year = (f.get("year") || "").trim();
    let period = (f.get("period") || "").trim() || form.elements.namedItem("period").defaultValue;
    let semester = (f.get("semester") || "").trim();
    let status = selected.some(n => ["TES", "TDP"].includes(n)) ? "Pending" : "Approved";

    if (!firstName || !lastName || !studentId || !course || !year || !period || !semester || !status) {
        showToast("Please fill in all required fields.");
        return;
    }
    if (!/^[0-9]{4}-[0-9]{5}$/.test(studentId)) {
        showToast("Enter a student ID in the format 2026-00125.");
        form.elements.namedItem("id").focus();
        return;
    }

    if (!selected.length) {
        document.getElementById("scholarshipDisclosure").open = true;
        document.getElementById("studentScholarshipSearch").focus();
        showToast("Select at least one scholarship.");
        return;
    }
    
    // 2. Format the Name
    let fullName = lastName + ", " + firstName + (middleName ? " " + middleName : "");
    let courseYear = course + " · " + year;

    let s = {
        name: fullName, suffix: (f.get("suffix") || "").trim(),
        id: studentId, 
        course: courseYear, 
        ...(program ? {program} : {}),
        period: period, 
        semester,
        scholarship: selected, 
        status: status, 
        updated: "Saving…"
    };
    
    button.disabled = true;
    const label = button.textContent;
    button.textContent = "Saving…";
    try {
        await requestRecords({action: "add", scholar: s}, s);
    } catch (error) {
        showToast(error.message);
        return;
    } finally {
        button.disabled = false;
        button.textContent = label;
    }
    
    // 6. Clean up UI and re-render
    closeModal();
    form.reset();
    const duplicateWarning = document.getElementById("studentIdDuplicateWarning");
    const studentIdInput = form.elements.namedItem("id");
    if (duplicateWarning) { duplicateWarning.textContent = ""; duplicateWarning.classList.add("hidden"); }
    if (studentIdInput) studentIdInput.setCustomValidity("");
    clearScholarshipSelection();
    document.getElementById("scholarshipDisclosure").open = false;
    document.getElementById("studentScholarshipSearch").value = "";
    renderScholarshipPicker();
    showToast("Scholar added successfully.");
}

// Navigation
document.querySelectorAll("[data-view]").forEach(b => b.addEventListener("click", () => go(b.dataset.view)));

function openScholarshipRenewals() {
    const panel = document.getElementById("semesterRenewalPanel");
    if (!panel) return;
    go("scholars");
    panel.open = true;
    panel.querySelector("summary").focus({preventScroll: true});
    panel.scrollIntoView({block: "start"});
}

function go(v){
    const target = document.getElementById(v);
    if (!target || !target.classList.contains("view")) return;
    document.querySelectorAll(".view").forEach(x => {
        const active = x === target;
        x.classList.toggle("active", active);
        x.hidden = !active;
        x.style.display = active ? "" : "none";
    });
    document.querySelectorAll(".nav").forEach(x => x.classList.toggle("active", x.dataset.view === v));
    document.getElementById("pageTitle").textContent = titles[v];
    if (v === "scholars" && !document.getElementById("scholarRows").hasAttribute("aria-busy")) renderScholars();
    if (v === "reports" && recordsUpdatedAt) renderAnalytics();
    if (v === "dashboard" && recordsUpdatedAt) renderDashboardMetrics();
    if (v === "activity") loadAuditLog();
    if (["dashboard", "scholars", "scholarships", "reports"].includes(v)) loadDatabaseRecords();
    closeSidebar();
}

function dashboardCardNav(target, filter) {
    if (filter && target === "scholars") {
        document.getElementById("filter").value = filter;
        document.getElementById("scholarYear").value = "";
        document.getElementById("scholarSemester").value = "";
        document.getElementById("scholarDepartment").value = "";
        document.getElementById("search").value = "";
        document.getElementById("scholarPagination").dataset.page = "1";
    }
    go(target);
}

// Dark mode, sidebar, toast
function toggleDark(){
    const dark = document.documentElement.classList.toggle("dark");
    document.getElementById("themeToggle").setAttribute("aria-pressed", String(dark));
    try { localStorage.setItem("scholarhub_dark", String(dark)); } catch {}
    if (document.getElementById("reports")?.classList.contains("active") && recordsUpdatedAt) renderAnalytics();
    if (document.getElementById("dashboard")?.classList.contains("active") && recordsUpdatedAt) renderDashboardMetrics();
}
let sidebarPinned = false;

function setSidebarOpen(open) {
    const sidebar = document.getElementById("sidebar");
    const button = document.getElementById("sidebarToggle");
    if (!open && sidebar.contains(document.activeElement)) button.focus();
    sidebar.inert = !open;
    sidebar.classList.toggle("open", open);
    document.getElementById("overlay").classList.toggle("hidden", !open);
    button.setAttribute("aria-expanded", String(open));
}
function toggleSidebar() {
    if (document.getElementById("sidebar").classList.contains("open")) {
        closeSidebar();
        return;
    }
    sidebarPinned = true;
    setSidebarOpen(true);
    document.querySelector("#sidebar .nav.active")?.focus();
}
function closeSidebar() {
    sidebarPinned = false;
    setSidebarOpen(false);
}
function showToast(m){ 
    let t = document.getElementById("toast"); 
    t.textContent = m; 
    t.classList.add("show"); 
    clearTimeout(window.tt); 
    window.tt = setTimeout(() => t.classList.remove("show"), 2500); 
}

// Modal Controls
function openModal(id){
    const modal = document.getElementById("modal");
    const form = document.getElementById("scholarForm");
    const student = id && scholars.find(scholar => scholar.id === id);
    if (!form || (id && !student) || form.querySelector('[type="submit"]').disabled) return;
    form.reset();
    form.dataset.editId = student ? student.id : "";
    const identity = document.getElementById("scholarIdentity");
    identity.hidden = identity.disabled = Boolean(student);
    const editIdentity = document.getElementById("scholarEditIdentity");
    editIdentity.hidden = editIdentity.disabled = !student;
    modal.querySelector("h2").textContent = student ? "Edit Student Scholar" : "Add Student Scholar";
    modal.querySelector("h2 + p").textContent = student ? student.name : "Enter the student details below.";
    form.querySelector('[type="submit"]').textContent = student ? "Save changes" : "Save Student";
    if (student) {
        form.elements.namedItem("editName").value = student.name;
        form.elements.namedItem("newId").value = student.id;

    }
    document.getElementById("scholarshipDisclosure").open = Boolean(student);
    document.getElementById("studentScholarshipSearch").value = "";
    document.getElementById("studentScholarshipPicker").replaceChildren();
    renderScholarshipPicker(student ? scholarshipNames(student) : []);
    syncCustomSemesters();
    syncSystemSettings();
    const semesterSelect = form.querySelector('select[name="semester"]');
    const semesterHidden = form.querySelector('input[type="hidden"][name="semester"]');
    const configuredSemester = window._systemSettings?.activeSemester || semesterHidden?.value || "";
    if (semesterSelect && configuredSemester) {
        if (![...semesterSelect.options].some(option => option.value === configuredSemester)) semesterSelect.add(new Option(configuredSemester, configuredSemester));
        semesterSelect.value = configuredSemester;
        if (semesterHidden) semesterHidden.value = configuredSemester;
    }
    modal.classList.add("open");
    document.getElementById("scholarFormScroll").scrollTop = 0;
}
function closeModal(){ 
    document.getElementById("modal").classList.remove("open"); 
}

// Render everything
function renderAll(){
    syncCustomSemesters();
    syncSystemSettings();
    renderScholars();
    renderRecent();
    renderScholarships();
    renderActivity();
    renderReports();
    renderRenewalQueue();
    renderRenewalStudentMatches();
    document.getElementById("statScholars").textContent = scholars.length;
    document.getElementById("dashboardScholarshipCount").textContent = window.scholarshipCatalog?.length || 0;
    renderDashboardMetrics();
    renderAcademicLists();
    updateDataLockBanner();
}

let selectedProgramDepartmentId = "";
let selectedCoverageGroup = "";

function coverageSettingsOptions() {
    const defaults = typeof scholarshipCoverageGroups === 'undefined' ? {} : scholarshipCoverageGroups;
    const groups = [...new Set([...Object.keys(defaults), ...(academicLists.coverageGroups || []), ...(academicLists.coverageFees || []).map(fee => fee.group)])];
    const fees = groups.flatMap(group => [...new Set([...(defaults[group] || []), ...(academicLists.coverageFees || []).filter(fee => fee.group === group).map(fee => fee.name)])].map(name => ({group,name})));
    return {groups,fees:fees.filter(fee => !(academicLists.deletedCoverageFees || []).some(deleted => deleted.group === fee.group && deleted.name === fee.name))};
}

function renderCoverageFeeSuggestions() {
    const group = document.getElementById('coverageFeeGroup')?.value;
    const list = document.getElementById('coverageFeeSuggestions');
    if (list) list.innerHTML = coverageSettingsOptions().fees.filter(fee => !group || fee.group === group).map(fee => `<option value="${escapeHtml(fee.name)}"></option>`).join('');
}

function renderAcademicLists() {
    const departments = academicLists.departments || [];
    const departmentNames = new Map(departments.map(item => [String(item.id), item.name]));
    const programDepartment = document.getElementById("programDepartment");
    if (programDepartment) {
        const selected = programDepartment.value;
        programDepartment.replaceChildren(new Option("Select a department", ""),
            ...departments.filter(item => !item.disabled).map(item => new Option(item.name, item.id)));
        if (Array.from(programDepartment.options).some(option => option.value === selected)) programDepartment.value = selected;
    }
    const activeDepartments = departments.filter(item => !item.disabled);
    if (!activeDepartments.some(item => String(item.id) === String(selectedProgramDepartmentId))) {
        selectedProgramDepartmentId = String(activeDepartments[0]?.id || departments[0]?.id || "");
    }
    const render = (id, items, kind, label) => {
        const box = document.getElementById(id);
        if (!box) return;
        const page = tablePage(id + "Pages", items, id === "programList" ? [selectedProgramDepartmentId] : [], renderAcademicLists);
        const renderItem = item => {
            const isDepartment = kind === "department";
            const programCount = isDepartment ? (academicLists.programs || []).filter(program => String(program.department_id) === String(item.id)).length : 0;
            const selected = isDepartment && String(item.id) === String(selectedProgramDepartmentId);
            const title = isDepartment
                ? `<button type="button" data-click="selectProgramDepartment" data-department-id="${Number(item.id)}" aria-pressed="${selected}" ${item.disabled ? "disabled" : ""} class="min-w-0 flex-1 truncate text-left font-semibold ${selected ? "text-dyci-blue dark:text-blue-300" : "text-slate-700 hover:text-dyci-blue dark:text-slate-200 dark:hover:text-blue-300"}">${escapeHtml(item.name)}</button><span class="shrink-0 text-xs text-slate-500 dark:text-slate-400">${programCount} ${programCount === 1 ? "program" : "programs"}</span>`
                : `<span class="min-w-0 flex-1"><b class="text-slate-800 dark:text-slate-100">${escapeHtml(item.code)}</b> <span class="text-slate-500 dark:text-slate-400">${escapeHtml(item.name)}</span></span>`;
            return `<div class="flex items-center justify-between gap-3 px-2 py-3 text-sm ${selected ? "border-l-2 border-dyci-blue bg-blue-50/50 pl-3 dark:bg-slate-800" : ""} ${item.disabled ? "opacity-50" : ""}"><div class="flex min-w-0 flex-1 items-center gap-2.5">${title}</div><span class="flex shrink-0 gap-3"><button type="button" data-click="toggleAcademicItem" data-kind="${kind}" data-id="${Number(item.id)}" data-disabled="${item.disabled ? "false" : "true"}" class="text-xs font-medium text-dyci-blue hover:underline dark:text-blue-300">${item.disabled ? "Enable" : "Disable"}</button><button type="button" data-click="deleteAcademicItem" data-kind="${kind}" data-id="${Number(item.id)}" class="text-xs font-medium text-rose-700 hover:underline dark:text-rose-300">Remove</button></span></div>`;
        };
        if (kind === "program" && page.length) {
            box.innerHTML = page.map(renderItem).join("");
        } else {
            box.innerHTML = page.map(renderItem).join("") || `<p class="text-sm text-slate-500">No ${label} added yet.</p>`;
        }
    };
    render("departmentList", academicLists.departments || [], "department", "departments");
    const selectedDepartment = departments.find(item => String(item.id) === String(selectedProgramDepartmentId));
    const allPrograms = [...(academicLists.programs || [])].sort((a, b) =>
        (departmentNames.get(String(a.department_id)) || "Unassigned").localeCompare(departmentNames.get(String(b.department_id)) || "Unassigned")
        || a.code.localeCompare(b.code, undefined, {numeric: true}));
    const programs = selectedProgramDepartmentId ? allPrograms.filter(item => String(item.department_id) === String(selectedProgramDepartmentId)) : [];
    const programSummary = document.getElementById("programBrowseSummary");
    if (programSummary) programSummary.textContent = selectedDepartment
        ? `${selectedDepartment.name} · ${programs.length} ${programs.length === 1 ? "program" : "programs"}`
        : "Choose an active college from the list to view its programs.";
    render("programList", programs, "program", "programs");
    const fees = document.getElementById("coverageFeeList");
    if (fees) {
        const coverage = coverageSettingsOptions();
        updateSelectOptions("coverageFeeGroup", "Select a group", coverage.groups);
        if (!coverage.groups.includes(selectedCoverageGroup)) selectedCoverageGroup = '';
        document.getElementById('coverageFeeGroup').value = selectedCoverageGroup;
        renderCoverageFeeSuggestions();
        const groups = tablePage('coverageGroupPages', coverage.groups, [JSON.stringify(coverage.groups)], renderAcademicLists);
        document.getElementById('coverageGroupList').innerHTML = groups.map(group => {
            const selected = group === selectedCoverageGroup;
            const count = coverage.fees.filter(fee => fee.group === group).length;
            return `<div class="flex items-center justify-between gap-3 px-2 py-3 text-sm ${selected ? 'border-l-2 border-dyci-blue bg-blue-50/50 pl-3 dark:bg-slate-800' : ''}"><button type="button" data-click="selectCoverageGroup" data-group="${escapeHtml(group)}" aria-pressed="${selected}" class="min-w-0 flex-1 text-left font-semibold ${selected ? 'text-dyci-blue dark:text-blue-300' : 'text-slate-700 hover:text-dyci-blue dark:text-slate-200'}">${escapeHtml(group)}</button><span class="shrink-0 text-xs text-slate-500">${count} ${count === 1 ? 'fee' : 'fees'}</span></div>`;
        }).join('');
        const matching = selectedCoverageGroup ? coverage.fees.filter(fee => fee.group === selectedCoverageGroup) : [];
        document.getElementById('coverageBrowseSummary').textContent = selectedCoverageGroup ? `${selectedCoverageGroup} - ${matching.length} fees` : 'Choose a group to view its fees.';
        const page = tablePage('coverageFeePages', matching, [selectedCoverageGroup,JSON.stringify(matching)], renderAcademicLists);
        fees.innerHTML = page.map(fee => `<li class="flex items-center justify-between gap-3 px-2 py-3 text-sm"><span class="min-w-0 flex-1 font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(fee.name)}</span><button type="button" data-click="deleteCoverageFee" data-group="${escapeHtml(fee.group)}" data-name="${escapeHtml(fee.name)}" class="shrink-0 text-xs font-medium text-rose-700 hover:underline dark:text-rose-300">Delete</button></li>`).join('') || `<li class="py-3 text-sm text-slate-500">${selectedCoverageGroup ? 'No fees in this group yet.' : 'Select a coverage group on the left.'}</li>`;
    }
    const course = document.querySelector('#scholarForm select[name="course"]');
    const program = document.querySelector('#scholarForm select[name="program"]');
    if (course && academicLists.departments?.length) { const current = course.value; course.replaceChildren(new Option("Select College", ""), ...academicLists.departments.filter(x => !x.disabled).map(x => new Option(x.name, x.name))); course.value = current; }
    updateProgramOptions();
}

function selectCoverageGroup(group) {
    if (group && !coverageSettingsOptions().groups.includes(group)) return;
    selectedCoverageGroup = group;
    renderAcademicLists();
}

function selectProgramDepartment(id) {
    const department = (academicLists.departments || []).find(item => String(item.id) === String(id) && !item.disabled);
    if (!department) return;
    selectedProgramDepartmentId = String(department.id);
    const formDepartment = document.getElementById("programDepartment");
    if (formDepartment && Array.from(formDepartment.options).some(option => option.value === selectedProgramDepartmentId)) {
        formDepartment.value = selectedProgramDepartmentId;
    }
    renderAcademicLists();
}

function updateProgramOptions() {
    const course = document.querySelector('#scholarForm select[name="course"]');
    const program = document.querySelector('#scholarForm select[name="program"]');
    if (!program) return;
    const selectedDepartment = course?.value || "";
    const department = (academicLists.departments || []).find(item => item.name === selectedDepartment);
    const current = program.value;
    const options = (academicLists.programs || []).filter(item => !item.disabled && (!department || Number(item.department_id) === Number(department.id)));
    program.replaceChildren(new Option("Select Program / Course", ""), ...options.map(item => new Option(`${item.code} — ${item.name}`, item.code)));
    program.value = options.some(item => item.code === current) ? current : "";
    program.disabled = !selectedDepartment;
}

async function submitAcademicItem(event) {
    event.preventDefault();
    const form = event.target, data = new FormData(form), item = {value: (data.get("value") || "").trim()};
    if (data.get("code")) item.code = (data.get("code") || "").trim();
    if (data.get("group")) item.group = data.get("group");
    if (data.get("department_id")) item.department_id = data.get("department_id");
    const kind = data.get("kind");
    try {
        await requestRecords({action: "add-academic-item", kind, item});
        form.reset();
        if (kind === "coverage-group") selectCoverageGroup(item.value);
        showToast(kind === "coverage-group" ? "Coverage group added." : kind === "coverage" ? "Coverage fee added." : "Academic item added.");
    }
    catch (error) { showToast(error.message); }
}

async function toggleAcademicItem(kind, id, disabled) {
    try { await requestRecords({action: "toggle-academic-item", kind, id: Number(id), disabled}); showToast(disabled ? "Academic item disabled." : "Academic item enabled."); }
    catch (error) { showToast(error.message); }
}

async function deleteCoverageFee(button) {
    if (!confirm('Delete "' + button.dataset.name + '" from ' + button.dataset.group + '? Saved scholarship records will stay unchanged.')) return;
    button.disabled = true;
    try { await requestRecords({action:'delete-academic-item',kind:'coverage',group:button.dataset.group,name:button.dataset.name}); showToast('Coverage fee deleted.'); }
    catch (error) { showToast(error.message); }
    finally { button.disabled = false; }
}

async function deleteAcademicItem(kind, id) {
    if (!confirm("Remove this academic item? Existing records will be protected.")) return;
    try { await requestRecords({action: "delete-academic-item", kind, id: Number(id)}); showToast("Academic item removed."); }
    catch (error) { showToast(error.message); }
}

function syncCustomSemesters() {
    const base = ["1st Semester", "2nd Semester"];
    const custom = (window._semesters || []).map(s => s.semester).filter(Boolean);
    const allTerms = [...new Set([...base, ...custom])];
    updateSelectOptions("scholarSemester", "All semesters", allTerms);
    updateSelectOptions("renewalQueueSemester", "All semesters", allTerms);
    const analyticsSem = document.getElementById("analyticsSemester");
    if (analyticsSem) {
        const current = analyticsSem.value;
        analyticsSem.replaceChildren(new Option("All Semesters", "All"), ...allTerms.map(t => new Option(t, t)));
        analyticsSem.value = allTerms.includes(current) ? current : "All";
    }
    const modalSem = document.querySelector('#scholarForm select[name="semester"]');
    if (modalSem) {
        const current = modalSem.value;
        modalSem.replaceChildren(new Option("Select semester", "", true, true), ...allTerms.map(t => new Option(t, t)));
        modalSem.options[0].disabled = true;
        const configuredSemester = document.querySelector('#scholarForm input[type="hidden"][name="semester"]')?.value || "";
        const activeSemester = window._systemSettings?.activeSemester || configuredSemester || (allTerms.includes(current) ? current : "");
        modalSem.value = activeSemester;
        const modalSemesterHidden = document.querySelector('#scholarForm input[type="hidden"][name="semester"]');
        if (modalSemesterHidden) modalSemesterHidden.value = activeSemester;
    }
    const targetSem = document.querySelector('#carryOverRenewalForm select[name="targetSemester"]');
    if (targetSem) {
        const current = targetSem.value;
        targetSem.replaceChildren(...allTerms.map(t => new Option(t, t)));
        if (allTerms.includes(current)) targetSem.value = current;
    }
    const settingsSem = document.getElementById("settingsActiveSemester");
    if (settingsSem) {
        const current = settingsSem.value;
        settingsSem.replaceChildren(...allTerms.map(t => new Option(t, t)));
        if (allTerms.includes(current)) settingsSem.value = current;
    }
}

function syncSystemSettings() {
    const settings = window._systemSettings;
    if (!settings) return;
    const rosterSemester = document.getElementById("renewalRosterSemester");
    if (rosterSemester && settings.activeSemester && rosterSemester.dataset.activeSemester !== settings.activeSemester) {
        rosterSemester.value = settings.activeSemester;
        rosterSemester.dataset.activeSemester = settings.activeSemester;
    }
    const modalSemester = document.querySelector('#scholarForm select[name="semester"]');
    if (modalSemester && settings.activeSemester) modalSemester.value = settings.activeSemester;
    const modalSemesterHidden = document.querySelector('#scholarForm input[type="hidden"][name="semester"]');
    if (modalSemesterHidden && settings.activeSemester) modalSemesterHidden.value = settings.activeSemester;
    const subtitle = document.getElementById("workspaceSubtitleText");
    if (subtitle && settings.workspaceSubtitle) {
        subtitle.textContent = settings.workspaceSubtitle;
    }
    const calendarYear = Number(new Intl.DateTimeFormat("en", {year: "numeric", timeZone: "Asia/Manila"}).format(new Date()));
    const schoolYear = settings.activeSchoolYear || `${calendarYear}–${calendarYear + 1}`;
    for (const input of document.querySelectorAll('#scholarForm input[name="period"], #renewalRosterYear')) {
        const useDefault = input.value === input.defaultValue;
        input.defaultValue = schoolYear;
        if (useDefault) input.value = schoolYear;
    }
    const form = document.getElementById("systemSettingsForm");
    if (form) {
        form.elements.namedItem("activeSchoolYear").value = settings.activeSchoolYear || "";
        form.elements.namedItem("activeSemester").value = settings.activeSemester || "1st Semester";
        form.elements.namedItem("pageSize").value = settings.pageSize || "15";
        form.elements.namedItem("maxResidencyYears").value = settings.maxResidencyYears || "5";

        form.elements.namedItem("workspaceSubtitle").value = settings.workspaceSubtitle || "Dr. Yanga Colleges Inc. · Internal scholarship records";

    }
}

async function submitSystemSettings(event) {
    event.preventDefault();
    const form = event.target;
    const button = form.querySelector('[type="submit"]');
    if (button.disabled) return;
    const f = new FormData(form);
    const settings = {
        activeSchoolYear: (f.get("activeSchoolYear") || "").trim(),
        activeSemester: f.get("activeSemester") || "1st Semester",
        pageSize: f.get("pageSize") || "15",
        maxResidencyYears: f.get("maxResidencyYears") || "5",

        workspaceSubtitle: (f.get("workspaceSubtitle") || "").trim(),

    };
    button.disabled = true;
    const label = button.textContent;
    button.textContent = "Saving…";
    try {
        await requestRecords({action: "save-system-settings", settings});
        showToast("System settings saved.");
    } catch (error) {
        showToast(error.message);
    } finally {
        button.disabled = false;
        button.textContent = label;
    }
}

async function resetSystemSettings() {
    if (!confirm("Reset all system settings to their default values?")) return;
    const defaults = {
        activeSchoolYear: "",
        activeSemester: "1st Semester",
        pageSize: "15",
        maxResidencyYears: "5",
        inHouseDefaultStatus: "Approved",
        workspaceSubtitle: "Dr. Yanga Colleges Inc. · Internal scholarship records",
        externalRequiresApproval: "1",
    };
    try {
        await requestRecords({action: "save-system-settings", settings: defaults});
        showToast("System settings reset to defaults.");
    } catch (error) {
        showToast(error.message);
    }
}

function updateDataLockBanner() {
    const banner = document.getElementById("dashboardLockBanner");
    if (banner) {
        if (window._dataEntryLocked) {
            banner.textContent = "Data entry is locked" + (window._dataEntryLockReason ? ": " + window._dataEntryLockReason : "") + ". Staff cannot add or edit records.";
            banner.classList.remove("hidden");
        } else {
            banner.classList.add("hidden");
        }
    }
    const lockBtn = document.getElementById("dataLockToggleBtn");
    const lockText = document.getElementById("dataLockStatusText");
    if (lockBtn && lockText) {
        lockBtn.textContent = window._dataEntryLocked ? "Unlock staff data entry" : "Lock staff data entry";
        lockText.textContent = window._dataEntryLocked
            ? "Locked" + (window._dataEntryLockReason ? " — " + window._dataEntryLockReason : "")
            : "Unlocked (staff can add and edit records)";
    }
}


async function toggleDataLock() {
    const button = document.querySelector('[data-click="toggleDataLock"]');
    if (!button || button.disabled) return;
    const locking = !window._dataEntryLocked;
    let reason = "";
    if (locking) {
        reason = prompt("Enter a lock reason (e.g. 'End of semester reporting'):");
        if (reason === null) return;
    }
    button.disabled = true;
    try {
        await requestRecords({action: "toggle-data-lock", locked: locking, reason: reason.trim()});
        showToast(locking ? "Data entry locked." : "Data entry unlocked.");
    } catch (error) {
        showToast(error.message);
    } finally {
        button.disabled = false;
    }
}
