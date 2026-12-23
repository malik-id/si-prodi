from playwright.sync_api import sync_playwright
from pathlib import Path
p=Path(__file__).resolve().parents[1]; url=(p/'prototype/index.html').as_uri()
with sync_playwright() as w:
 b=w.chromium.launch(executable_path='/usr/bin/chromium',args=['--no-sandbox'])
 page=b.new_page(viewport={'width':1440,'height':1000}); errors=[]; page.on('pageerror',lambda e:errors.append(str(e)))
 page.set_content((p/"prototype/index.html").read_text()); page.screenshot(path=str(p/'preview/dashboard-fakultas.png'),full_page=True)
 def role(x): page.locator('#role').select_option(x)
 def nav(x): page.locator(f'#nav [data-id="{x}"]').click()
 def act(a,id): page.locator(f'#app [data-action="{a}"][data-id="{id}"]').first.click()
 def save(): page.locator('#modalForm button[type=submit]').click()
 def fill(name,value): page.locator(f'#modalForm [name="{name}"]').fill(value)
 assert page.locator('.m-value').all_text_contents()==['7','3','2','42,9%']
 role('inf'); page.screenshot(path=str(p/'preview/dashboard-prodi.png'),full_page=True)
 nav('plans'); assert not page.locator('#app').get_by_text('Review kurikulum dan RPS',exact=True).count()
 assert page.locator('#app [data-action=program]').count()==0
 role('si');nav('plans');page.screenshot(path=str(p/'preview/usulan-prodi.png'),full_page=True)
 act('program','new');fill('name','Program uji UI');fill('objective','Tujuan uji');fill('target','1 luaran');fill('output','Laporan');fill('pic','PIC uji');save();assert page.locator('#app tr').filter(has_text='Program uji UI').count()==1
 act('submit','genap-SI-plan');fill('note','Mohon review');save();assert page.locator('#app').get_by_text('Diajukan',exact=True).count()==1
 role('dean');assert page.locator('.m-value').all_text_contents()==['7','3','2','42,9%'];nav('review');page.screenshot(path=str(p/'preview/review-dokumen.png'),full_page=True)
 act('decision','genap-SI-plan');page.locator('#modalForm [name=status]').select_option('REVISION_REQUIRED');fill('note','Perbaiki target');save();role('si');nav('plans');act('revision','genap-SI-plan');assert 'v2' in page.locator('#app').inner_text();act('submit','genap-SI-plan');save();role('dean');nav('review');act('decision','genap-SI-plan');fill('note','Disetujui untuk demo');save();nav('dashboard');assert page.locator('.m-value').first.inner_text()=='11'
 role('inf');nav('monitor');page.screenshot(path=str(p/'preview/realisasi.png'),full_page=True);act('realize','genap-P2');page.locator('#modalForm [name=status]').select_option('COMPLETED');fill('progress','80');fill('result','Rekap uji');fill('proof','Bukti uji');save();assert '100%' in page.locator('#formError').inner_text();fill('progress','100');save();assert not page.locator('#dialog').is_visible()
 role('mutu');nav('evidence');eid=page.locator('#app tr').filter(has_text='Bukti uji').locator('[data-action=verifyE]').get_attribute('data-id');act('verifyE',eid);fill('note','Diperiksa');save();nav('kpi');page.screenshot(path=str(p/'preview/indikator-kinerja.png'),full_page=True);act('verifyK','genap-INF-K2');fill('note','Diperiksa');save()
 role('inf');nav('reports');act('submit','genap-INF-lpj');assert 'narasi' in page.locator('#toast').inner_text().lower();act('openDoc','genap-INF-lpj');act('narrative','genap-INF-lpj');fill('narrative','Evaluasi simulasi.');save();act('openDoc','genap-INF-lpj');page.screenshot(path=str(p/'preview/lpj-prodi.png'),full_page=True);act('submit','genap-INF-lpj');save();role('dean');nav('review');act('decision','genap-INF-lpj');fill('note','Final demo');save();role('inf');nav('monitor');assert page.locator('#app [data-action=realize]').count()==0
 role('dean');nav('consolidation');assert 'Finalisasi diblokir' in page.locator('#app').inner_text();page.screenshot(path=str(p/'preview/konsolidasi.png'),full_page=True)
 role('si');nav('reports');act('openDoc','genap-SI-lpj');act('narrative','genap-SI-lpj');fill('narrative','Evaluasi SI simulasi.');save();act('submit','genap-SI-lpj');save();role('dean');nav('review');act('decision','genap-SI-lpj');fill('note','Final SI demo');save();nav('consolidation');assert 'Seluruh LPJ prodi telah disahkan' in page.locator('#app').inner_text();act('openDoc','genap-FIKOM-lpj');act('narrative','genap-FIKOM-lpj');fill('narrative','Evaluasi fakultas simulasi.');save();nav('reports');act('openDoc','genap-FIKOM-lpj');assert page.locator('#printDoc tr').filter(has_text='Workshop Artificial Intelligence lintas prodi').count()==1;act('submit','genap-FIKOM-lpj');save();role('rector');nav('review');act('decision','genap-FIKOM-lpj');fill('note','Pengesahan fakultas contoh');save();nav('archive');act('openDoc','genap-FIKOM-lpj');assert page.locator('#printDoc tr').filter(has_text='Workshop Artificial Intelligence lintas prodi').count()==1;assert 'Disetujui' in page.locator('#printDoc').inner_text()
 role('pic');nav('dashboard');assert page.locator('#app').get_by_text('Kegiatan saya',exact=True).count();assert not page.locator('#app').get_by_text('Standardisasi RPS berbasis OBE',exact=False).count();assert page.locator('#nav [data-id=plans]').count()==0
 for x in ['super','rector','lpm','dean','fac','mutu','inf','si','admininf','adminsi','pic']:
  role(x)
  for n in page.locator('#nav button').all():
   nav(n.get_attribute('data-id'))
 page.locator('#period').select_option('ganjil');role('inf');nav('plans');assert page.locator('#app [data-action=program],#app [data-action=submit]').count()==0;nav('archive');act('openDoc','ganjil-INF-lpj');assert 'Data contoh semester.' in page.locator('#app').inner_text()
 # mobile screenshot and overflow
 mob=b.new_page(viewport={'width':390,'height':844},is_mobile=True,has_touch=True);mob.set_content((p/"prototype/index.html").read_text());mob.screenshot(path=str(p/'preview/mobile.png'),full_page=True);assert mob.evaluate('document.documentElement.scrollWidth <= innerWidth');mob.locator('#menuToggle').click();assert mob.locator('#sidebar').is_visible();mob.locator('#nav [data-id=plans]').click();assert not mob.locator('#sidebar').is_visible()
 assert not errors, errors
 print('PASS: dashboard calculations, role scope, create/submit/revision/approval, realization validation, evidence/KPI verification, LPJ freeze, consolidation block and final approval, unique shared program, archive, 11 roles, mobile nav; zero page errors')
 b.close()
