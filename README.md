# RestoHub — Sistem Pemesanan Dine-In QR Code, Kasir POS, & Kitchen Display System (KDS)

**RestoHub** adalah aplikasi web terintegrasi untuk operasional restoran berbasis *self-order* QR Code di meja, Terminal Kasir (*Point of Sale*), Layar Dapur (*Kitchen Display System*), serta Panel Admin Back-Office.

---

## 1. Arsitektur & Teknologi

- **Backend:** Laravel 13 (PHP 8.2+)
- **Admin Panel:** Filament v3
- **Basis Data:** MySQL (10 Tabel Relasional Normalisasi 3NF)
- **Frontend & Interaktivitas:** Blade Templating, Tailwind CSS, Alpine.js, Vite
- **Integrasi Pembayaran:** Midtrans Snap API (Dual-Mode dengan Simulasi QRIS Lokal)
- **Generator QR Code:** BaconQrCode (SVG dinamis untuk stiker meja & struk kasir)

---

## 2. Fitur Utama Sistem

RestoHub memisahkan ruang kerja setiap pengguna sesuai operasional restoran nyata:

- **Aplikasi Pemesanan Pelanggan (`/order`, `/checkout`, `/track/{order}`):**
  - Pindai kode QR meja langsung membuka buku menu tanpa perlu unduh aplikasi atau membuat akun.
  - Kustomisasi varian menu (tingkat pedas, pilihan topping, kadar gula/es) beserta catatan khusus dapur.
  - Perhitungan otomatis Pajak Restoran (PB1 10%) serta halaman pelacakan progres masak secara langsung.
- **Terminal Kasir POS (`/pos`):**
  - Input pesanan *walk-in* (*Dine-In* dengan nomor meja atau **Nomor Penanda ala McD**, serta *Takeaway*).
  - Monitor tagihan aktif per meja dan antrean **Tagihan Masuk** dari pelanggan QR yang memilih bayar di kasir.
  - Kalkulator uang tunai/kembalian serta cetak **Struk Pembayaran Resmi** lengkap dengan QR Code pelacakan opsional.
- **Layar Dapur KDS (`/kds`):**
  - Antarmuka *Dark Mode* khusus juru masak tanpa menampilkan nominal harga agar fokus pada produksi.
  - Rekap agregat porsi aktif (*All-Day Count*), indikator timer SLA berwarna, sorotan catatan khusus dapur, notifikasi suara saat antrean baru masuk, serta cetak tiket dapur termal.
  - Pesanan pelanggan hanya muncul setelah pembayaran dikonfirmasi oleh kasir atau Midtrans.
- **Panel Admin Back-Office (`/admin`):**
  - Manajemen penuh Kategori Menu, Daftar Menu & Stok, Grup Varian/Topping, Meja & Cetak Table Tent QR, Riwayat Transaksi, serta Akun Staf.
  - Dasbor analitik operasional berisi ringkasan harian, grafik omzet 7 hari terakhir, dan tabel 5 menu terlaris.


---

## 3. Struktur Basis Data (10 Tabel 3NF)
Basis data dirancang menggunakan 10 tabel relasional yang telah dinormalisasi (3NF):

| No    | Nama Tabel 		    | Fungsi Utama  										                                                                |
| :---  | :---        		    | :---												                                                                    |
| 1     | `users`     		    | Menyimpan akun staf internal (`admin`, `cashier`, `kitchen`) beserta kredensial autentikasi.                          |
| 2     | `tables` 		        | Menyimpan data meja restoran (`table_number`, `floor`, `capacity`, `qr_token`). 		                                |
| 3     | `categories`  	    | Mengelompokkan menu hidangan (`Makanan`, `Minuman`, `Cemilan`). 				                                        |
| 4     | `menus` 		        | Menyimpan katalog hidangan, harga dasar, foto produk, badge, dan status ketersediaan stok. 	                        |
| 5 	| `modifier_groups`     | Menyimpan grup pilihan varian (Tingkat Pedas, Pilihan Tambahan, Tingkat Gula, Tingkat Es). 	                        |
| 6 	| `modifier_options`    | Menyimpan opsi varian beserta biaya tambahannya (contoh: `+ Telur Ceplok` Rp 4.000). 		                            |	
| 7 	| `menu_modifier_groups`| Tabel pivot penghubung relasi *Many-to-Many* antara `menus` dan `modifier_groups`. 		                            |
| 8 	| `orders` 		        | Menyimpan induk transaksi pesanan, nomor penanda/takeaway, PB1 10%, status pembayaran, status dapur, dan data Midtrans|
| 9 	| `order_items` 	    | Menyimpan rincian item pesanan, jumlah porsi, subtotal, serta catatan khusus dapur. 		                            |
| 10 	| `order_item_modifiers`| Menyimpan *snapshot* permanen varian yang dipilih pelanggan saat transaksi terjadi. 		                            |



---

## 4. Panduan Instalasi & Konfigurasi Lokal

