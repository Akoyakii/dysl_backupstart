let scholarshipBarChart = null, scholarshipLineChart = null, departmentTrendChart = null;
let dashboardStatusChart = null, dashboardUsageChart = null;
let dashboardDeptChart = null, dashboardCoverageChart = null;
let dashboardChartDetails = {};

const SCHOLARSHIP_CODE_DESCRIPTIONS = {
    "DISSF": "Discounted In-house Student Scholarship Fund",
    "TES": "Tertiary Education Subsidy",
    "TDP": "Tulong Dunong Program",
    "AUTH": "Authorization-based scholarship",
    "ENT": "Entrance Scholarship",
    "EMP": "Employee Dependent Discount",
    "DYH": "Dr. Yanga Hospital Dependent Discount",
    "SA": "Student Assistant Program",
    "PWD": "Person With Disability discount",
    "DISTRICT": "District-level competition award",
    "PROVINCIAL": "Provincial-level competition award",
    "INTERNATIONAL": "International-level competition award",
};

function scholarshipCodeDescription(name) {
    const code = name.replace(/\s*\d.*$/, "").replace(/\s*[—–-]\s*.+$/, "").trim();
    return SCHOLARSHIP_CODE_DESCRIPTIONS[code] || "";
}

function renderDashboardMetrics() {

    const statuses = ["Approved", "Pending", "Received", "Not Approved"];
    const counts = new Map(statuses.map(status => [status, 0]));
    for (const {status} of scholars) {
        if (counts.has(status)) counts.set(status, counts.get(status) + 1);
    }
    const [approved, pending, received, rejected] = counts.values();
    const total = approved + pending + received + rejected;
    const usage = scholarshipUsageEntries(discountHistory, "").slice(0, 10);

    document.getElementById("dashboardStatusSummary").textContent = total
        ? `${approved} approved, ${pending} pending, ${received} received, ${rejected} not approved` : "No scholar decisions to show.";
    const chartAvailable = typeof Chart !== "undefined";
    document.getElementById("dashboardUsageSummary").textContent = usage.length
        ? (chartAvailable ? "Top ten programs by recorded scholarship assignments." : usage.map(([name, count]) => `${name} (${count})`).join(", "))
        : "No scholarship assignments to show.";

    // Department breakdown
    const deptCounts = Object.create(null);
    for (const s of scholars) {
        const dept = (s.course || "").replace(/\s*[·•–—-]\s*\d+(?:st|nd|rd|th)\s+Year$/i, "").trim() || "Unknown";
        deptCounts[dept] = (deptCounts[dept] || 0) + 1;
    }
    const deptEntries = Object.entries(deptCounts).sort((a, b) => b[1] - a[1]).slice(0, 10);
    document.getElementById("dashboardDeptSummary").textContent = deptEntries.length
        ? `${Object.keys(deptCounts).length} college${Object.keys(deptCounts).length === 1 ? "" : "s"} with scholars.`
        : "No scholars to show.";

    // Coverage breakdown
    const coverageCounts = Object.create(null);
    const catalog = new Map((window.scholarshipCatalog || []).map(s => [s[0], s[3]]));
    for (const row of discountHistory) {
        for (const name of row.scholarships) {
            const cov = catalog.get(name) || "Other";
            coverageCounts[cov] = (coverageCounts[cov] || 0) + 1;
        }
    }
    const coverageEntries = Object.entries(coverageCounts).sort((a, b) => b[1] - a[1]).slice(0, 10);
    document.getElementById("dashboardCoverageSummary").textContent = coverageEntries.length
        ? `${coverageEntries.reduce((n, [, c]) => n + c, 0)} availments across ${coverageEntries.length} coverage types.`
        : "No availment records to show.";

    if (!document.getElementById("dashboard").classList.contains("active")) return;

    dashboardChartDetails = {
        status: Object.fromEntries(statuses.map(status => [status, scholars.filter(s => s.status === status)])),
        usage: Object.fromEntries(usage.map(([name]) => [name, discountHistory.filter(row => (row.scholarships || []).includes(name))])),
        department: Object.fromEntries(deptEntries.map(([name]) => [name, scholars.filter(s => ((s.course || "").replace(/\s*[Â·â€¢â€“â€”—-]\s*\d+(?:st|nd|rd|th)\s+Year$/i, "").trim() || "Unknown") === name)])),
        coverage: Object.fromEntries(coverageEntries.map(([name]) => [name, discountHistory.filter(row => (row.scholarships || []).some(scholarship => (catalog.get(scholarship) || "Other") === name))]))
    };

    dashboardStatusChart?.destroy();
    dashboardUsageChart?.destroy();
    dashboardDeptChart?.destroy();
    dashboardCoverageChart?.destroy();
    dashboardStatusChart = dashboardUsageChart = dashboardDeptChart = dashboardCoverageChart = null;
    const statusPlot = document.getElementById("dashboardStatusPlot");
    const usagePlot = document.getElementById("dashboardUsagePlot");
    const deptPlot = document.getElementById("dashboardDeptPlot");
    const coveragePlot = document.getElementById("dashboardCoveragePlot");
    statusPlot.hidden = !chartAvailable || !total;
    usagePlot.hidden = !chartAvailable || !usage.length;
    deptPlot.hidden = !chartAvailable || !deptEntries.length;
    coveragePlot.hidden = !chartAvailable || !coverageEntries.length;
    const dark = document.documentElement.classList.contains("dark");
    const ticks = dark ? "#e7e7ea" : "#475569";
    const grid = dark ? "#39393f" : "#e2e8f0";
    const options = {responsive: true, maintainAspectRatio: false, onClick: (_event, elements, chart) => {
        if (!elements.length) return;
        const label = chart.data.labels[elements[0].index];
        const type = chart.canvas.id.replace("dashboard", "").replace("Chart", "").toLowerCase();
        openDashboardChartDetails(type === "dept" ? "department" : type, label);
    }, plugins: {legend: {display: false}}};
    const barOptions = (indexAxis = "y") => ({...options, indexAxis, scales: indexAxis === "x" ? {
        x: {grid: {display: false}, ticks: {color: ticks, autoSkip: false, maxRotation: 45, minRotation: 0, callback(value) {
            const name = this.getLabelForValue(value);
            return name.length > 18 ? name.slice(0, 17) + "\u2026" : name;
        }}},
        y: {beginAtZero: true, grid: {color: grid}, ticks: {color: ticks, precision: 0}}
    } : {
        x: {beginAtZero: true, grid: {color: grid}, ticks: {color: ticks, precision: 0}},
        y: {grid: {display: false}, ticks: {color: ticks, callback(value) {
            const name = this.getLabelForValue(value);
            return name.length > 20 ? name.slice(0, 19) + "\u2026" : name;
        }}}
    }});
    if (!statusPlot.hidden) {
        dashboardStatusChart = new Chart(document.getElementById("dashboardStatusChart"), {
            type: "doughnut",
            data: {
                labels: statuses,
                datasets: [{data: [approved, pending, received, rejected], backgroundColor: ["#15976f", "#d9a11b", "#2563eb", "#d95370"], borderWidth: 0}]
            },
            options: {...options, cutout: "65%", plugins: {legend: {display: true, position: "right",
                labels: {color: ticks, boxWidth: 12, padding: 10, font: {size: 12}}}}}
        });
    }
    if (!usagePlot.hidden) {
        dashboardUsageChart = new Chart(document.getElementById("dashboardUsageChart"), {
            type: "bar",
            data: {
                labels: usage.map(([name]) => name),
                datasets: [{label: "Assignments", data: usage.map(([, count]) => count), backgroundColor: dark ? "#fff" : "#1a3b9c", borderRadius: 4}]
            },
            options: barOptions("x")
        });
    }
    if (!deptPlot.hidden) {
        dashboardDeptChart = new Chart(document.getElementById("dashboardDeptChart"), {
            type: "bar",
            data: {
                labels: deptEntries.map(([name]) => name),
                datasets: [{label: "Scholars", data: deptEntries.map(([, count]) => count), backgroundColor: dark ? "#F4B925" : "#1A3B9C", borderRadius: 4}]
            },
            options: barOptions("x")
        });
    }
    if (!coveragePlot.hidden) {
        const colors = ["#1A3B9C", "#15976f", "#d9a11b", "#d95370", "#7c3aed", "#0891b2"];
        dashboardCoverageChart = new Chart(document.getElementById("dashboardCoverageChart"), {
            type: "doughnut",
            data: {
                labels: coverageEntries.map(([name]) => name),
                datasets: [{data: coverageEntries.map(([, count]) => count),
                    backgroundColor: dark ? colors.map(c => c + "cc") : colors, borderWidth: 0}]
            },
            options: {...options, cutout: "55%", plugins: {legend: {display: true, position: "right",
                labels: {color: ticks, boxWidth: 12, padding: 8, font: {size: 11}}}}}
        });
    }
}

