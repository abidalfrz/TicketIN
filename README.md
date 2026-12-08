# TicketIN

**Program Studi:** Teknik Informatika  
**Mata Kuliah:** Pemrograman Berbasis Kerangka Kerja  
**Kelas:** D

### Anggota kelompok

| No. | Nama | NRP |
|---|---|---|
| 1 | Muhammad Abid Baihaqi Al Faridzi | 5025241133 |
| 2 | William Hans Chandra | 5025241138 |
| 3 | Yoseph Kevin Hendrata | 5025241146 |

## Deskripsi

TicketIN merupakan aplikasi pemesanan tiket acara berbasis CodeIgniter 4. Pengunjung dapat menjelajahi acara yang tersedia, sedangkan customer dapat melakukan reservasi, mencoba pembayaran, dan mengunduh e-tiket. Admin dan organizer mengelola acara serta memantau transaksi, sementara petugas melakukan check-in peserta menggunakan kode QR.

## Fitur dan hak akses

Hak akses dibedakan berdasarkan peran dan kepemilikan data. Setiap pengguna juga dapat mengakses halaman publik.

| Peran | Akses dan tanggung jawab |
|---|---|
| Pengunjung | Melihat katalog dan detail acara, mencari atau memfilter acara, serta mendaftar atau masuk ke akun. |
| Customer | Membuat dan membatalkan booking yang memenuhi syarat, melihat transaksi miliknya, menggunakan simulator pembayaran, serta melihat dan mengunduh e-tiket miliknya. |
| Admin | Mengelola pengguna, kategori, dan seluruh acara; mengatur tiket dan petugas; melihat transaksi serta laporan; dan melakukan check-in. |
| Organizer | Mengelola acara miliknya beserta kategori tiket dan penugasan petugas, melihat transaksi dan laporan dalam cakupan acaranya, serta melakukan check-in untuk acara tersebut. |
| Officer | Melakukan check-in untuk acara yang ditugaskan kepadanya. |

### Rincian fitur

- **Katalog acara:** menampilkan acara terbit yang akan datang, dengan pencarian berdasarkan nama atau lokasi, filter kategori, dan pagination. Detail acara memuat jadwal, lokasi, penyelenggara, harga, serta ketersediaan tiket.
- **Akun:** pengunjung dapat mendaftar sebagai customer dan masuk menggunakan email serta password. Aplikasi memverifikasi password dan membatasi percobaan login.
- **Reservasi:** customer memilih satu kategori tiket per booking dan mengisi nama setiap peserta. Harga, periode penjualan, dan kuota diperiksa kembali di server. Total terdiri atas harga tiket dan biaya admin Rp5.000.
- **Pembayaran:** booking memiliki batas waktu pembayaran. Pada mode praktikum, pembayaran dapat disimulasikan berhasil atau gagal tanpa memindahkan dana. Hasil gagal dapat dicoba kembali selama booking belum kedaluwarsa.
- **E-tiket:** pembayaran yang terverifikasi menghasilkan satu e-tiket dan token QR untuk setiap peserta. Customer dapat melihat tiket dan mengunduhnya sebagai PDF.
- **Pengelolaan acara:** pengelola dapat membuat, mengubah, menerbitkan, dan mengarsipkan acara, mengunggah poster, mengatur jenis dan kuota tiket, serta menugaskan petugas.
- **Laporan dan check-in:** dashboard merangkum aktivitas acara. Laporan dapat difilter berdasarkan tanggal acara dan diunduh sebagai CSV atau PDF. QR dapat diperiksa melalui kamera, gambar, atau masukan token manual.

## Flow apps

1. Admin membuat akun yang dibutuhkan dan kategori acara. Admin atau organizer menyiapkan acara, kategori tiket, periode penjualan, kuota, dan petugas.
2. Pengunjung membuka katalog, mencari acara, dan melihat detailnya. Pengunjung yang belum memiliki akun dapat mendaftar sebagai customer.
3. Customer memilih kategori serta jumlah tiket, mengisi nama peserta, dan membuat booking. Sistem menyimpan harga saat transaksi dan menahan kuota sampai booking dibayar, dibatalkan, atau kedaluwarsa.
4. Customer menjalankan simulasi pembayaran sebelum batas waktu. Jika gagal, pembayaran dapat dicoba lagi; jika berhasil dan terverifikasi, status booking menjadi `paid`.
5. Sistem mengubah kuota yang ditahan menjadi tiket terjual dan menerbitkan e-tiket ber-QR. Customer dapat melihat atau mengunduh tiket miliknya.
6. Pada hari acara, petugas memilih acara dan memindai QR peserta. Sistem memeriksa hak akses, acara, status pembayaran, dan riwayat penggunaan sebelum mencatat kehadiran.
7. Admin atau organizer memantau transaksi, penjualan, dan kehadiran melalui dashboard serta laporan.

