# DUITKU – Catatan Keuangan Pribadi (Luxury Elegant Edition)

Aplikasi web manajemen dan pencatatan keuangan pribadi eksklusif yang dibangun dengan **PHP Native**, **MySQL**, **HTML5**, **CSS3**, **JavaScript**, **Bootstrap 5**, dan **Chart.js**. Dirancang khusus dengan palet warna **Luxury Elegant – Gold, Ivory, Burgundy, dan Silver** untuk menghadirkan pengalaman pembukuan finansial yang mewah, prestisius, profesional, dan akurat.

---

## 💎 Identitas Visual & Palet Warna Luxury Elegant

Aplikasi ini menerapkan konsep estetika berkelas tinggi secara konsisten di seluruh modul:
* **Burgundy (`#800020`) & Dark Burgundy (`#4A0E1C`)**: Digunakan sebagai warna dominan pada sidebar mewah, header modal, tombol sekunder, dan kartu metrik pengeluaran.
* **Gold (`#C5A253`) & Light Gold (`#E6D5A8`)**: Digunakan pada tombol aksi utama, ikon-ikon penting, aksen aktif navigasi, dan highlight nominal.
* **Ivory (`#FFFFF0`) & Soft Ivory (`#F8F5ED`)**: Digunakan sebagai warna latar belakang halaman dan kartu dashboard agar sejuk, bersih, dan nyaman di mata.
* **Silver (`#C0C0C0`) & Slate Border (`#D8D2C4`)**: Digunakan untuk garis pembatas, outline tabel, dan kartu metrik pendukung.
* **Kontras Teks Gelap (`#262122`)**: Memastikan seluruh tulisan dan angka finansial mudah dibaca dan tajam.

---

## 🌟 Fitur Utama Aplikasi

### 1. Login dan Registrasi
- Registrasi akun pengguna baru dengan validasi server-side.
- Login terproteksi dengan verifikasi hash kata sandi `password_verify()` dan `password_hash()` (Bcrypt).
- Isolasi Data Pengguna: Setiap pengguna hanya dapat mengakses dan mengelola catatan keuangannya sendiri (`user_id` enforced).
- Session aman dengan konfigurasi `HttpOnly`, `SameSite`, dan token proteksi CSRF di setiap form.
- Dilengkapi **Akun Demo 1-Klik**:
  - **Email:** `demo@duitku.com`
  - **Password:** `admin123`

### 2. Dashboard Interaktif
- **4 Kartu Metrik Finansial:**
  - Total Saldo Kas Bebas (Kas cair siap pakai)
  - Total Pemasukan (All-time & bulan ini)
  - Total Pengeluaran (All-time & bulan ini)
  - Total Tabungan Tersimpan
- **Banner Total Kekayaan Bersih (Net Worth)**: Mencegah pencatatan ganda antara saldo bebas dan tabungan.
- **Financial Health Check**: Evaluasi otomatis rasio tabungan dan kondisi surplus/defisit bulanan.
- **Grafik Tren Pemasukan vs Pengeluaran 6 Bulan Terakhir** (Dual-bar Chart.js bergradasi Burgundy & Gold).
- **Grafik Komposisi Pengeluaran per Kategori** (Doughnut Chart.js).
- **Tabel Riwayat Transaksi Terbaru**.

### 3. Pemasukan dan Pengeluaran
- Pencatatan transaksi pemasukan (*income*) dan pengeluaran (*expense*).
- Pemilihan kategori dinamis berdasarkan jenis transaksi yang dipilih.
- Format nominal Rupiah otomatis saat mengetik (`.input-rupiah`).
- Tambah, Edit, Hapus (dengan konfirmasi), dan Rincian Detail Transaksi.
- Filter transaksi berdasarkan: rentang tanggal (dari-sampai), jenis transaksi, kategori, dan pencarian kata kunci deskripsi.
- Kelola Kategori Mandiri: Tambah, edit, dan hapus kategori dengan kustomisasi ikon (Bootstrap Icons) dan pemilih warna hex.

