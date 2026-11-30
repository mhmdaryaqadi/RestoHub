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



---

## 3. Struktur Basis Data (10 Tabel 3NF)



---

## 4. Panduan Instalasi & Konfigurasi Lokal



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