function openDashboardChartDetails(type, label) {
    const rows = dashboardChartDetails[type]?.[label] || [];
    const dialog = document.getElementById("dashboardChartDialog");
    if (!dialog) return;
    document.getElementById("dashboardChartDialogTitle").textContent = label;
    document.getElementById("dashboardChartDialogSummary").textContent = `${rows.length} matching record${rows.length === 1 ? "" : "s"}`;
    const body = document.getElementById("dashboardChartDialogBody");
    body.innerHTML = rows.length ? `<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr class="border-b text-xs uppercase tracking-wide text-slate-500"><th class="px-3 py-2">Student</th><th class="px-3 py-2">Student ID</th><th class="px-3 py-2">Course / year</th><th class="px-3 py-2">School year</th><th class="px-3 py-2">Semester</th></tr></thead><tbody>${rows.map(row => `<tr class="border-b border-slate-100 dark:border-slate-800"><td class="px-3 py-2 font-semibold">${escapeHtml(row.name || row.student_name || "—")}</td><td class="px-3 py-2">${escapeHtml(row.id || row.student_id || "—")}</td><td class="px-3 py-2">${escapeHtml(row.course || "—")}</td><td class="px-3 py-2">${escapeHtml(row.year || row.school_year || "—")}</td><td class="px-3 py-2">${escapeHtml(row.semester || "—")}</td></tr>`).join("")}</tbody></table></div>` : `<p class="py-8 text-center text-sm text-slate-500">No matching details found.</p>`;
    dialog.showModal();
}