### 4. Anggaran Bulanan & Target Tabungan
- **Anggaran (Budgets):**
  - Mengatur plafon batas belanja bulanan per kategori.
  - Tracking real-time nominal terpakai vs sisa anggaran.
  - Progress bar dinamis dengan indikator warna (Hijau &lt; 60%, Biru 60-79%, Oranye &ge; 80%, Merah &ge; 100%).
  - **Sistem Peringatan Otomatis:** Muncul banner notifikasi saat pengeluaran kategori mencapai 80% atau melampaui batas (*overbudget*).
- **Target Tabungan (Savings Goals):**
  - Pembuatan target impian (nama impian, nominal target, tenggat waktu, catatan motivasi).
  - Fitur **Setor Tabungan**: Mencatat mutasi simpanan secara langsung.
  - Progress bar pencapaian tabungan dan persentase terkumpul.
  - **Bebas Dobel Akuntansi:** Uang yang disetor ke tabungan dialokasikan dari kas bebas ke aset tabungan tanpa menambah pengeluaran operasional semu.
  - Riwayat lengkap seluruh transaksi setoran tabungan.

### 5. Laporan Keuangan & Cetak PDF
- Filter periode laporan: Harian, Mingguan, Bulanan, Tahunan, atau Rentang Tanggal Kustom.
- Ringkasan Neraca Saldo: Total pemasukan, total pengeluaran, dan saldo bersih (*net cashflow*).
- Grafik garis perkembangan aliran kas sepanjang periode.
- Rincian tabel transaksi pembukuan.
- **Cetak Laporan / Simpan PDF:** Format faktur/laporan resmi dengan header Luxury DUITKU, ringkasan neraca, dan lembar pengesahan tanda tangan yang dioptimalkan untuk cetak A4.
- Ekspor langsung laporan ke berkas Excel dan CSV.

### 6. Import & Export Data Massal
- **Import Data:**
  - Mendukung berkas **Excel (.xlsx)** dan **CSV (.csv)** murni tanpa dependensi Composer.
  - Validasi ketat format berkas dan tipe kolom: `tanggal, jenis_transaksi, kategori, nominal, keterangan`.
  - **Pratinjau Data (Preview):** Data diperiksa dan ditampilkan terlebih dahulu dalam tabel pratinjau sebelum disimpan permanen ke database.
  - Opsi pembuatan kategori otomatis jika nama pos belum ada di akun.
  - Notifikasi jumlah baris yang berhasil atau gagal diimpor.
- **Export Data:**
  - Ekspor seluruh transaksi ke **Excel (.xlsx / .xls)** dengan tabel berwarna Luxury.
  - Ekspor ke **CSV** ber-encoding UTF-8 BOM untuk kompatibilitas Microsoft Excel Windows.
- **Download Template:**
  - Disediakan berkas template resmi `template_transaksi.xlsx` dan `template_transaksi.csv` yang dapat langsung diunduh beserta contoh isian.

### 7. Saran, Tanggapan & Saran Keuangan Cerdas
- **Saran & Tanggapan:**
  - Formulir pengiriman saran pengembangan, kritik membangun, tanggapan pengalaman, dan laporan kendala aplikasi.
  - Riwayat masukan yang pernah dikirim lengkap dengan status (*Terkirim*, *Ditinjau*, *Telah Direspons*) dan tanggapan admin.
- **Saran Keuangan Cerdas (Automated Financial Insights):**
  - **Analisis Kategori Terbesar:** Mengidentifikasi pos pengeluaran tertinggi bulan ini beserta porsi persentasenya.
  - **Analisis Tren & Peningkatan Pengeluaran:** Membandingkan belanja bulan berjalan dengan bulan lalu (kenaikan/penghematan nominal & persentase).
  - **Rekomendasi Kaidah 50/30/20:** Menghitung alokasi ideal kebutuhan pokok (50%), gaya hidup (30%), dan tabungan (20%) dari pemasukan aktual Anda.
  - **Pengingat Target Tabungan:** Menghitung jumlah setoran bulanan yang diperlukan agar target impian tercapai tepat waktu.