Booking yang dibatalkan atau melewati batas pembayaran akan melepaskan kuota yang ditahan. Perintah `php spark bookings:expire` juga dapat dijadwalkan untuk memproses booking yang jatuh tempo.

## Tampilan aplikasi

### Halaman publik dan customer

| Halaman | Route | Isi dan interaksi |
|---|---|---|
| Beranda | `/` | Informasi pembuka dan daftar acara mendatang. |
| Katalog | `/events` | Daftar acara dengan pencarian, filter kategori, dan pagination. |
| Detail acara | `/events/{slug}` | Informasi acara, pilihan tiket, ketersediaan, dan formulir peserta. |
| Autentikasi | `/login`, `/register` | Form masuk dan pendaftaran akun customer. |
| Booking | `/customer/bookings` | Daftar booking; detailnya menampilkan biaya, batas pembayaran, dan riwayat pembayaran. |
| E-tiket | `/customer/tickets` | Daftar tiket yang sudah diterbitkan beserta QR dan unduhan PDF. |

### Panel pengelolaan dan check-in

| Halaman | Route | Fungsi |
|---|---|---|
| Dashboard | `/admin/dashboard` | Ringkasan acara, tiket terjual, pendapatan, dan check-in. |
| Acara | `/admin/events` | Daftar dan pengelolaan acara sesuai cakupan peran. |
| Tiket dan petugas | `/admin/events/{id}/tickets` | Mengatur kategori tiket, kuota, periode penjualan, dan penugasan petugas. |
| Booking dan pembayaran | `/admin/bookings`, `/admin/payments` | Memantau transaksi sesuai cakupan peran. |
| Laporan | `/admin/reports` | Melihat laporan penjualan dan kehadiran serta mengunduh CSV atau PDF. |
| Pengguna dan kategori | `/admin/users`, `/admin/categories` | Pengelolaan pengguna dan kategori acara oleh admin. |
| Check-in | `/check-in` | Memeriksa QR atau token tiket untuk acara yang dapat diakses pengguna. |

## Struktur database

Migrasi membuat tabel MySQL/InnoDB berikut. Kunci asing menghubungkan data terkait, sedangkan kunci unik menjaga identitas transaksi, tiket, dan penggunaan tiket.

| Tabel | Fungsi |
|---|---|
| `users` | Data akun, hash password, peran, dan status pengguna. |
| `event_categories`, `events` | Kategori dan informasi acara, termasuk organizer dan status publikasi. |
| `event_officers` | Penugasan petugas pada acara. |
| `ticket_categories` | Jenis tiket, harga, periode penjualan, kuota, serta jumlah yang direservasi dan terjual. |
| `bookings`, `booking_items` | Booking, batas waktu, total, kategori tiket, harga saat pemesanan, dan data peserta. |
| `payments`, `payment_logs` | Percobaan pembayaran dan catatan pemrosesan callback. |
| `e_tickets` | Tiket peserta, kode, token QR, dan waktu penggunaan. |
| `check_ins` | Catatan petugas dan waktu check-in; satu tiket hanya dapat memiliki satu catatan. |

```mermaid
erDiagram
    users ||--o{ events : organizes
    event_categories ||--o{ events : groups
    events ||--o{ ticket_categories : offers
    events ||--o{ event_officers : assigns
    users ||--o{ event_officers : serves
    users ||--o{ bookings : places
    events ||--o{ bookings : receives
    bookings ||--|| booking_items : contains
    ticket_categories ||--o{ booking_items : selected_for
    bookings ||--o{ payments : has
    payments ||--o{ payment_logs : records
    booking_items ||--o{ e_tickets : generates
    e_tickets ||--o| check_ins : records
    users ||--o{ check_ins : performs
```

## Tech Stack

- **PHP 8.2 atau lebih baru** dengan ekstensi yang diperlukan, termasuk `intl`, `mbstring`, `mysqli`, `gd`, `xml`, dan `curl`.
- **CodeIgniter 4.7** sebagai framework aplikasi dan **Composer** untuk mengelola dependensi PHP.
- **MySQL/InnoDB** dengan driver `MySQLi` untuk penyimpanan data dan transaksi.
- **Bootstrap 5, HTML, CSS, dan JavaScript** untuk antarmuka. Bootstrap dan html5-qrcode disediakan sebagai aset lokal.
- **Endroid QR Code** untuk menghasilkan QR dan **Dompdf** untuk membuat dokumen PDF.
- Browser modern serta izin tulis untuk direktori `writable/` dan `public/uploads/events/`.

Periksa perangkat lunak yang tersedia:

```bash
php -v
php -m
composer --version
mysql --version
```

## How to Run

