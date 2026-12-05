const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('assets/js/reports.js','utf8');
const context = vm.createContext({});
vm.runInContext(source.slice(source.indexOf('function reportMetricDetails('),source.indexOf('function openReportMetric(')),context);
const history = [
 {id:'1',name:'Ada',scholarships:['TES','Internal'],year:'2026-2027',semester:'1st Semester'},
 {id:'1',name:'Ada',scholarships:['TES'],year:'2025-2026',semester:'2nd Semester'},
 {id:'2',name:'Ben',scholarships:['Internal'],year:'2026-2027',semester:'1st Semester'}
];
const details = (key,rows=history,selected='') => context.reportMetricDetails(key,rows,[['TES','External','','Tuition','PHP 500']],selected);
assert.equal(details('availments').rows.length,4);
assert.equal(details('availments',history,'TES').rows.length,2);
assert.equal(details('students').rows.length,2);
assert.equal(details('students').rows[0][2],'TES, Internal');
assert.equal(details('programs',[]).rows.length,1);
assert.equal(details('years').rows.length,2);
assert.equal(details('years').rows[1][2],2);
assert.equal(details('years').rows[1][3],3);
assert.equal(details('availments',[]).rows.length,0);
assert.equal(details('unknown'),null);
const view = fs.readFileSync('views/reports.php','utf8');
assert.equal((view.match(/data-click="openReportMetric"/g)||[]).length,4);
assert.ok(view.includes('id="reportMetricDialog"'));
console.log('PASS: all four cards, assignment counts, distinct students, full catalog, year totals, selected scholarship, and empty records.');
