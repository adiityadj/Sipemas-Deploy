# SIPEMAS Bojongsoang

Portal pengaduan masyarakat Desa Bojongsoang. Proyek ini menggunakan Laravel 12, Blade, dan SQLite untuk pengembangan lokal.

## Menjalankan di Windows

Gunakan PHP 8.2 atau lebih baru, Composer, dan ekstensi PHP PDO SQLite, Fileinfo, serta GD untuk pengujian foto. Jalankan dari folder proyek dengan PowerShell.

~~~powershell
cd 'D:\CAPSTONE PADIL\sipemas'
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File database/database.sqlite
}
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
~~~

Buka [SIPEMAS lokal](http://127.0.0.1:8000). Jika proyek ini sudah diinisialisasi, cukup jalankan perintah terakhir.

## Akun dan alur pengaduan

Semua akun masuk dengan email dan kata sandi. Aplikasi membuka halaman sesuai peran yang sudah ditetapkan pada akun.

- Akun Warga dari halaman **Daftar** menunggu pemeriksaan domisili. Melalui **Verifikasi Warga**, Admin Desa atau Super Admin mencocokkan nama dan alamat dengan daftar warga resmi Desa Bojongsoang. Warga bisa mengajukan laporan setelah disetujui.
- **Admin Desa** mengelola laporan dan menetapkan peran Warga, Petugas Penanganan, serta Kepala Desa melalui **Kelola Peran**.
- **Petugas Penanganan** menerima tugas, memperbarui progres, dan mengirim foto hasil penanganan. Tugas aktif kembali ke antrean admin apabila peran petugas berubah.
- **Kepala Desa** melihat rekap bulanan dan memberi arahan kepada admin serta petugas terkait.
- **Super Admin** dapat menetapkan semua peran melalui **Kelola Peran → Ubah Role**, misalnya mengubah Warga menjadi Petugas Penanganan. Perubahan peran atau penghapusan akun harus menyisakan satu Super Admin. Pengaduan dan riwayatnya tetap tersimpan saat akun dihapus.

Melalui **Kelola Peran → Buat Akun**, Admin Desa dapat membuat akun Petugas Penanganan dan Kepala Desa. Super Admin dapat membuat ketiga jenis akun perangkat desa, termasuk Admin Desa. Siapkan nama lengkap, email, peran, dan kata sandi untuk akun baru.

Akun **Warga** dapat memilih nama akun di header lalu membuka **Profil Saya** untuk mengubah nama, email, kontak, dan kata sandi. Penggantian email atau kata sandi meminta kata sandi saat ini.

Pengaduan baru harus memakai pasangan kategori dan subkategori yang tersedia. Saat admin menyetujui laporan, sistem menugaskan satu akun Petugas yang tersedia. Jika petugas belum tersedia atau jumlahnya lebih dari satu, periksa pengaturan peran sebelum menugaskan. Saat diminta revisi, warga bisa memperbarui semua isian pada tiket yang sama, termasuk mengganti atau mempertahankan foto.

Untuk mengirim tautan **Lupa Kata Sandi** ke kotak masuk, atur URL situs yang dapat dibuka pengguna di `APP_URL` dan gunakan layanan email, misalnya `MAIL_MAILER=smtp` dengan konfigurasi SMTP yang sesuai di `.env`. Pada pengembangan lokal, pengaturan `MAIL_MAILER=log` mencatat email ke log aplikasi.

Buat akun Super Admin pertama dari terminal proyek.

~~~powershell
php artisan sipemas:buat-super-admin
~~~

Untuk mengisi database pengujian lokal dengan empat akun contoh, jalankan perintah berikut dari folder proyek.

~~~powershell
php artisan db:seed
~~~

Seeder membuat akun Super Admin, Admin Desa, Petugas, dan Kepala Desa. Akun Petugas baru memakai email `petugas@sipemas.id` dan kata sandi awal `password`. Jalankan seeder pada database yang dipakai web setelah mengubah email akun contoh. Seeder menggunakan email untuk mengenali akun yang sudah ada dan mempertahankan kata sandinya.

Untuk memberi email ke akun lama, gunakan ID yang ditampilkan di **Kelola Peran** dan masukkan alamat email pemilik akun saat diminta. Pemilik akun kemudian bisa masuk dengan kata sandi sebelumnya.

~~~powershell
php artisan sipemas:tetapkan-email ID_AKUN
~~~

Halaman **Lacak Tiket** menampilkan nomor tiket, status, dan waktu pembaruan. Detail dan foto tersedia bagi pemilik pengaduan dan perangkat desa yang berwenang. Foto disimpan di dalam direktori privat aplikasi. Pertahankan dan cadangkan kunci aplikasi bersama data karena aplikasi menggunakannya untuk mengenkripsi kontak warga.

## Logo dan foto beranda

Atur nama file di [config/sipemas.php](config/sipemas.php). Lokasinya relatif terhadap folder `public`.

| Aset | Lokasi bawaan | Kunci konfigurasi |
| --- | --- | --- |
| Foto latar beranda | `public/images/beranda.jpg` | `cover` |
| Logo header dan ikon tab | `public/images/logo-sipemas.png` | `logo` |

Simpan gambar di lokasi bawaan atau ubah nilai konfigurasi agar sesuai dengan nama dan ekstensi file. Jika konfigurasi Laravel di-cache, jalankan `php artisan config:clear` setelah mengubah nama file di konfigurasi.

Beranda memakai gradasi hijau saat file foto tidak tersedia. File logo dari kode diprioritaskan saat tersedia. Jika file itu belum ada, SIPEMAS memakai logo yang tersimpan di **Tampilan Situs** atau ikon bawaan.

## Pengujian

~~~powershell
php artisan test
~~~

Pengujian alur pengaduan memakai SQLite dalam memori, akun fiktif, dan penyimpanan foto sementara.