---

## 🗄️ Struktur Database (`duitku_db`)

Database terdiri dari 8 tabel berelasi dengan integritas Foreign Key (`ON DELETE CASCADE`):
1. `users` &mdash; Data akun pengguna (nama, email unik, hash password, no telepon, mata uang).
2. `categories` &mdash; Pos kategori pemasukan dan pengeluaran per pengguna.
3. `transactions` &mdash; Catatan transaksi arus kas harian.
4. `budgets` &mdash; Batas plafon anggaran kategori per bulan dan tahun.
5. `savings_goals` &mdash; Target impian tabungan dan batas waktu.
6. `savings_transactions` &mdash; Mutasi setoran tabungan.
7. `feedback` &mdash; Riwayat kritik, saran, tanggapan, dan kendala pengguna.
8. `user_settings` &mdash; Preferensi ambang batas peringatan anggaran (default: 80%).

---

## 📂 Struktur Folder Proyek

```
APLIKASI_BUTIK/
├── assets/
│   ├── css/
│   │   └── style.css            # Desain Luxury Elegant (Gold, Burgundy, Ivory, Silver)
│   └── js/
│       └── main.js              # Interaksi JavaScript, format Rupiah, konfirmasi hapus
├── auth/
│   ├── login.php                # Halaman login aman
│   ├── register.php             # Halaman registrasi akun baru
│   ├── logout.php               # Hapus session & logout
│   └── profile.php              # Profil akun & ganti kata sandi
├── budgets/
│   ├── index.php                # Kelola anggaran & peringatan 80%
│   ├── create.php               # Simpan plafon anggaran
│   ├── edit.php                 # Perbarui anggaran
│   └── delete.php               # Hapus anggaran
├── categories/
│   ├── index.php                # Daftar kategori pemasukan & pengeluaran
│   ├── create.php               # Tambah kategori
│   ├── edit.php                 # Edit kategori
│   └── delete.php               # Hapus kategori aman
├── config/
│   ├── app.php                  # Session, Base URL, CSRF helper, timezone
│   ├── database.php             # Koneksi PDO MySQL
│   └── helpers.php              # Format Rupiah, tanggal Indo, sanitizer, auth guard
├── database/
│   ├── database.sql             # Skema DDL & seed default
│   └── seed_data.sql            # Data transaksi & anggaran simulasi
├── feedback/
│   ├── index.php                # Kirim saran, kritik, laporan bug & riwayat
│   └── advice.php               # Analisis cerdas data transaksi & penghematan
├── import_export/
│   ├── index.php                # Halaman unggah & ekspor data
│   ├── import.php               # Proses parser, validasi baris & pratinjau
│   ├── export_excel.php         # Unduh file Excel
│   ├── export_csv.php           # Unduh file CSV
│   └── download_template.php    # Unduh template resmi .xlsx / .csv
├── includes/
│   ├── alert.php                # Komponen notifikasi flash
│   ├── footer.php               # Footer aplikasi & script bundle
│   ├── header.php               # Navbar atas & layout head
│   ├── sidebar.php              # Sidebar Burgundy-Gold
│   └── simple_xlsx.php          # Parser & Exporter XLSX/CSV PHP Native
├── reports/
│   ├── index.php                # Laporan keuangan lengkap & grafik
│   └── print.php                # Format cetak PDF / print A4
├── savings/
│   ├── index.php                # Target impian & setoran tabungan
│   ├── create.php               # Buat target tabungan baru
│   ├── edit.php                 # Edit target tabungan
│   ├── delete.php               # Hapus target tabungan
│   ├── deposit.php              # Proses mutasi setoran tabungan
│   └── history.php              # Riwayat mutasi setoran
├── templates/
│   ├── template_transaksi.csv   # Template isian CSV
│   └── template_transaksi.xlsx  # Template isian XLSX
├── database.sql                 # Berkas SQL siap impor di phpMyAdmin
├── index.php                    # Dashboard utama aplikasi
├── setup.php                    # Web 1-Click Database Setup Wizard
└── README.md                    # Dokumentasi lengkap
```