Langkah berikut menggunakan MySQL lokal dan server pengembangan PHP. Sesuaikan perintah layanan MySQL dengan sistem yang digunakan.

### 1. Persiapan proyek

Dari direktori repositori, masuk ke folder aplikasi dan pasang dependensi:

```bash
cd TicketIN
composer install
cp -n .env.example .env
```

Perintah `cp -n` tidak menimpa `.env` yang sudah ada. File tersebut menyimpan konfigurasi dan kredensial lokal; jangan memasukkannya ke repositori.

### 2. Siapkan MySQL

Pastikan server MySQL berjalan. Pada Ubuntu dengan systemd, contohnya:

```bash
sudo systemctl start mysql
sudo systemctl status mysql
```

Masuk menggunakan akun administrasi MySQL, misalnya `sudo mysql` pada instalasi Ubuntu yang menggunakan autentikasi sistem. Buat database dan akun aplikasi; ganti `GANTI_PASSWORD_LOKAL` dengan password pilihan Anda:

```sql
CREATE DATABASE ticketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'ticketin'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_LOKAL';
GRANT ALL PRIVILEGES ON ticketin.* TO 'ticketin'@'localhost';
EXIT;
```

Apabila database atau pengguna tersebut sudah ada, gunakan konfigurasi yang sesuai dengan instalasi Anda tanpa menghapus data yang ada.

### 3. Atur lingkungan praktikum

Buat kunci acak dengan:

```bash
openssl rand -hex 32
```

Edit `.env` dan sesuaikan konfigurasi berikut. Isi password yang sama dengan akun database dan ganti `HASIL_OPENSSL` dengan hasil perintah di atas:

```ini
CI_ENVIRONMENT = development
app.baseURL = 'http://127.0.0.1:8114/'
app.indexPage = ''
database.default.hostname = 127.0.0.1
database.default.database = ticketin
database.default.username = ticketin
database.default.password = 'GANTI_PASSWORD_LOKAL'
database.default.DBDriver = MySQLi
database.default.port = 3306
security.csrfProtection = session
ticketin.demoPayments = true
ticketin.paymentSecret = 'HASIL_OPENSSL'
ticketin.bookingMinutes = 15
```

Simulator hanya tersedia pada environment `development` saat `ticketin.demoPayments` aktif dan kunci memiliki minimal 32 karakter. `ticketin.bookingMinutes` menentukan batas pembayaran dalam menit. Jika port server berbeda, sesuaikan juga `app.baseURL`.

### 4. Migrasi, seed, dan jalankan

```bash
php spark migrate
php spark db:seed DemoSeeder
php spark serve --host 127.0.0.1 --port 8114
```

Jalankan `DemoSeeder` sekali pada database praktikum baru. Seeder memerlukan environment `development`, pembayaran simulasi aktif, dan tabel `users` yang masih kosong. Jangan menghapus data yang sudah ada hanya untuk menjalankan ulang seeder.

Buka <http://127.0.0.1:8114/> dan tekan `Ctrl+C` di terminal untuk menghentikan server. Bila dependensi pada `vendor/` sudah tersedia, `composer check-platform-reqs` dapat dipakai untuk memeriksa kecocokan PHP dan ekstensi.

## Seeding

`DemoSeeder` membuat empat akun, lima kategori acara, empat acara terbit dengan tanggal relatif terhadap waktu seeding, kategori tiket Regular dan VIP, serta penugasan petugas. Semua akun berikut menggunakan password **`TicketIN-Demo-14!`** untuk pengujian lokal.

| Peran | Email |
|---|---|
| Admin | `admin@ticketin.test` |
| Organizer | `organizer@ticketin.test` |
| Officer | `officer@ticketin.test` |
| Customer | `customer@ticketin.test` |

## Struktur proyek dan alur MVC

```text
TicketIN/
├── app/
│   ├── Config/Routes.php        # definisi route
│   ├── Controllers/             # pengendali permintaan
│   ├── Models/                  # akses data pengguna
│   ├── Views/                   # halaman dan dokumen PDF
│   ├── Services/                # aturan reservasi, pembayaran, dan check-in
│   ├── Filters/                 # autentikasi dan pemeriksaan peran
│   ├── Commands/                # perintah kedaluwarsa booking
│   └── Database/                # migration dan seeder
├── public/                      # document root, aset, dan poster acara
├── writable/                    # cache, log, dan data runtime
├── tests/                       # pengujian integrasi
├── .env.example                 # contoh konfigurasi
├── composer.json                # dependensi PHP
└── spark                        # CLI CodeIgniter
```

Route mengarahkan permintaan ke controller, kemudian controller menggunakan model atau service untuk memproses data dan aturan bisnis. View merender hasilnya sebagai halaman atau dokumen. Filter autentikasi memeriksa sesi, status akun, dan peran; query juga membatasi data berdasarkan kepemilikan atau penugasan.

