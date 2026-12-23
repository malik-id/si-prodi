"""Render a frozen proposal. No database access, network, macros or user paths."""
import json
import os
import re
import subprocess
import sys
from pathlib import Path
from zipfile import ZipFile

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_TAB_ALIGNMENT, WD_TAB_LEADER
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor


FONT = 'Times New Roman'
LIMIT = 50


def clean(value):
    text = str(value if value is not None else '')
    if re.search(r'[\x00-\x08\x0b\x0c\x0e-\x1f\ufffe\uffff]', text):
        raise ValueError('Unsupported document characters')
    return text


def field(paragraph, instruction, result):
    for name, value in [('begin', None), ('instruction', instruction), ('separate', None)]:
        run = paragraph.add_run()
        if name == 'instruction':
            element = OxmlElement('w:instrText')
            element.set(qn('xml:space'), 'preserve')
            element.text = value
        else:
            element = OxmlElement('w:fldChar')
            element.set(qn('w:fldCharType'), name)
        run._r.append(element)
    paragraph.add_run(result)
    end = OxmlElement('w:fldChar')
    end.set(qn('w:fldCharType'), 'end')
    paragraph.add_run()._r.append(end)


def paragraph(doc, label, value):
    p = doc.add_paragraph()
    p.add_run(label + ': ').bold = True
    p.add_run(clean(value) or 'Belum dicatat')


def table(doc, headings, rows, widths):
    t = doc.add_table(rows=1, cols=len(headings))
    t.style = 'Table Grid'
    t.autofit = False
    for column, width in zip(t.columns, widths):
        column.width = Cm(width)
    for values in [headings, *rows]:
        cells = t.rows[0].cells if values is headings else t.add_row().cells
        for i, value in enumerate(values):
            cells[i].width = Cm(widths[i])
            cells[i].text = clean(value)
            p = cells[i].paragraphs[0]
            p.paragraph_format.space_after = Pt(4)
            p.paragraph_format.space_before = Pt(3)
            for run in p.runs:
                run.font.size = Pt(11)
                run.bold = values is headings
            if values is headings:
                shading = OxmlElement('w:shd')
                shading.set(qn('w:fill'), 'E8EDF3')
                cells[i]._tc.get_or_add_tcPr().append(shading)
    t.rows[0]._tr.get_or_add_trPr().append(OxmlElement('w:tblHeader'))
    doc.add_paragraph().paragraph_format.space_after = Pt(0)


