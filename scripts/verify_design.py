#!/usr/bin/env python3
"""Static design handover verification. Does not execute Laravel, MySQL or browser tests."""
from pathlib import Path
import hashlib
import json
import re
from collections import Counter
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
D = ROOT / 'docs'

def require(condition, message):
    if not condition:
        raise SystemExit('FAIL: ' + message)

def read(name):
    return (D / name).read_text(encoding='utf-8')

def rows(text, pattern):
    return re.findall(pattern, text, re.M)

manifest = json.loads(read('design_baseline.sha256.json'))
for rel, expected in manifest.items():
    p = ROOT / rel
    require(p.is_file(), 'missing baseline: ' + rel)
    require(hashlib.sha256(p.read_bytes()).hexdigest() == expected, 'baseline changed: ' + rel + ' (review and deliberately rebaseline approved revisions)')
print(f'PASS: {len(manifest)} design files match current baseline SHA-256')

srs = read('SRS.md')
fr = rows(srs, r'^\| (FR-[A-Z]+-\d+) \| .*? \| ([MSC]) \|$')
require(len(fr) == len(dict(fr)) == 71, 'FR count/uniqueness')
require(Counter(dict(fr).values()) == {'M': 60, 'S': 9, 'C': 2}, 'priorities')
for name, pattern, total in [('BR',r'^\| (BR-\d+) \|',27),('NFR',r'^\| (NFR-\d+) \|',18),('AC',r'^\| (AC-\d+) \|',22)]:
    matches = rows(srs, pattern)
    require(len(matches) == len(set(matches)) == total, name+' count/uniqueness')
uc = {i:(p, c) for i,p,c in rows(read('USE_CASE.md'),r'^\| (FR-[A-Z]+-\d+) \| ([MSC]) \| (.*?) \|$')}
ui = {i:(p,c,v) for i,p,c,v in rows(read('UI_TRACEABILITY.md'),r'^\| (FR-[A-Z]+-\d+) \| ([MSC]) \| (.*?) \| (.*?) \|$')}
bk_rows = rows(read('IMPLEMENTATION_BACKLOG.md'),r'^\| (FR-[A-Z]+-\d+) \| ([MSC]) \| (M\d+) \| (.*?) \| (.*?) \| (T-FR-[A-Z]+-\d+) \| (\w+(?: \w+)*) \|$')
require(len(bk_rows)==71 and len({x[0] for x in bk_rows})==71,'backlog count')
require(set(uc)==set(ui)==set(dict(fr))=={x[0] for x in bk_rows},'FR coverage')
for i,p,m,c,v,t,status in bk_rows:
    require(dict(fr)[i]==p and uc[i]==(p,c) and ui[i]==(p,c,v) and t=='T-'+i,'trace mismatch '+i)
    require((p=='M' and m in {'M1','M2','M3','M4'}) or (p=='S' and m=='M6') or (p=='C' and m=='M7'),'priority/milestone '+i)
    require(status in {'TODO','IN PROGRESS','REVIEW','DONE','BLOCKED'},'unknown status '+i)
    require(re.search(r'^\| '+re.escape(t)+r' \|',read('IMPLEMENTATION_BACKLOG.md'),re.M) is not None,'test design '+i)
print('PASS: 71 FR matched to SRS priority, UC/UI, milestone and planned test ID; 27 BR, 18 NFR, 22 AC')

plan = read('TEST_PLAN.md')
for p,total in [(r'^\| (AC-\d+) \|',22),(r'^\| (NFR-\d+) \|',18)]:
    require(set(rows(plan,p))==set(rows(srs,p)) and len(rows(plan,p))==total,'test plan AC/NFR')
print('PASS: test plan contains all AC and NFR IDs')

schema=json.loads((ROOT/'database/schema_manifest.json').read_text(encoding='utf-8'))
ddl=(ROOT/'database/schema.mysql.sql').read_text(encoding='utf-8')
tables=rows(ddl,r'^CREATE TABLE `([^`]+)`')
require(len(tables)==len(schema)==72 and set(tables)==set(schema),'schema table names/count')
svg=list((D/'diagrams').glob('*.svg'))
require(len(svg)==23,'SVG count')
for p in svg:
    ET.parse(p)
print('PASS: 72 schema table names matched; 23 SVG files parse as XML')

links=0
for p in list(D.glob('*.md'))+list(ROOT.glob('*.md')):
    for link in re.findall(r'\]\(([^)]+)\)',p.read_text(encoding='utf-8')):
        if link.startswith(('http://','https://','#','mailto:')):
            continue
        target=link.split('#')[0]
        if target:
            require((p.parent/target).exists(),f'missing link {p.name}: {target}')
            links+=1
print(f'PASS: {links} local Markdown links resolve')
print('Static handover checks complete. No Laravel/MySQL runtime, security or production readiness claim.')