---

## 🚀 Panduan Instalasi & Cara Menjalankan di Laragon

### Langkah 1: Persiapan Folder di Laragon
1. Pastikan folder proyek ini berada di direktori web root Laragon, yaitu:
   ```
   C:\laragon\www\APLIKASI_BUTIK
   ```
   *(Atau buat Virtual Host di Laragon atau jalankan langsung dari path workspace Anda).*

### Langkah 2: Menjalankan Server Laragon
1. Buka aplikasi **Laragon**.
2. Klik tombol **"Start All"** untuk menjalankan server Apache dan MySQL.

### Langkah 3: Setup Database MySQL
Anda dapat memilih salah satu dari dua cara mudah berikut:

#### Cara A (Paling Mudah – 1-Click Setup Wizard):
1. Buka browser dan akses URL:
   ```
   http://localhost/APLIKASI_BUTIK/setup.php
   ```
2. Halaman Setup Wizard akan memeriksa koneksi MySQL secara otomatis.
3. Pastikan centang opsi *"Sertakan data simulasi contoh"* aktif.
4. Klik tombol emas **"Inisialisasi Database Otomatis"**.
5. Database `duitku_db`, tabel, kategori, dan data demo langsung aktif seketika!

#### Cara B (Manual melalui phpMyAdmin):
1. Buka browser dan masuk ke **phpMyAdmin**: `http://localhost/phpmyadmin`.
2. Klik menu **Import**.
3. Pilih file `database.sql` yang ada di root folder aplikasi (`database.sql`).
4. Klik tombol **Import** di bagian bawah.
5. (Opsional) Jika ingin memasukkan data transaksi contoh, Anda juga dapat mengimpor berkas `database/seed_data.sql`.

---

## 🔑 Masuk ke Akun Aplikasi

Akses aplikasi melalui peramban web:
```
http://localhost/APLIKASI_BUTIK/
```

Gunakan akun demo yang telah disediakan:
* **Alamat Email:** `demo@duitku.com`
* **Kata Sandi:** `admin123`

Atau klik menu **"Daftar Akun Baru"** untuk membuat akun pribadi Anda sendiri. Seluruh kategori dasar akan otomatis dibuatkan khusus untuk akun baru Anda!

---

## 🛡️ Standar Keamanan Sistem

- **PDO Prepared Statements:** Seluruh manipulasi query database menggunakan binding parameter terproteksi untuk mencegah serangan SQL Injection.
- **Cross-Site Scripting (XSS) Prevention:** Seluruh data teks yang ditampilkan ke layar diproses melalui fungsi pembungkus `e()` (`htmlspecialchars` dengan UTF-8).
- **Cross-Site Request Forgery (CSRF):** Setiap formulir POST dilindungi dengan verifikasi token kriptografis acak `hash_equals()`.
- **Password Hashing:** Sandi pengguna diamankan dengan algoritma hashing standar industri `PASSWORD_BCRYPT`.
- **Session Protection:** Cookie sesi dikonfigurasi dengan flag `HttpOnly`, `SameSite=Lax`, dan regenerasi Session ID saat login untuk mencegah *session hijacking* dan *fixation*.
- **Data Isolation Policy:** Semua filter data secara ketat mengunci klausa `WHERE user_id = :user_id` sehingga pengguna tidak dapat melihat atau memodifikasi data keuangan milik akun lain.

---
**DUITKU Luxury Wealth &copy; 2026** &mdash; *Kemewahan dan Ketelitian dalam Mengelola Finansial Pribadi.*

