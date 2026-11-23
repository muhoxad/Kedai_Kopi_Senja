# Sistem Manajemen Kedai Kopi Senja

**Uji Kompetensi Keahlian (UKK) Rekayasa Perangkat Lunak — Tahun Pelajaran 2026**  
Soal 3: Varian C (Kafe)  

---

## 1. Ringkasan
**Sistem Manajemen Kedai Kopi Senja** adalah aplikasi kasir dan inventaris berbasis web desktop yang dirancang untuk mendigitalisasi pencatatan transaksi serta pengelolaan stok bahan baku pada Kedai Kopi Senja. Pengguna sistem ini terdiri dari **Kasir** (bertugas mencatat pesanan pelanggan, memantau dan mengubah status pesanan secara berjenjang, membatalkan pesanan berstatus Baru, mencetak struk, serta mereset password akun pelanggan) dan **Manajer** (bertugas mengelola data bahan baku beserta batas minimumnya, mengatur daftar menu beserta status aktifnya, menyusun resep produk, mencatat stok masuk, serta menganalisis laporan penjualan, daftar bahan menipis, dan margin keuntungan). Sistem ini menyelesaikan masalah pencatatan manual berbasis kertas yang rawan hilang dan mencegah terjadinya pesanan pada menu yang bahannya sudah habis melalui pemotongan stok otomatis berdasarkan takaran resep.

---

## 2. Teknologi

| Komponen | Teknologi | Alasan Pemilihan |
| :--- | :--- | :--- |
| **Bahasa Backend** | PHP (Native) | Ringan, mudah dijalankan pada server lokal tanpa konfigurasi rumit, serta memudahkan kontrol penuh terhadap logika bisnis dan kueri database. |
| **Tampilan Web Desktop** | HTML5, CSS3, JavaScript | Membangun antarmuka pengguna (UI) yang bersih, responsif untuk layar desktop Kasir dan Manajer, serta tidak bergantung pada *library* berat. |
| **Database Relasional** | MySQL (`db_kedai_kopi_senja`) | Menyimpan data terstruktur dengan relasi antar tabel (`pengguna`, `bahan_baku`, `menu`, `resep`, `transaksi`, `detail_transaksi`, `pelanggan`). |
| **Web Server Lokal** | Apache (XAMPP) | Lingkungan pengembangan lokal standar yang stabil untuk menjalankan skrip PHP dan manajemen database via phpMyAdmin. |
| **Aplikasi Mobile (APK)** | *(Tidak dikerjakan)* | Fokus pengembangan dialokasikan sepenuhnya pada kestabilan sistem web desktop dan akurasi logika database. |

---

## 3. Cara Menjalankan Server
Panduan berikut dibuat untuk perangkat dengan sistem operasi **Windows** menggunakan **XAMPP**:

1. **Siapkan Web Server & Database:**
   * Buka **XAMPP Control Panel**, lalu jalankan modul **Apache** dan **MySQL** hingga berstatus *Running* (hijau).
   * Salin folder proyek `Coding_UKK` ke dalam direktori `C:\xampp\htdocs\`.
2. **Buat Database:**
   * Buka browser dan akses `http://localhost/phpmyadmin`.
   * Buat database baru dengan nama **`db_kedai_kopi_senja`**.
   * Impor struktur tabel serta data awal (`bahan.csv`, `menu.csv`, `resep.csv`, `master_kategori_menu.csv`) yang tersedia di folder proyek.
3. **Jalankan Seeder Data Demo:**
   * Jalankan data demo pada `impor/seed_stok_demo.csv` atau sesuaikan stok bahan **Susu UHT** menjadi **0.3 liter (300 ml)** sebelum demonstrasi dimulai.
4. **Konfigurasi Koneksi & Layanan:**
   * Pastikan konfigurasi koneksi database pada file `Website/manager/koneksi.php` sudah sesuai (`host: localhost`, `user: root`, `password: ""`, `db: db_kedai_kopi_senja`).
5. **Akses Aplikasi:**
   * Buka browser dan akses halaman login melalui alamat:  
     `http://localhost/Coding_UKK/Website/manager/login.php`

---

## 4. Cara Memasang APK
Aplikasi mobile Android (APK) untuk pelanggan **tidak disertakan / tidak dikerjakan** dalam repositori ini. Seluruh fungsionalitas operasional kafe dijalankan melalui antarmuka web desktop untuk peran Kasir dan Manajer.

---

## 5. Akun Uji
Akun staf telah disiapkan di dalam tabel `pengguna` pada database `db_kedai_kopi_senja`:

| Peran | Username | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Kasir** | `kasir` | `kasir123` | Buat pesanan, kelola status pesanan, batalkan pesanan (status Baru), cetak struk, reset password pelanggan. |
| **Manajer** | `manajer` | `manajer123` | Kelola bahan baku, batas minimum, stok masuk, menu, resep, serta melihat laporan penjualan dan margin. |

---

## 6. Letak Berkas
* **Koneksi Database:** `Website/manager/koneksi.php`
* **Halaman Autentikasi:** `Website/manager/login.php` & `Website/manager/logout.php`
* **Modul Web Kasir:** Folder `Website/kasir/` (`buat_pesanan.php`, `daftar_pesanan.php`, `struk.php`, `ganti_password.php`, `reset_password.php`)
* **Modul Web Manajer:** Folder `Website/manager/` (`bahan.php`, `bahan_menipis.php`, `stok_masuk.php`, `menu.php`, `edit_menu.php`, `margin_menu.php`, `laporan_penjualan.php`)
* **Data Awal CSV & Seeder Demo:** Folder `impor/` (`bahan.csv`, `menu.csv`, `resep.csv`, `master_kategori_menu.csv`, `seed_stok_demo.csv`)
  * *Bahan yang disiapkan seeder:* Mengatur stok **Susu UHT** menjadi `0.3` liter (`300` ml).

---

## 7. Keputusan Anda
Sesuai ketentuan dokumen kebutuhan klien yang ditandai *"Anda tentukan sendiri"*, berikut adalah keputusan teknis yang diterapkan:

1. **Penanganan Data Awal yang Belum Rapi (`bahan.csv` & `resep.csv`):**
   * **Normalisasi Satuan:** Semua satuan pada `bahan.csv` dikonversi ke satuan dasar standar (`g` untuk berat, `ml` untuk volume, dan `pcs` untuk satuan buah/kemasan) beserta penyesuaian harga per satuan dasarnya.
   * **Pencocokan Nama Bahan Resep:** Nama bahan pada `resep.csv` yang mengalami kesalahan pengetikan (*typo*) dicocokkan dengan daftar nama bahan valid di database, sedangkan bahan yang sama sekali tidak terdaftar diabaikan agar tidak merusak relasi data.
2. **Penyimpanan Harga Historis pada Transaksi:**
   * Pada saat pesanan dibuat, sistem menyimpan harga jual menu saat itu secara langsung ke dalam kolom harga pada tabel `detail_transaksi`. Dengan demikian, apabila Manajer mengubah harga jual menu di kemudian hari, rincian harga pada struk lama dan laporan penjualan terdahulu tetap akurat dan tidak ikut berubah.
3. **Pembatasan Hak Akses Berbasis Sesi (`$_SESSION`):**
   * Setiap halaman pada direktori `Website/kasir/` dan `Website/manager/` memeriksa variabel sesi `peran`. Jika pengguna mencoba mengakses halaman yang bukan haknya secara langsung melalui URL, sistem akan menolak akses dan mengarahkannya kembali ke halaman sesuai perannya.

---

## 8. Lembar Self-Check

### A. 14 Butir Penerimaan Wajib

