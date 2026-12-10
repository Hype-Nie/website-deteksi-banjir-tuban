# Atlas Banjir Tuban

Aplikasi web untuk melihat, membandingkan, dan menganalisis tingkat kerawanan banjir di Kabupaten Tuban, Jawa Timur. Aplikasi ini memetakan hasil dua metode pengelompokan data spasial, yaitu **K-Means** dan **Fuzzy C-Means (FCM)**, menggunakan model terlatih **`fcm_ninit20`** tanpa melatih ulang model di dalam web.

Seluruh fitur dapat dijalankan langsung di komputer lokal melalui browser tanpa perlu memasang atau mengatur server database terpisah seperti MySQL.

## Daftar Isi

- [Kebutuhan Perangkat Lunak](#kebutuhan-perangkat-lunak)
- [Cara Menjalankan Pertama Kali](#cara-menjalankan-pertama-kali)
- [Menjalankan Aplikasi Setelah Terpasang](#menjalankan-aplikasi-setelah-terpasang)
- [Halaman dan Fitur Aplikasi](#halaman-dan-fitur-aplikasi)
- [Kapan Perlu Menyiapkan Ulang Data](#kapan-perlu-menyiapkan-ulang-data)
- [Penanganan Kendala Umum](#penanganan-kendala-umum)
- [Ringkasan Data dan Model](#ringkasan-data-dan-model)
- [Struktur Folder Utama](#struktur-folder-utama)
- [Pengujian Otomatis (Opsional)](#pengujian-otomatis-opsional)

---

## Kebutuhan Perangkat Lunak

Pastikan empat perangkat lunak utama berikut sudah terpasang di komputer sebelum memulai instalasi:

1. **PHP versi 8.2 atau lebih baru**
   Pada Windows, PHP dapat dipasang melalui paket seperti Laragon, XAMPP (versi PHP 8.2 ke atas), atau arsip resmi PHP. Pastikan ekstensi standar Laravel (`ctype`, `fileinfo`, `json`, `mbstring`, `openssl`) aktif.
2. **Composer**
   Pengelola paket untuk PHP.
3. **Node.js versi 20 atau lebih baru**
   Instalasi Node.js sudah menyertakan **npm** untuk membangun aset tampilan web.
4. **Python versi 3.10 atau 3.11** (diuji pada Python 3.11)
   Pada Windows, gunakan installer resmi Python (CPython) dan pastikan opsi **Add python.exe to PATH** dicentang saat pemasangan. Hindari Python bawaan MSYS atau Git Bash agar pemasangan pustaka numerik berjalan lancar.
5. **Git** (opsional, diperlukan jika mengunduh proyek melalui perintah `git clone`).

Untuk memeriksa apakah seluruh perangkat lunak sudah siap dan terbaca oleh sistem, buka aplikasi terminal (pada Windows gunakan **PowerShell** atau **Command Prompt**; pada macOS/Linux gunakan **Terminal**), lalu jalankan perintah berikut satu per satu:

```sh
php -v
composer -V
node -v
npm -v
```

Lalu periksa versi Python:

- **Windows (PowerShell):**

```powershell
python --version
```

- **macOS / Linux:**

```sh
python3 --version
```

Jika setiap perintah menampilkan nomor versi tanpa pesan galat, lanjutkan ke tahap berikutnya. Apabila ada perintah yang belum dikenali setelah pemasangan baru, tutup terminal lalu buka kembali agar perubahan `PATH` sistem terbaca.

---

## Cara Menjalankan Pertama Kali

Ikuti langkah berikut secara berurutan ketika baru mengunduh proyek ke komputer atau memasangnya untuk pertama kali.

### 1. Unduh proyek ke komputer

Pilih salah satu cara berikut:

**Cara A: Menggunakan Git (disarankan)**

Buka terminal di folder tujuan penyimpanan proyek, lalu jalankan:

```sh
git clone https://github.com/Hype-Nie/website-deteksi-banjir-tuban.git
cd website-deteksi-banjir-tuban
```

**Cara B: Mengunduh berkas ZIP**

1. Buka halaman repositori GitHub proyek ini di browser.
2. Klik tombol **Code**, lalu pilih **Download ZIP**.
3. Ekstrak berkas ZIP tersebut ke folder pilihan Anda.
4. Buka terminal di dalam folder hasil ekstraksi:
   - **Windows:** Buka folder proyek di File Explorer, klik kanan di area kosong, lalu pilih **Open in Terminal**.
   - **macOS:** Klik kanan folder proyek di Finder, lalu pilih **New Terminal at Folder** (atau buka Terminal lalu ketik `cd ` diikuti drag-and-drop folder proyek ke jendela Terminal, lalu tekan Enter).

Pastikan terminal saat ini berada di folder utama proyek yang berisi berkas `artisan`, `composer.json`, dan `package.json`.

### 2. Periksa kelengkapan berkas di folder `model/`

Buka folder `model/` di dalam proyek dan pastikan lima berkas berikut tersedia:

- `dataset_banjir_tuban_final.csv`
- `model_kmeans_tuban_4_fcm_ninit20.pkl`
- `model_fcm_tuban_4_fcm_ninit20.pkl`
- `dataset_banjir_tuban_4_fcm_ninit20.csv`
- `analisis_kerawanan_banjir_tuban_4_fcm_ninit20.ipynb`

### 3. Pasang pustaka PHP dan JavaScript

Jalankan dua perintah berikut secara berurutan di terminal dan tunggu hingga proses unduh selesai (membutuhkan koneksi internet):

```sh
composer install
npm install
```

Catatan Windows PowerShell: apabila muncul peringatan kebijakan eksekusi skrip saat menjalankan `npm`, ganti perintah menjadi `npm.cmd install`.

### 4. Buat berkas konfigurasi `.env` dan kunci aplikasi

Salin berkas contoh `.env.example` menjadi `.env`. Lewati penyalinan apabila berkas `.env` sudah ada sebelumnya agar pengaturan tidak tertimpa.

- **Windows (PowerShell):**

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

- **macOS / Linux:**

```sh
cp .env.example .env
php artisan key:generate
```

Tanda berhasil: muncul pesan `Application key set successfully.` di terminal.

Secara bawaan dari `.env.example`, aplikasi sudah dikonfigurasi untuk menyimpan sesi dan cache menggunakan berkas lokal sehingga tidak memerlukan konfigurasi database eksternal:

```dotenv
APP_NAME="Atlas Banjir Tuban"
APP_LOCALE=id
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

### 5. Siapkan lingkungan Python (`.venv`)

Langkah ini membuat lingkungan Python terisolasi di dalam folder proyek sehingga pustaka numerik yang dibutuhkan tidak memengaruhi proyek lain di komputer.

- **Windows (PowerShell):**

```powershell
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install --upgrade pip
.\.venv\Scripts\python.exe -m pip install -r requirements.txt
```

- **macOS / Linux:**

```sh
python3 -m venv .venv
.venv/bin/python -m pip install --upgrade pip
.venv/bin/python -m pip install -r requirements.txt
```

Jika ingin menggunakan Python dari lokasi lain (opsional), buka berkas `.env` menggunakan editor teks, lalu tambahkan lokasi lengkap berkas eksekusi Python di baris paling bawah, misalnya:

```dotenv
FLOOD_PYTHON="C:/laragon/bin/python/python-3.11/python.exe"
```

### 6. Siapkan data hasil analisis spasial

Jalankan perintah berikut untuk membaca dataset dan kedua model `.pkl`, mengonversi koordinat ke format peta web (WGS 84), memverifikasi kesesuaian prediksi dengan label pelatihan, lalu menyimpan hasil siap pakai ke `storage/app/flood/results.json`:

```sh
php artisan flood:prepare
```

Tanda berhasil: proses berlangsung selama beberapa detik dan menampilkan pesan:

```text
7.062 titik valid siap. 891 baris tidak lengkap dikecualikan.
```

### 7. Bangun aset tampilan web

```sh
npm run build
```

Pada Windows PowerShell yang memblokir perintah `npm`, jalankan `npm.cmd run build`. Tanda berhasil: muncul keterangan `built in ...` tanpa pesan galat.

### 8. Jalankan server dan buka aplikasi di browser

```sh
php artisan serve
```

Tanda berhasil: terminal menampilkan alamat server lokal `http://127.0.0.1:8000`. Buka alamat tersebut menggunakan browser (Chrome, Edge, Firefox, atau Safari).

Biarkan jendela terminal tetap terbuka selama aplikasi digunakan. Untuk menghentikan server setelah selesai, klik jendela terminal lalu tekan **`Ctrl + C`**.

Catatan pengembangan: apabila berencana mengubah kode CSS atau JavaScript dan ingin tampilan diperbarui otomatis, buka terminal kedua di folder utama proyek lalu jalankan `npm run dev`.

---

## Menjalankan Aplikasi Setelah Terpasang

Jika seluruh langkah pemasangan pertama kali di atas sudah selesai dilakukan sebelumnya, untuk membuka kembali aplikasi pada hari berikutnya cukup ikuti tiga langkah singkat berikut:

1. Buka terminal dan arahkan ke folder utama proyek (`website-deteksi-banjir-tuban`).
2. Jalankan perintah berikut:

```sh
php artisan serve
```

3. Buka browser lalu kunjungi alamat:

```text
http://127.0.0.1:8000
```

Catatan: peta dasar OpenStreetMap dan jenis huruf Google Fonts memerlukan koneksi internet. Jika internet tidak aktif, seluruh titik analisis dan fitur perhitungan tetap dapat digunakan.

---

## Halaman dan Fitur Aplikasi

| Halaman | Alamat Lokal | Fungsi Utama |
| :--- | :--- | :--- |
| **Peta kerawanan** | `http://127.0.0.1:8000/` | Menampilkan sebaran 7.062 titik di peta Kabupaten Tuban, beralih antara metode K-Means dan FCM, menyaring tingkat kerawanan, tutupan lahan, zona transisi, titik beda model, mencari titik, membaca rincian koordinat, dan mengunduh CSV. |
| **Perbandingan model** | `http://127.0.0.1:8000/perbandingan` | Menampilkan tingkat kesepakatan K-Means dan FCM (`99,75%`), tabel metrik DBI/Silhouette/FPC, grafik evaluasi interaktif `k = 2` hingga `k = 6`, serta rata-rata parameter fisik tiap kategori. |
| **Data sampel** | `http://127.0.0.1:8000/data-sampel` | Mencari titik berdasarkan ID atau jenis tutupan lahan, menyaring data per kategori, berpindah halaman, melompat langsung ke lokasi titik di peta, dan mengunduh CSV sesuai filter aktif. |
| **Analisis titik** | `http://127.0.0.1:8000/analisis` | Menguji simulasi 5 parameter fisik baru (tersedia tombol **Isi contoh notebook** dan preset sampel) untuk melihat kategori K-Means, derajat keanggotaan FCM, proyeksi `PCA(2)`, dan jarak pusat klaster. |
| **Metodologi** | `http://127.0.0.1:8000/metodologi` | Menjelaskan 5 tahap pengolahan data, spesifikasi model `fcm_ninit20`, variansi dan kontribusi fitur `PCA(2)`, skor limpasan 7 jenis lahan, evolusi 4 tahap eksperimen, dan batas interpretasi. |

Di sudut kanan atas setiap halaman tersedia tombol **Gelap / Terang** untuk mengganti tema layar, serta tombol **Menu** pada tampilan layar sempit atau ponsel.

---

## Kapan Perlu Menyiapkan Ulang Data

Perintah `php artisan flood:prepare` **tidak perlu dijalankan setiap kali aplikasi dibuka**. Jalankan ulang hanya apabila:

1. Proyek baru pertama kali dipasang di komputer baru.
2. Berkas `storage/app/flood/results.json` belum tersedia atau terhapus.
3. Berkas dataset CSV atau model `.pkl` di dalam folder `model/` diganti.

Perintah ini tidak melatih ulang model, melainkan menjalankan inferensi dari model `.pkl` yang sudah tersimpan dan memverifikasi bahwa seluruh `7.062` prediksi K-Means cocok persis dengan label pelatihan tersimpan.

---

## Penanganan Kendala Umum

### Muncul halaman "Data analisis belum disiapkan" (status 503)
Berkas hasil `storage/app/flood/results.json` belum dibuat. Jalankan perintah berikut di folder utama proyek, lalu muat ulang halaman browser:

```sh
php artisan flood:prepare
```

### Windows PowerShell menolak perintah `npm`
Apabila muncul pesan `running scripts is disabled on this system`, gunakan `npm.cmd` sebagai pengganti `npm`:

```powershell
npm.cmd install
npm.cmd run build
```

### Muncul pesan "Model belum dapat dijalankan" saat `flood:prepare` atau analisis titik
1. Pastikan folder `.venv` sudah dibuat dan `requirements.txt` sudah dipasang (Langkah 5).
2. Pastikan terminal berada di folder utama proyek (sejajar dengan berkas `artisan`).
3. Jika memakai Python di luar `.venv`, periksa nilai `FLOOD_PYTHON` di berkas `.env` dan pastikan path eksekusinya benar.
4. Pastikan lima berkas `.csv` dan `.pkl` di dalam folder `model/` lengkap dan tidak rusak.

### Port `8000` sudah dipakai aplikasi lain
Jalankan server pada nomor port lain, misalnya `8080`:

```sh
php artisan serve --port=8080
```

Lalu buka `http://127.0.0.1:8080` di browser.

### Tampilan web terlihat berantakan atau tidak bergaya
Aset CSS dan JavaScript belum dibangun. Jalankan `npm run build` (atau `npm.cmd run build` di Windows), lalu muat ulang paksa di browser dengan `Ctrl + Shift + R` (`Cmd + Shift + R` di macOS).

### Peta dasar tidak muncul atau terlihat polos
Lapisan peta OpenStreetMap memerlukan akses internet. Periksa koneksi internet lalu muat ulang halaman. Titik-titik kerawanan tetap tampil meskipun peta dasar belum termuat.

### Perintah `php`, `composer`, `node`, atau `python` tidak dikenali di terminal
Perangkat lunak terkait belum terpasang atau lokasinya belum terdaftar di `PATH` sistem. Setelah memasang perangkat lunak (atau mencentang opsi penambahan ke `PATH`), tutup seluruh jendela terminal lalu buka terminal baru sebelum mencoba lagi.

---

## Ringkasan Data dan Model

- **Dataset sumber:** `model/dataset_banjir_tuban_final.csv` (`7.953` baris sumber, `7.062` titik valid, `891` baris `REMARK` kosong dikecualikan).
- **Pipeline aktif (`fcm_ninit20`):** `QuantileTransformer(normal) -> MinMaxScaler [0, 1] -> PCA(2)` (`79,09%` variansi terjelaskan), tanpa pembobotan AHP.
- **K-Means (`k = 3`, `n_init = 20`):** DBI `0,5965`, Silhouette `0,5868` (Tinggi `2.428`, Sedang `1.901`, Rendah `2.733`).
- **Fuzzy C-Means (`c = 3`, `m = 1,5`, `n_init = 20`, `best_seed = 50`):** DBI `0,5973`, Silhouette `0,5866`, FPC `0,9342` (Tinggi `2.428`, Sedang `1.919`, Rendah `2.715`).
- **Kesepakatan spasial:** `99,75%` (`7.044` titik sama, `18` titik berbeda).
- **Zona transisi FCM (keanggotaan maks. < 85%):** `678` titik (`9,60%`).
- **Sistem koordinat:** Sumber `EPSG:32750` (UTM Zona 50S) dikonversi ke `EPSG:4326` (WGS 84).

**Catatan interpretasi:** Hasil pada sistem ini merupakan pengelompokan karakteristik fisik wilayah tanpa data kejadian banjir historis dan tanpa data cuaca waktu nyata. Derajat keanggotaan FCM, nilai FPC, dan kesepakatan antar-metode bukan merupakan probabilitas kejadian banjir.

---

## Struktur Folder Utama

```text
app/Http/Controllers/FloodController.php     Penanganan halaman, API titik, prediksi, dan ekspor CSV
app/Http/Requests/                           Validasi filter dan input analisis titik
app/Services/Flood/                          Pembaca results.json dan penghubung proses Python
config/flood.php                             Konfigurasi path Python, dataset, dan results.json
model/                                       Dataset CSV, dua model .pkl, dan notebook referensi
resources/views/{layouts,components,flood}/  Template tampilan Blade
resources/css/                               Stylesheet modular (mode terang dan gelap)
resources/js/{ui,flood}/                     Navigasi, tema, validasi form, peta, dan prediksi
routes/web.php                               Daftar alamat halaman dan endpoint API
scripts/flood/                               Transformasi, inferensi, dan persiapan data Python
scripts/flood_cli.py                         Antarmuka JSON stdin/stdout untuk Laravel
storage/app/flood/results.json               Hasil persiapan data (dibuat oleh flood:prepare)
```

---

## Pengujian Otomatis (Opsional)

Pastikan `php artisan flood:prepare` dan `npm run build` sudah dijalankan terlebih dahulu.

**1. Pengujian fitur Laravel (PHPUnit):**

```sh
php artisan test
```

**2. Pemeriksaan kecocokan numerik model Python:**

Pasang paket tambahan pengembangan lalu jalankan uji paritas:

- **Windows (PowerShell):**

```powershell
.\.venv\Scripts\python.exe -m pip install -r requirements-dev.txt
.\.venv\Scripts\python.exe scripts/test_models.py -v
```

- **macOS / Linux:**

```sh
.venv/bin/python -m pip install -r requirements-dev.txt
.venv/bin/python scripts/test_models.py -v
```

**3. Pengujian antarmuka di browser (Playwright):**

```sh
npx playwright install chromium
npm run test:e2e
```

Jika ingin menayangkan aplikasi ke server produksi, ubah `APP_DEBUG=false` pada berkas `.env`, arahkan *document root* web server ke folder `public/`, pastikan folder `storage/` dan `bootstrap/cache/` dapat ditulisi oleh sistem, lalu jalankan `php artisan flood:prepare` dan `npm run build` di server.
