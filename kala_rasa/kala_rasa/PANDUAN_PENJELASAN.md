# Panduan Kala Rasa: Instalasi & Cara Menjelaskan Sistem

## A. Instalasi (5 menit)

1. Pasang XAMPP/Laragon dengan **PHP 8.1 atau lebih baru**. Nyalakan Apache dan MySQL.
2. Salin folder `kala_rasa` ke `htdocs` (XAMPP) atau `www` (Laragon).
3. Buka phpMyAdmin, pilih **Import**, lalu pilih `database.sql`. Ini membuat database `kala_rasa` beserta data contoh.
4. Cek `config/database.php`. Bawaan XAMPP: user `root`, password kosong.
5. Buka `http://localhost/kala_rasa/test_koneksi.php`. Harus muncul "KONEKSI DATABASE BERHASIL" dan daftar tabel.
6. Buka `http://localhost/kala_rasa/`.

**Akun demo** (semua password: `kalarasa123`)

| Username | Role | Setelah login masuk ke |
|---|---|---|
| owner | Pemilik | dashboard.php |
| kasir | Kasir | kasir/index.php |
| barista | Barista | barista/index.php |
| dapur | Kitchen | kitchen/index.php |
| admin | Admin menu | admin/kelola_menu.php |
| pelanggan | Pelanggan | pelanggan/menu.php |

Ganti semua password ini sebelum dipakai sungguhan.

---

## B. Inti penjelasan dalam satu kalimat

> "Kala Rasa adalah sistem pemesanan kedai kopi. **Satu pesanan mengalir lewat lima peran**: pelanggan memesan, kasir menerima pembayaran, barista dan kitchen membuat, kasir menyerahkan, lalu owner melihat hasilnya di laporan. Semuanya membaca dan menulis ke **satu database yang sama**, jadi semua halaman otomatis saling terhubung."

---

## C. Alur sistem (inti untuk dijelaskan)

```
PELANGGAN          KASIR              BARISTA / KITCHEN        KASIR             OWNER
pilih menu  ──►  terima bayar  ──►   buat item  ──►   serahkan  ──►  laporan
keranjang        (unpaid→paid)       (pending→preparing→ready)  (ready→completed)
checkout
(unpaid, pending)
```

Status pesanan dikendalikan oleh dua kolom di tabel `orders`:

| Tahap | `payment_status` | `order_status` | Yang melihat |
|---|---|---|---|
| Pelanggan checkout | unpaid | pending | Kasir (tab "Menunggu Bayar") |
| Kasir terima bayar | **paid** | pending | Barista/Kitchen **baru bisa melihat** |
| Item mulai dibuat | paid | processing | Pelanggan melihat "Sedang dibuat" |
| Semua item siap | paid | **ready** | Kasir (tab "Siap Diserahkan") |
| Kasir serahkan | paid | **completed** | Masuk laporan owner |
| Dibatalkan | - | cancelled | Tidak dihitung di laporan |

**Poin penting:** pesanan hanya muncul di dapur setelah dibayar. Status pesanan dihitung otomatis dari status itemnya (fungsi `recalc_order_status` di `includes/orders.php`). Pesanan berstatus *ready* hanya jika semua item, baik minuman maupun makanan, sudah siap.

**Pemisahan barista dan kitchen:** setiap menu punya kolom `station` (`barista` atau `kitchen`). Saat checkout, kolom itu disalin ke `order_items`. Satu pesanan campuran otomatis terbelah: minumannya muncul di barista, makanannya di kitchen.

**Keterhubungan game:** pelanggan main `game.php`, server membuat kode promo di tabel `promo_codes`, lalu kode itu bisa dipilih saat checkout. Diskon ikut masuk ke total pesanan dan laporan.

---

## D. Peta file (apa yang dilakukan tiap file)

| Folder / file | Fungsi |
|---|---|
| `config/database.php` | Koneksi MySQL + 3 fungsi query aman (`db_all`, `db_one`, `db_exec`) |
| `config/auth.php` | Session, pengecekan role (`require_role`), token CSRF, format rupiah, pesan flash, alamat dasar otomatis |
| `includes/layout.php` | Header, navigasi per role, footer. Dipakai **semua** halaman |
| `includes/orders.php` | Aturan status pesanan, pembatalan, hitung ulang status |
| `includes/station.php` | Papan kerja yang dipakai bersama barista dan kitchen |
| `assets/css/style.css` | Satu file CSS untuk seluruh situs |
| `login / register / logout.php` | Autentikasi. Setelah login, user diarahkan sesuai role |
| `index.php` | Beranda. Menu favorit diambil dari database |
| `pelanggan/` | menu, keranjang, checkout, pesanan |
| `kasir/index.php` | Terima pembayaran, serahkan pesanan, batalkan |
| `barista/`, `kitchen/` | Antrian per stasiun |
| `admin/` | Kelola menu, tambah/ubah menu, status ketersediaan |
| `dashboard.php`, `laporan.php` | Khusus owner |
| `game.php`, `game_claim.php` | Game dan penerbitan kode promo |

---

## E. Yang diperbaiki dari kode awal (bisa jadi bahan "evaluasi")

