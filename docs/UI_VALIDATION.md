# Validasi prototipe UI/UX

Pengujian browser Playwright + Chromium dilakukan terhadap isi HTML mandiri yang dimuat dengan set_content (navigasi file:// diblokir kebijakan lingkungan pengujian). Tidak ada external asset/network. Screenshot diambil dari tampilan browser dengan viewport desktop 1440×1000 dan mobile 390×844. Dashboard desktop dan mobile telah diperiksa visual. Uji di browser lain dan audit aksesibilitas formal belum dilakukan.

| Skenario | Hasil |
|---|---|
| Dashboard awal: 7 baseline, 3 selesai, 2 berjalan, 42,9% | Lulus |
| Scope demo Informatika tidak menampilkan program SI dan usulan final tidak dapat diedit melalui UI | Lulus |
| Kaprodi SI menambah program draft dan mengajukan usulan | Lulus |
| Usulan belum disahkan tidak masuk denominator | Lulus |
| Dekan meminta revisi, Kaprodi membuat versi 2 dan mengajukan, Dekan menyetujui | Lulus |
| Realisasi selesai pada progress 80% ditolak; 100% + hasil + metadata bukti diterima | Lulus |
| Verifikasi bukti dan KPI oleh Mutu Fakultas | Lulus |
| LPJ tanpa narasi ditolak; LPJ dengan narasi dan data terverifikasi dapat diajukan dan disetujui | Lulus |
| Realisasi LPJ prodi final tidak dapat diedit dari UI | Lulus |
| Konsolidasi diblokir saat LPJ prodi belum lengkap | Lulus |
| Setelah kedua LPJ final, fakultas dapat mengajukan dan approver contoh mengesahkan; kegiatan bersama tampil sekali | Lulus |
| PIC hanya melihat kegiatan ditugaskan; menu usulan tidak tersedia | Lulus |
| Seluruh navigasi yang tersedia untuk 11 konteks demo dibuka tanpa pageerror | Lulus |
| Periode Ganjil arsip hanya baca; LPJ historis tampil | Lulus |
| Mobile: halaman tidak overflow horizontal dan drawer dapat dibuka/ditutup | Lulus |

Hasil akhir: zero JavaScript pageerror pada rangkaian uji di atas. `tests/test_prototype.py` adalah skrip pengujian yang dapat digunakan kembali dengan Python Playwright dan Chromium di `/usr/bin/chromium` (sesuaikan executable_path untuk sistem lain). Skrip menggunakan data demo dan membuat ulang screenshot. Pengujian ini bukan security test backend, pengujian SQL, verifikasi ekspor Word/PDF, atau UAT institusi. Tidak ada autentikasi/otorisasi nyata, database, integrasi SIAKAD, upload file atau penyimpanan data lintas reload. Versi final di demo adalah snapshot memori untuk ilustrasi; histori versi konten lengkap, addendum, pengecualian resmi, RTL lintas periode, pengelolaan konfigurasi dan arsip artefak resmi tetap diimplementasikan pada Tahap 7.
