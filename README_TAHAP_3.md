# SI-PRODI — Paket Tahap 3

- `docs/USE_CASE.md`: 31 spesifikasi use case, sembilan aktor, empat diagram use case dan matriks 71 FR asli.
- `docs/ACTIVITY_DIAGRAM.md`: 12 diagram aktivitas dengan trace WF/UC dan guard.
- `docs/diagrams/`: SVG hasil render Graphviz, sumber DOT, PlantUML use case, dan Mermaid activity. Buka SVG langsung di browser atau Markdown viewer yang mendukung SVG. PlantUML dan Mermaid source belum dirender di sini.

Salin folder docs ke repositori SI-PRODI yang sudah berisi SRS, BUSINESS_RULES dan WORKFLOW.

## Pemeriksaan otomatis

- Seluruh 71 FR pada SRS v1.0 terpetakan minimal satu UC.
- Semua kode BR dan UC yang digunakan pada data generator valid; WF-01 sampai WF-09 tercakup.
- 12 diagram aktivitas memiliki jalur dari start ke seluruh node dan kemungkinan mencapai end.
- 16 SVG berhasil dirender menggunakan Graphviz dan lolos parsing XML. Ini bukan validasi formal UML atau pengujian aplikasi.

## Batasan

Draft; mandat persetujuan fakultas, template dan indikator resmi, kurikulum SI serta kebijakan pengecualian tetap perlu validasi. Diagram use case per kelompok menunjukkan asosiasi, bukan akses mutlak. PlantUML source belum dikompilasi dan Mermaid belum dirender.