def build(data, path, pages=None):
    doc = Document()
    sec = doc.sections[0]
    sec.page_width, sec.page_height = Cm(21), Cm(29.7)
    sec.top_margin, sec.bottom_margin = Cm(2.5), Cm(2.5)
    sec.left_margin, sec.right_margin = Cm(3), Cm(2.5)
    sec.different_first_page_header_footer = True
    style = doc.styles['Normal']
    style.font.name, style.font.size = FONT, Pt(12)
    style.paragraph_format.line_spacing = 1.15
    style.paragraph_format.space_after = Pt(6)
    for n, size in [('Heading 1', 15), ('Heading 2', 13), ('Heading 3', 12)]:
        s = doc.styles[n]
        s.font.name, s.font.size, s.font.bold = FONT, Pt(size), True
        s.font.color.rgb = RGBColor.from_string('17365D')
    for name in ['Header', 'Footer']:
        doc.styles[name].font.name = FONT
        doc.styles[name].font.size = Pt(10)
    footer = sec.footer.paragraphs[0]
    footer.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    footer.add_run('SI-PRODI | Halaman ')
    field(footer, ' PAGE ', '1')
    doc.core_properties.author = 'SI-PRODI'
    doc.core_properties.title = 'Usulan Program Kerja Semester'
    marker = f"SI-PRODI / Dokumen {data['document_id']} / Versi {data['version_no']}"
    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    title.paragraph_format.space_before = Pt(112)
    r = title.add_run('USULAN PROGRAM KERJA\nSEMESTER')
    r.font.size, r.bold, r.font.color.rgb = Pt(22), True, RGBColor.from_string('17365D')
    for line in [data['unit_name'], data.get('faculty_name') or '', data.get('university_name') or '', data['period_label']]:
        if line:
            p = doc.add_paragraph(clean(line))
            p.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p.runs[0].font.size = Pt(16)
            p.runs[0].bold = True
    p = doc.add_paragraph(marker)
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(28)
    p = doc.add_paragraph('Salinan isi pengajuan pilot. Status pengesahan hanya tercatat pada SI-PRODI; bukan tanda tangan elektronik.')
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(12)
    doc.add_page_break()
    p = doc.add_paragraph('DAFTAR ISI')
    p.runs[0].bold, p.runs[0].font.size = True, Pt(15)
    sections = data['template']['sections']
    labels = [f"{i}. {s['label']}" for i, s in enumerate(sections, 1)]
    # Cached entries remain readable; Word can update this real TOC field.
    cached = '\n'.join(label + (f'\t{pages[i]}' if pages else '') for i, label in enumerate(labels))
    p = doc.add_paragraph()
    p.paragraph_format.tab_stops.add_tab_stop(Cm(15), WD_TAB_ALIGNMENT.RIGHT, WD_TAB_LEADER.DOTS)
    field(p, ' TOC \\o "1-1" \\h \\z \\u ', cached)
    p = doc.add_paragraph('Daftar isi dapat diperbarui melalui Update Field di Word.')
    p.runs[0].italic = True
    p.runs[0].font.size = Pt(10)
    doc.add_page_break()
    paragraph(doc, 'Identitas dokumen', marker)
    paragraph(doc, 'Pengaju', data['submitter_name'])
    paragraph(doc, 'Cut-off (UTC)', data['cutoff_at'])
    paragraph(doc, 'Ketepatan pengajuan', 'Lewat tenggat (pilot)' if data['late_submission'] else 'Tidak lewat tenggat')
    addendum = data.get('addendum')
    if addendum:
        paragraph(doc, 'Jenis dokumen', 'ADDENDUM')
        paragraph(doc, 'Baseline awal', f"Versi {addendum['baseline_version_no']} ({addendum['baseline_count']} kegiatan)")
        paragraph(doc, 'Versi sumber', f"Versi {addendum['source_version_no']} ({addendum['source_count']} kegiatan)")
        paragraph(doc, 'Rencana pengganti', f"{addendum['proposed_count']} kegiatan")
        paragraph(doc, 'Otorisasi addendum', f"#{addendum['request_id']} / {addendum['decided_at']} UTC")
        paragraph(doc, 'Alasan permohonan', addendum['reason'])
        paragraph(doc, 'Catatan otorisasi', addendum['decision_note'])
    profile = data['profile'] or {}
    for key, label in [('address', 'Alamat'), ('vision', 'Visi'), ('mission', 'Misi'), ('goals', 'Sasaran'), ('objectives', 'Tujuan unit')]:
        if profile.get(key):
            paragraph(doc, label, profile[key])
    anchors = [marker]
    programs = [p for p in data['programs'] if p['disposition'] == 'INCLUDED']
    if not programs:
        raise ValueError('No included activities')
    for label, section in zip(labels, sections):
        doc.add_heading(clean(label), level=1)
        key = section['key']
        if key == 'academic_context':
            a = data['academic']
            doc.add_paragraph(f"Rekap tercatat pada cut-off: {a['students']} catatan mahasiswa; {a['lecturers']} dosen unik ditugaskan. Jumlah tercatat bukan bukti kelengkapan populasi.")
            if a['groups']:
                table(doc, ['Angkatan', 'Jalur', 'Status', 'Jumlah'], [[g[k] for k in ['cohort_year', 'entry_path', 'status', 'total']] for g in a['groups']], [3, 4.5, 5.5, 2.5])
        if key != 'programs':
            doc.add_paragraph(clean(data['narrative'].get(key)) or 'Belum dicatat')
            continue
        if addendum:
            doc.add_heading('Perubahan terhadap versi sumber', level=2)
            paragraph(doc, 'Narasi', 'Berubah' if addendum['narrative_changed'] else 'Tetap')
            if addendum['changes']:
                change_labels = {'ADDED': 'Tambahan', 'MODIFIED': 'Diubah', 'REMOVED': 'Dikeluarkan', 'RESTORED': 'Dipulihkan'}
                table(doc, ['Kode / program', 'Perubahan', 'Baseline', 'Alasan pengeluaran'],
                      [[f"{p['code']} / {p['title']}", change_labels[p['type']], 'Ya' if p['in_baseline'] else 'Tidak', p.get('removal_reason') or '-'] for p in addendum['changes']],
                      [5.5, 3, 2, 5])
            doc.add_paragraph('Kegiatan yang dikeluarkan tetap dipertahankan pada baseline awal jika sebelumnya termasuk baseline.')
        table(doc, ['Kode / bidang', 'Nama program', 'Prioritas'], [[f"{p['code']} / {p['category_code']}", p['title'], p['priority']] for p in programs], [4, 8.5, 3])
        for p in programs:
            title = f"{p['code']} - {p['title']}"
            doc.add_heading(clean(title), level=2)
            anchors.append(clean(p['code']) + ' - ')
            paragraph(doc, 'Bidang', p['category_name'])
            for k, label in [('background', 'Latar belakang'), ('objective', 'Tujuan'), ('planned_output', 'Luaran'), ('support_needed', 'Kebutuhan dukungan')]:
                paragraph(doc, label, p.get(k))
            for entry in p['schedules']:
                paragraph(doc, 'Jadwal', f"{entry['start_date']} - {entry['end_date']} {entry.get('description') or ''}")
            for entry in p['targets']:
                target = f"{entry['target_value']} {entry['unit']}" if entry['target_value'] is not None else entry['target_text']
                paragraph(doc, f"Target - {entry['label']}", target)
            for entry in p['pics']:
                paragraph(doc, 'PIC', f"{entry['user_name']} - {entry['responsibility']}")
            for entry in p['participants']:
                paragraph(doc, 'Peserta', f"{entry['unit_name']} - {entry['planned_contribution']}")
    update = OxmlElement('w:updateFields')
    update.set(qn('w:val'), 'true')
    doc.settings.element.append(update)
    doc.save(path)
    with ZipFile(path) as archive:
        if archive.testzip() is not None or 'word/document.xml' not in archive.namelist():
            raise ValueError('Invalid DOCX archive')
    return labels, anchors