function populateAnalyticsFilters(){
    const years = [...new Set(discountHistory.map(x => x.year))].sort();
    const year = document.getElementById("analyticsYear");
    
    if (year) updateSelectOptions("analyticsYear", "All School Years", years);
    const catalog = window.scholarshipCatalog || [];
    updateSelectOptions("analyticsScholarship", "All Scholarships", catalog.map(item => item[0]));
}

function getFilteredHistory(){
    const y = document.getElementById("analyticsYear")?.value || "All";
    const sem = document.getElementById("analyticsSemester")?.value || "All";
    const sch = document.getElementById("analyticsScholarship")?.value || "";
    
    return discountHistory.filter(r => 
        (y === "All" || r.year === y) && 
        (sem === "All" || r.semester === sem) && 
        (!sch || r.scholarships.includes(sch))
    );
}

function scholarshipUsageEntries(rows, selectedScholarship) {
    const usage = Object.create(null);
    rows.forEach(row => row.scholarships.forEach(name => {
        if (!selectedScholarship || name === selectedScholarship) usage[name] = (usage[name] || 0) + 1;
    }));
    return Object.entries(usage).sort((a, b) => b[1] - a[1]);
}

function exportScholarshipUsage() {
    const name = document.getElementById("scholarshipUsageHeading").textContent;
    const students = scholarshipUsageRoster(name);
    if (!students.length) return;
    const fields = ["Scholarship", "Student ID", "Student name", "Course / year", "School year", "Semester", "Current status"];
    openExportDialog({
        title: name + " student roster",
        summary: `${students.length} matching rows across all pages. Your report filters and roster search are included.`,
        fields,
        format: "Excel (.xlsx)",
        download(columns) {
            const rows = [fields, ...students.map(row => [name, row.id, row.name, row.course, row.year, row.semester, row.status])];
            downloadScholarshipRoster(rows.map(row => columns.map(index => row[index])));
        }
    });
}

