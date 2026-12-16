# Mayora Production Monitoring (CodeIgniter 4)

Prototipe Mayora terhubung ke CodeIgniter 4 dan MySQL. Produk, mesin,
operator, perintah produksi, catatan produksi, dan pemeriksaan QC disimpan
di database, bukan di `localStorage`.

## Menjalankan dengan XAMPP

1. Gunakan PHP XAMPP versi 8.2 atau lebih baru dan aktifkan MySQL/MariaDB di
   XAMPP Control Panel.
2. Salin `.env.example` menjadi `.env`. Sesuaikan koneksi database jika
   username/password MySQL Anda tidak menggunakan nilai default XAMPP.
3. Siapkan database dengan salah satu cara berikut:
   - **phpMyAdmin:** pilih **Import** dan impor `database/mayora.sql`. Skrip
     membuat database `mayora_db`, seluruh tabel, dan data contoh.
   - **Migration:** buat database kosong bernama `mayora_db`, lalu jalankan
     `php spark migrate` dan `php spark db:seed DemoSeeder`.
   Jangan jalankan kedua cara sekaligus.
4. Jalankan `php spark migrate` dan `php spark db:seed AuthSeeder` untuk
   membuat tabel akun beserta akun role bawaan.
5. Dari folder proyek, jalankan `php spark serve --port 8091`.
6. Buka `http://localhost:8091` lalu login menggunakan salah satu akun role.

## Login dan role

Setelah menjalankan migration dan `php spark db:seed AuthSeeder`, gunakan akun berikut:

| Role | Username | Password |
|---|---|---|
| Super Admin | `superadmin` | `SuperAdmin123!` |
| Admin | `admin` | `Admin123!` |
| Production Manager | `manager` | `Manager123!` |
| Production Operator | `operator` | `Operator123!` |
| Quality Control | `qc` | `Qc123456!` |

Super Admin dapat mengakses seluruh modul. Hak akses lain dibatasi oleh
session login dan filter role pada route API. Kata sandi disimpan sebagai
password hash, bukan teks biasa.

## Pengelolaan pengguna oleh Super Admin

Super Admin memiliki menu **Kelola Pengguna** untuk menambah atau menghapus
akun pekerja. Data pekerja mencakup ID pengguna, nama lengkap, username,
tanggal lahir, role/bidang pekerjaan, departemen, nomor telepon, email, dan
alamat. Password awal pengguna dibuat dari tanggal lahir menggunakan format
`YYYY-MM-DD` dan disimpan sebagai password hash.

Super Admin juga dapat mengedit data pekerja, melihat/menyembunyikan password
melalui menu pengguna, dan mengganti password pekerja. Password ditampilkan
untuk kebutuhan administratif lokal; data produksi/internal sebaiknya tidak
menggunakan penyimpanan password plain pada deployment publik.

Jika dependensi belum tersedia, jalankan `composer install` dari folder ini.

## Struktur database

- `products`, `machines`, `operators`: data master.
- `production_orders`: target, jadwal, status, dan ringkasan hasil perintah.
- `production_records`: riwayat unit yang dicatat pada monitoring produksi.
- `quality_inspections`: riwayat unit diperiksa dan unit gagal QC.

Endpoint API tersedia di `/api`. Status order bergerak dari `Pending` ke
`InProgress`, lalu `QC` dan `Completed` sesuai hasil produksi serta QC.

Pemilihan peran pada halaman masih berupa simulasi seperti prototipe awal,
bukan autentikasi/otorisasi akun. Gunakan hanya untuk pengujian lokal; jangan
publikasikan ke jaringan sebelum menambahkan login dan pembatasan akses API.

---

# CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