| No | Butir Penerimaan | Klaim (Ya/Tidak) | Langkah Uji Singkat |
| :---: | :--- | :---: | :--- |
| 1 | Kelola bahan (satuan dasar, nama tidak ganda), menu (bisa dinonaktifkan), dan resep (multi bahan, takaran) | **Ya** | Login sebagai Manajer, tambah bahan baru (uji tolak nama duplikat), nonaktifkan menu, dan atur takaran resep menu. |
| 2 | Pencatatan stok masuk; batas minimum per bahan diatur Manajer dan daftar bahan menipis langsung mengikutinya | **Ya** | Masuk ke menu Stok Masuk & Bahan di akun Manajer, input pembelian bahan, ubah batas minimum, lalu cek halaman Bahan Menipis. |
| 3 | Pesanan dengan beberapa item; stok bahan berkurang sesuai resep × jumlah porsi; menu tanpa resep atau nonaktif tidak dapat dipesan | **Ya** | Login sebagai Kasir, buat pesanan multi-item, cek pengurangan stok di tabel `bahan_baku`, dan pastikan menu nonaktif/tanpa resep terkunci. |
| 4 | Pesanan ditolak bila bahan tidak cukup, kebutuhan gabungan antar item dihitung benar *(Butir Inti)* | **Ya** | Pesan dua menu berbeda yang menggunakan bahan sama (misal Susu UHT 0.3 liter) melebihi sisa stok gabungan, pastikan pesanan ditolak dengan pesan bahan kurang. |
| 5 | Menu otomatis berstatus Habis bila bahan tidak cukup untuk 1 porsi | **Ya** | Habiskan stok salah satu bahan utama hingga di bawah takaran 1 porsi, lalu lihat status menu di halaman Buat Pesanan Kasir. |
| 6 | Status pesanan berjenjang, loncat ditolak; batal hanya saat Baru, hanya oleh Kasir, dan stok kembali | **Ya** | Ubah status pesanan dari `Baru` → `Diproses` → `Selesai`; uji pembatalan pada status `Baru` dan pastikan stok bahan bertambah kembali. |
| 7 | Struk: subtotal, service 5%, pajak 10% (urutan benar), total; struk lama tidak berubah bila harga jual menu diubah *(Butir Inti)* | **Ya** | Buka halaman Struk pesanan, verifikasi kalkulasi `(Subtotal + 5% Service) + 10% Pajak`, ubah harga menu di akun Manajer, lalu buka ulang struk lama. |
| 8 | HPP dan margin per menu dari resep | **Ya** | Buka halaman `margin_menu.php` pada akun Manajer dan verifikasi perhitungan otomatis HPP berdasarkan resep serta selisih margin dari harga jual. |
| 9 | Laporan penjualan per menu, bahan menipis, margin per menu; hak akses ketat antar peran | **Ya** | Cek seluruh halaman laporan di akun Manajer, lalu coba akses URL `Website/manager/` menggunakan sesi login Kasir untuk memastikan akses ditolak. |
| 10 | Data awal CSV: satuan dinormalkan, nama bahan salah ketik di resep dicocokkan, bahan tidak dikenal tidak diimpor, batas minimum awal 0 | **Ya** | Periksa tabel `bahan_baku` dan `resep` di phpMyAdmin setelah impor CSV untuk memastikan satuan sudah seragam dan batas minimum awal bernilai `0`. |
| 11 | Integrasi Supplier (dengan API key), fallback harga terakhir + tanggal | **Tidak** | Integrasi API eksternal Supplier belum diimplementasikan penuh pada server. |
| 12 | Akun pelanggan lengkap (APK): daftar, login, ganti password, reset password oleh Kasir, logout | **Tidak** | Aplikasi Android (APK) tidak dikerjakan; fitur reset password pelanggan sisi web Kasir tersedia di `reset_password.php`. |
| 13 | Pelanggan (APK) memesan dengan nomor meja (1-10); aturan pesanan dan stok sama; maksimal 1 pesanan Baru | **Tidak** | Aplikasi Android (APK) tidak dikerjakan. |
| 14 | Pelanggan (APK) memantau status dan struk pesanannya sendiri; pesanan orang lain tidak bisa dibuka | **Tidak** | Aplikasi Android (APK) tidak dikerjakan. |

### B. Fitur Opsional (Nilai Tambah)

| No | Fitur Opsional | Dikerjakan (Ya/Tidak) |
| :---: | :--- | :---: |
| 01 | Ukuran Reguler dan Large untuk kategori Minuman (harga +Rp5.000, takaran g/ml × 1,5) | **Tidak** |
| 02 | Promo happy hour (diskon 20% kategori Minuman pukul 14.00–16.00) | **Tidak** |
| 03 | Penyesuaian stok karena bahan rusak atau opname, dengan alasan wajib | **Tidak** |
| 04 | Laporan jam ramai: jumlah pesanan per jam | **Tidak** |
| 05 | Reset password lewat email menggunakan server email tiruan lokal | **Tidak** |

---

## 9. Belum Selesai / Keterbatasan
1. **Aplikasi Mobile Pelanggan (APK):** Pengembangan aplikasi Android untuk sisi pelanggan (butir 12–14) tidak dikerjakan karena keterbatasan penguasaan pengembangan aplikasi mobile native dalam tenggat waktu ujian. Keputusan ini diambil agar seluruh kode yang dikumpulkan pada sisi web desktop dan database dapat dipahami secara menyeluruh dan dipertanggungjawabkan saat sesi wawancara.
2. **Integrasi API Supplier Eksternal:** Fitur sinkronisasi harga otomatis dari layanan API Supplier (butir 11) belum terhubung secara dinamis, sehingga pengelolaan harga bahan baku saat ini mengandalkan data yang tersimpan di database lokal.

---

## 10. Referensi dan Bantuan
* **Asisten AI (Gemini / Claude):** Digunakan sebagai alat bantu untuk berdiskusi mengenai struktur logika validasi stok resep pada PHP, penyusunan kueri SQL relasional, serta perapian tata letak dokumentasi `README.md`. Seluruh kode yang digunakan pada proyek telah ditinjau ulang, diuji secara lokal, dan dipahami alur kerjanya secara mandiri.
* **Dokumentasi Resmi:** PHP Manual (`mysqli`), Dokumentasi MySQL, serta Dokumen Spesifikasi Kebutuhan Klien UKK RPL 2026/2027 (Soal 3 Varian C).