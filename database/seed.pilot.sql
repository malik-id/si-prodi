-- Fresh database only. No users/passwords, no semester dates, no permissions granted.
START TRANSACTION;
INSERT INTO universities (code,name) VALUES ('UMBP','Universitas Mega Buana Palopo');
SET @u = LAST_INSERT_ID();
INSERT INTO organizational_units (university_id,code,name,unit_type) VALUES (@u,'UMBP','Universitas Mega Buana Palopo','UNIVERSITY');
SET @root = LAST_INSERT_ID();
INSERT INTO organizational_units (university_id,code,name,unit_type) VALUES (@u,'FIKOM','Fakultas Ilmu Komputer','FACULTY');
SET @fikom = LAST_INSERT_ID();
INSERT INTO organizational_units (university_id,code,name,unit_type) VALUES (@u,'INF','S1 Informatika','STUDY_PROGRAM');
SET @inf = LAST_INSERT_ID();
INSERT INTO organizational_units (university_id,code,name,unit_type) VALUES (@u,'SI','S1 Sistem Informasi','STUDY_PROGRAM');
SET @si = LAST_INSERT_ID();
INSERT INTO unit_hierarchy_history (university_id,unit_id,parent_unit_id,valid_from) VALUES (@u,@fikom,@root,UTC_TIMESTAMP(6)),(@u,@inf,@fikom,UTC_TIMESTAMP(6)),(@u,@si,@fikom,UTC_TIMESTAMP(6));
INSERT INTO roles (code,name) VALUES
('SUPER_ADMIN','Super Admin'),('UNIVERSITY_LEADER','Pimpinan Universitas'),('LPM','Lembaga Penjaminan Mutu'),('DEAN','Dekan'),('FACULTY_ADMIN','Admin Fakultas'),('FACULTY_QUALITY','Penjaminan Mutu Fakultas'),('HEAD_OF_PROGRAM','Ketua Program Studi'),('PROGRAM_ADMIN','Admin Prodi'),('PIC','Dosen/PIC');
INSERT INTO program_categories (unit_id,code,version_no,name) VALUES
(@fikom,'B01',1,'Tata Kelola dan Manajemen Program Studi'),
(@fikom,'B02',1,'Pendidikan dan Pembelajaran'),
(@fikom,'B03',1,'Pengelolaan Skripsi dan Tugas Akhir'),
(@fikom,'B04',1,'Kemahasiswaan'),
(@fikom,'B05',1,'Pengembangan Sumber Daya Manusia'),
(@fikom,'B06',1,'Penelitian dan Publikasi Ilmiah'),
(@fikom,'B07',1,'Pengabdian kepada Masyarakat'),
(@fikom,'B08',1,'Kerja Sama'),
(@fikom,'B09',1,'Sarana dan Prasarana'),
(@fikom,'B10',1,'Promosi Program Studi'),
(@fikom,'B11',1,'Penjaminan Mutu dan Akreditasi');
COMMIT;