1. **Halaman yang dirujuk tapi belum ada.** Dashboard menaut ke `kasir/`, `barista/`, `kitchen/`, `admin/`, dan `pelanggan/menu.php`, tetapi file-file itu tidak ada. Sekarang semuanya dibuat dan terhubung.
2. **Tidak ada tabel pesanan yang diisi.** `laporan.php` membaca tabel `orders`, tetapi tidak ada halaman yang membuat pesanan. Sekarang pelanggan membuat pesanan lewat checkout.
3. **Skema database tidak ada.** Sekarang ada `database.sql` lengkap dengan data contoh.
4. **`register.php` mengirim user yang sudah login ke `dashboard.php`.** Halaman itu khusus owner, sehingga pelanggan terlempar ke login. Sekarang diarahkan sesuai role.
5. **`role_id = 6` ditulis langsung di register.** Sekarang dicari berdasarkan nama role `customer`.
6. **CSS dobel-dobel di tiap file.** Sekarang satu `style.css`. Kode header, navigasi, dan footer ada di satu tempat.
7. **Keamanan:** token CSRF di semua form POST, batas 5 kali gagal login, cookie session `httponly`, `session_regenerate_id` saat login, harga selalu diambil ulang dari database saat checkout (browser tidak bisa mengubah harga).
8. **`test_koneksi.php`** dulu terbuka untuk siapa saja. Sekarang hanya bisa dibuka dari komputer lokal atau oleh owner.
9. **Game:** hadiah dulu hanya tampilan "kode demo". Sekarang kode tersimpan di database dan bisa dipakai.

---

## F. Urutan presentasi yang disarankan (±7 menit)

1. **Masalah** (30 dtk): kedai kopi butuh alur pesanan yang rapi antara pelanggan, kasir, dapur, dan owner.
2. **Gambaran besar** (1 mnt): tunjukkan diagram alur di bagian C.
3. **Demo langsung** (4 mnt). Buka 3 jendela browser, satu per role, atau satu browser biasa plus satu jendela incognito:
   1. Login **pelanggan**: pilih Latte + Nasi Goreng, tulis catatan "less sugar", checkout dengan nomor meja.
   2. Login **kasir**: pesanan muncul di "Menunggu Bayar". Terima pembayaran (Tunai).
   3. Login **barista**: hanya Latte yang muncul. Klik Mulai, lalu Siap.
   4. Login **dapur**: hanya Nasi Goreng yang muncul. Klik Siap.
   5. Kembali ke **pelanggan**: status berubah jadi "Siap diambil" (halaman refresh otomatis).
   6. **Kasir**: Serahkan ke Pelanggan.
   7. **Owner**: buka Dashboard dan Laporan, angka pendapatan sudah bertambah.
4. **Game** (30 dtk): main, dapat kode, tunjukkan kode muncul di dropdown promo saat checkout.
5. **Keamanan & penutup** (30 dtk): hak akses per role, CSRF, harga dari server.

Tips demo: coba buka `kasir/index.php` saat login sebagai pelanggan. Sistem menolak dan mengembalikan ke halaman pelanggan, jadi hak akses per role terlihat jelas.

---

## G. Pertanyaan yang mungkin ditanyakan

**Bagaimana sistem tahu user boleh buka halaman apa?**
Saat login, role disimpan di `$_SESSION['role']`. Setiap halaman memanggil `require_role([...])` di baris pertama. Jika role tidak cocok, user dialihkan.

**Kenapa password tidak bisa dibaca di database?**
Password disimpan dengan `password_hash()` (bcrypt), bukan teks biasa. Saat login dicek dengan `password_verify()`.

**Bagaimana mencegah SQL injection?**
Semua query memakai prepared statement (`?` dan `bind_param`), lewat fungsi `db_all/db_one/db_exec`.

**Bagaimana mencegah XSS?**
Semua data yang ditampilkan dibungkus `h()` (`htmlspecialchars`).

**Apa itu CSRF dan apa buktinya di sini?**
Serangan yang memaksa browser user yang sedang login mengirim form tanpa sepengetahuannya. Setiap form punya token acak per sesi (`csrf_field()`) yang diperiksa server (`csrf_verify()`).

**Kenapa nama dan harga menu disalin ke `order_items`?**
Supaya riwayat pesanan tetap benar walau menu nanti diubah harganya atau dihapus.

**Bagaimana kalau dua kasir menekan bayar bersamaan?**
Query update memakai syarat `WHERE payment_status = 'unpaid'`, jadi hanya satu yang berhasil. Yang kedua mendapat pesan gagal.

**Kenapa checkout memakai transaksi database?**
Pesanan, item, dan pemakaian kode promo harus berhasil bersama atau batal bersama (`begin_transaction`, `commit`, `rollback`).

**Apakah pembayaran sungguhan?**
Belum. Kasir mencatat pembayaran secara manual (tunai/QRIS/transfer). Integrasi payment gateway adalah pengembangan lanjutan.

---

## H. Keterbatasan yang jujur (lebih baik disebut sendiri)

- Pembayaran dicatat manual oleh kasir, belum memakai payment gateway.
- Pengamanan game bersifat sederhana: server menghitung diskon sendiri, membatasi 1 hadiah per hari, dan memeriksa durasi main. Ini belum anti-curang total.
- Logout memakai tautan biasa (GET). Itu aman untuk skala ini.
- Gambar menu memakai URL, belum unggah file.
- Barista/kitchen memakai refresh otomatis tiap 10 detik, belum real-time (WebSocket).
- Kasir belum bisa membuat pesanan langsung untuk pembeli yang datang tanpa akun. Itu ide pengembangan berikutnya.
