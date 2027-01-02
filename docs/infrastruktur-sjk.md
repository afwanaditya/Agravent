# Infrastruktur Server Agravent (Tugas Besar SJK)

Agravent dapat berjalan sepenuhnya di server buatan kelompok: Web Server, Database Server, dan penyimpanan berkas berjalan di container Docker, lalu dipantau terus-menerus oleh Nagios. Tidak ada XAMPP, Vercel, atau Supabase yang dipakai.

> **Versi online tetap terpisah.** Situs yang berjalan di Vercel dengan Supabase tidak tersentuh oleh infrastruktur ini. Database, berkas, dan akunnya berbeda, dan data tidak saling tersinkron.

## Arsitektur

```mermaid
flowchart LR
    pengguna["Laptop pengguna"]
    admin["Laptop admin"]

    subgraph server["Server kelompok, jaringan Docker agravent-sjk"]
        web["web<br/>nginx"]
        app["app<br/>Laravel, PHP-FPM 8.3"]
        db[("db<br/>PostgreSQL 16")]
        storage[("storage<br/>MinIO")]
        dbuji[("db-uji<br/>PostgreSQL 16")]
        nagios["nagios<br/>Nagios Core"]
    end

    pengguna -->|"HTTPS 443"| web
    web -->|"FastCGI 9000"| app
    web -->|"poster, 9000"| storage
    app -->|"5432"| db
    app -->|"S3 9000"| storage
    app -->|"simulasi restore"| dbuji
    admin -->|"HTTP 8080"| nagios
    nagios -.->|"cek tiap 1 menit"| web
    nagios -.-> app
    nagios -.-> db
    nagios -.-> storage
```

| Container | Image | Port di server | Peran |
|---|---|---|---|
| `web` | nginx:alpine | 443, 80 | Web Server: melayani HTTPS, mengirim aset dan poster, meneruskan halaman ke `app`. Port 80 hanya mengalihkan ke HTTPS |
| `app` | PHP 8.3-FPM (dibangun sendiri) | tidak dibuka | Menjalankan Laravel; migrasi database berjalan otomatis saat mulai. Memuat `pg_dump` 16 untuk backup |
| `db` | postgres:16-alpine | tidak dibuka | Database Server; hanya bisa dihubungi dari jaringan internal Docker |
| `db-uji` | postgres:16-alpine | tidak dibuka | Target "Simulasi Restore" di menu backup; isinya sementara |
| `storage` | MinIO (dibangun sendiri) | 9000 (API), 9001 (console) | Menyimpan poster, dokumen izin, dan panduan |
| `storage-init` | sama dengan `storage` | tidak ada | Berjalan sekali untuk membuat bucket dan akun aplikasi, lalu berhenti |
| `nagios` | jasonrivers/nagios | 8080 | Continuous Monitoring |

Data tersimpan di volume `sjk-db-data`, `sjk-storage-data`, `sjk-backup-data`, `sjk-nagios-data`, dan `sjk-nagios-grafik`, sehingga tidak hilang saat container dihentikan atau dibuat ulang.

### Kenapa MinIO dibangun dari kode sumber

Image resmi `minio/minio` dan `minio/mc` tidak lagi tersedia untuk umum di Docker Hub maupun quay.io (dicek Januari 2027). Daripada memakai image buatan pihak lain yang asalnya sulit dipastikan, `docker/sjk/minio/Dockerfile` mengambil kode sumber resmi dari `github.com/minio` dan membangunnya sendiri.

Versinya dikunci ke satu commit, supaya setiap anggota kelompok mendapat hasil yang sama dan perubahan di luar tidak ikut masuk tanpa disadari.

**Jangan membuka MinIO ke internet.** Repo MinIO sudah diarsipkan, jadi celah keamanan yang ditemukan kemudian tidak akan diperbaiki lagi. Port 9000 dan 9001 juga masih HTTP. Jangan meneruskan kedua port itu di router atau menjalankan stack ini di server beralamat publik. Untuk pemakaian sungguhan, ganti dengan penyimpanan S3 lain yang masih dirawat; cukup ubah variabel `SUPABASE_S3_*`.

