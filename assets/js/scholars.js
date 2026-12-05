function normalizeSchoolYear(year) {
    return (year || "").trim().replace(/^(\d{4})\s*[-–—]\s*(\d{4})$/, "$1–$2");
}

function formatScholarEmail(value) {
    const email = String(value || "").trim();
    const at = email.lastIndexOf("@");
    return at < 0 ? email : email.slice(0, at + 1) + email.slice(at + 1).toLowerCase();
}

function formatScholarPhone(value) {
    const phone = String(value || "").trim();
    const compact = phone.replace(/[\s().-]/g, "");
    const match = compact.match(/^(?:0|\+?63)(9\d{2})(\d{3})(\d{4})$/);
    return match ? `+63 ${match[1]} ${match[2]} ${match[3]}` : phone;
}

function displayScholarName(name, suffix = "") {
    const parts = String(name || "").split(",");
    if (parts.length < 2) return String(name || "—");
    const last = parts[0].trim();
    const given = parts.slice(1).join(",").trim().split(/\s+/).filter(Boolean);
    if (!given.length) return last || "—";
    const first = given.shift();
    const middle = given.map(value => value.replace(/\W/g, "").charAt(0).toUpperCase()).filter(Boolean).map(initial => `${initial}.`);
    const family = last;
    return [first, ...middle, family, suffix].filter(Boolean).join(" ");
}

function scholarPeriod(scholar, history) {
    const years = [...new Set(history.map(record => normalizeSchoolYear(record.year)).filter(Boolean))];
    const year = normalizeSchoolYear(scholar.period) || (years.length === 1 ? years[0] : "");
    const terms = [...new Set(history.filter(record => normalizeSchoolYear(record.year) === year)
        .map(record => record.semester).filter(Boolean))];
    return {year, semester: scholar.semester || (terms.length === 1 ? terms[0] : "")};
}

function updateSelectOptions(id, label, values) {
    const select = document.getElementById(id);
    if (!select) return "";
    const options = JSON.stringify(values);
    if (select.dataset.options !== options) {
        const selected = select.value;
        select.replaceChildren(new Option(label, ""), ...values.map(value => new Option(value, value)));
        select.value = values.includes(selected) ? selected : "";
        select.dataset.options = options;
    }
    return select.value;
}

const scholarFilterDefaults = {
    scholarYear: "", scholarSemester: "", scholarDepartment: "", scholarshipFilter: "",
    filter: "All Status", scholarSort: "updated", scholarOrder: "desc"
};
const scholarFilterStorageKey = "scholarhub_record_filters";
let scholarFiltersRestored = false;

function saveScholarFilters() {
    const filters = Object.fromEntries(Object.keys(scholarFilterDefaults)
        .map(id => [id, document.getElementById(id).value]));
    try { localStorage.setItem(scholarFilterStorageKey, JSON.stringify(filters)); } catch {}
}

document.getElementById("scholarFiltersDialog")?.addEventListener("change", () => saveScholarFilters());

