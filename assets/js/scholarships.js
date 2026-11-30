let scholarshipViewMode = "tile";
const scholarshipViewStorageKey = "scholarhub_library_view";
try {
    if (localStorage.getItem(scholarshipViewStorageKey) === "list") scholarshipViewMode = "list";
} catch {}
const scholarshipCoverageGroups = {
    "Tuition": ["Tuition"],
    "Laboratory": ["Lab Fees", "Lab per Unit"],
    "Miscellaneous": ["ATHLETIC FEE", "LIBRARY FEE", "MEDICAL/DENTAL", "GUIDANCE", "STUDENT SERVICES", "PERMIT", "TEST PAPER", "AUDIO VISUAL"],
    "Other Fees": ["AUTOMATION FEE", "BULPRISA", "CULTURAL FEE", "BREAKAGE/LOSSES", "ENERGY FEE", "STUDENT COUNCIL FEE", "PUBLICATION", "REGISTRATION FEE", "LMS FEE", "PRISAA"]
};
const scholarshipCode = name => String(name || "").match(/^[A-Za-z]+/)?.[0] || "";
const scholarshipBenefitParts = benefit => /%$/.test(String(benefit || "").trim())
    ? {type: "percentage", value: String(benefit).trim().replace(/%$/, "")}
    : {type: "amount", value: String(benefit || "")};
function updateScholarshipBenefitInput() {
    const form = document.getElementById("scholarshipTypeForm");
    const type = form?.elements.namedItem("benefitType")?.value || "percentage";
    const percentage = document.getElementById("scholarshipPercentageValue");
    const amount = document.getElementById("scholarshipAmountValue");
    if (!percentage || !amount) return;
    const isPercentage = type === "percentage";
    percentage.classList.toggle("hidden", !isPercentage); percentage.hidden = !isPercentage; percentage.disabled = !isPercentage;
    amount.classList.toggle("hidden", isPercentage); amount.hidden = isPercentage; amount.disabled = isPercentage;
}
function openScholarshipCreate() {
    resetScholarshipType();
    const dialog = document.getElementById("editScholarshipDialog");
    document.getElementById("editScholarshipHeading").textContent = "Add scholarship type";
    dialog.showModal();
    updateScholarshipBenefitInput();
}
const scholarshipDescriptions = {TES: "Government tuition assistance for approved beneficiaries under the Tertiary Education Subsidy program.", TDP: "Government educational assistance for approved beneficiaries under the Tulong Dunong Program.", DISSF: "An in-house scholarship that reduces eligible tuition, miscellaneous, laboratory, or other school fees.", EMP: "A dependent discount for qualified employees' spouses, children, or siblings.", DYH: "A dependent discount for qualified Dr. Yanga Hospital employees.", SA: "A student assistant arrangement with a fixed per-term payment; college fees are excluded.", PWD: "A tuition discount for students with a valid regular PWD identification card.", ENT: "An entrance scholarship for qualified Grade 12 graduates, subject to continued eligibility rules.", "Full Acad": "A full academic tuition scholarship for students who meet the Dean's List and GWA requirements.", "Half Acad": "A partial academic tuition scholarship for students who meet the two-time Dean's List and GWA requirements."};

function scholarshipDescription(name, provided = "") {
    if (provided) return provided;
    const code = name.replace(/\s*\d.*$/, "").replace(/\s*[â€”â€“-].*$/, "").trim();
    return scholarshipDescriptions[code] || scholarshipDescriptions[name] || "Scholarship or discount program administered by Dr. Yanga Colleges Inc.";
}

