const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('assets/js/core.js','utf8');const code=source.slice(source.indexOf('function tablePage('),source.indexOf('function bindRecordControls('));
let controls=[],input;
const pager={dataset:{},hidden:true,set innerHTML(html){this.html=html;controls=Array.from(html.matchAll(/<button([^>]*)>/g),match=>({dataset:{page:/data-page="([^"]+)"/.exec(match[1])[1]},disabled:/\sdisabled(?:\s|$)/.test(match[1]),addEventListener(type,fn){this.click=fn;}}));input={value:/<input[^>]*value="([^"]+)"/.exec(html)[1],events:{},addEventListener(type,fn){this.events[type]=fn;},focus(){}};},querySelectorAll(){return controls;},querySelector(){return input;}};
const ctx={window:{_systemSettings:{pageSize:10}},document:{getElementById:()=>pager}};vm.createContext(ctx);vm.runInContext(code,ctx);
const rows=Array.from({length:200},(_,i)=>i);let filters=[];function render(){return ctx.tablePage('test',rows,filters,render);}
assert.equal(render()[0],0);assert.equal(controls.length,2);assert(pager.html.indexOf('Previous')<pager.html.indexOf('aria-label="Page number"'));assert(pager.html.indexOf('aria-label="Page number"')<pager.html.indexOf('>Next'));
input.value='12';let prevented=false;input.events.keydown({key:'Enter',preventDefault(){prevented=true;}});assert(prevented);assert.equal(render()[0],110);
input.value='999';input.events.change();assert.equal(render()[0],190);assert(controls.at(-1).disabled);
input.value='0';input.events.change();assert.equal(render()[0],0);assert(controls[0].disabled);
input.value='';input.events.change();assert.equal(Number(input.value),1);
input.value='2.5';input.events.change();assert.equal(Number(input.value),1);
input.value='5';input.events.change();filters=['changed'];assert.equal(render()[0],0);
ctx.tablePage('test',[],['empty'],()=>{});assert(pager.hidden);assert(pager.html.includes('Rows 0'));
console.log('PASS: typed page jump, Enter handling, bounds, invalid input, filter reset and empty state.');
