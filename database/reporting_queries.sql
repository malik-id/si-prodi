-- Contoh query MySQL 8.0; bind @scope_id di server setelah authorization.
-- Bukan untuk merender LPJ historis; gunakan snapshot yang telah disahkan.
-- 1. Keterlaksanaan baseline unit (program tambahan tidak masuk denominator).
WITH baseline AS (
  SELECT wp.id AS program_id
  FROM documents d
  JOIN work_program_versions wv ON wv.document_version_id=d.baseline_version_id
  JOIN work_programs wp ON wp.id=wv.work_program_id AND wp.proposal_document_id=d.id
  WHERE d.unit_period_id=@scope_id AND d.document_type='PROPOSAL' AND wv.disposition='INCLUDED'
), latest_official AS (
  SELECT r.*, ROW_NUMBER() OVER (PARTITION BY work_program_id ORDER BY sequence_no DESC) rn
  FROM program_realizations r JOIN baseline b ON b.program_id=r.work_program_id
  WHERE r.official=TRUE
)
SELECT COUNT(b.program_id) AS planned,
       COUNT(CASE WHEN r.status='COMPLETED' THEN 1 END) AS completed,
       COUNT(CASE WHEN r.status='CANCELLED' THEN 1 END) AS cancelled,
       ROUND(100.0*COUNT(CASE WHEN r.status='COMPLETED' THEN 1 END)/NULLIF(COUNT(b.program_id),0),2) AS baseline_completion_percent
FROM baseline b LEFT JOIN latest_official r ON r.work_program_id=b.program_id AND r.rn=1;

-- 2. Jumlah dosen unik fakultas, hanya prodi langsung + fakultas sendiri,
-- memakai konteks periode induk. Definisi populasi dan jenis assignment perlu divalidasi.
SELECT COUNT(DISTINCT la.lecturer_id) AS unique_lecturers
FROM lecturer_assignments la JOIN unit_periods up ON up.id=la.unit_period_id
WHERE up.id=@scope_id OR up.parent_unit_period_id=@scope_id;

-- 3. Status sumber LPJ fakultas, untuk prodi wajib LPJ.
SELECT ou.code, ou.name, child.id AS source_unit_period_id,
       dv.id AS approved_version_id, dv.version_no,
       CASE WHEN dv.id IS NULL THEN 'MISSING' ELSE 'FINAL' END AS source_status
FROM unit_periods child
JOIN organizational_units ou ON ou.id=child.unit_id AND ou.unit_type='STUDY_PROGRAM'
LEFT JOIN documents d ON d.unit_period_id=child.id AND d.document_type='LPJ'
LEFT JOIN document_versions dv ON dv.id=d.active_version_id AND dv.document_id=d.id AND dv.status='APPROVED'
WHERE child.parent_unit_period_id=@scope_id AND child.requires_report=TRUE;

-- 4. Coverage KPI: versi hasil terbaru yang memakai target aktif; bila target tidak ada,
-- indikator tetap dihitung sebagai belum dapat dievaluasi. Jangan fallback diam-diam ke hasil lama.
WITH active_targets AS (
 SELECT a.id assignment_id, t.id target_version_id
 FROM indicator_assignments a LEFT JOIN indicator_target_versions t
 ON t.indicator_assignment_id=a.id AND t.status='APPROVED'
 WHERE a.unit_period_id=@scope_id AND a.active=TRUE
), ranked AS (
 SELECT r.*, ROW_NUMBER() OVER(PARTITION BY r.indicator_assignment_id ORDER BY r.version_no DESC) rn
 FROM performance_results r JOIN active_targets t ON t.assignment_id=r.indicator_assignment_id AND t.target_version_id=r.target_version_id
)
SELECT COUNT(t.assignment_id) AS assigned,
 COUNT(CASE WHEN r.verification_status='VERIFIED' AND r.evaluation_status IN ('MET','NOT_MET') THEN 1 END) AS verified_evaluable,
 COUNT(CASE WHEN r.verification_status='VERIFIED' AND r.evaluation_status='MET' THEN 1 END) AS met,
 COUNT(CASE WHEN r.id IS NULL OR r.verification_status='UNMEASURED' THEN 1 END) AS unmeasured,
 ROUND(100.0*COUNT(CASE WHEN r.verification_status='VERIFIED' AND r.evaluation_status='MET' THEN 1 END)/
 NULLIF(COUNT(CASE WHEN r.verification_status='VERIFIED' AND r.evaluation_status IN ('MET','NOT_MET') THEN 1 END),0),2) AS percent_met
FROM active_targets t LEFT JOIN ranked r ON r.indicator_assignment_id=t.assignment_id AND r.rn=1;