function scholarshipLibraryGroup(item) {
    if (item[8]) return item[8];
    if (item[1] === "DISSF" || /^DISSF\b/i.test(item[7] || "")) return "DISSF";
    if (["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(item[1])) {
        return item[1][0] + item[1].slice(1).toLowerCase();
    }
    return item[0].replace(/\s+\d.*$/, "").trim();
}

function scholarshipLibraryDetails(item) {
    if (item[9]) return {name: item[9], description: item[2] || scholarshipDescription(item[0])};
    const [displayName, ...conditions] = String(item[2] || "").split(" — ");
    const group = scholarshipLibraryGroup(item);
    const foundation = "Dr. Ismael & Sofia Yanga Scholarship Foundation";
    const isFoundation = group === "DISSF" && displayName.startsWith(foundation);
    if (isFoundation) {
        const detail = displayName.slice(foundation.length).replace(/^\s*–\s*/, "");
        if (detail && detail !== item[0]) conditions.unshift(detail);
    }
    return {
        name: isFoundation ? foundation : displayName || item[0],
        description: conditions.join(". ") || scholarshipDescription(item[0]),
    };
}

function setScholarshipView(mode) {
    if (mode !== "tile" && mode !== "list") return;
    scholarshipViewMode = mode;
    try { localStorage.setItem(scholarshipViewStorageKey, mode); } catch {}
    renderScholarships();
}

function syncScholarshipViewButtons(mode) {
    document.getElementById("scholarshipViewTile").setAttribute("aria-checked", String(mode === "tile"));
    document.getElementById("scholarshipViewList").setAttribute("aria-checked", String(mode === "list"));
    const tileBtn = document.getElementById("scholarshipViewTile");
    const listBtn = document.getElementById("scholarshipViewList");
    if (mode === "tile") {
        tileBtn.classList.add("bg-dyci-blue", "text-white"); tileBtn.classList.remove("text-slate-600");
        listBtn.classList.remove("bg-dyci-blue", "text-white"); listBtn.classList.add("text-slate-600");
    } else {
        listBtn.classList.add("bg-dyci-blue", "text-white"); listBtn.classList.remove("text-slate-600");
        tileBtn.classList.remove("bg-dyci-blue", "text-white"); tileBtn.classList.add("text-slate-600");
    }
}

function renderScholarships(){
    syncScholarshipViewButtons(scholarshipViewMode);
    const q = (document.getElementById("scholarshipSearch")?.value || "").toLowerCase().trim();
    const categories = [...new Set(window.scholarshipCatalog.map(scholarshipLibraryGroup))].sort((a, b) => a.localeCompare(b));
    const categorySelect = document.getElementById("newScholarshipCategory");
    if (categorySelect && categorySelect.tagName === "SELECT") {
        const selectedCode = categorySelect.value;
        const codeCategories = new Map();
        window.scholarshipCatalog.forEach(item => { const code = scholarshipCode(item[0]) || item[1]; if (!codeCategories.has(code)) codeCategories.set(code, item[1]); });
        categorySelect.innerHTML = `<option value="">Select code</option>` + [...codeCategories].sort((a,b) => a[0].localeCompare(b[0])).map(([code]) => `<option value="${escapeHtml(code)}">${escapeHtml(code)}</option>`).join("");
        if (codeCategories.has(selectedCode)) categorySelect.value = selectedCode;
    }
    const coverageBox = document.getElementById("scholarshipCoverageOptions");
    const customFees = academicLists.coverageFees || [];
    const groups = academicLists.coverageGroups || Object.keys(scholarshipCoverageGroups);
    const feeSignature = JSON.stringify([groups, customFees]);
    if (coverageBox && coverageBox.dataset.fees !== feeSignature) {
        coverageBox.dataset.fees = feeSignature;
        const selected = new Set([...coverageBox.querySelectorAll('input:checked')].map(input => input.value));
        const saved = [...coverageBox.querySelectorAll('[data-saved-coverage]')];
        coverageBox.innerHTML = groups.map(group => {
            const defaults = Object.hasOwn(scholarshipCoverageGroups, group) ? scholarshipCoverageGroups[group] : [];
            const values = [...new Set([...defaults, ...customFees.filter(fee => fee.group === group).map(fee => fee.name)])];
            if (!values.length) return `<div class="rounded-lg border px-3 py-2 text-xs dark:border-slate-700"><b>${escapeHtml(group)}</b><p class="text-slate-500">No fees added</p></div>`;
            if (values.length === 1 && values[0] === group) return `<label class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold dark:border-slate-700"><input type="checkbox" name="coverage[]" value="${escapeHtml(values[0])}"> <span>${escapeHtml(group)}</span></label>`;
            return `<details class="rounded-lg border dark:border-slate-700">
                <summary class="cursor-pointer px-3 py-2 text-xs font-semibold">${escapeHtml(group)}</summary>
                <div class="grid gap-2 border-t p-3 dark:border-slate-700">
                    <button type="button" data-select-coverage aria-label="Select all ${escapeHtml(group)} fees"
                        class="justify-self-start rounded-lg border px-2 py-1 text-xs font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800">Select all</button>
                    ${values.map(value => `<label class="flex items-center gap-2 text-xs"><input type="checkbox" name="coverage[]" value="${escapeHtml(value)}"> <span>${escapeHtml(value)}</span></label>`).join("")}
                </div>
            </details>`;
        }).join("");
        const inputs = [...coverageBox.querySelectorAll('input')];
        inputs.forEach(input => { input.checked = selected.has(input.value); });
        coverageBox.append(...saved.filter(label => !inputs.some(input => input.value === label.querySelector('input').value)));
        coverageBox.querySelectorAll("[data-select-coverage]").forEach(button => {
            button.addEventListener("click", () => {
                for (const checkbox of button.closest("details").querySelectorAll('input[name="coverage[]"]')) {
                    checkbox.checked = true;
                }
            });
        });
    }
    const percentageSelect = document.getElementById("scholarshipPercentageValue");
    if (percentageSelect && !percentageSelect.childElementCount) percentageSelect.innerHTML = `<option value="">Select percentage</option>` + [10,20,25,30,40,50,60,75,100].map(value => `<option value="${value}">${value}%</option>`).join("");
    const filter = updateSelectOptions("scholarshipLibraryFilter", "All categories", categories);
    
    const results = window.scholarshipCatalog.filter(s => 
        (!filter || scholarshipLibraryGroup(s) === filter) && [...s, scholarshipLibraryGroup(s)].join(" ").toLowerCase().includes(q)
    );
    
    document.getElementById("scholarshipCount").textContent = results.length;
    const isList = scholarshipViewMode === "list";
    const pagination = document.getElementById("scholarshipLibraryPagination");
    if (pagination) pagination.hidden = true;
    
    
    const canEdit = Boolean(document.getElementById("addScholarshipPanel"));
    const container = document.getElementById("scholarshipCards");

    container.className = isList
        ? "block divide-y overflow-hidden rounded-2xl border bg-white shadow-sm dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900"
        : "grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3";

    if (isList) {
        const groups = new Map();
        for (const item of results) {
            const group = scholarshipLibraryGroup(item);
            if (!groups.has(group)) groups.set(group, []);
            groups.get(group).push(item);
        }
        const renderEntry = s => {
            const detail = scholarshipLibraryDetails(s);
            const isDisabled = Boolean(s[6]);
            return `<details class="group ${isDisabled ? "opacity-60" : ""}">
                <summary class="grid cursor-pointer list-none grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-4 px-5 py-4 transition-colors hover:bg-slate-50 [&::-webkit-details-marker]:hidden dark:hover:bg-slate-800/60">
                <span class="text-xs font-black uppercase tracking-widest text-slate-400">${escapeHtml(s[0].replace(/\s*\d.*$/, "").slice(0, 8))}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <span class="truncate font-bold">${escapeHtml(s[7] || s[0])}</span>
                        <span class="text-xs text-slate-500">${escapeHtml(scholarshipLibraryGroup(s))}</span>
                        ${isDisabled ? `<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300">Disabled</span>` : ""}
                    </div>
                </div>
                <div class="flex items-center gap-3"><span class="text-xs text-slate-500">${escapeHtml(s[4])}</span><span aria-hidden="true" class="text-slate-400 transition-transform group-open:rotate-180">⌄</span></div>
                </summary>
                <div class="grid gap-4 border-t bg-slate-50/60 px-5 pb-5 pt-4 text-sm dark:border-slate-800 dark:bg-slate-800/30 md:grid-cols-[minmax(0,1fr)_minmax(12rem,auto)]">
                    <div><p class="font-bold">${escapeHtml(detail.name)}</p><p class="mt-2 text-sm text-slate-500">${escapeHtml(detail.description)}</p></div>
                    <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-right dark:border-slate-700 dark:bg-slate-900"><span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Coverage</span><b class="mt-1 block text-sm text-slate-700 dark:text-slate-200">${escapeHtml(s[3])}</b><span class="mt-2 block text-xs text-slate-500">Benefit: <b>${escapeHtml(s[4])}</b></span></div>
                    ${canEdit ? `<div class="flex flex-wrap items-center gap-2 md:justify-end"><button type="button" data-click="editScholarshipType" data-scholarship-name="${escapeHtml(s[0])}" aria-label="Edit ${escapeHtml(s[0])}" class="rounded-lg border border-dyci-blue/30 px-3 py-1.5 text-xs font-bold text-dyci-blue hover:bg-dyci-blue/5 dark:text-blue-300">Edit</button><button type="button" data-click="deleteScholarship" data-scholarship-name="${escapeHtml(s[0])}" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950">Delete</button></div>` : ""}
                </div>
            </details>`;
        };
        container.innerHTML = [...groups].sort(([a], [b]) => a.localeCompare(b)).map(([group, items]) => {
            items.sort((a, b) => a[0].localeCompare(b[0], undefined, {numeric: true}));
            return `<details ${q || filter ? "open" : ""}>
                <summary class="cursor-pointer px-5 py-4 font-bold hover:bg-slate-50 dark:hover:bg-slate-800">
                    ${escapeHtml(group)}
                    <span class="ml-2 text-xs font-medium text-slate-500">${items.length} scholarship option${items.length === 1 ? "" : "s"}</span>
                </summary>
                <div class="divide-y border-t dark:divide-slate-800 dark:border-slate-800">${items.map(renderEntry).join("")}</div>
            </details>`;
        }).join("") || emptyScholarships();
    } else {
        const groups = new Map();
        for (const item of window.scholarshipCatalog) {
            const code = scholarshipLibraryGroup(item);
            if (!groups.has(code)) groups.set(code, []);
            groups.get(code).push(item);
        }
        const visibleGroups = new Set(results.map(scholarshipLibraryGroup));
        const dialog = document.getElementById("scholarshipGroupDialog");
        const renderGroup = code => {
            const items = [...(groups.get(code) || [])].sort((a, b) => a[0].localeCompare(b[0], undefined, {numeric: true}));
            document.getElementById("scholarshipGroupTitle").textContent = code;
            document.getElementById("scholarshipGroupItems").innerHTML = items.map(s => {
            const isDisabled = Boolean(s[6]);
            const detail = scholarshipLibraryDetails(s);
            return `<article class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-dyci-blue/40 dark:border-slate-700 dark:bg-slate-900 ${isDisabled ? "opacity-60" : ""}">
                <div class="flex items-center justify-between gap-3"><span class="text-xs font-black uppercase tracking-widest text-slate-400">${escapeHtml(s[7] || scholarshipCode(s[0]) || s[1])}</span><span class="tabular-nums text-sm font-bold text-dyci-blue dark:text-blue-300">Benefit: ${escapeHtml(s[4])}</span></div>
                <h3 class="mt-3 text-base font-bold text-slate-900 dark:text-slate-100">${escapeHtml(detail.name)}</h3>
                <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-300">${escapeHtml(detail.description)}</p>
                <p class="mt-3 text-xs text-slate-500">Coverage: <b class="text-slate-700 dark:text-slate-200">${escapeHtml(s[3])}</b></p>
                ${canEdit ? `<div class="mt-3 flex flex-wrap gap-3"><button type="button" data-click="editScholarshipType" data-scholarship-name="${escapeHtml(s[0])}" class="text-sm font-bold text-dyci-blue hover:underline dark:text-blue-400">Edit</button><button type="button" data-click="deleteScholarship" data-scholarship-name="${escapeHtml(s[0])}" class="text-sm font-semibold text-rose-700 hover:underline dark:text-rose-300">Delete</button></div>` : ""}
            </article>`;
            }).join("") || '<p class="text-sm text-slate-500">No scholarships in this group.</p>';
        };
        container.innerHTML = [...visibleGroups].map(code => {
            const count = groups.get(code).length;
            return `<button type="button" aria-haspopup="dialog" data-scholarship-group="${escapeHtml(code)}" class="flex w-full items-center justify-between gap-4 rounded-2xl border bg-white px-5 py-4 text-left shadow-sm transition-colors hover:border-dyci-blue/40 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:hover:bg-slate-800">
                <span><span class="block text-lg font-black">${escapeHtml(code)}</span><span class="block text-xs text-slate-500">${count} scholarship option${count === 1 ? "" : "s"}</span></span>
                <span aria-hidden="true" class="text-slate-500">&rsaquo;</span>
            </button>`;
        }).join("") || emptyScholarships();
        container.querySelectorAll("[data-scholarship-group]").forEach(button => button.addEventListener("click", () => {
            dialog.dataset.group = button.dataset.scholarshipGroup;
            renderGroup(dialog.dataset.group);
            dialog.showModal();
        }));
        if (dialog.open) renderGroup(dialog.dataset.group);
    }
}

function emptyScholarships() {
    return `<div class="col-span-full rounded-2xl border bg-white p-12 text-center dark:border-slate-800 dark:bg-slate-900">
        <div class="text-4xl">⌕</div>
        <h2 class="mt-3 font-black">No scholarships found</h2>
        <p class="mt-1 text-sm text-slate-500">Try another scholarship name, code, category, coverage, or percentage.</p>
    </div>`;
}

function editScholarshipType(name) {
    const dialog = document.getElementById("editScholarshipDialog");
    const type = window.scholarshipCatalog.find(item => item[0] === name);
    const form = document.getElementById("scholarshipTypeForm");
    if (!type || !form || dialog.open || form.querySelector('[type="submit"]').disabled) return;
    dialog.append(form);
    dialog.oncancel = event => {
        event.preventDefault();
        if (!form.querySelector('[type="submit"]').disabled) resetScholarshipType();
    };
    const fields = form.elements;
    form.dataset.editName = type[0];
    const details = scholarshipLibraryDetails(type);
    fields.namedItem("display_name").value = details.name;
    fields.namedItem("group_code").value = scholarshipLibraryGroup(type);
    fields.namedItem("description").value = details.description;
    fields.namedItem("code").value = type[7] || scholarshipCode(type[0]) || type[1];
    fields.namedItem("category").value = type[1];
    const coverage = String(type[3] || "").split(/\s*[·,+]\s*|\s*,\s*/).map(value => value.trim()).filter(Boolean);
    form.querySelectorAll('[data-saved-coverage]').forEach(option => option.remove());
    const coverageInputs = [...form.querySelectorAll('input[name="coverage[]"]')];
    const matchesCoverage = (input, value) => input.value.toLowerCase() === value.toLowerCase();
    coverageInputs.forEach(input => { input.checked = coverage.some(value => matchesCoverage(input, value)); });
    for (const value of coverage.filter(value => !coverageInputs.some(input => matchesCoverage(input, value)))) {
        document.getElementById("scholarshipCoverageOptions").insertAdjacentHTML("beforeend",
            `<label data-saved-coverage class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs dark:border-slate-700">
                <input type="checkbox" name="coverage[]" value="${escapeHtml(value)}" checked> ${escapeHtml(value)}
            </label>`);
    }
    const benefit = scholarshipBenefitParts(type[4]);
    fields.namedItem("benefitType").value = benefit.type;
    const percentage = document.getElementById("scholarshipPercentageValue");
    if (benefit.type === "percentage" && !Array.from(percentage.options).some(option => option.value === benefit.value)) {
        percentage.add(new Option(`${benefit.value}%`, benefit.value));
    }
    percentage.value = benefit.type === "percentage" ? benefit.value : "";
    document.getElementById("scholarshipAmountValue").value = benefit.type === "amount" ? benefit.value : "";
    form.querySelector('[type="submit"]').textContent = "Save changes";
    document.getElementById("cancelScholarshipEdit").hidden = false;
    dialog.showModal();
    document.getElementById("editScholarshipHeading").textContent = "Edit scholarship type";
    fields.namedItem("group_code").focus();
    updateScholarshipBenefitInput();
}

function resetScholarshipType() {
    const panel = document.getElementById("addScholarshipPanel");
    const dialog = document.getElementById("editScholarshipDialog");
    const form = document.getElementById("scholarshipTypeForm");
    form.reset();
    form.querySelectorAll('[data-saved-coverage]').forEach(option => option.remove());
    delete form.dataset.editName;
    form.querySelector('[type="submit"]').textContent = "Save scholarship type";
    document.getElementById("cancelScholarshipEdit").hidden = true;
    const errorBox = document.getElementById("scholarshipTypeError");
    errorBox.hidden = true;
    errorBox.textContent = "";
    if (dialog.open) {
        dialog.close();
    }
}

async function submitScholarshipType(event) {
    event.preventDefault();
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');
    if (button.disabled) return;
    const editName = form.dataset.editName;
    const formData = new FormData(form);
    const type = Object.fromEntries(formData);
    const coverage = [...form.querySelectorAll('input[name="coverage[]"]:checked')].map(input => input.value).join(", ");
    const benefitValue = String(type.benefitValue || "").trim();
    const code = String(type.code || "").trim();
    const group = String(type.group_code || "").trim();
    const matchingCatalog = (window.scholarshipCatalog || []).find(item => scholarshipLibraryGroup(item).toLowerCase() === group.toLowerCase());
    type.category = editName ? type.category : matchingCatalog?.[1] || group.toUpperCase();
    type.name = editName || code;
    type.coverage = coverage;
    type.benefit = type.benefitType === "percentage" ? `${benefitValue.replace(/%$/, "")}%` : benefitValue;
    delete type.benefitType; delete type.benefitValue; delete type["coverage[]"];
    const errorBox = document.getElementById("scholarshipTypeError");
    errorBox.hidden = true;
    const label = button.textContent;
    button.textContent = "Saving\u2026";
    button.disabled = true;
    document.getElementById("cancelScholarshipEdit").disabled = true;
    try {
        await requestRecords({action: editName ? "edit-scholarship" : "add-scholarship",
            type: editName ? {...type, originalName: editName} : type});
        resetScholarshipType();
        if (!editName) {
            document.getElementById("addScholarshipPanel").open = false;
            document.getElementById("scholarshipLibraryFilter").value = "";
            document.getElementById("scholarshipSearch").value = "";
            renderScholarships();
        } else {
            const cardButton = [...document.querySelectorAll('[data-click="editScholarshipType"]')]
                .find(control => control.dataset.scholarshipName === editName);
            (cardButton || document.getElementById("scholarshipSearch")).focus();
        }
        showToast(editName ? "Scholarship type updated." : "Scholarship type added.");
    } catch (error) {
        button.textContent = label;
        errorBox.textContent = error.message;
        errorBox.hidden = false;
    } finally {
        button.disabled = false;
        document.getElementById("cancelScholarshipEdit").disabled = false;
    }
}

function populateScholarshipSelect(list){ 
    renderScholarshipPicker(); 
}

function renderScholarshipPicker(initialSelection){
    const box = document.getElementById("studentScholarshipPicker");
    if(!box) return;
    
    const q = (document.getElementById("studentScholarshipSearch")?.value || "").toLowerCase().trim();
    const selected = new Set(Array.isArray(initialSelection) ? initialSelection :
        [...document.querySelectorAll('input[name="scholarship[]"]:checked')].map(x => x.value));
    
    const groups = Object.create(null);
    const hiddenSelections = new Set(selected);
    const catalog = (window.scholarshipCatalog || []).filter(item => !item[6] || selected.has(item[0]));
    const known = new Set(catalog.map(item => item[0]));
    const previous = [...selected].filter(name => !known.has(name)).map(name => [name, "Existing assignments", "", "", ""]);
    [...catalog, ...previous].forEach(s => {
        if(s.join(" ").toLowerCase().includes(q)) {
            hiddenSelections.delete(s[0]);
            if(!groups[s[1]]) groups[s[1]] = [];
            groups[s[1]].push(s);
        }
    });
    
    const selectedExternal = [...selected].some(name => groups && (catalog.find(item => item[0] === name)?.[1] === "External and Government Grants"));
    const selectedInternal = [...selected].some(name => {
        const category = catalog.find(item => item[0] === name)?.[1];
        return category && category !== "External and Government Grants" && !["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(category);
    });
    const selectedAthletic = [...selected].some(name => ["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(catalog.find(item => item[0] === name)?.[1]));
    const selectedFull = [...selected].some(name => catalog.find(item => item[0] === name)?.[4] === "100%");
    const categoryFor = item => item[1] === "External and Government Grants" ? "external" : (["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(item[1]) ? "athletic" : "internal");
    const visibleOptions = Object.entries(groups).map(([category, items]) => `
        <details class="border-b last:border-b-0 dark:border-slate-700">
            <summary class="cursor-pointer list-none bg-slate-100 px-4 py-2 text-[10px] font-black uppercase tracking-widest text-slate-500 dark:bg-slate-800">${escapeHtml(category)} <span class="float-right text-xs">⌄</span></summary>
            ${items.map(s => `
                <label class="scholarship-option flex cursor-pointer items-start gap-3 px-4 py-3">
                    <input type="checkbox" name="scholarship[]" value="${escapeHtml(s[0])}" ${selected.has(s[0]) ? "checked" : ""} ${(!selected.has(s[0]) && ((categoryFor(s) === "external" && selectedExternal) || (categoryFor(s) === "internal" && selectedInternal) || (categoryFor(s) === "athletic" && selectedAthletic) || (categoryFor(s) === "athletic" && selectedFull) || (selectedExternal && selectedInternal))) ? "disabled" : ""} data-change="updateSelectedScholarships">
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold">${escapeHtml(s[0])}</span>
                        <span class="mt-0.5 block text-xs text-slate-500">${escapeHtml(s[2])}</span>
                    </span>
                    <span class="shrink-0 rounded-full bg-dyci-blue/10 px-2 py-1 text-[10px] font-black text-dyci-blue dark:bg-dyci-blue/30 dark:text-blue-300">${escapeHtml(s[4])}</span>
                </label>
            `).join("")}
        </details>
    `).join("") || `<div class="p-8 text-center text-sm text-slate-500">No scholarships match your search.</div>`;
    box.innerHTML = visibleOptions + [...hiddenSelections].map(name => `
        <input type="checkbox" name="scholarship[]" value="${escapeHtml(name)}" checked hidden>
    `).join("");
    
    updateSelectedScholarships();
}

function updateSelectedScholarships(){
    const selected = [...document.querySelectorAll('input[name="scholarship[]"]:checked')].map(x => x.value);
    const count = document.getElementById("selectedScholarshipCount");
    const info = document.getElementById("selectedScholarshipInfo");
    const names = document.getElementById("selectedScholarshipNames");
    
    if(count) count.textContent = `${selected.length} scholarship${selected.length === 1 ? "" : "s"} selected`;
    if(info && names) {
        info.classList.toggle("hidden", selected.length === 0);
        names.innerHTML = selected.map(n => `<span class="rounded-full bg-white px-3 py-1.5 text-xs font-bold text-dyci-blue shadow-sm dark:bg-slate-800 dark:text-blue-300">${escapeHtml(n)}</span>`).join("");
    }
    const form = document.getElementById("scholarForm");
    const waivedInput = form?.elements.namedItem("waivedAmount");
    if (waivedInput && !selected.length) waivedInput.closest("label")?.classList.add("hidden");
    if (form && selected.length) {
        const byName = new Map((window.scholarshipCatalog || []).map(item => [item[0], item]));
        const hasExternal = selected.some(name => byName.get(name)?.[1] === "External and Government Grants");
        const hasTesOrTdp = selected.some(name => name === "TES" || name === "TDP");
        const statusSelect = form.elements.namedItem("status");
        if (waivedInput) waivedInput.closest("label")?.classList.toggle("hidden", !hasTesOrTdp);
        const extRequiresApproval = window._systemSettings?.externalRequiresApproval !== "0";
        const inHouseDefault = window._systemSettings?.inHouseDefaultStatus || "Approved";
        if (statusSelect) {
            const pending = statusSelect.querySelector('option[value="Pending"]') || [...statusSelect.options].find(option => option.textContent.trim() === "Pending");
            if (pending) pending.disabled = !hasExternal;
            if (!hasExternal || !statusSelect.value || statusSelect.value === "Pending" && !hasExternal) {
                statusSelect.value = "Approved";
            } else if (!form.dataset.editId) {
                statusSelect.value = hasExternal && extRequiresApproval ? "Pending" : inHouseDefault;
            }
        }
    }
    const byName = new Map((window.scholarshipCatalog || []).map(item => [item[0], item]));
    const hasExternal = selected.some(name => byName.get(name)?.[1] === "External and Government Grants");
    const hasInternal = selected.some(name => {
        const category = byName.get(name)?.[1];
        return category && category !== "External and Government Grants" && !["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(category);
    });
    const hasAthletic = selected.some(name => ["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(byName.get(name)?.[1]));
    const hasFull = selected.some(name => byName.get(name)?.[4] === "100%");
    document.querySelectorAll('input[name="scholarship[]"]').forEach(input => {
        if (input.checked) return;
        const category = byName.get(input.value)?.[1];
        const external = category === "External and Government Grants";
        const internal = category && !external && !["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(category);
        const athletic = ["DISTRICT", "PROVINCIAL", "INTERNATIONAL"].includes(category);
        input.disabled = (external && hasExternal) || (internal && hasInternal) || (athletic && hasAthletic) || (athletic && hasFull) || (hasExternal && hasInternal);
    });
}

async function toggleScholarshipDisabled(name, disabled) {
    try {
        await requestRecords({action: "toggle-scholarship-disabled", name, disabled});
        showToast(disabled ? `${name} disabled.` : `${name} enabled.`);
    } catch (error) {
        showToast(error.message);
    }
}

function deleteScholarship(name) {
    const dialog = document.getElementById("deleteScholarshipDialog");
    if (!dialog || dialog.open) return;
    const form = dialog.querySelector("form");
    form.dataset.scholarshipName = name;
    dialog.querySelector("[data-delete-name]").textContent = name;
    dialog.querySelector("[role=alert]").textContent = "";
    dialog.showModal();
}

async function confirmDeleteScholarship(event) {
    event.preventDefault();
    const form = event.target;
    const dialog = form.closest("dialog");
    const name = form.dataset.scholarshipName;
    const button = event.submitter;
    if (button.value === "cancel") { dialog.close(); return; }
    if (button.disabled) return;
    const controls = [...form.querySelectorAll("button")];
    controls.forEach(control => { control.disabled = true; });
    dialog.oncancel = cancel => cancel.preventDefault();
    try {
        await requestRecords({action: "delete-scholarship", name});
        dialog.close();
        showToast(`${name} deleted.`);
    } catch (error) {
        dialog.querySelector("[role=alert]").textContent = error.message;
    } finally {
        controls.forEach(control => { control.disabled = false; });
        dialog.oncancel = null;
    }
}

function clearScholarshipSelection(){
    document.querySelectorAll('input[name="scholarship[]"]').forEach(x => x.checked = false);
    updateSelectedScholarships();
}