## Menjalankan dari nol

Yang dibutuhkan: Docker dengan Compose v2, Git, openssl, koneksi internet saat pertama kali build, serta port 80, 443, 8080, 9000, dan 9001 yang belum dipakai program lain. Semua perintah dijalankan dari folder utama repo, di terminal Linux atau WSL.

1. Bangun dan jalankan. Build pertama memakan waktu beberapa menit.

   ```bash
   docker/sjk/jalankan.sh
   ```

   Skrip ini membuat `.env.sjk` dengan kata sandi acak dan sertifikat HTTPS, membangun image, menunggu semua container sehat, lalu menampilkan alamat akses.

2. Isi data demo. Cukup sekali; bila diulang, data demo kembali ke nilai awalnya.

   ```bash
   docker/sjk/isi-data-demo.sh
   ```

3. Buka alamat yang ditampilkan skrip.

   | Halaman | Alamat | Akun |
   |---|---|---|
   | Agravent | `https://IP_SERVER` | `staf@agravent.test`, kata sandi `password` |
   | Nagios | `http://IP_SERVER:8080` | `NAGIOS_ADMIN_USER` dan `NAGIOS_ADMIN_PASSWORD` di `.env.sjk` |
   | Console MinIO | `http://IP_SERVER:9001` | `MINIO_ROOT_USER` dan `MINIO_ROOT_PASSWORD` di `.env.sjk` |

   Browser akan memperingatkan sertifikatnya; penjelasannya ada di bagian [HTTPS](#https).

Kata sandi akun demo mudah ditebak, jadi pakai hanya di jaringan yang dipercaya.

Untuk berhenti tanpa menghapus data:

```bash
docker/sjk/hentikan.sh
```

Perintah Compose langsung juga bisa dipakai setelah `jalankan.sh` dijalankan sekali, karena skrip itu yang membuat `.env.sjk` dan sertifikat:

```bash
docker compose -f docker-compose.sjk.yml --env-file .env.sjk up -d --build
docker compose -f docker-compose.sjk.yml --env-file .env.sjk ps
docker compose -f docker-compose.sjk.yml --env-file .env.sjk logs -f app
```

Jangan menambahkan `-v` pada `down`, karena itu menghapus seluruh data.

`DB_PASSWORD` hanya dipakai PostgreSQL saat volume pertama kali dibuat. Mengubahnya di `.env.sjk` setelah itu membuat aplikasi gagal masuk ke database.

## HTTPS

Nginx melayani Agravent lewat HTTPS di port 443. Alamat `http://` dialihkan (301) ke `https://`, dan cookie login hanya dikirim lewat HTTPS.

Sertifikatnya dibuat otomatis oleh `jalankan.sh` dengan openssl:

- Berlaku 365 hari untuk `localhost`, `127.0.0.1`, alamat di `IP_SERVER`, dan IP LAN yang terdeteksi.
- Disimpan di `docker/sjk/certs/`, yang tidak masuk Git. Berkas `server.key` adalah kunci rahasia, jadi jangan dibagikan.
- Dibuat ulang saat `jalankan.sh` dijalankan, bila alamat server berubah atau sisa masa berlakunya kurang dari 30 hari.

### Kenapa browser menampilkan peringatan

Browser hanya percaya pada sertifikat yang ditandatangani lembaga sertifikat (CA) yang dikenalnya. Sertifikat ini ditandatangani sendiri (*self-signed*), karena CA publik umumnya tidak menerbitkan sertifikat untuk `localhost` dan IP jaringan lokal. Data tetap terenkripsi, tetapi browser tidak bisa memastikan bahwa server itu memang milik kelompok.

Untuk melanjutkan di Chrome atau Edge, pilih **Advanced**, lalu **Proceed**. Di Firefox, pilih **Advanced**, lalu **Accept the Risk and Continue**. Lakukan ini hanya untuk alamat server kelompok sendiri.

Peringatan ini wajar untuk demo. Jangan memasang `server.crt` sebagai sertifikat tepercaya di laptop: bila `server.key` bocor, orang lain bisa membuat sertifikat palsu yang dipercaya laptop itu.

### Kenapa MinIO tetap HTTP

Browser dapat memblokir gambar HTTP di halaman HTTPS. Karena itu poster tidak diambil langsung dari port 9000, tetapi dari `https://IP_SERVER/agravent-public/...`, yang diteruskan nginx ke MinIO lewat jaringan internal Docker. Pengguna cukup berurusan dengan satu alamat dan satu sertifikat, dan MinIO tidak perlu diberi sertifikat sendiri.

Port 9000 dan 9001 tetap dibuka untuk pengelola. Nagios di port 8080 juga masih HTTP, jadi buka ketiganya hanya dari jaringan yang dipercaya.

## Membuka dari laptop lain

1. Sambungkan kedua laptop ke jaringan yang sama. Wi-Fi umum sering memblokir hubungan antarperangkat; hotspot ponsel biasanya bisa dipakai.
2. Di server, jalankan dengan IP LAN yang ditampilkan skrip, misalnya:

   ```bash
   docker/sjk/jalankan.sh 192.168.1.10
   ```

   IP ini dipakai untuk sertifikat dan alamat poster. Ulangi langkah ini setiap kali IP server berubah; bila tidak, halaman terbuka tetapi poster tidak tampil.
3. Bila server memakai Windows, buka firewall seperti di bawah.
4. Di laptop lain, buka `https://192.168.1.10` dan lewati peringatan sertifikatnya.

### Membuka firewall Windows

Jalankan di laptop server, dari PowerShell yang dibuka sebagai Administrator:

```powershell
New-NetFirewallRule -DisplayName "Agravent SJK" -Direction Inbound -Protocol TCP -LocalPort 80,443,8080 -RemoteAddress LocalSubnet -Action Allow
```

Aturan ini hanya menerima perangkat di jaringan yang sama. Port 9000 dan 9001 sengaja tidak disertakan karena pengguna tidak membutuhkannya.

Bila masih tidak terbuka, periksa dari laptop lain. `TcpTestSucceeded : True` berarti jaringan dan firewall sudah benar:

```powershell
Test-NetConnection 192.168.1.10 -Port 443
```

Bila hasilnya `False`:

- Cari aturan yang memblokir Docker di **Windows Defender Firewall with Advanced Security**, bagian **Inbound Rules**. Aturan blokir untuk "Docker Desktop Backend" mengalahkan aturan izin di atas.
- Coba hotspot ponsel, karena Wi-Fi yang dipakai mungkin memisahkan antarperangkat.

Setelah demo, hapus aturannya:

```powershell
Remove-NetFirewallRule -DisplayName "Agravent SJK"
```

Docker Desktop sudah membuka port di IP Windows. Hanya bila Docker dipasang langsung di dalam WSL, teruskan port lebih dulu, juga dari PowerShell Administrator:

```powershell
$wsl = (wsl hostname -I).Trim().Split(' ')[0]
foreach ($port in 80, 443, 8080) {
    netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=$port connectaddress=$wsl connectport=$port
}
```

## Backup

1. Masuk sebagai `admin@agravent.test`, lalu buka menu **Backup & Restore**.
2. Pilih **Backup Sekarang**. Arsip berisi isi database dan semua berkas unggahan.
3. Pilih **Unduh** untuk menyimpannya di luar server. Arsip memuat data pribadi, jadi simpan di tempat yang aman.
4. Pilih **Simulasi Restore ke DB Uji** untuk membuktikan arsip bisa dipulihkan. Isinya masuk ke container `db-uji`, bukan ke database utama.

Hanya 7 arsip terbaru yang disimpan, di volume `sjk-backup-data`. Backup harian otomatis belum dipasang di infrastruktur ini, jadi backup dibuat manual.

## Pemantauan dengan Nagios

Setiap pemeriksaan berjalan tiap 1 menit. Saat gagal, status langsung berubah warna sebagai **SOFT**, lalu menjadi **HARD** (dipastikan bermasalah) setelah 3 kali gagal. Lihat hasilnya di menu **Services**.

| Server | Pemeriksaan | Arti bila merah |
|---|---|---|
| `web`, `app`, `db`, `storage` | PING | Container mati atau tidak terhubung ke jaringan |
| `web` | Halaman beranda (HTTPS) | Beranda gagal dibuka atau lebih dari 5 detik (kuning bila lebih dari 2 detik) |
| `web` | Kesehatan aplikasi (`/up`) | nginx atau Laravel tidak berjalan |
| `web` | Koneksi aplikasi ke database (`/health/db`) | Laravel tidak bisa memakai database; normalnya menjawab 200 dan `OK` |
| `web` | Masa berlaku sertifikat | Sisa kurang dari 7 hari (kuning kurang dari 30 hari); jalankan `jalankan.sh` untuk memperbaruinya |
| `app` | Port PHP-FPM (9000) | PHP-FPM tidak menerima koneksi |
| `db` | Port PostgreSQL (5432) | PostgreSQL tidak menerima koneksi |
| `storage` | Kesehatan MinIO | Poster dan dokumen tidak bisa disimpan atau dibuka |
| `nagios` | Beban CPU | Beban per inti CPU terlalu tinggi |
| `nagios` | Ruang disk | Sisa disk di bawah 10% (kuning di bawah 20%) |
| `nagios` | Jumlah proses | Lebih dari 400 proses (kuning di atas 250) |

Membaca kombinasinya:

- `/up` hijau tetapi `/health/db` merah: aplikasi hidup, masalahnya di database.
- Ketiga halaman `web` merah tetapi PING dan sertifikat hijau: nginx hidup, masalahnya di `app`.

Notifikasi email tidak dipasang, jadi status dilihat lewat dashboard. Ikon lonceng dicoret di dashboard menandakan hal itu.

Konfigurasinya ada di `docker/sjk/nagios/objects/`. Setelah mengubahnya, jalankan lagi `jalankan.sh`, atau langsung:

```bash
docker compose -f docker-compose.sjk.yml --env-file .env.sjk restart nagios
```

## Uji pemantauan: database mati

1. Pastikan 14 pemeriksaan di menu **Services** hijau.
2. Matikan database:

   ```bash
   docker compose -f docker-compose.sjk.yml --env-file .env.sjk stop db
   ```

3. Dalam sekitar 1 menit, host `db` menjadi DOWN. **Port PostgreSQL**, **Halaman beranda**, dan **Koneksi aplikasi ke database** menjadi merah. PING ke `db` tampil UNKNOWN (oranye), karena nama container yang mati tidak dikenali lagi. **Kesehatan aplikasi** tetap hijau, yang menunjukkan masalahnya hanya di database.
4. Dalam sekitar 3 sampai 4 menit semuanya berstatus HARD.
5. Nyalakan lagi:

   ```bash
   docker compose -f docker-compose.sjk.yml --env-file .env.sjk start db
   ```

6. Dalam 1 sampai 2 menit semua kembali hijau tanpa perlu memulai ulang aplikasi. Riwayatnya ada di menu **Alerts** dan **Event Log**.

Skenario yang sama bisa dicoba dengan `web`, `app`, atau `storage`.

## Keamanan dan batasan

- `.env.sjk` berisi rahasia dan tidak masuk Git. Yang di-commit hanya `.env.sjk.example`.
- Dengan `SJK_MODE=true`, container `app` menolak mulai bila `DB_HOST` bukan `db`, dan skrip data demo memeriksa tujuan yang sama. Migrasi dan data demo karena itu tidak bisa masuk ke Supabase.
- `SJK_MODE` hanya ada di `.env.sjk`. Pengamannya berada di `docker/sjk/entrypoint.sh`, bukan di kode Laravel, sehingga Vercel dan development tidak terpengaruh. Jalankan `docker/sjk/uji-pengaman.sh` untuk mengujinya.
- Variabel `SUPABASE_S3_*` mengikuti nama di `config/filesystems.php`, tetapi isinya mengarah ke MinIO.
- Laravel memakai akun MinIO khusus yang hanya berhak atas dua bucket. Bucket `agravent-private` tidak bisa dibuka tanpa login.
- Sertifikat self-signed cukup untuk tugas ini. Untuk pemakaian sungguhan, pakai nama domain dengan sertifikat dari CA publik.