def run(args, timeout=45):
    return subprocess.run(args, check=True, capture_output=True, timeout=timeout, text=True, env={**os.environ, 'LC_ALL': 'C.UTF-8'}).stdout


def normalize(value):
    return re.sub(r'\s+', ' ', value).strip()


def convert(folder):
    pdf = folder / 'proposal.pdf'
    pdf.unlink(missing_ok=True)
    profile = (folder / 'lo-profile').as_uri()
    run(['libreoffice', '-env:UserInstallation=' + profile, '--headless', '--convert-to', 'pdf:writer_pdf_Export', '--outdir', str(folder), str(folder / 'proposal.docx')])
    info = run(['pdfinfo', str(pdf)], 15)
    match = re.search(r'^Pages:\s+(\d+)', info, re.M)
    if not match or not 3 <= int(match[1]) <= LIMIT:
        raise ValueError('PDF page limit exceeded or document incomplete')
    text = run(['pdftotext', '-layout', str(pdf), '-'], 15)
    pages = text.split('\f')
    if not pages[-1].strip():
        pages.pop()
    if len(pages) != int(match[1]) or any(not page.strip() for page in pages):
        raise ValueError('Unexpected blank page or page count')
    return [normalize(page) for page in pages]


def render(source, folder):
    if source.stat().st_size > 2_097_152:
        raise ValueError('Snapshot exceeds renderer size limit')
    data = json.loads(source.read_text(encoding='utf-8'))
    if data['schema_version'] != 1 or not data['programs']:
        raise ValueError('Unsupported proposal snapshot')
    docx = folder / 'proposal.docx'
    labels, anchors = build(data, docx)
    first = convert(folder)
    # Derive page numbers from the first render, skipping cover/TOC.
    positions = [next(i + 1 for i, page in enumerate(first) if i >= 2 and normalize(label) in page) for label in labels]
    build(data, docx, positions)
    final = convert(folder)
    actual = [next(i + 1 for i, page in enumerate(final) if i >= 2 and normalize(label) in page) for label in labels]
    if actual != positions or any(normalize(anchor) not in ' '.join(final) for anchor in anchors):
        raise ValueError('PDF content or table of contents did not stabilize')
    if 'DAFTAR ISI' not in final[1] or 'Error! Bookmark not defined' in ' '.join(final):
        raise ValueError('Invalid table of contents')
    if len(final) > LIMIT or any(not p.is_file() or p.stat().st_size > 10_485_760 for p in [docx, folder / 'proposal.pdf']):
        raise ValueError('Output limit exceeded')
    print(json.dumps({'pages': len(final), 'sections': len(labels), 'programs': len(anchors) - 1}))


if __name__ == '__main__':
    try:
        render(Path(sys.argv[1]).resolve(strict=True), Path(sys.argv[2]).resolve(strict=True))
    except Exception:
        print('Proposal render or automated validation failed.', file=sys.stderr)
        sys.exit(1)