## Penyimpanan, keamanan, dan batasan

- Password disimpan sebagai hash. Form menggunakan perlindungan CSRF; endpoint callback pembayaran dikecualikan dari CSRF dan memverifikasi tanda tangan HMAC.
- Saat reservasi, sistem mengunci data yang diperlukan untuk memeriksa kuota dan menyimpan harga transaksi. Pembatalan serta kedaluwarsa melepaskan reservasi dalam transaksi database.
- Callback memeriksa tanda tangan, referensi, nominal, dan ID event. ID event yang unik membantu mencegah penerbitan tiket berulang. Check-in juga menggunakan penguncian dan kunci unik untuk mencegah penggunaan tiket dua kali.
- Poster yang diunggah disimpan di `public/uploads/events/` dan dibatasi pada JPEG, PNG, atau WebP hingga 2 MB.
- Simulator pembayaran tidak memindahkan dana dan hanya untuk pengembangan. Akun demo dan konfigurasi praktikum tidak ditujukan untuk deployment publik.
- Untuk deployment, gunakan environment produksi, arahkan document root ke `public/`, lindungi `.env` dan `writable/`, gunakan HTTPS, serta cegah eksekusi skrip di direktori unggahan.

## Pengujian

Pengujian integrasi pada `tests/BookingFlowTest.php` menggunakan database MySQL **terpisah** bernama `ticketin_test`. Skenarionya meliputi stok habis, pelepasan kuota, autentikasi dan nominal callback, penerbitan tiket, serta penolakan check-in ulang. Fixture membuat dan menghapus tabel TicketIN pada database pengujian; jangan arahkan pengujian ke database yang berisi data penting.

Pengujian menggunakan pengaturan koneksi `database.default` dari konfigurasi aplikasi, tetapi mengganti nama database menjadi `ticketin_test`. Buat database tersebut secara terpisah dan berikan pengguna aplikasi hak untuk membuat serta menghapus tabel di dalamnya. Setelah koneksi siap, jalankan:

```bash
TICKETIN_MYSQL_TEST=1 php vendor/bin/phpunit --no-coverage
php spark routes
php spark bookings:expire
```

Pemeriksaan browser yang didokumentasikan mencakup registrasi, pembatasan hak akses dan kepemilikan, pembayaran gagal lalu berhasil, unduhan tiket, pemindaian file QR, serta tampilan pada ponsel. Dalam contoh simulasi, dua tiket Regular seharga Rp85.000 ditambah biaya admin menghasilkan total Rp175.000 dan menerbitkan dua e-tiket.

## Dokumentasi

**Beranda dan acara mendatang**

![Beranda TicketIN dan daftar acara mendatang](screenshots/01-beranda.png)

**Filter katalog acara**

![Katalog dengan filter kategori seminar](screenshots/02-filter-acara.png)

**Detail acara dan pemilihan tiket**

![Detail acara, pilihan tiket, dan data peserta](screenshots/03-detail-acara.png)

**Booking menunggu pembayaran**

![Reservasi aktif dengan ringkasan biaya dan batas pembayaran](screenshots/04-booking-pending.png)

**Pembayaran simulasi**

![Pembayaran simulasi gagal lalu terverifikasi](screenshots/05-pembayaran-lunas.png)

**E-tiket dan kode QR**

![Dua e-tiket dengan kode QR dan tautan PDF](screenshots/06-e-tiket-qr.png)

**Booking kedaluwarsa**

![Booking kedaluwarsa setelah waktu pembayaran lewat](screenshots/07-booking-kedaluwarsa.png)

**Dashboard admin**

![Dashboard admin dengan ringkasan penjualan](screenshots/08-dashboard-admin.png)

**Pengelolaan acara**

![Daftar acara setelah menambahkan Temu Kreatif Surabaya](screenshots/09-kelola-acara.png)

**Kategori tiket dan kuota**

![Kategori tiket, kuota, periode penjualan, dan penugasan](screenshots/10-kategori-dan-kuota.png)

**Check-in berhasil**

![Kode QR diterima dan kehadiran tercatat](screenshots/11-check-in-berhasil.png)

**Check-in ulang ditolak**

![Pemindaian ulang tiket yang telah digunakan ditolak](screenshots/12-check-in-ditolak.png)

**Laporan penjualan dan kehadiran**

![Laporan penjualan dan kehadiran dengan opsi ekspor](screenshots/13-laporan-penjualan.png)

**Beranda pada ponsel**

![Beranda TicketIN pada layar ponsel](screenshots/14-beranda-ponsel.png)

**Unduhan e-tiket PDF**

![Hasil unduhan PDF dengan kode QR yang dapat dipindai](screenshots/15-e-tiket-pdf.png)