function renderScholars(){
    if (!recordsUpdatedAt && document.getElementById("scholarRows").hasAttribute("aria-busy")) return;
    const query = (document.getElementById("search")?.value || "").trim().toLowerCase();
    const historyById = new Map();
    for (const record of discountHistory) {
        if (!historyById.has(record.id)) historyById.set(record.id, []);
        historyById.get(record.id).push(record);
    }
    const settings = window._systemSettings || {};
    const calendarYear = Number(new Intl.DateTimeFormat("en", {year: "numeric", timeZone: "Asia/Manila"}).format(new Date()));
    const activeYear = normalizeSchoolYear(settings.activeSchoolYear || `${calendarYear}-${calendarYear + 1}`);
    const activeSemester = settings.activeSemester || "1st Semester";
    const isActiveTerm = (year, semester) => normalizeSchoolYear(year) === activeYear && semester === activeSemester;
    function reviewReason(student, {year, semester}) {
        if (["Graduated", "Inactive"].includes(student.enrollmentStatus)) return "";
        const verified = student.verifiedEnrollment;
        if (!isActiveTerm(year, semester)) {
            return verified && isActiveTerm(verified.year, verified.semester) ? "Review semester scholarships" : "";
        }
        if (student.enrollmentStatus === "Not enrolled") return "Not enrolled";
        if (student.status === "Pending") return "Awaiting scholarship receipt";
        if (!scholarshipNames(student).length) return "Scholarship review needed";
        if (semester === "2nd Semester" && /\b4th Year$/i.test(student.course || "")) return "Review graduation status";
        return "";
    }
    const entries = scholars.map(scholar => {
        const period = scholarPeriod(scholar, historyById.get(scholar.id) || []);
        return {scholar, ...period, review: reviewReason(scholar, period),
        department: (scholar.course || "").replace(/\s*[·•–—-]\s*\d+(?:st|nd|rd|th)\s+Year$/i, "").trim()
        };
    });
    const years = [...new Set(entries.map(entry => entry.year).filter(Boolean))].sort().reverse();
    const departments = [...new Set(entries.map(entry => entry.department).filter(Boolean))].sort((a, b) => a.localeCompare(b));
    updateSelectOptions("scholarYear", "All school years", years);
    updateSelectOptions("scholarDepartment", "All colleges / departments", departments);
    const scholarshipOptions = [...new Set(entries.flatMap(entry => scholarshipNames(entry.scholar)))].sort((a, b) => a.localeCompare(b));
    updateSelectOptions("scholarshipFilter", "All scholarships", scholarshipOptions);
    if (!scholarFiltersRestored && recordsUpdatedAt) {
        let saved;
        try { saved = JSON.parse(localStorage.getItem(scholarFilterStorageKey)); } catch {}
        for (const [id, fallback] of Object.entries(scholarFilterDefaults)) {
            const select = document.getElementById(id);
            const value = saved?.[id];
            select.value = Array.from(select.options).some(option => option.value === value) ? value : fallback;
        }
        scholarFiltersRestored = true;
    }
    const year = document.getElementById("scholarYear").value;
    const department = document.getElementById("scholarDepartment").value;
    const selectedScholarship = document.getElementById("scholarshipFilter").value;
    const status = document.getElementById("filter").value;
    const semester = document.getElementById("scholarSemester").value;
    const sort = document.getElementById("scholarSort").value;
    const order = document.getElementById("scholarOrder").value;
    const matches = entries.filter(entry =>
        (!year || entry.year === year) && (!semester || entry.semester === semester) &&
        (!department || entry.department === department) &&
        (!selectedScholarship || scholarshipNames(entry.scholar).includes(selectedScholarship)) &&
        (status === "All Status" || entry.scholar.status === status) &&
        [entry.scholar.name, entry.scholar.id, entry.scholar.course, ...scholarshipNames(entry.scholar)]
            .join(" ").toLowerCase().includes(query)
    );
    const sortValue = entry => ({name: entry.scholar.name, id: entry.scholar.id, updated: entry.scholar.updated, year: entry.year, status: entry.scholar.status}[sort] || "");
    matches.sort((a, b) => {
        if (Boolean(a.review) !== Boolean(b.review)) return a.review ? -1 : 1;
        const left = String(sortValue(a) || "").toLowerCase(), right = String(sortValue(b) || "").toLowerCase();
        const result = left.localeCompare(right, undefined, {numeric: true});
        return order === "desc" ? -result : result;
    });
    
    const exportButton = document.getElementById("exportStudentRecords");
    exportButton.disabled = !matches.length;
    exportButton.onclick = () => exportStudentRecords(matches, historyById);

    const canEdit = Boolean(document.getElementById("scholarForm"));
    const page = tablePage("scholarPagination", matches, [query, status, semester, year, department, selectedScholarship, sort, order], renderScholars);
    const count = document.getElementById("scholarMatchCount");
    count.hidden = !document.getElementById("scholarPagination").hidden;
    count.textContent = `Showing ${page.length} of ${matches.length} matching records`;
    document.getElementById("scholarRows").innerHTML = page.map(({scholar: s, year, semester, review}) => {
        let names = scholarshipNames(s);
        
        return `<tr class="border-t dark:border-slate-800 ${review ? "bg-amber-50 dark:bg-amber-950/40" : ""}">
            <td class="px-5 py-4"><b>${escapeHtml(displayScholarName(s.name, s.suffix))}</b><div class="text-xs tabular-nums text-slate-600 dark:text-slate-400">${escapeHtml(s.id)}</div>${review ? `<small class="inline-block rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-900">${escapeHtml(review)}</small>` : ""}</td>
            <td class="px-5 py-4">${escapeHtml(s.course)}${s.program ? ` <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">${escapeHtml(s.program)}</span>` : ""}<div class="mt-1 text-xs text-slate-600 dark:text-slate-300">${escapeHtml([year, semester].filter(Boolean).join(" · ") || "School period not recorded")}</div></td>
            <td class="px-5 py-4"><div class="flex flex-wrap gap-1.5">${names.map(n => `<span class="rounded-full bg-dyci-blue/10 px-2 py-1 text-xs font-bold text-dyci-blue dark:bg-dyci-blue/30 dark:text-blue-300">${escapeHtml(n)}</span>`).join("")}</div></td>
            <td class="px-5 py-4">${scholarStatus(s.status)}</td>
            <td class="px-5 py-4 text-sm tabular-nums text-slate-600 dark:text-slate-400">${s.saving ? "Saving\u2026" : escapeHtml(formatPhilippineTime(s.updated))}</td>
            <td class="px-5 py-4">${s.saving ? "" : `<div class="flex flex-wrap gap-3">
                <button type="button" data-student-id="${escapeHtml(s.id)}" data-click="openViewModal" title="View student details" class="font-bold text-dyci-blue dark:text-blue-400 hover:underline">View</button>
            </div>`}</td>
        </tr>`;
    }).join("") || `<tr><td colspan="6" class="p-10 text-center text-slate-500">No matching records.</td></tr>`;
}

function openScholarFilters() {
    document.getElementById("scholarFiltersDialog")?.showModal();
}

function resetScholarFilters() {
    for (const [id, value] of Object.entries(scholarFilterDefaults)) document.getElementById(id).value = value;
    saveScholarFilters();
    renderScholars();
}

function scholarStatus(status) {
    const colors = {
        Approved: "text-emerald-800 dark:text-emerald-300",
        Received: "text-emerald-800 dark:text-emerald-300",
        Pending: "text-amber-800 dark:text-amber-300",
    };
    return `<span class="text-xs font-semibold ${colors[status] || ""}">${escapeHtml(status)}</span>`;
}

function renderRecent(){
    document.getElementById("recentTable").innerHTML = scholars.length ? scholars.slice(0,4).map(s => `
        <button type="button" data-click="openRecentScholar" data-student-id="${escapeHtml(s.id)}" ${s.saving ? "disabled" : ""}
            class="recent-scholar-row group flex w-full items-center justify-between gap-4 border-b p-5 text-left last:border-b-0 dark:border-slate-800">
            <span class="min-w-0">
                <span class="block font-bold text-dyci-blue group-hover:underline group-disabled:no-underline dark:text-blue-300">${escapeHtml(displayScholarName(s.name, s.suffix))}</span>
                <span class="block text-xs text-slate-500">${escapeHtml(s.id)} · ${escapeHtml(s.course)}</span>
                <span class="mt-1 block text-xs text-dyci-blue dark:text-blue-400">${escapeHtml(scholarshipNames(s).join(" · "))}</span>
            </span>
            <span class="flex shrink-0 items-center gap-3">
                ${s.saving ? '<span class="text-sm text-slate-600 dark:text-slate-400">Saving&hellip;</span>' :
                    scholarStatus(s.status) + '<span class="recent-scholar-arrow" aria-hidden="true">&rsaquo;</span>'}
            </span>
        </button>`
    ).join("") : `<div class="p-10 text-center text-slate-500">No scholar records yet.</div>`;
}

function openRecentScholar(id) {
    document.getElementById("search").value = id;
    for (const filter of ["scholarYear", "scholarSemester", "scholarDepartment", "scholarshipFilter"]) {
        document.getElementById(filter).value = "";
    }
    document.getElementById("filter").value = "All Status";
    document.getElementById("scholarPagination").dataset.page = "1";
    go("scholars");
    openViewModal(id);
}

// VIEW MODAL FUNCTIONS
function openViewModal(id) {
    const student = scholars.find(s => s.id === id);
    if (!student) return;

    document.getElementById("viewName").textContent = [student.name, student.suffix].filter(Boolean).join(" ");
    document.getElementById("viewInitials").textContent = student.name.split(",").map(part => part.trim().charAt(0)).reverse().join("").toUpperCase();
    document.getElementById("viewSuffix").textContent = student.suffix || "\u2014";
    const nameParts = String(student.name || "").split(",");
    const firstAndMiddle = (nameParts[1] || "").trim().split(/\s+/);
    document.getElementById("viewFirstName").textContent = firstAndMiddle[0] || "—";
    document.getElementById("viewMiddleName").textContent = firstAndMiddle.slice(1).join(" ") || "—";
    document.getElementById("viewLastName").textContent = nameParts[0]?.trim() || "—";
    document.getElementById("viewId").textContent = student.id;
    document.getElementById("viewEmail")?.replaceChildren(document.createTextNode(formatScholarEmail(student.email) || "—"));
    document.getElementById("viewPhone")?.replaceChildren(document.createTextNode(formatScholarPhone(student.phone) || "—"));
    document.getElementById("viewAddress")?.replaceChildren(document.createTextNode(student.address || "—"));
    document.getElementById("viewCourse").textContent = student.course + (student.program ? ` (${student.program})` : "");
    document.getElementById("viewEnrollmentStatus").textContent = student.enrollmentStatus || "Not recorded";
    document.getElementById("viewUpdated").textContent = formatPhilippineTime(student.updated);
    const studentHistory = discountHistory.filter(record => record.id === student.id);
    renderViewTermTabs(student, studentHistory);
    const profile = document.getElementById("viewProfilePanel");
    const assessment = document.getElementById("viewPaymentAssessment");
    const profileButton = document.getElementById("viewProfileButton");
    const assessmentButton = document.getElementById("viewAssessmentButton");
    const showAssessment = show => {
        profile.classList.toggle("grid", !show);
        profile.hidden = show;
        assessment.hidden = !show;
        profileButton.setAttribute("aria-pressed", String(!show));
        assessmentButton.setAttribute("aria-pressed", String(show));
    };
    profileButton.onclick = () => showAssessment(false);
    assessmentButton.onclick = () => showAssessment(true);
    showAssessment(false);

    const schContainer = document.getElementById("viewScholarships");
    const names = scholarshipNames(student);
    const catalog = new Map((window.scholarshipCatalog || []).map(s => [s[0], s]));
    if (schContainer) schContainer.innerHTML = names.map(n => {
        const type = catalog.get(n);
        const codeDesc = scholarshipCodeDescription(n);
        return `<div class="rounded-xl bg-dyci-blue/10 px-3 py-2 dark:bg-dyci-blue/30">
            <span class="block text-sm font-bold text-dyci-blue dark:text-blue-300">${escapeHtml(n)}</span>
            ${codeDesc ? `<span class="block text-xs text-slate-500">${escapeHtml(codeDesc)}</span>` : ""}
            ${type ? `<span class="block text-xs text-slate-600 dark:text-slate-300">Covers: ${escapeHtml(type[3])} · ${escapeHtml(type[4])}</span>` : ""}
        </div>`;
    }).join("");

    const modal = document.getElementById("viewModal");
    const editButton = document.getElementById("viewEditButton");
    if (editButton) { editButton.dataset.studentId = student.id; editButton.classList.remove("hidden"); }
    const editActions = document.getElementById("viewEditActions");
    if (editActions) { editActions.classList.add("hidden"); editActions.classList.remove("flex"); }
    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

const enrollmentStatuses = ["Regular", "Not enrolled", "Irregular", "Transferee", "Returning", "Graduated", "Inactive"];

function editViewScholar() {
    const id = document.getElementById("viewEditButton")?.dataset.studentId;
    const student = scholars.find(item => item.id === id);
    if (!student) return;
    const nameParts = String(student.name || "").split(",");
    const given = (nameParts[1] || "").trim().split(/\s+/);
    const fields = {viewSuffix: student.suffix || "", viewFirstName: given.shift() || "", viewMiddleName: given.join(" "), viewLastName: (nameParts[0] || "").trim(), viewEmail: student.email || "", viewPhone: student.phone || "", viewAddress: student.address || ""};
    Object.entries(fields).forEach(([elementId, value]) => {
        const element = document.getElementById(elementId);
        if (!element) return;
        if (elementId === "viewSuffix") {
            const select = document.getElementById("scholarSuffix").cloneNode(true);
            select.removeAttribute("id");
            select.dataset.viewEditField = elementId;
            select.setAttribute("aria-label", "Suffix");
            select.className = "w-full rounded-lg border bg-white px-2 py-1 font-bold dark:border-slate-700 dark:bg-slate-800";
            if (value && !Array.from(select.options).some(option => option.value === value)) {
                select.add(new Option(value, value));
            }
            select.value = value;
            element.replaceChildren(select);
            return;
        }
        element.innerHTML = `<input type="${elementId === "viewEmail" ? "email" : elementId === "viewPhone" ? "tel" : "text"}" aria-label="${element.previousElementSibling.textContent}" data-view-edit-field="${elementId}" value="${escapeHtml(value)}" class="w-full rounded-lg border bg-white px-2 py-1 font-bold dark:border-slate-700 dark:bg-slate-800">`;
        const input = element.firstElementChild;
        const format = {viewEmail: formatScholarEmail, viewPhone: formatScholarPhone}[elementId];
        if (format) {
            input.value = format(input.value);
            input.addEventListener("input", event => {
                if (event.isComposing || event.inputType?.startsWith("delete")) return;
                const formatted = format(input.value);
                if (formatted !== input.value) input.value = formatted;
            });
        }
    });
    const select = document.createElement("select");
    select.dataset.viewEditField = "viewEnrollmentStatus";
    select.setAttribute("aria-label", "Enrollment status");
    select.className = "w-full rounded-lg border px-2 py-1 dark:border-slate-700 dark:bg-slate-800";
    select.append(new Option("Not recorded", ""), ...enrollmentStatuses.map(status => new Option(status, status)));
    select.value = student.enrollmentStatus || "";
    document.getElementById("viewEnrollmentStatus").replaceChildren(select);
    document.getElementById("viewEditButton")?.classList.add("hidden");
    const actions = document.getElementById("viewEditActions");
    if (actions) { actions.classList.remove("hidden"); actions.classList.add("flex"); }
}

function cancelViewEdit() {
    const id = document.getElementById("viewEditButton")?.dataset.studentId;
    if (id) openViewModal(id);
}

async function saveViewEdit() {
    const id = document.getElementById("viewEditButton")?.dataset.studentId;
    const student = scholars.find(item => item.id === id);
    if (!student) return;
    const value = field => document.querySelector(`[data-view-edit-field="${field}"]`)?.value.trim() || "";
    const first = value("viewFirstName"), middle = value("viewMiddleName"), last = value("viewLastName");
    const email = formatScholarEmail(value("viewEmail"));
    const phone = formatScholarPhone(value("viewPhone"));
    const address = value("viewAddress");
    const enrollmentStatus = value("viewEnrollmentStatus");
    if (email && !document.querySelector('[data-view-edit-field="viewEmail"]').checkValidity()) { showToast("Enter a valid email address."); return; }
    if (!first || !last) { showToast("Enter a valid name."); return; }
    try {
        const name = `${last}, ${first}${middle ? ` ${middle}` : ""}`;
        await requestRecords({action: "edit-scholar", id, name, suffix: value("viewSuffix"), email, phone, address, enrollmentStatus, scholarship: scholarshipNames(student), status: student.status}, {...student, name, email, phone, address, enrollmentStatus});
        closeViewModal();
        showToast("Student details saved.");
    } catch (error) { showToast(error.message); }
}

function renderViewTermTabs(student, history) {
    const picker = document.getElementById("viewHistoryPeriod");
    const current = scholarPeriod(student, history);
    const order = {"1st Semester": 1, "2nd Semester": 2, "Summer": 3};
    const periods = new Map();
    for (const row of [current, ...history]) {
        const year = normalizeSchoolYear(row.year);
        const term = row.semester || "";
        if (!year && !term) continue;
        const key = JSON.stringify([year, term]);
        periods.set(key, {year, term});
    }
    const sorted = [...periods].sort(([, a], [, b]) =>
        b.year.localeCompare(a.year) || (order[b.term] || 0) - (order[a.term] || 0));
    picker.replaceChildren(...sorted.map(([key, {year, term}]) =>
        new Option([year, term].filter(Boolean).join(" · "), key)));
    if (!sorted.length) picker.append(new Option("No recorded periods", ""));
    picker.disabled = !sorted.length;
    picker.dataset.paymentHistory = "";
    picker.onchange = () => showViewHistoryPeriod(student, history, periods.get(picker.value), current, order);
    picker.onchange();
}

function showViewHistoryPeriod(student, history, period, current, order) {
    const details = document.getElementById("viewTermDetails");
    const isCurrent = !period || (period.year === current.year && period.term === current.semester);
    const rows = period ? history.filter(row => normalizeSchoolYear(row.year) === period.year &&
        (row.semester || "") === period.term) : [];

    const names = rows.length ? [...new Set(rows.flatMap(row => row.scholarships || []))]
        : isCurrent ? scholarshipNames(student) : [];
    const firstRecorded = rows.length ? [normalizeSchoolYear(rows[0].year), rows[0].semester] : isCurrent ? [current.year, current.semester] : [];
    document.getElementById("viewFirstRecorded").textContent = firstRecorded.filter(Boolean).join(" \u00b7 ") || "No record for this period";
    const statusFor = name => {
        if (!["TES", "TDP"].includes(name)) return "Approved";
        const source = rows.find(row => row.scholarships?.includes(name));
        return source?.awardDetails?.[name]?.status || source?.status ||
            (isCurrent && scholarshipNames(student).includes(name) ? student.status : "Status not recorded");
    };
    const decision = document.getElementById("scholarDecision");
    if (decision) {
        decision.dataset.studentId = student.id;
        const pendingGrant = scholarshipNames(student).find(name => ["TES", "TDP"].includes(name));
        decision.classList.toggle("hidden", !(isCurrent && pendingGrant && student.status === "Pending"));
        decision.querySelector("button").textContent = pendingGrant ? "Mark " + pendingGrant + " received" : "Mark external scholarship received";
    }
    const catalog = new Map((window.scholarshipCatalog || []).map(entry => [entry[0], entry]));
    const awards = names.map(name => {
        const first = history.filter(row => row.year && row.semester && row.scholarships?.includes(name))
            .sort((a, b) => a.year.localeCompare(b.year) || (order[a.semester] || 99) - (order[b.semester] || 99))[0];
        const term = first ? `${first.year} · ${first.semester}` : "Term unavailable";
        const type = ["TES", "TDP"].includes(name) ? "External"
            : /^(District|Provincial|International)/i.test(name) ? "Athletic" : "Internal";
        const award = rows.find(row => Object.hasOwn(row.awardDetails || {}, name))?.awardDetails[name];
        const item = catalog.get(name);
        const status = statusFor(name);
        const fees = String(award?.coverage || item?.[3] || "").split(/\s*[,·+]\s*/).filter(Boolean);
        return `<li>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span><span class="text-slate-500">${type}:</span> <b>${escapeHtml(name)}</b></span>
                ${scholarStatus(status)}
            </div>
            <div class="mt-1 text-xs text-slate-500">First recorded: ${escapeHtml(term)}</div>
            <div class="mt-1 text-xs">Coverage: ${escapeHtml(fees.join(" · ") || "Not recorded")}</div>
            ${award?.benefit ? `<div class="mt-1 text-xs">Benefit: ${escapeHtml(award.benefit)}</div>` : ""}
        </li>`;
    }).join("");
    details.innerHTML = `<div class="rounded-2xl border bg-white p-4 text-sm shadow-sm dark:border-slate-700 dark:bg-slate-900">
        <h3 class="font-bold">Scholarship summary</h3>
        ${awards ? `<ul class="mt-3 space-y-3">${awards}</ul>` : '<p class="mt-3 text-slate-500">No scholarships recorded for this term.</p>'}
        <dl class="mt-3 space-y-2 border-t pt-3 text-xs dark:border-slate-700">

            ${names.some(name => ["TES", "TDP"].includes(name) && statusFor(name) === "Approved")
                ? '<div class="flex justify-between gap-3"><dt>Authorization</dt><dd class="font-semibold text-emerald-700 dark:text-emerald-300">Disbursement authorized</dd></div>' : ""}
        </dl>
    </div>`;
    const assessment = document.getElementById("viewPaymentAssessment");
    const discounts = assessmentDiscounts(names, rows, catalog);
    const saved = rows.find(row => row.paymentAssessment?.length)?.paymentAssessment;
    assessment.innerHTML = period ? paymentAssessment(saved || window.assessmentFees, discounts, !saved) : "";
}

function exportStudentRecords(matches, historyById) {
    const catalog = new Map((window.scholarshipCatalog || []).map(entry => [entry[0], entry]));
    const fields = {
        "Student name": ({scholar}) => scholar.name,
        "Student ID": ({scholar}) => scholar.id,
        "Phone number": ({scholar}) => scholar.phone,
        "Email": ({scholar}) => scholar.email,
        "Address": ({scholar}) => scholar.address,
        "College / year": ({scholar}) => scholar.course,
        "School year": ({year}) => year,
        "Semester": ({semester}) => semester,
        "Scholarships": ({scholar}) => scholarshipNames(scholar).join(", "),
        "Scholarship status": ({scholar}) => scholar.status,
        "Assessment summary": ({scholar, year, semester}) => {
            if (!year || !semester) return "";
            const rows = (historyById.get(scholar.id) || []).filter(row =>
                normalizeSchoolYear(row.year) === year && row.semester === semester);
            const saved = rows.find(row => row.paymentAssessment?.length)?.paymentAssessment;
            const names = rows.length ? [...new Set(rows.flatMap(row => row.scholarships || []))] : scholarshipNames(scholar);
            const lines = applyAssessmentDiscounts(saved || window.assessmentFees || [], assessmentDiscounts(names, rows, catalog));
            if (!lines.length) return "";
            const fee = lines.reduce((sum, line) => sum + line.fee, 0);
            const paid = lines.reduce((sum, line) => sum + line.paid, 0);
            const adjustment = lines.reduce((sum, line) => sum + line.adjustment, 0);
            const money = cents => (cents / 100).toFixed(2);
            return `${saved ? "Recorded" : "Reference estimate"} (PHP) | Fees: ${money(fee)} | Discount: ${money(-adjustment)} | Paid: ${money(paid)} | Balance: ${money(fee + adjustment - paid)}`;
        }
    };
    const labels = Object.keys(fields);
    openExportDialog({
        title: "student records",
        summary: `${matches.length} matching records across all pages.`,
        fields: labels,
        format: "Excel (.xlsx)",
        download(columns) {
            const selected = columns.map(index => labels[index]);
            const rows = matches.map(entry => selected.map(label => fields[label](entry) ?? ""));
            downloadScholarshipRoster([selected, ...rows], "student-records");
        }
    });
}

function assessmentDiscounts(names, rows, catalog) {
    return names.flatMap(name => {
        const item = catalog.get(name);
        if (scholarshipGroup(item || [name, ""]) === "External") return [];
        const snapshot = rows.find(row => row.awardDetails?.[name])?.awardDetails[name];
        const rate = scholarshipPercentage(snapshot?.benefit || item?.[4]);
        const coverage = String(snapshot?.coverage || item?.[3] || "").split(/\s*[,?+;]\s*/).map(assessmentFeeKey);
        return rate ? [{rate, coverage}] : [];
    });
}

function assessmentFeeKey(value) {
    const key = String(value).toLowerCase().replace(/[^a-z0-9]/g, "");
    const aliases = {
        tuitionfee: "tuition", tuitionfees: "tuition",
        miscellaneousfee: "miscellaneous", miscellaneousfees: "miscellaneous", miscellanous: "miscellaneous", misc: "miscellaneous",
        labfees: "laboratoryfee", labfee: "laboratoryfee", laboratoryfees: "laboratoryfee",
        labperunit: "labperhour", laboratoryperunit: "labperhour", laboratoryperhour: "labperhour",
        otherfee: "otherfees"
    };
    return aliases[key] || key;
}

function applyAssessmentDiscounts(lines, discounts) {
    const subtotals = new Map();
    return lines.map(line => {
        const category = assessmentFeeKey(line.category);
        const fee = assessmentFeeKey(line.name);
        const laboratory = ["laboratoryfee", "labperhour"].includes(category);
        const rate = Math.min(100, discounts.reduce((total, discount) =>
            discount.coverage.some(key => key && (key === category || key === fee || (laboratory && key === "laboratory")))
                ? total + discount.rate : total, 0));
        const group = category + ":" + rate;
        const previous = subtotals.get(group) || 0;
        const current = previous + line.fee;
        subtotals.set(group, current);
        const adjustment = Math.round(previous * rate / 100) - Math.round(current * rate / 100);
        return {...line, adjustment};
    });
}

function paymentAssessment(lines, discounts, usesReference) {
    lines = applyAssessmentDiscounts(lines, discounts);
    const money = cents => new Intl.NumberFormat("en-PH", {style: "currency", currency: "PHP"}).format(cents / 100);
    const groups = new Map();
    for (const line of lines) {
        if (!groups.has(line.category)) groups.set(line.category, []);
        groups.get(line.category).push(line);
    }
    const totals = items => items.reduce((sum, line) => [sum[0] + line.fee, sum[1] + line.paid, sum[2] + line.adjustment], [0, 0, 0]);
    const [fee, paid, adjustment] = totals(lines);
    if (!lines.length) return '<p class="py-4">No fees recorded for this semester.</p>';
    const balance = fee + adjustment - paid;
    const summary = [["Original fees", fee], ["Scholarship discount", -adjustment], ["Payments", paid]];
    const headers = ["Fee / installment", "Original fee", "Discount", "Paid", "Balance"];
    const display = [...groups].map(([category, items]) => {
        const [original, payments, change] = totals(items);
        const cells = values => values.map(value => `<td class="whitespace-nowrap border border-white px-3 py-2 text-right dark:border-slate-700">${money(value)}</td>`).join("");
        return `<details class="group border-t dark:border-slate-700">
            <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-4 py-3 hover:bg-slate-50 focus-visible:outline-offset-[-3px] dark:hover:bg-slate-800 sm:px-5">
                <span class="min-w-0 flex-1"><strong class="block text-sm">${escapeHtml(category)}</strong>
                    <small class="text-slate-600 dark:text-slate-300">${items.length} fee ${items.length === 1 ? "entry" : "entries"}</small></span>
                <span class="text-sm font-bold tabular-nums">${money(original + change - payments)}</span>
                <span aria-hidden="true" class="mr-1 h-2 w-2 rotate-45 border-b-2 border-r-2 text-slate-500 group-open:rotate-[225deg]"></span>
            </summary>
            <div class="overflow-x-auto border-t dark:border-slate-700"><table aria-label="${escapeHtml(category)} fee breakdown" class="w-full border-collapse text-sm tabular-nums">
                <thead class="bg-blue-950 text-white dark:bg-blue-950"><tr>${headers.map((label, index) => `<th scope="col" class="border border-blue-800 px-3 py-2.5 ${index ? "text-right" : "text-left"}">${label}</th>`).join("")}</tr></thead>
                <tbody>${items.map((line, index) => `<tr class="${index % 2 === 0 ? "bg-indigo-200 dark:bg-indigo-950/60" : "bg-white dark:bg-slate-900"}"><th scope="row" class="border border-white px-3 py-2 text-left font-medium dark:border-slate-700">${escapeHtml(line.name)}${line.note ? `<small class="block font-normal">${escapeHtml(line.note)}</small>` : ""}</th>${cells([line.fee, -line.adjustment, line.paid, line.fee + line.adjustment - line.paid])}</tr>`).join("")}</tbody>
                <tfoot><tr class="bg-indigo-200 font-bold dark:bg-indigo-950/80"><th scope="row" class="border border-white px-3 py-2 text-left dark:border-slate-700">Total</th>${cells([original, -change, payments, original + change - payments])}</tr></tfoot>
            </table></div>
        </details>`;
    }).join("");
    return `<section class="mt-4 space-y-4">
        <div class="grid overflow-hidden rounded-2xl border bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900 md:grid-cols-[1fr_1.6fr]">
            <div class="bg-slate-50 p-5 dark:bg-slate-800">
                <h4 class="text-sm font-semibold">${usesReference ? "Estimated balance" : "Outstanding balance"}</h4>
                <p class="mt-1 text-3xl font-bold tracking-tight text-dyci-blue tabular-nums dark:text-white">${money(balance)}</p>
                ${usesReference ? '<p class="mt-2 text-xs text-slate-600 dark:text-slate-300">Reference fee schedule · No payments recorded for this semester.</p>' : ""}
            </div>
            <dl class="grid content-center gap-3 p-5 sm:grid-cols-3 md:gap-4">${summary.map(([label, amount]) => `<div class="flex items-baseline justify-between gap-2 sm:block"><dt class="text-sm text-slate-600 dark:text-slate-300">${label}</dt><dd class="font-bold tabular-nums sm:mt-1">${money(amount)}</dd></div>`).join("")}</dl>
        </div>
        <div class="overflow-hidden rounded-2xl border bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h5 class="px-4 py-4 font-bold sm:px-5">Balance by fee category</h5>
            ${display}
        </div>
    </section>`;
}

async function decideScholar(status) {
    const controls = document.getElementById("scholarDecision");
    const id = controls.dataset.studentId;
    const buttons = [...controls.querySelectorAll("button")];
    if (buttons.some(button => button.disabled)) return;
    buttons.forEach(button => button.disabled = true);
    try {
        const student = scholars.find(scholar => scholar.id === id);
        await requestRecords({action: "decide-scholar", id, status}, student && {...student, status});
        if (!document.getElementById("viewModal").classList.contains("hidden") &&
            controls.dataset.studentId === id) openViewModal(id);
        showToast("External scholarship marked received.");
    } catch (error) {
        showToast(error.message);
    } finally {
        buttons.forEach(button => button.disabled = false);
    }
}

function closeViewModal() {
    const modal = document.getElementById("viewModal");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

function completedFinalRenewalTerm(student, history, year, semester) {
    const termKey = (y, sem) => Number(String(y || "").slice(0,4)) * 10 + (sem === "2nd Semester" ? 2 : 1);
    const target = termKey(year, semester);
    return [...history, {year:student.period,semester:student.semester,course:student.course}].some(row =>
        row.semester === "2nd Semester" && /\b4th Year\s*$/i.test(row.course || student.course || "") &&
        Number(String(row.year || "").slice(0,4)) > 0 && termKey(row.year,row.semester) < target);
}

function enrolledRenewalIds(form) {
    const yearKey = year => String(year || "").replace(/[^0-9]/g, "");
    const year = yearKey(form.elements.year.value);
    const semester = form.elements.semester.value;
    const sameTerm = (y, term) => year && yearKey(y) === year && term === semester;
    const ids = new Set();
    for (const s of scholars) {
        if (["Graduated", "Inactive"].includes(s.enrollmentStatus) || completedFinalRenewalTerm(s, discountHistory.filter(row => row.id === s.id), form.elements.year.value, semester)) ids.add(s.id);
        if (scholarshipNames(s).length && sameTerm(s.period, s.semester)) ids.add(s.id);
    }
    for (const row of discountHistory) if (sameTerm(row.year, row.semester)) ids.add(row.id);
    for (const row of renewals) if (sameTerm(row.school_year, row.semester)) ids.add(row.student_id);
    return ids;
}

function updateRenewalScholarshipOptions(selects, catalog) {
    const byName = new Map(catalog.map(item => [item[0], item]));
    const picked = selects.flatMap(select => Array.from(select.selectedOptions)).find(option =>
        option.dataset.wasSelected === "false" && isFullInternal(byName.get(option.value)));
    if (picked) {
        const removed = [];
        for (const select of selects) {
            for (const option of Array.from(select.selectedOptions)) {
                const item = byName.get(option.value);
                if (option === picked || !item || scholarshipGroup(item) === "External") continue;
                removed.push(option.value);
                if (select.multiple) option.selected = false;
                else select.value = "";
            }
        }
        if (removed.length) showToast("Replaced: " + removed.join(", "));
    }
    const selected = new Set(selects.flatMap(select => Array.from(select.selectedOptions, opt => opt.value)));
    const chosen = catalog.filter(item => selected.has(item[0]));
    for (const select of selects) {
        for (const option of select.options) {
            const item = byName.get(option.value);
            if (!item) continue;
            const other = chosen.filter(entry => entry[0] !== item[0] &&
                (select.multiple || !Array.from(select.selectedOptions).some(opt => opt.value === entry[0])));
            option.disabled = !option.selected && scholarshipConflicts(item, other);
            option.dataset.wasSelected = String(option.selected);
        }
    }
}

function reviewRenewalStudents(form, enrolled) {
    const panel = document.getElementById("renewalStudentReview");
    const ids = new Set(form.elements.students.value.split(/\r?\n/).map(id => id.trim()).filter(Boolean));
    for (const row of [...panel.children]) {
        if (!ids.has(row.dataset.id) || enrolled.has(row.dataset.id)) row.remove();
    }
    const existing = new Set([...panel.children].map(row => row.dataset.id));
    const catalog = (window.scholarshipCatalog || []).filter(item => !item[6]);
    for (const id of ids) {
        if (existing.has(id) || enrolled.has(id)) continue;
        const student = scholars.find(item => item.id === id);
        if (!student) continue;
        const row = document.createElement("details");
        row.dataset.id = id;
        row.className = "rounded-xl border bg-white p-3 dark:border-slate-700 dark:bg-slate-900";
        const summary = document.createElement("summary");
        summary.className = "cursor-pointer text-sm font-semibold";
        summary.textContent = displayScholarName(student.name, student.suffix) + " | " + id;
        row.append(summary);
        const current = document.createElement("p");
        current.className = "my-2 text-xs text-slate-500";
        current.textContent = "Profile scholarships: " + (student.scholarship || []).join(", ");
        row.append(current);
        const label = document.createElement("label");
        const custom = document.createElement("input");
        custom.type = "checkbox";
        label.append(custom, " Choose scholarships for this student");
        const fields = document.createElement("fieldset");
        fields.className = "mt-3 grid gap-3 sm:grid-cols-3";
        fields.disabled = true;
        custom.addEventListener("change", () => { fields.disabled = !custom.checked; });
        for (const group of ["External", "Internal", "Athletic"]) {
            const field = document.createElement("label");
            field.className = "text-xs font-semibold";
            field.textContent = group;
            const select = document.createElement("select");
            select.className = "mt-1 block w-full rounded-lg border px-2 py-2 text-sm dark:bg-slate-900";
            select.add(new Option("None", ""));
            for (const [name, category] of catalog) {
                const kind = scholarshipGroup([name, category]);
                if (kind === group) select.add(new Option(name, name, false, (student.scholarship || []).includes(name)));
            }
            field.append(select);
            fields.append(field);
        }
        const update = () => updateRenewalScholarshipOptions([...fields.querySelectorAll("select")], catalog);
        fields.addEventListener("change", update);
        update();
        row.append(label, fields);
        panel.append(row);
    }
}

function renderRenewalStudentMatches() {
    const awards = document.getElementById("renewalAwards");
    if (awards) {
        const names = (window.scholarshipCatalog || []).filter(item => !item[6]).map(item => item[0]);
        const signature = JSON.stringify(names);
        if (awards.dataset.options !== signature) {
            const selected = new Set(Array.from(awards.selectedOptions, option => option.value));
            awards.replaceChildren(...names.map(name => new Option(name, name, false, selected.has(name))));
            awards.dataset.options = signature;
            awards.onchange = () => updateRenewalScholarshipOptions([awards], window.scholarshipCatalog || []);
            awards.onchange();
        }
    }
    const search = document.getElementById("renewalStudentSearch");
    const output = document.getElementById("renewalStudentMatches");
    if (!search || !output) return;
    const enrolled = enrolledRenewalIds(search.form);
    reviewRenewalStudents(search.form, enrolled);
    renderImportedRenewalReview(search.form, enrolled);
    const query = search.value.trim().toLowerCase();
    output.replaceChildren();
    if (query.length === 1) return;
    const idQuery = /^\d{1,4}(?:[\s-]*[\dx*]*)?$/i.test(query);
    const idPrefix = query.replace(/[\s-]/g, "").replace(/[x*]+$/i, "");
    const normalizeName = name => String(name || "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
    const words = normalizeName(query).split(/[\s,]+/).filter(Boolean);
    const matches = scholars.filter(student => !enrolled.has(student.id) && (idQuery
        ? String(student.id).replace(/-/g, "").startsWith(idPrefix)
        : words.every(word => normalizeName(student.name).includes(word))));
    const ids = search.form.elements.namedItem("students");
    const selected = new Set(ids.value.split(/\r?\n/).map(id => id.trim()).filter(Boolean));
    const eligible = matches.filter(student => /^\d{4}-\d{5}$/.test(student.id) && !selected.has(student.id));
    const batch = eligible.slice(0, Math.max(0, 500 - selected.size));
    const bulk = document.createElement("button");
    bulk.type = "button";
    bulk.className = "rounded-lg border px-3 py-2 font-semibold disabled:opacity-60 dark:border-slate-700";
    bulk.disabled = !batch.length;
    bulk.textContent = `Add ${batch.length} ${query ? "matching" : "eligible"} students`;
    bulk.addEventListener("click", () => {
        ids.value = [...selected, ...batch.map(student => student.id)].join("\n");
        renderRenewalStudentMatches();
        document.getElementById("renewalStudentSearch").focus();
    });
    output.append(bulk);
    const summary = document.createElement("p");
    summary.className = "text-xs text-slate-500";
    summary.textContent = `${selected.size} of 500 selected. ${eligible.length} eligible students available to add.`;
    output.append(summary);
    if (!query) return;
    for (const student of matches.slice(0, 25)) {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "block w-full rounded-lg border px-3 py-2 text-left hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:hover:bg-slate-800";
        button.dataset.click = "addRenewalStudent";
        button.dataset.studentId = student.id;
        button.disabled = selected.has(student.id) || !/^\d{4}-\d{5}$/.test(student.id);
        button.textContent = `${student.id} · ${displayScholarName(student.name, student.suffix)}${selected.has(student.id) ? " · Added" : button.disabled ? " · Unsupported ID format" : ""}`;
        output.append(button);
    }
}

function renderImportedRenewalReview(form, assigned) {
    const output = document.getElementById("renewalImportReview");
    const count = document.getElementById("renewalImportReviewCount");
    const year = normalizeSchoolYear(form.elements.year.value);
    const semester = form.elements.semester.value;
    const selected = new Set(form.elements.students.value.split(/\r?\n/).map(id => id.trim()));
    const awaiting = scholars.filter(student => {
        const enrollment = student.verifiedEnrollment;
        return enrollment?.source === "Enrollment export" &&
            normalizeSchoolYear(enrollment.year) === year && enrollment.semester === semester &&
            !assigned.has(student.id);
    }).sort((a, b) => a.name.localeCompare(b.name));
    count.textContent = awaiting.length ? `${awaiting.length} imported students need scholarships for this term.`
        : "No imported students need scholarships for this term.";
    output.replaceChildren(...awaiting.map(student => {
        const button = document.createElement("button");
        button.type = "button";
        button.className = "block w-full rounded-lg border px-3 py-2 text-left text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800";
        button.dataset.click = "addRenewalStudent";
        button.dataset.reviewImport = "true";
        button.dataset.studentId = student.id;
        button.textContent = displayScholarName(student.name, student.suffix) + " (" + student.id + ") - " +
            (selected.has(student.id) ? "Continue assigning" : "Assign scholarships");
        return button;
    }));
}

function addRenewalStudent(button) {
    if (enrolledRenewalIds(button.form).has(button.dataset.studentId)) return;
    const ids = button.form.elements.namedItem("students");
    const selected = ids.value.split(/\r?\n/).map(id => id.trim()).filter(Boolean);
    if (!selected.includes(button.dataset.studentId)) ids.value = [...selected, button.dataset.studentId].join("\n");
    renderRenewalStudentMatches();
    if (button.dataset.reviewImport) {
        const row = [...document.querySelectorAll("#renewalStudentReview details")]
            .find(item => item.dataset.id === button.dataset.studentId);
        if (row) {
            row.open = true;
            const custom = row.querySelector('input[type="checkbox"]');
            if (custom && !custom.checked) custom.click();
            row.querySelector("select")?.focus();
            return;
        }
    }
    document.getElementById("renewalStudentSearch").focus();
}

async function submitEnrollmentRenewals(event) {
    event.preventDefault();
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');
    if (button.disabled) return;
    const data = new FormData(form);
    const studentIds = String(data.get("students") || "").trim().split(/\r?\n/).map(line => line.trim()).filter(Boolean);
    if (studentIds.length > 500) {
        showToast("Select up to 500 students per batch.");
        return;
    }
    const enrolled = enrolledRenewalIds(form);
    const duplicates = studentIds.filter(id => enrolled.has(id));
    if (duplicates.length) {
        showToast("Already enrolled for this term: " + duplicates.join(", "));
        return;
    }
    const studentAwards = {};
    for (const row of form.querySelectorAll("#renewalStudentReview details")) {
        if (!row.querySelector("input").checked) continue;
        const names = [...row.querySelectorAll("select")].map(select => select.value).filter(Boolean);
        if (!names.length) {
            row.open = true;
            row.querySelector("select").focus();
            showToast("Choose a scholarship for " + row.dataset.id + ".");
            return;
        }
        studentAwards[row.dataset.id] = names;
    }
    const file = data.get("roster");
    const awardDecision = data.get("awardDecision") || (file?.name ? "" : "keep");
    const replacementAwards = data.getAll("renewalAwards");
    if (awardDecision && (file?.name || !studentIds.length || (awardDecision === "change" && !replacementAwards.length))) {
        showToast("Add students manually and choose replacement scholarships if changing them.");
        return;
    }
    if (file?.name && (studentIds.length || file.size > 256000 || !/\.(csv|json)$/i.test(file.name))) {
        showToast("Choose one CSV or JSON roster under 250 KB and leave the manual ID field empty.");
        return;
    }
    const output = document.getElementById("enrollmentRenewalResult");
    button.disabled = true;
    output.textContent = "Checking enrollment and scholarship rules…";
    try {
        const records = await requestRecords({
            action: "renew-enrolled", year: data.get("year"), semester: data.get("semester"),
            studentIds, studentAwards, verified: data.has("verified"), awardDecision, replacementAwards,
            ...(file?.name ? {roster: await file.text(), rosterFormat: file.name.split(".").pop().toLowerCase()} : {})
        });
        const result = records.renewalSummary;
        if (file?.name) form.elements.roster.value = "";
        const confirmed = enrolledRenewalIds(form);
        form.elements.students.value = studentIds.filter(id => !confirmed.has(id)).join("\n");
        renderRenewalStudentMatches();
        const summary = document.createElement("p");
        summary.textContent = `${result.regular} Regular enrollments confirmed · ${result.newStudents ?? 0} new profiles ? ${result.updatedProfiles ?? 0} profiles updated · ${result.created} assignments created · ${result.alreadyPresent} already have a term record · ${result.review.length} need review`;
        const list = document.createElement("ul");
        list.className = "mt-2 max-h-48 list-disc overflow-auto pl-5";
        for (const message of result.review) {
            const item = document.createElement("li");
            item.textContent = message;
            list.append(item);
        }
        output.replaceChildren(summary, list);
    } catch (error) {
        output.textContent = error.message;
    } finally {
        button.disabled = false;
    }
}

function renderRenewalQueue() {
    const tbody = document.getElementById("renewalQueueRows");
    if (!tbody) return;
    const pendingTotal = renewals.filter(r => r.status === "Pending").length;
    const badge = document.getElementById("renewalPendingBadge");
    if (badge) badge.textContent = `${pendingTotal} pending`;

    const years = [...new Set(renewals.map(r => r.school_year).filter(Boolean))].sort().reverse();
    const year = updateSelectOptions("renewalQueueYear", "All years", years);
    const semester = document.getElementById("renewalQueueSemester")?.value || "";
    const status = document.getElementById("renewalQueueStatus")?.value ?? "Pending";
    const query = (document.getElementById("renewalQueueSearch")?.value || "").trim().toLowerCase();

    const matches = renewals.filter(r =>
        (!year || r.school_year === year) &&
        (!semester || r.semester === semester) &&
        (!status || r.status === status) &&
        [r.student_name, r.student_id, r.scholarship, r.school_year, r.semester].join(" ").toLowerCase().includes(query)
    );
    const page = tablePage("renewalPagination", matches, [year, semester, status, query], renderRenewalQueue);
    tbody.innerHTML = page.length ? page.map(r => `<tr class="border-t dark:border-slate-800">
        <td class="px-3 py-2.5"><b class="block">${escapeHtml(r.student_name)}</b><span class="tabular-nums text-xs text-slate-500">${escapeHtml(r.student_id)}</span></td>
        <td class="px-3 py-2.5 font-semibold text-dyci-blue dark:text-blue-300">${escapeHtml(r.scholarship)}</td>
        <td class="px-3 py-2.5 whitespace-nowrap"><span class="block tabular-nums">${escapeHtml(r.school_year)}</span><span class="text-xs text-slate-500">${escapeHtml(r.semester)}</span></td>
        <td class="px-3 py-2.5">${scholarStatus(r.status)}</td>
        <td class="px-3 py-2.5">${r.status === "Pending" ? `<div class="flex flex-wrap gap-2">
            <button type="button" data-click="decideRenewal" data-renewal-id="${r.id}" data-status="Received" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-800 disabled:opacity-60">Mark received</button>
        </div>` : `<span class="text-xs tabular-nums text-slate-500">${escapeHtml(formatPhilippineTime(r.updated))}</span>`}</td>
    </tr>`).join("") : '<tr><td colspan="5" class="p-6 text-center text-slate-500">No renewal records match these filters.</td></tr>';
}

async function decideRenewal(id, status) {
    try {
        await requestRecords({action: "decide-renewal", id, status});
        showToast(status === "Received" ? "Scholarship marked received." : "Renewal marked not approved.");
    } catch (error) {
        showToast(error.message);
    }
}