function downloadScholarshipRoster(rows, filename = "scholarship-students") {
    const file = buildRosterWorkbook(rows);
    const url = URL.createObjectURL(file);
    const link = document.createElement("a");
    link.href = url;
    link.download = filename + ".xlsx";
    link.click();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function renderScholarshipUsageDetails(usageEntries = scholarshipUsageEntries(getFilteredHistory(),
    document.getElementById("analyticsScholarship")?.value || "")) {
    const availments = usageEntries.reduce((sum, [, count]) => sum + count, 0);
    const filters = ["analyticsYear", "analyticsSemester", "analyticsScholarship"]
        .map(id => document.getElementById(id)?.value || "");
    const query = document.getElementById("scholarshipUsageDetailsSearch").value.trim().toLowerCase();
    const catalog = new Map((window.scholarshipCatalog || []).map(([name, category]) => [name, category]));
    const categoryOf = name => catalog.get(name) || "Uncategorized";
    const categories = [...new Set(usageEntries.map(([name]) => categoryOf(name)))].sort((a, b) => a.localeCompare(b));
    const category = updateSelectOptions("scholarshipUsageCategory", "All categories", categories);
    const matches = usageEntries.filter(([name]) => (!category || categoryOf(name) === category) && name.toLowerCase().includes(query));
    const exportButton = document.getElementById("exportUsageSummary");
    exportButton.disabled = !matches.length;
    exportButton.onclick = () => {
        const fields = ["Scholarship", "Category", "Availments"];
        const rows = matches.map(([name, count]) => [name, categoryOf(name), count]);
        openExportDialog({
            title: "scholarship usage summary",
            summary: matches.length + " scholarships matching your filters.",
            fields,
            format: "Excel (.xlsx)",
            download(columns) {
                downloadScholarshipRoster([fields, ...rows].map(row => columns.map(index => row[index])), "scholarship-usage");
            }
        });
    };
    const usagePage = tablePage("scholarshipUsagePagination", matches, [...filters, query, category], renderScholarshipUsageDetails);
    document.getElementById("scholarshipAnalytics").innerHTML = usagePage.length ? usagePage.map(([name, count]) => `
        <button type="button" data-click="openScholarshipUsage" data-scholarship-name="${escapeHtml(name)}" aria-haspopup="dialog"
            class="group flex w-full cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-left hover:border-blue-200 hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
            <span class="min-w-0"><span class="block break-words font-semibold">${escapeHtml(name)}</span><span class="mt-0.5 block text-xs text-slate-600 dark:text-slate-300">${Math.round(count/Math.max(1,availments)*100)}% of filtered availments</span></span>
            <span class="flex shrink-0 items-center gap-3 font-bold tabular-nums text-dyci-blue dark:text-blue-300">${count} availment${count === 1 ? "" : "s"}
                <span aria-hidden="true" class="text-xl leading-none transition-transform group-hover:translate-x-1 group-focus-visible:translate-x-1">&rsaquo;</span>
            </span>
        </button>`).join("") : `<p class="text-sm text-slate-600 dark:text-slate-300">${query || category ? "No scholarships match your search and category." : "No scholarship records match the selected filters."}</p>`;
}

function waiverBenefitCents(value) {
    if (typeof value === 'number') return Number.isFinite(value) && value >= 0 ? Math.round(value * 100) : null;
    const text = String(value ?? '').trim().replace(/^(?:PHP|P|\u20b1)\s*/i, '');
    if (!/^(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d{1,2})?$/.test(text)) return null;
    const amount = Number(text.replaceAll(',', ''));
    return Number.isFinite(amount) ? Math.round(amount * 100) : null;
}

let collegeWaiverRecords = [];
let selectedWaiverCollege = "";

function renderCollegeWaivers(rows, selectedScholarship) {
    collegeWaiverRecords = [];
    const external = name => ['TES', 'TDP'].includes(name) || (window.scholarshipCatalog || []).some(item => item[0] === name && item[1] === 'External and Government Grants');
    const students = new Map(scholars.map(student => [student.id, student]));
    const colleges = new Map();
    let total = 0;
    for (const row of rows) {
        const student = students.get(row.id);
        const status = row.status || (student && normalizeSchoolYear(student.period) === normalizeSchoolYear(row.year)
            && student.semester === row.semester ? student.status : "");
        const college = (row.course || student?.course || '').split(/\s*[\u00b7\u2022]\s*/)[0].trim() || 'Unknown college';
        for (const name of new Set(row.scholarships || [])) {
            if (!external(name) || (selectedScholarship && name !== selectedScholarship)) continue;
            const detail = row.awardDetails?.[name];
            if (!['Received','Approved'].includes(detail?.status || status)) continue;
            const catalog = (window.scholarshipCatalog || []).find(item => item[0] === name);
            // Historical benefits take precedence; today's catalog is only a fallback.
            const benefit = detail && Object.hasOwn(detail, 'benefit') ? detail.benefit : catalog?.[4];
            const benefitCents = waiverBenefitCents(benefit);
            const recorded = benefitCents !== null;
            const cents = benefitCents ?? 0;
            collegeWaiverRecords.push({college, id: String(row.id), name: row.name || student?.name || row.id,
                course: row.course || student?.course || '', scholarship: name,
                year: row.year, semester: row.semester, cents, recorded, benefit: String(benefit ?? '')});
            colleges.set(college, (colleges.get(college) || 0) + cents);
            total += cents;
        }
    }
    const peso = new Intl.NumberFormat("en-PH", {style: "currency", currency: "PHP"});
    document.getElementById("collegeWaiverTotal").textContent = `Total: ${peso.format(total / 100)}`;
    document.getElementById("collegeWaiverRows").innerHTML = [...colleges].sort((a, b) => b[1] - a[1])
        .map(([college, cents], index) => `<tr class="border-t dark:border-slate-700"><th scope="row" class="py-2 font-medium">${escapeHtml(college)}</th>
            <td class="text-right tabular-nums">${peso.format(cents / 100)}</td>
            <td class="text-right tabular-nums">${total ? (cents / total * 100).toFixed(1) : "0.0"}%</td><td class="py-2 pl-3 text-right"><button type="button" data-click="openCollegeWaivers" data-college-index="${index}" class="rounded-lg border px-3 py-2 text-sm font-semibold text-dyci-blue dark:text-blue-300" aria-label="View waivers for ${escapeHtml(college)}">View details</button></td></tr>`).join("")
        || '<tr><td colspan="4" class="py-3 text-slate-500">No approved external scholarship records match these filters.</td></tr>';
}

function openCollegeWaivers(index) {
    const totals = new Map();
    for (const row of collegeWaiverRecords) totals.set(row.college, (totals.get(row.college) || 0) + row.cents);
    const college = [...totals].sort((a,b) => b[1]-a[1])[Number(index)]?.[0];
    if (college === undefined) return;
    selectedWaiverCollege = college;
    document.getElementById('collegeWaiverSearch').value = '';
    document.getElementById('collegeWaiverHeading').textContent = college + ' - scholarship benefits';
    document.getElementById('collegeWaiverDescription').textContent = 'Scholarship benefits for this college. Totals include specified peso amounts only.';
    const rows = collegeWaiverRecords.filter(row => row.college === college);
    const years = [...new Set(rows.map(row => normalizeSchoolYear(String(row.year || ''))).filter(Boolean))].sort().reverse();
    const yearSelect = document.getElementById('collegeWaiverYear');
    yearSelect.innerHTML = '<option value="">All years</option>' + years.map(year => `<option value="${escapeHtml(year)}">${escapeHtml(year)}</option>`).join('');
    yearSelect.value = '';
    document.getElementById('collegeWaiverSemester').value = '';
    renderCollegeWaiverRoster();
    const dialog = document.getElementById('collegeWaiverDialog');
    if (!dialog.open) dialog.showModal();
    document.getElementById('collegeWaiverSearch').focus();
}

function renderCollegeWaiverRoster() {
    const query = (document.getElementById('collegeWaiverSearch').value || '').trim().toLowerCase();
    const year = document.getElementById('collegeWaiverYear').value;
    const semester = document.getElementById('collegeWaiverSemester').value;
    const rows = collegeWaiverRecords.filter(row => row.college === selectedWaiverCollege &&
        (!year || normalizeSchoolYear(String(row.year || '')) === year) && (!semester || row.semester === semester) &&
        [row.name,row.id,row.course,row.scholarship,row.year,row.semester].join(' ').toLowerCase().includes(query))
        .sort((a, b) => Number(b.recorded) - Number(a.recorded));
    const page = tablePage('collegeWaiverPages', rows, [selectedWaiverCollege,year,semester,query,JSON.stringify(rows)], renderCollegeWaiverRoster);
    const peso = new Intl.NumberFormat('en-PH', {style:'currency',currency:'PHP'});
    const summary = document.getElementById('collegeWaiverBreakdown');
    summary.replaceChildren();
    for (const text of [new Set(rows.map(row => row.id)).size + ' students', rows.length + ' records', 'Total: ' + peso.format(rows.reduce((sum,row) => sum+row.cents,0)/100)]) {
        const item = document.createElement('p'); item.textContent = text; summary.append(item);
    }
    document.getElementById('collegeWaiverRosterCount').textContent = rows.length + ' matching records';
    document.getElementById('collegeWaiverRoster').innerHTML = page.map(row => `<tr class="border-t dark:border-slate-700"><td class="px-4 py-3"><strong>${escapeHtml(row.name)}</strong><small class="block text-slate-500">${escapeHtml(row.id)}</small></td><td class="px-4 py-3">${escapeHtml(row.course)}</td><td class="px-4 py-3">${escapeHtml(row.scholarship)}</td><td class="px-4 py-3">${escapeHtml(String(row.year || ''))}<small class="block">${escapeHtml(String(row.semester || ''))}</small></td><td class="px-4 py-3 text-right tabular-nums">${row.recorded ? peso.format(row.cents/100) : "Amount not specified"}</td></tr>`).join('') || '<tr><td colspan="5" class="p-5 text-center text-slate-500">No waiver records match your search.</td></tr>';
}

let selectedReportMetric = "";

function reportMetricDetails(metric, history, catalog, selectedScholarship) {
    const assignments = history.flatMap(row => (row.scholarships || [])
        .filter(name => !selectedScholarship || name === selectedScholarship)
        .map(name => [row.name || "", row.id || "", name, row.year || "", row.semester || ""]));
    if (metric === "availments") return {title:"Scholarship availments", columns:["Student", "Student ID", "Scholarship", "School year", "Semester"], rows:assignments};
    if (metric === "students") {
        const students = new Map();
        for (const row of history) {
            if (!students.has(row.id)) students.set(row.id, [row.name || "", row.id || "", new Set()]);
            for (const name of row.scholarships || []) if (!selectedScholarship || name === selectedScholarship) students.get(row.id)[2].add(name);
        }
        return {title:"Students covered", columns:["Student", "Student ID", "Scholarships"], rows:[...students.values()].map(([name,id,names]) => [name,id,[...names].join(", ")])};
    }
    if (metric === "programs") return {title:"Programs available", columns:["Scholarship program", "Category", "Coverage", "Benefit"], rows:catalog.map(item => [item[0],item[1],item[3],item[4]])};
    if (metric === "years") {
        const years = [...new Set(history.map(row => row.year))].sort();
        return {title:"School years tracked", columns:["School year", "Semesters", "Students", "Scholarship availments"], rows:years.map(year => {
            const records = history.filter(row => row.year === year);
            return [year,[...new Set(records.map(row => row.semester))].join(", "),new Set(records.map(row => row.id)).size,assignments.filter(row => row[3] === year).length];
        })};
    }
    return null;
}

function openReportMetric(metric) {
    if (!["availments","students","programs","years"].includes(metric)) return;
    selectedReportMetric = metric;
    document.getElementById("reportMetricSearch").value = "";
    renderReportMetric();
    document.getElementById("reportMetricDialog").showModal();
}

function renderReportMetric() {
    const details = reportMetricDetails(selectedReportMetric, getFilteredHistory(), window.scholarshipCatalog || [], document.getElementById("analyticsScholarship")?.value || "");
    if (!details) return;
    const query = document.getElementById("reportMetricSearch").value.trim().toLowerCase();
    const rows = details.rows.filter(row => row.join(" ").toLowerCase().includes(query));
    const page = tablePage("reportMetricPages", rows, [selectedReportMetric,query,JSON.stringify(details.rows)], renderReportMetric);
    document.getElementById("reportMetricHeading").textContent = details.title;
    document.getElementById("reportMetricDescription").textContent = selectedReportMetric === "programs" ? "All scholarship programs in the catalog; analytics filters do not apply to this count." : "Records matching the selected analytics school year, semester, and scholarship.";
    document.getElementById("reportMetricCount").textContent = `${rows.length} of ${details.rows.length} records`;
    document.getElementById("reportMetricColumns").innerHTML = `<tr>${details.columns.map(label => `<th scope="col" class="px-4 py-3">${escapeHtml(label)}</th>`).join("")}</tr>`;
    document.getElementById("reportMetricRows").innerHTML = page.map(row => `<tr class="border-t dark:border-slate-700">${row.map(value => `<td class="px-4 py-3">${escapeHtml(String(value ?? ""))}</td>`).join("")}</tr>`).join("") || `<tr><td colspan="${details.columns.length}" class="p-6 text-center text-slate-500">No records match your search or filters.</td></tr>`;
}

function renderAnalytics(){
    const rows = getFilteredHistory(), selectedScholarship = document.getElementById("analyticsScholarship")?.value || "";
    const dark = document.documentElement.classList.contains("dark");
    const tickColor = dark ? "#c5c5cc" : "#475569";
    const gridColor = dark ? "#39393f" : "#e2e8f0";
    
    const usageEntries = scholarshipUsageEntries(rows, selectedScholarship);
    const uniqueStudents = new Set(rows.map(r => r.id));
    const years = [...new Set(rows.map(r => r.year))].sort();
    const availments = usageEntries.reduce((sum, [, count]) => sum + count, 0);
    
    document.querySelectorAll('[data-click="openReportMetric"]').forEach(button => { button.disabled = false; });

    // Update Stat Cards
    document.getElementById("reportTotalScholars").textContent = availments;
    document.getElementById("reportApprovalRate").textContent = uniqueStudents.size;
    document.getElementById("reportProgramCount").textContent = (window.scholarshipCatalog || []).length;
    document.getElementById("reportActivityCount").textContent = years.length;
    
    renderScholarshipUsageDetails(usageEntries);
    renderCollegeWaivers(rows, selectedScholarship);

    const topUsage = usageEntries.slice(0, 8);
    const usageSummary = document.getElementById("scholarshipUsageSummary");
    const usagePlot = document.getElementById("scholarshipUsagePlot");
    if(scholarshipBarChart) scholarshipBarChart.destroy();
    scholarshipBarChart = null;
    usagePlot.hidden = !topUsage.length || typeof Chart === "undefined";
    usageSummary.textContent = !topUsage.length ? "No scholarship records match the selected filters."
        : usagePlot.hidden ? "See Scholarship Usage Details for the filtered counts."
        : usageEntries.length > topUsage.length
            ? `Showing the top ${topUsage.length} of ${usageEntries.length} scholarships by availments. See details for all programs.`
            : "Availments per scholarship for the selected filters.";
    if (!usagePlot.hidden) {
        scholarshipBarChart = new Chart(document.getElementById("scholarshipPieChart"), {
            type: "bar", 
            data: {
                labels: topUsage.map(([name]) => name),
                datasets: [{
                    label: 'Availments',
                    data: topUsage.map(([, count]) => count),
                    backgroundColor: dark ? "#fff" : "#1A3B9C",
                    borderRadius: 6
                }]
            }, 
            options: {
                indexAxis: "y",
                responsive: true, 
                maintainAspectRatio: false, 
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor, precision: 0, maxTicksLimit: 6 } },
                    y: {
                        grid: { display: false },
                        ticks: {
                            color: tickColor,
                            autoSkip: false,
                            callback(value) {
                                const name = this.getLabelForValue(value);
                                return name.length > 20 ? name.slice(0, 19) + "\u2026" : name;
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Line Chart
    const lineCtx = document.getElementById("scholarshipLineChart")?.getContext("2d");
    const terms = ["1st Semester", "2nd Semester", "Summer"];
    const trend = new Map();
    for (const row of rows) {
        const label = [row.year, row.semester].filter(Boolean).join(" · ");
        const count = (row.scholarships || []).filter(name => !selectedScholarship || name === selectedScholarship).length;
        trend.set(label, (trend.get(label) || 0) + count);
    }
    const periods = [...trend.keys()].sort((a, b) => {
        const [yearA, termA] = a.split(" · "), [yearB, termB] = b.split(" · ");
        return yearA.localeCompare(yearB) || terms.indexOf(termA) - terms.indexOf(termB);
    });
    if(scholarshipLineChart) scholarshipLineChart.destroy();
    scholarshipLineChart = null;
    if(lineCtx && periods.length && typeof Chart !== "undefined") scholarshipLineChart = new Chart(lineCtx, {
        type:"line", 
        data:{
            labels:periods,
            datasets:[{
                label:"Availments", 
                data:periods.map(period => trend.get(period)),
                tension:.3, fill:false, borderWidth:3, pointRadius:4, borderColor:'#F4B925', backgroundColor:'#F4B925'
            }]
        }, 
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {legend: {display: false}},
            scales: {
                x: {grid: {display: false}, ticks: {color: tickColor}},
                y: {beginAtZero: true, grid: {color: gridColor}, ticks: {color: tickColor, precision: 0}}
            }
        }
    });

    // Department trend chart
    const deptPlot = document.getElementById("departmentTrendPlot");
    const deptSummary = document.getElementById("departmentTrendSummary");
    if (departmentTrendChart) departmentTrendChart.destroy();
    departmentTrendChart = null;
    if (deptPlot && deptSummary) {
        const studentDepts = new Map(scholars.map(s => [
            s.id,
            (s.course || "").replace(/\s*[·•–—-]\s*\d+(?:st|nd|rd|th)\s+Year$/i, "").trim() || "Unknown"
        ]));
        const deptCounts = Object.create(null);
        for (const r of rows) {
            const dept = studentDepts.get(r.id) || "Unknown";
            const count = r.scholarships.filter(s => !selectedScholarship || s === selectedScholarship).length;
            deptCounts[dept] = (deptCounts[dept] || 0) + count;
        }
        const deptEntries = Object.entries(deptCounts).sort((a, b) => b[1] - a[1]);
        deptPlot.hidden = !deptEntries.length || typeof Chart === "undefined";
        deptSummary.textContent = deptEntries.length
            ? `Filtered availments across ${deptEntries.length} college${deptEntries.length === 1 ? "" : "s"} / department${deptEntries.length === 1 ? "" : "s"}.`
            : "No department data matches the selected filters.";
        if (!deptPlot.hidden) {
            departmentTrendChart = new Chart(document.getElementById("departmentTrendChart"), {
                type: "bar",
                data: {
                    labels: deptEntries.map(([name]) => name),
                    datasets: [{label: "Availments", data: deptEntries.map(([, count]) => count), backgroundColor: dark ? "#F4B925" : "#1A3B9C", borderRadius: 4}]
                },
                options: {
                    indexAxis: "y",
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {legend: {display: false}},
                    scales: {
                        x: {beginAtZero: true, grid: {color: gridColor}, ticks: {color: tickColor, precision: 0}},
                        y: {grid: {display: false}, ticks: {color: tickColor}}
                    }
                }
            });
        }
    }
}

function openScholarshipUsage(name) {
    const dialog = document.getElementById("scholarshipUsageDialog");
    if (dialog.open) return;
    document.getElementById("scholarshipUsageRosterPages").dataset.page = "1";
    document.getElementById("scholarshipUsageSearch").value = "";
    document.getElementById("scholarshipUsageHeading").textContent = name;
    renderScholarshipUsageRoster();
    dialog.showModal();
}

function scholarshipUsageRoster(name) {
    const students = new Map(scholars.map(student => [student.id, student]));
    const query = document.getElementById("scholarshipUsageSearch").value.trim().toLowerCase();
    return getFilteredHistory().filter(row => row.scholarships.includes(name)).map(row => {
        const student = students.get(row.id);
        return {...row, name: student?.name || row.name || row.id, course: student?.course || "", status: student?.status || ""};
    }).filter(row => [row.name, row.id, row.course, row.year, row.semester, row.status].join(" ").toLowerCase().includes(query));
}

function renderScholarshipUsageRoster() {
    const name = document.getElementById("scholarshipUsageHeading").textContent;
    const search = document.getElementById("scholarshipUsageSearch").value.trim().toLowerCase();
    const rows = scholarshipUsageRoster(name);
    const count = new Set(rows.map(row => row.id)).size;
    document.getElementById("exportScholarshipUsage").disabled = !rows.length;
    document.getElementById("scholarshipUsageRosterCount").textContent =
        `${count} student${count === 1 ? "" : "s"} across ${rows.length} matching availment${rows.length === 1 ? "" : "s"}`;
    const page = tablePage("scholarshipUsageRosterPages", rows, [name, search], renderScholarshipUsageRoster);
    document.getElementById("scholarshipUsageRoster").innerHTML = page.map(row =>
        `<tr class="border-t dark:border-slate-700">
            <td class="px-4 py-3"><span class="block font-semibold">${escapeHtml(row.name)}</span>
                <span class="tabular-nums text-xs text-slate-600 dark:text-slate-300">${escapeHtml(row.id)}</span></td>
            <td class="px-4 py-3">${escapeHtml(row.course || "\u2014")}</td>
            <td class="whitespace-nowrap px-4 py-3 tabular-nums">${escapeHtml(row.year)}</td>
            <td class="whitespace-nowrap px-4 py-3">${escapeHtml(row.semester)}</td>
            <td class="px-4 py-3">${row.status ? scholarStatus(row.status) : "\u2014"}</td>
        </tr>`).join("") || '<tr><td colspan="5" class="px-4 py-6 text-slate-600 dark:text-slate-300">No students match your search and filters.</td></tr>';
    document.getElementById("scholarshipUsageRosterScroll").scrollTop = 0;
}

function resetAnalyticsFilters(){
    document.getElementById("analyticsYear").value = "All";
    document.getElementById("analyticsSemester").value = "All";
    document.getElementById("analyticsScholarship").value = "";
    renderAnalytics();
}

function renderReports(){
    populateAnalyticsFilters();
    renderAnalytics();
}
