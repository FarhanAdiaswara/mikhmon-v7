# MIKHMON V3 — RouterOS v6 & v7 Edition (Tailwind UI)

MIKHMON (MikroTik Hotspot Monitor) V3 versi modifikasi dengan dukungan dinamis **RouterOS v6 & RouterOS v7** (format tanggal `mmm/dd/YYYY` maupun `YYYY-MM-DD`, kompatibilitas `owner="*sys"`, scheduler `Expire-Monitor` universal) serta antarmuka **Tailwind CSS Modern SaaS** (offline-ready, tema **Dark** & **Light**).

---

## Fitur Utama
- **Universal RouterOS v6 & v7:** Script `on-login`, scheduler `Expire-Monitor`, Dashboard, Live Report, Selling Report, Print Report, Resume Report, User Log, dan Status Voucher otomatis mengenali format tanggal ROS 6 maupun ROS 7.
- **Anti Dobel Report:** Script `on-login` hanya mencatat penjualan sekali pada login pertama user.
- **Kompatibel dengan `owner="*sys"` (ROS 7 terbaru):** Laporan bulanan tetap terbaca meski RouterOS v7 memaksa `owner="*sys"`.
- **UI Modern Tailwind CSS (Offline):** Tema **Dark** (default) & **Light**, responsif untuk desktop & mobile, lengkap dengan show/hide password di halaman login.
- **Auto Installer Ubuntu + Caddy:** Instalasi otomatis MIKHMON + PHP-FPM + Caddy Web Server (otomatis HTTPS jika memakai domain) cukup lewat 1 perintah di SSH Ubuntu.
- **Modul FreeRADIUS Lengkap:** 1-klik installer FreeRADIUS + MariaDB di Ubuntu, manajemen remote DB, Auto-Sync MikroTik `/radius` + CoA `3799`, NAS Clients, Profiles, Users & Batch Voucher Generator, serta Active Sessions / Accounting dengan CoA Disconnect.

---

## Cara Install

### Persyaratan
- **Ubuntu Server 20.04 / 22.04 / 24.04 LTS** (untuk Auto Install dengan **Caddy** + PHP-FPM), atau **Laragon / XAMPP / Apache / Nginx** dengan **PHP 7.4 – 8.3**
- MikroTik **RouterOS v6 atau v7** dengan service **API (port 8728)** aktif (`/ip service enable api`)

---

### Metode 1: Auto Install di Ubuntu Server + Caddy (Direkomendasikan)

Cukup SSH ke server Ubuntu Anda, lalu pilih salah satu cara di bawah ini:

#### Opsi A — Langsung 1 Perintah (Auto Pull dari GitHub + Install Caddy & PHP-FPM)
**Akses via IP Server (HTTP port 80):**
```bash
curl -fsSL https://raw.githubusercontent.com/FarhanAdiaswara/mikhmon-v7/main/scripts/install-mikhmon.sh | sudo bash
```

