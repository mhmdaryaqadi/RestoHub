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

