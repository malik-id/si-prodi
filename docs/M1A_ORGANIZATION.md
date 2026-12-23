# M1a — Fondasi Master Organisasi

## Lingkup dan batas akses

M1a menyiapkan migration, model, service transaksi, seeder pilot eksplisit dan pengujian MySQL untuk FR-ORG-01, sebagian FR-ORG-02, UC-01, BR-01 dan BR-06. AC-01 diuji melalui penambahan fakultas/prodi baru tanpa mengubah source code. Seluruh FR tetap berstatus belum Done sampai UI, policy, audit dan review manusia terpenuhi. FR-ORG-03 (kategori/template), upload logo privat, penugasan akses dan periode menunggu slice berikutnya.

**Keputusan sementara M1a:** tidak membuka HTTP endpoint, Filament resource, atau akses produksi ke master organisasi. Service internal dan perintah CLI baca hanya pada local/testing. Role dan permission M1b harus diberlakukan di backend sebelum layanan organisasi dapat digunakan oleh pengguna institusi. Penetapan pejabat di sini hanya metadata, bukan grant role.

## Skema

- `universities`: identitas institusi.
- `organizational_units`: UNIVERSITY / FACULTY / STUDY_PROGRAM, kode unik per universitas, satu akar.
- `unit_hierarchy_history`: riwayat induk efektif dengan composite FK satu universitas dan satu interval terbuka.
- `unit_profile_versions`: nama/kode resmi diisi server, VMTS dan alamat/kontak tervalidasi, versi efektif. Logo baru belum dapat diunggah.
- `unit_officials`: jabatan deskriptif, referensi akun opsional, riwayat nama dan masa berlaku.

Migration memakai DDL lima tabel dari baseline `database/schema.mysql.sql` (MySQL 8.4), dijalankan dan dibatalkan secara berurutan oleh Laravel. Jangan menjalankan SQL baseline secara bersamaan dengan migration. Tidak menambah dependensi.

## Aturan service dan histori

1. Membuat universitas, unit akar dan profil versi pertama dalam satu transaksi.
2. Kode unit unik per universitas; tipe induk wajib UNIVERSITY → FACULTY → STUDY_PROGRAM. Tidak ada pindah universitas.
3. Perubahan diserialisasi melalui lock universitas sebelum unit. Perpindahan prodi menutup interval lama pada instant UTC yang sama dengan pembukaan interval baru. Interval [valid_from, valid_to); valid_to eksklusif. Tidak ada perubahan efektif surut atau terjadwal pada M1a.
4. Nonaktifkan unit tanpa hard-delete; fakultas dengan anak aktif tidak dapat dinonaktifkan; reaktivasi memerlukan induk aktif. Status universitas/akar tidak dapat diubah melalui operasi ini.
5. Ubah nama atau VMTS dengan versi profil baru; histori lama dan logo storage key sebelumnya tidak dihapus. Kode identitas tetap; profil input tidak dapat menentukan code/name/logo key sendiri.
6. Pejabat baru menutup jabatan aktif sebelumnya; jabatan dapat diakhiri. Data pejabat tidak memberikan kewenangan login.
7. Seeder pilot tidak menimpa perubahan yang telah ada. Jika tidak cocok dengan baseline pilot, transaksi dibatalkan.

Tidak ada API publik untuk mengubah data. Pengamanan aktor/role, audit atomik, histori status nonaktif per periode, dan penguncian data periode/final document perlu disambungkan pada M1b/M1c serta milestone pelaporan.

## Uji lokal

Gunakan branch `feature/m1a-organization` dan .env pengembangan lokal (MySQL 8.4, database `siprodi` khusus pengembangan, kredensial sendiri). Jangan menjalankan perintah seed/migrate terhadap database produksi.

```bash
composer install
npm ci
php artisan migrate
php artisan db:seed --class=PilotOrganizationSeeder
php artisan organization:tree UMBP
npm run build
```

Seeder harus dipanggil eksplisit; hanya menerima APP_ENV local/testing, koneksi MySQL localhost/127.0.0.1 dan nama DB sesuai lingkungan (siprodi/siprodi_test). DatabaseSeeder default tetap kosong. Data awal: UMBP → FIKOM → INF dan SI. Kode pilot masih perlu konfirmasi institusi. Tidak ada akun, password, pejabat, mahasiswa, atau data akademik asli yang dibuat.

Untuk tests gunakan database `siprodi_test` terpisah dan kredensial test, sesuai .env.testing.example. CI menggunakan service MySQL ephemeral. `OrganizationTest` membungkus data fixture dalam transaksi yang di-rollback; CI juga mencoba rollback dan reapply migration terbaru pada DB disposable saja.

```bash
php artisan migrate --env=testing
php artisan test
vendor/bin/pint --test
```

## Traceability dan kriteria review

| Skenario | Kriteria |
|---|---|
| Seed pilot dua kali | Tidak ada duplikasi, tidak membuat akun |
| Tambah fakultas/prodi generik | Kode unik, struktur sah, profil awal |
| Tipe induk/cross institution | Service menolak; composite FK menolak data langsung |
| Pindah prodi | Versi induk lama tetap dapat dibaca; satu current history |
| Nonaktif/reaktivasi | Anak aktif tidak terputus; induk aktif wajib |
| Ubah nama/VMTS | Histori dan identitas server tetap; satu versi terbuka |
| Ganti/akhiri pejabat | Histori jabatan tetap, bukan role |
| Produksi | Service dan CLI sementara ditolak |

Hasil CI harus diverifikasi pada commit yang direview. Selesai migration/service bukan berarti FR telah Done atau aplikasi siap produksi.
