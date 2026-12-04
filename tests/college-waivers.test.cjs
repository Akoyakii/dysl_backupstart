const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const src=fs.readFileSync('assets/js/reports.js','utf8');const a=src.indexOf('function waiverBenefitCents(');const b=src.indexOf('function renderAnalytics()',a);
const nodes={};const node=id=>nodes[id]??={textContent:'',innerHTML:'',value:'',open:false,children:[],replaceChildren(){this.children=[];},append(x){this.children.push(x);},showModal(){this.open=true;},focus(){this.focused=true;}};
const ctx={window:{scholarshipCatalog:[["External grant","External and Government Grants"]]},Intl,Number,Map,Set,JSON,scholars:[{id:'1',name:'Student <test>',course:'College',status:'Approved',period:'2026-2027',semester:'2nd Semester'}],normalizeSchoolYear:String,escapeHtml:s=>String(s).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;'),document:{getElementById:node,createElement:()=>({textContent:''})},tablePage:(id,rows)=>rows};
vm.createContext(ctx);vm.runInContext(src.slice(a,b),ctx);
ctx.renderCollegeWaivers([{id:'1',year:'2026-2027',semester:'2nd Semester',status:'Approved',scholarships:['TES'],awardDetails:{TES:{benefit:'PHP 1,250.00',status:'Approved'}},waivedAmount:9999},{id:'2',status:'Pending',scholarships:['TES'],waivedAmount:900},{id:'3',status:'Approved',scholarships:['Other'],waivedAmount:800}], '');
assert(node('collegeWaiverRows').innerHTML.includes('View details'));
ctx.openCollegeWaivers(0);assert(node('collegeWaiverDialog').open);assert(node('collegeWaiverRoster').innerHTML.includes('1,250.00'));assert(node('collegeWaiverRoster').innerHTML.includes('&lt;test&gt;'));assert(!node('collegeWaiverRoster').innerHTML.includes('900.00'));
node('collegeWaiverSearch').value='not found';ctx.renderCollegeWaiverRoster();assert(node('collegeWaiverRoster').innerHTML.includes('No waiver records'));
ctx.renderCollegeWaivers([{id:'1',status:'Approved',scholarships:['External grant'],year:'2026-2027',semester:'2nd Semester'}], '');
ctx.openCollegeWaivers(0);assert(node('collegeWaiverRoster').innerHTML.includes('External grant'));assert(node('collegeWaiverRoster').innerHTML.includes('Amount not specified'));assert(!node('collegeWaiverRows').innerHTML.includes('NaN'));
console.log('PASS: waiver details, amount, approval/scholarship filters, escaped names and search empty state.');

assert.equal(ctx.waiverBenefitCents('50%'),null);assert.equal(ctx.waiverBenefitCents('PHP 10,000.50'),1000050);assert.equal(ctx.waiverBenefitCents('1000-2000'),null);
ctx.window.scholarshipCatalog=[['External grant','External and Government Grants','','','PHP 2,000']];
ctx.renderCollegeWaivers([{id:'1',status:'Approved',scholarships:['External grant'],year:'2026-2027',semester:'2nd Semester'}],'');ctx.openCollegeWaivers(0);assert(node('collegeWaiverRoster').innerHTML.includes('2,000.00'));
ctx.renderCollegeWaivers([{id:'1',status:'Approved',scholarships:['External grant'],awardDetails:{'External grant':{benefit:'PHP 500',status:'Approved'}}}],'');ctx.openCollegeWaivers(0);assert(node('collegeWaiverRoster').innerHTML.includes('500.00'));assert(!node('collegeWaiverRoster').innerHTML.includes('2,000.00'));
console.log('PASS: benefit-derived waivers, historical priority, catalog fallback and non-money benefit exclusion.');

ctx.renderCollegeWaivers([{id:'1',status:'Approved',scholarships:['External grant'],awardDetails:{'External grant':{benefit:'Per Government Program Guidelines (Per Batch; Approved Applicants Only)',status:'Approved'}}}],'');
ctx.openCollegeWaivers(0);assert(node('collegeWaiverRoster').innerHTML.includes('Amount not specified'));assert(!node('collegeWaiverRoster').innerHTML.includes('Government Program Guidelines'));
console.log('PASS: nonnumeric benefit descriptions do not appear in the amount column.');

ctx.renderCollegeWaivers([
{id:'1',status:'Approved',scholarships:['External grant'],year:'2026-2027',semester:'1st Semester'},
{id:'2',name:'Second Student',course:'College',status:'Approved',scholarships:['External grant'],year:'2026-2027',semester:'2nd Semester'},
{id:'3',name:'Previous Student',course:'College',status:'Approved',scholarships:['External grant'],year:'2025-2026',semester:'2nd Semester'}], '');
ctx.openCollegeWaivers(0);node('collegeWaiverYear').value='2026-2027';node('collegeWaiverSemester').value='2nd Semester';ctx.renderCollegeWaiverRoster();
assert(node('collegeWaiverRoster').innerHTML.includes('Second Student'));assert(!node('collegeWaiverRoster').innerHTML.includes('Previous Student'));assert.equal(node('collegeWaiverRosterCount').textContent,'1 matching records');assert.equal(node('collegeWaiverBreakdown').children[1].textContent,'1 records');
node('collegeWaiverYear').value='2000-2001';ctx.renderCollegeWaiverRoster();assert(node('collegeWaiverRoster').innerHTML.includes('No waiver records'));
console.log('PASS: combined school year/semester filtering and filtered summary counts.');

let paginatedRows;
ctx.tablePage=(id,rows)=>{paginatedRows=rows;return rows.slice(0,2);};
ctx.renderCollegeWaivers([
{id:'1',name:'Unspecified',course:'College',status:'Approved',scholarships:['External grant'],awardDetails:{'External grant':{benefit:'Guidelines'}}},
{id:'2',name:'Specified',course:'College',status:'Approved',scholarships:['External grant'],awardDetails:{'External grant':{benefit:'PHP 500'}}},
{id:'3',name:'Zero amount',course:'College',status:'Approved',scholarships:['External grant'],awardDetails:{'External grant':{benefit:0}}}
],'');
ctx.openCollegeWaivers(0);
assert.deepEqual(Array.from(paginatedRows,row=>row.id),['2','3','1']);
assert(!node('collegeWaiverRoster').innerHTML.includes('Amount not specified'));
assert(node('collegeWaiverBreakdown').children[2].textContent.includes('500.00'));
console.log('PASS: specified amounts including zero precede unspecified records before pagination; totals preserved.');