### Prasyarat Perangkat
- Windows 10 / 11 dengan **Laragon** (PHP 8.2+, Composer, MySQL)
- **Node.js** (v18+) dan **Git**

### Langkah Pemasangan
1. **Clone repositori dan masuk ke folder proyek:**
   ```bash
   git clone https://github.com/mhmdaryaqadi/RestoHub.git
   cd RestoHub
   ```
2. **Pasang dependensi PHP dan aset frontend:**
   ```bash
   composer install
   npm install
   npm run build
   ```
3. **Siapkan berkas `.env` dan buat database kosong bernama `restohub` di MySQL Laragon:**
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   Sesuaikan pengaturan database di `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=restohub
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. **Hubungkan storage dan jalankan migrasi beserta seeder:**
   ```bash
   php artisan storage:link
   php artisan migrate:fresh --seed
   ```
5. **Jalankan server lokal (agar dapat diakses ponsel dalam satu Wi-Fi):**
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```


---

## 5. Akun Pengujian & Hak Akses Peran (RBAC)
Staff masuk melalui halaman login (`/admin/login`), lalu akan diarahkan secara otomatis ke ruang kerja masing-masing berdasarkan kolom `role`:

|         Peran         |        Email        | Kata Sandi |       Ruang Kerja Otomatis            |


| **Admin** (`admin`)   | `admin@restohub.id` | `password` | Panel Back-Office Filament (`/admin`) |

| **Kasir** (`cashier`) | `kasir@restohub.id` | `password` | Terminal Kasir POS (`/pos`)           |

| **Dapur** (`kitchen`) | `dapur@restohub.id` | `password` | Layar Dapur KDS (`/kds`)              |

Terdapat pembatasan akses yang diterapkan melalui *middleware* `CheckRole` dan `RedirectStaffToWorkspace` sehingga staff kasir atau dapur tidak dapat membuka halaman pengelolaan data master Admin.


---

## 6. Alur Operasional Penggunaan
1. **Pemesanan Mandiri Melalui QR Meja:**
   - Pelanggan memindai stiker QR Code meja (contoh: `/order?table=08`), memilih menu beserta varian dan catatan dapur, lalu melakukan *checkout*.
   - Jika memilih **Bayar di Kasir**, pesanan berstatus *Menunggu Konfirmasi Kasir* dan belum tampil di layar dapur.
   - Setelah kasir melunasi tagihan di tab **Tagihan Masuk** (`/pos`), pesanan otomatis masuk ke layar KDS dapur dan halaman pelacakan pelanggan mulai menampilkan progres masak.
2. **Pemesanan Langsung di Konter Kasir (Dine-In Penanda / Takeaway):**
   - Kasir menginput pesanan di `/pos`. Untuk layanan *Dine-In* bagi tamu yang belum duduk di meja tertentu, kasir cukup memasukkan **Nomor Penanda fisik (ala McD)** yang diserahkan kepada tamu.
   - Kasir mencetak struk pembayaran resmi yang dilengkapi QR Code opsional agar tamu dapat memantau status pesanan dari ponsel.
3. **Produksi Dapur di KDS (`/kds`):**
   - Tim dapur menekan tombol **MULAI MASAK** → **SIAP SAJI** → **SELESAI DIANTAR** sesuai nomor meja atau nomor penanda pada tiket kerja.


---

## 7. Daftar Rute Utama, Mode Pembayaran, & Tim Pengembang

### Daftar Rute Utama
- `/order` — Katalog menu mandiri pelanggan berbasis QR meja
- `/checkout` — Ringkasan pesanan, perhitungan PB1 10%, dan pemilihan pembayaran
- `/track/{order}` — Halaman pemantauan status pesanan pelanggan
- `/pos` — Terminal Kasir POS (*Point of Sale*) dan monitor order per meja
- `/kds` — Layar Dapur (*Kitchen Display System*) mode gelap
- `/admin` — Panel Back-Office Filament (Master Data, Staf, & Analitik)

### Mode Pembayaran (Midtrans Dual-Mode)
Aplikasi mendukung integrasi **Midtrans Snap API** melalui `MidtransController`. Apabila `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` pada berkas `.env` diisi dengan kunci Sandbox/Production, sistem memunculkan pop-up Midtrans Snap resmi. Apabila kunci masih dikosongkan, sistem otomatis menjalankan **Mode Simulasi QRIS Lokal** agar alur pemesanan tetap dapat diuji secara penuh.

### Tim Pengembang — Kelompok 7 (Teknik Informatika, Universitas Pancasila)
| No | Nama Anggota | NIM |
| :--- | :--- | :--- |
| 1 | Muhammad Arya Alqadi | 4524210058 |
| 2 | Muzakki Abrar | 4524210071 |
| 3 | Rangga Veda Aswangga | 4524210118 |
| 4 | Muhammad Arkan | 4524210114 |
| 5 | Delsyad Iza | 4524210025 |
| 6 | Muhammad Jibran Ferdian | 4524210067 |
| 7 | Daffa Richadatul'Aisy | 4524210136 |