**Akses via Domain (Otomatis HTTPS SSL Let's Encrypt oleh Caddy):**
*(Pastikan DNS A Record domain sudah diarahkan ke IP server Ubuntu)*
```bash
curl -fsSL https://raw.githubusercontent.com/FarhanAdiaswara/mikhmon-v7/main/scripts/install-mikhmon.sh | sudo bash -s -- --domain=mikhmon.domainanda.com
```

**Opsi Tambahan (Custom Port / Sekaligus Install FreeRADIUS):**
```bash
# Contoh custom port 8080
curl -fsSL https://raw.githubusercontent.com/FarhanAdiaswara/mikhmon-v7/main/scripts/install-mikhmon.sh | sudo bash -s -- --port=8080

# Contoh install MIKHMON + Caddy + FreeRADIUS sekaligus
curl -fsSL https://raw.githubusercontent.com/FarhanAdiaswara/mikhmon-v7/main/scripts/install-mikhmon.sh | sudo bash -s -- --with-radius --radius-db-pass=PasswordDBKuat --radius-secret=mikhmon123 --allow-remote-db=1
```

#### Opsi B — Clone / Pull dari GitHub Terlebih Dahulu
```bash
sudo git clone https://github.com/FarhanAdiaswara/mikhmon-v7.git /var/www/mikhmon-v7
cd /var/www/mikhmon-v7
sudo bash scripts/install-mikhmon.sh
```
*(Bisa ditambahkan flag `--domain=mikhmon.domainanda.com`, `--port=8080`, atau `--with-radius` di belakang perintah di atas).*

**Yang otomatis dikerjakan oleh installer:**
1. Menginstall **PHP-FPM** + ekstensi (`mysqli`, `curl`, `mbstring`, `xml`, `gd`, `zip`) dan **Caddy Web Server** resmi.
2. Melakukan `git clone` / `git pull` MIKHMON ke `/var/www/mikhmon-v7` dan membuat `include/config.php` otomatis (tidak menimpa config lama).
3. Mengatur permission `www-data` & menambahkan user `caddy` ke grup `www-data`, serta membuat `/etc/caddy/Caddyfile` dengan proteksi file sensitif (`/.git`, `/scripts`, `/lib`, `/include/config*`).
4. Mengaktifkan izin terbatas `sudoers` agar tombol **1-Klik Install FreeRADIUS** di menu Web UI MIKHMON langsung siap pakai.
5. Membuka port UFW (jika UFW aktif) dan memasang perintah cepat **`sudo mikhmon-update`** untuk update dari GitHub kapan saja.

**Cara Update MIKHMON di Ubuntu Server:**
```bash
sudo mikhmon-update
```
*(Otomatis `git pull` dari GitHub tanpa menghapus `include/config.php` & `include/radius_config.php`, lalu merapikan permission dan reload Caddy).*

---

### Metode 2: Install Manual (Windows Laragon / XAMPP / Apache / Nginx)

#### 1. Clone atau Download Repository
**Menggunakan Git:**
```bash
git clone https://github.com/FarhanAdiaswara/mikhmon-v7.git
```
Atau klik **Code -> Download ZIP**, lalu ekstrak ke direktori web server:
- **Laragon:** `C:\laragon\www\mikhmon-v7`
- **XAMPP:** `C:\xampp\htdocs\mikhmon-v7`
- **Linux (Apache/Nginx):** `/var/www/html/mikhmon-v7`

#### 2. Siapkan File Konfigurasi
Salin file contoh `include/config.example.php` menjadi `include/config.php`:

**Windows (PowerShell / CMD):**
```powershell
copy include\config.example.php include\config.php
```

**Linux / macOS:**
```bash
cp include/config.example.php include/config.php
chmod 666 include/config.php
```

---

### Langkah Setelah Install (Login & Setup MikroTik)

#### 1. Login ke Mikhmon
1. Buka di browser:
   - **Ubuntu + Caddy:** `http://<IP-SERVER>` atau `https://<DOMAIN-ANDA>`
   - **Lokal (Laragon / XAMPP):** `http://localhost/mikhmon-v7`
2. Login menggunakan akun default:
   - **Username:** `mikhmon`
   - **Password:** `1234`
3. Segera ubah username & password admin di menu **Admin Settings**.

#### 2. Hubungkan Router MikroTik
1. Pastikan API MikroTik aktif di Winbox: **IP -> Services -> `api` (port 8728) -> Enable**.
2. Di Mikhmon, buka menu **Add Router**, isi:
   - **Session Name**, **IP MikroTik**, **Username**, dan **Password** MikroTik (disarankan user dengan group `full`).
   - **Hotspot Name**, **DNS Name**, **Currency** (`Rp`), **Traffic Interface**, dan **Live Report** (`Enable`).
3. Klik **Save**, lalu klik **Connect**.

#### 3. Aktifkan Expire Monitor & Update User Profile
1. Buka menu **Hotspot -> User Profiles**.
2. Klik tombol **Set EXP** di bagian header untuk membuat scheduler `Expire-Monitor` otomatis di MikroTik (kompatibel ROS 6 & ROS 7).
3. Untuk User Profile yang sudah ada sebelumnya, buka masing-masing profile lalu klik **Save** agar script `on-login` terbaru terpasang di MikroTik.

#### 4. (Opsional) Install & Aktifkan FreeRADIUS di Ubuntu Server
Jika Anda menggunakan **Auto Install Ubuntu + Caddy**, izin 1-klik sudah otomatis terpasang — cukup buka menu **RADIUS -> Setup & Installer** di Mikhmon lalu klik **Install FreeRADIUS Sekarang**.

Jika install manual di Ubuntu tanpa auto-installer:
1. **Aktifkan izin 1-klik dari Web UI (cukup dijalankan sekali di SSH Ubuntu):**
   ```bash
   sudo bash scripts/setup-sudoers.sh
   ```
   Lalu buka menu **RADIUS -> Setup & Installer** di Mikhmon dan klik **Install FreeRADIUS Sekarang**.
2. **Atau install langsung lewat terminal Ubuntu:**
   ```bash
   sudo bash scripts/install-radius.sh --db-pass=PasswordDBKuat --secret=mikhmon123 --allow-remote-db=1
   ```
3. Setelah terinstall, di menu **RADIUS -> Setup & Installer**, pilih Hotspot Server Profile lalu klik **Sync RADIUS ke MikroTik Sekarang** (otomatis mengisi `/radius`, mengaktifkan CoA port `3799`, `use-radius=yes`, dan mendaftarkan NAS MikroTik).

#### 5. (Opsional) Modifikasi / Rebuild Tailwind CSS
File `css/tailwind.min.css` sudah tersedia dalam bentuk siap pakai (offline), sehingga Anda **tidak perlu** menginstall Node.js untuk menjalankan aplikasi.

Jika ingin mengedit tampilan/class Tailwind di `src/input.css` atau file PHP:
```bash
npm install
npm run build:css
```
Atau mode watch saat pengembangan:
```bash
npm run watch:css
```

---

### Changelog

#### Update 12-03 2026 V3.20-ROS7
1. Perbaikan script profile `on-login` (Add & Edit User Profile) agar report penjualan tidak masuk 2 kali saat user logout lalu login kembali.
	- Silakan update user profile dari Mikhmon, dengan cara membuka tiap user profile, kemudian klik Save.
2. Perbaikan kompatibilitas sintaks RouterOS v7 pada `on-login` (`[:len ...]`, `:pick`, `disabled=no`, dan deteksi format tanggal).
3. Perbaikan pembacaan & penghapusan report bulanan pada Dashboard (Live Report), Selling Report, Print Report, dan User Log untuk mendukung `owner="*sys"` di RouterOS v7 (filter berdasarkan `comment="mikhmon"` dan `source` `YYYY-MM`).
4. Perbaikan header kolom tabel nomor dari `№` menjadi `No` pada Selling Report dan Print Report.
5. Refactor seluruh antarmuka (UI) menggunakan Tailwind CSS lokal (offline-ready, Modern SaaS Dashboard) dengan tema **Dark** (default) dan **Light**, termasuk halaman Login, Navbar/Sidebar, Dashboard, Report, Print Report, Settings, Status, dan Highcharts.
	- Untuk rebuild CSS lokal: `npm run build:css` (output ke `css/tailwind.min.css`).
6. Dukungan dinamis **RouterOS v6 & v7** sekaligus pada script `on-login`, scheduler `Expire-Monitor`, Dashboard, Report, Print, Resume Report, User Log, dan Status Voucher (auto-detect format `mmm/dd/YYYY` dan `YYYY-MM-DD`).

#### Update 05-08 2026 V3.20-ROS7 (Initial ROS7 Patch)
1. Penyesuaian format tanggal RouterOS v7 (`YYYY-MM-DD`) pada Selling Report, Live Report, Resume Report, dan Print Report.
2. Penambahan tombol **Set EXP** untuk setup otomatis scheduler `Expire-Monitor` di halaman User Profile.
3. Penyesuaian template voucher dan antarmuka modal.

#### Update 06-30 2021 V3.20
1. Perbaikan typo script profile ```on-login```.
	- Silakan update user profile dari Mikhmon, dengan cara membuka tiap user profile, kemudian klik Save.

#### Update 24-01 2021
1. Added docker-compose.yml for test-lab. added mikrotik routeros image.
	- git clone project
	- open project folder in terminal
	- run terminal command --> docker-compose up -d
	- go to localhost:8081. write ip address 192.168.88.1. write password 12345. apply configuration.
	- go to localhost:8080. user:mikhmon password:1234. add router. ip address 172.27.0.7, user:admin, password: 12345. write 'test' other inputs.last click save button
	- for stop --> docker-compose down
	
#### Update 09-08 2020 V3.19
1. Penambahan jumlah sisa voucher di "option comment" laman user list.

#### Update 04-07 2020
1. Added Dockerfile for test
	- git clone project
	- docker build --tag mikhmonv3 .
	- docker run --rm -i -t -p 8080:80 --name="mkhmn1" mikhmonv3
	- go to localhost:8080

#### Update 08-16 2019 V3.18
1. Penambahan harga jual. (Harga yang tampil di voucher)

	*update user profile isi harga jual(selling price) dan update juga template vouchernya, silakan download di [website](https://laksa19.github.io/?mikhmon/v3/voucher)
	
2. Untuk pengguna Termux, uninstall Mikhmon kemudian install lagi. 

#### Update 08-06 2019 V3.17
1. Perbaikan live report.
2. Perbaikan generate users.
3. Penambahan idle tileout (auto logout).
4. Penambahan ping IP Mikrotik di session settings.

#### Update 07-14 2019 V3.16
1. Penambahan address pool di add user profile dan edit user profile
2. Notif new update di admin settings

#### Update 07-02 2019 V3.15
1. Update RouterOS API for support v6.45.x

#### Update 05-09 2019 V3.14
1. Perbaikan time zone untuk print / quick print.
2. Penambahan input comment setelah comment user berubah menjadi tanggal expired.

	![314](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/3.14.gif)

#### Update 04-06 2019 V3.13 r7
1. Perbaikan add user profile (gagal membuat monitor profile di scheduler).
2. Perbaikan edit profile (remove monitor profile untuk expired mode none).
3. Penambahan indikator monitor profile di laman list user profile dan edit user profile (Green = Monitor Profile aktif, Orange = Monitor Profile tidak aktif).

	``` Monitor Profile adalah scheduler yang mengecek expired user ```

	![indicator](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/profile-indicator.png)

#### Update 04-02 2019 V3.13 r6
1. Perbaikan penghitungan tanggal dan jam monitor user profile. 
2. Perubahan global function ke local function. 

	Silakan diupdate kembali user profilenya. (buka user profile dari Mikhmon, simpan kembali masing-masing user profile).

	Setelah update user profile hapus semua environment (system -> scripts -> environment).

	![delenvironment](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/delenvironment.gif)

	Link Video [Update Profile v3.13 r6](https://drive.google.com/file/d/1ezFG0yxr3LOTgymH_ivUulF8MVevO2-V/view?usp=sharing)

#### Update 03-31 2019 V3.13 r5
1. Perbaikan user profile. (user expired dipergantian bulan). Silakan diupdate kembali user profilenya.
	[https://github.com/laksa19/mikhmonv3/issues/5](https://github.com/laksa19/mikhmonv3/issues/5)

#### Update 03-30 2019 V3.13 r4
1. Perbaikan edit user.
2. Penambahan nama profile di filter comment (user list).
3. Penambahan hapus expired user (klik expired pada kolom comment user list).
4. Perbaikan print laporan penjualan.

#### Update 03-27 2019 V3.13 r3
1. Perbaikan edit profile.
2. Perbaikan userlist (dobel comment di pilihan/filter user berdasarkan comment).
3. Penambahan changelog di laman About.

#### Update 03-22 2019 V3.13 r2
1. Perbaikan user profile, untuk data penjualan dobel (user 2 digit angka). Silakan diupdate kembali user profilenya.

#### Update 03-21 2019 V3.13 r1
1. Perbaikan user profile, untuk data penjualan tidak muncul di Mikhmon. Silakan diupdate kembali user profilenya.

#### Update 03-20 2019 V3.13
1. Perbaikan QR Code. Tidak lagi menggunakan Google chart API.
2. Perubahan variable QR Code menjadi <?= $qrcode ?> tanpa tag ```<img>```. 
	  
   ! Perlu penyesuaian untuk template hotspot, ubah 
  ```<img src="<?= $qrcode ?>" >``` menjadi ```<?= $qrcode ?>``` tanpa tag ```<img>```. Bagi yang menggunakan template default bisa reset template default untuk menyesuaikan QR Code.
	  
   Untuk template voucher yang lain bisa menyesuaikan ukuran QR Code dapat menambahkan style sebagai berikut.
   
```html
<style>
  .qrcode{
  height:80px;
  width:80px;
  }
</style>
```

![newqr](https://raw.githubusercontent.com/laksa19/laksa19.github.io/master/img/newqr.gif)
   
3. Penghapusan Grace period. 
4. Pehapusan info start dan end user.
5. Perubahan mode expired. 
	
	Mode baru ini tidak lagi menggunakan scheduler per user. Sebagai gantinya informasi tanggal expired akan dipindahkan ke comment user setelah login. Silakan update user profile agar dapat menggunakan mode expired yang baru. Pengecekan expired user yang login sebelum user profile diupdate atau yang masih menggunakan mode expired versi 3.12, bisa melalui scheduler di Mikhmon.

    ! Untuk yang menggunakan expired mode dengan record jangan update user profile yang sudah ada, sampai user dengan profile tersebut sudah habis. Sebaiknya buat user profile baru dan generate user baru dengan user profile tersebut. Apa yang terjadi jika diupdate? Report penjualan akan menjadi bertambah untuk masing-user yang sudah login. Tapi kalau tidak ada masalah dengan data penjualan yang double, silakan update user profilenya.

    ! User yang login sebelum user profile diupdate akan tetap menggunakan sistem atau mode expired yang lama.
    
    ! Jangan hapus atau mengganti comment user jika sudah menggunakan format tanggal sebagai berikut :
 		
	```mar/20/2019 16:05:11```.

6. Cek status voucher tidak bisa untuk user yang masih menggunakan profile dengan mode expired versi 3.12.

#### Update 03-12 2019 V3.12 r1
1. Perbaikan user profile. Meminimalisir user terhapus sesaat setelah login. !Silakan update user profile dari Mikhmon.

#### Update 03-08 2019 V3.12
1. Perbaikan remove session.
2. Penambahan print untuk report
3. Penambahan filter berdasarkan comment dan range tanggal. (Mikhmon Online).

#### Update 02-14 2019 V3.11
1. Perbaikan dashboard blank.
2. Penggantian Print Bluetooth dengan Quick Printer
3. Penambahan Quick Print. Panduan, https://youtu.be/KGAsHU0qOBA

#### Update 02-06 2019 V3.10
1. Perbaikan delete logo.
2. Penambahan pilihan bahasa.
3. Dukungan untuk print voucher dari Android. Telah diuji untuk Zjiang Printer Thermal Bluetooth - ZJ-5802.
Panduan, https://laksa19.github.io/printBT.html

#### Update 02-01 2019 V3.9 r3
1. Perbaaikan cek empty session laman admin
2. Perbaikan resume report, untuk menampilkan resume bulan sebelumnya.

#### Update 01-29 2019 V3.9 r2
1. Perbaaikan load time laman dashboard.
2. Perbaikan laman uploaad logo.

#### Update 01-29 2019 V3.9 r1
1. Perbaikan template voucher editor.
2. Penambahan short tabel.
3. Perbaikan reset hotspot user.

#### Update 01-27-2019 V3.9
1. Perbaikan CSS, penambahan tema Blue dan Green.
2. Cek Koneksi sebelum masuk dashboard dan berganti session.
3. Penambahan Indikator session Mikhmon yang aktif.
4. Penambahan fitur Resume Report.

#### Update 01-22-2019 V3.8
1. Perbaikan Theme.
2. Traffic dashboard dengan Highchart.
3. Penambahan fitur Traffic Monitor.

#### Update 01-17-2019 V3.7
1. Penambahan Light Theme.
2. Pennambahan menu penngganttian tema di navbar.

#### Update 12-21-2018 V3.6 r1
1. Penambahan Live Report

#### Update 12-1-2018 V3.6
1. Penambahan progrss bar.
2. Enable price use decimal (.).
3. Filter report by prefix.
4. Export user to script.
5. Export user to csv.
6. Penggantian kolom print menjadi tombol dan penambahan pilihan comment di user list.
7. Perubahan cara print voucher dari user list.
6. Beautify template editor dan penambahan tombol view voucher.

#### Update 11-9-2018 V3.5
1. Penambahan chart traffic. Sesuaikan Max Rx dan Tx di Settings.
2. Penambahan pilihan filter di Report dan User Log. 

#### Update 10-30-2018 V3.4
1. Penambahan cek spasi di nama user profile.
2. Penambahan user profile dan comment di Report. Yang perlu dilakukan adalah update user profile dari Mikhmon, buka user profile yang ingin diupdate kemudian klik Save. 
3. Penambahan filter berdasarkan server hotspot di Hotspot Active.

#### Update 10-24-2018 V3.3
1. Perubahan struktur menu.
2. Penambahan Hotspot Cookie dan System Scheduler.
3. Perubahan Generate User. Menghilangkan huruf l,L,q,Q,o,O serta angka 1 dan 0.
4. Perbaikan remove user.

#### Update 09-10-2018 V3.2
1. Penambahan kolom Time Left di Hotspot Active.
2. Penambahan Parent Queue di Add dan Edit User Profile (Bagaimana cara penggunaannya? silakan pelajari Simple Queue Mikrotik).
3. Penyesuaian format Data Limit user menjadi Byte Binary ([base 2](https://www.gbmb.org/gigabytes)).
4. Reformat Uptime.
