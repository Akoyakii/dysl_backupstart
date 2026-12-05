import csv,json,re
from pathlib import Path

def rows(name):
 result=[]
 for line in Path(name).read_text(encoding='utf-8').splitlines():
  m=re.search(r"\('([^']+)', (NULL|'[^']*'), '(.+)'\)[,;]?$",line.strip())
  if m:result.append((m[1],json.loads(m[3].replace("''", "'").replace('\\\\','\\'))))
 return result
renew=rows('sample-renewal-2026-2027.sql');profiles={r['id']:r for k,r in renew if k=='scholars'}
assert len(profiles)==500
for k,r in renew:
 entry=int(r['id'][:4]);year=int(r.get('period',r.get('year'))[:4]);level=int(re.search(r'(\d+)(?:st|nd|rd|th) Year',r['course'])[1])
 assert year-entry+1==level and 1<=level<=4,(k,r['id'])
 assert r['id'] in profiles
 assert r['_sampleBatch']=='scholarhub-renewal-demo-2026-2027'
roster=list(csv.DictReader(Path('sample-renewal-2026-2027-roster.csv').read_text(encoding='utf-8').splitlines()))
assert {r['student_id'] for r in roster}==set(profiles)
old=rows('sample-scholars-2025-2026.sql');data=json.loads(Path('sample-scholars-2025-2026.json').read_text(encoding='utf-8'))['records']
for kind in ['scholars','discountHistory']:
 assert {r['id']:r for k,r in old if k==kind}=={r['id']:r for r in data[kind]}
assert len(old)==1000
repair=Path('repair-demo-data.sql').read_text(encoding='utf-8')
assert repair.count('START TRANSACTION;')==1 and repair.count('COMMIT;')==1
assert len(rows('repair-demo-data.sql'))==len(renew)+len(old)
print('PASS: 500 consistent renewal cohorts; all 852 history records within years 1-4; 500 matching roster IDs; SQL/JSON parity for 1000 older-demo records; one repair transaction.')

for name in ["repair-demo-data.sql", "sample-renewal-2026-2027-rollback.sql"]:
 sql=Path(name).read_text(encoding="utf-8")
 assert not re.search(r"DELETE\s+history\b",sql,re.I)
 assert "DELETE demo_history\nFROM records AS demo_history\nJOIN records AS demo" in sql
print("PASS: MariaDB-safe multi-table DELETE aliases.")
