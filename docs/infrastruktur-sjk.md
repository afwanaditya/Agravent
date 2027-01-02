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
        nagios["nagios<br/>Nagios Core"]
    end

    pengguna -->|"HTTP 80"| web
    pengguna -->|"poster, 9000"| storage
    web -->|"FastCGI 9000"| app
    app -->|"5432"| db
    app -->|"S3 9000"| storage
    admin -->|"HTTP 8080"| nagios
    nagios -.->|"cek tiap 1 menit"| web
    nagios -.-> app
    nagios -.-> db
    nagios -.-> storage
```

| Container | Image | Port di server | Peran |
|---|---|---|---|
| `web` | nginx:alpine | 80 | Web Server: menerima permintaan, mengirim aset, meneruskan halaman ke `app` |
| `app` | PHP 8.3-FPM (dibangun sendiri) | tidak dibuka | Menjalankan Laravel; migrasi database berjalan otomatis saat mulai |
| `db` | postgres:16-alpine | tidak dibuka | Database Server; hanya bisa dihubungi dari jaringan internal Docker |
| `storage` | MinIO (dibangun sendiri) | 9000 (API), 9001 (console) | Menyimpan poster, dokumen izin, dan panduan |
| `storage-init` | sama dengan `storage` | tidak ada | Berjalan sekali untuk membuat bucket dan akun aplikasi, lalu berhenti |
| `nagios` | jasonrivers/nagios | 8080 | Continuous Monitoring |

Data tersimpan di volume `sjk-db-data`, `sjk-storage-data`, `sjk-nagios-data`, dan `sjk-nagios-grafik`, sehingga tidak hilang saat container dihentikan atau dibuat ulang.

MinIO dibangun dari kode sumber resminya karena image `minio/minio` tidak lagi tersedia untuk umum (dicek Januari 2027). Repo MinIO juga sudah diarsipkan, jadi tidak ada lagi perbaikan keamanan. Ini cukup untuk tugas di jaringan lokal, tetapi jangan dibuka ke internet.

## Menjalankan dari nol

Yang dibutuhkan: Docker dengan Compose v2, Git, koneksi internet saat pertama kali build, serta port 80, 8080, 9000, dan 9001 yang belum dipakai program lain. Semua perintah dijalankan dari folder utama repo, di terminal Linux atau WSL.

1. Bangun dan jalankan. Build pertama memakan waktu beberapa menit.

   ```bash
   docker/sjk/jalankan.sh
   ```

   Skrip ini membuat `.env.sjk` dengan kata sandi acak, membangun image, menunggu semua container sehat, lalu menampilkan alamat akses.

2. Isi data demo. Cukup sekali; bila diulang, data demo kembali ke nilai awalnya.

   ```bash
   docker/sjk/isi-data-demo.sh
   ```

3. Buka alamat yang ditampilkan skrip.

   | Halaman | Alamat | Akun |
   |---|---|---|
   | Agravent | `http://IP_SERVER` | `staf@agravent.test`, kata sandi `password` |
   | Nagios | `http://IP_SERVER:8080` | `NAGIOS_ADMIN_USER` dan `NAGIOS_ADMIN_PASSWORD` di `.env.sjk` |
   | Console MinIO | `http://IP_SERVER:9001` | `MINIO_ROOT_USER` dan `MINIO_ROOT_PASSWORD` di `.env.sjk` |

Kata sandi akun demo mudah ditebak, jadi pakai hanya di jaringan yang dipercaya.

Untuk berhenti tanpa menghapus data:

```bash
docker/sjk/hentikan.sh
```

Perintah Compose langsung juga bisa dipakai setelah `.env.sjk` ada:

```bash
docker compose -f docker-compose.sjk.yml --env-file .env.sjk up -d --build
docker compose -f docker-compose.sjk.yml --env-file .env.sjk ps
docker compose -f docker-compose.sjk.yml --env-file .env.sjk logs -f app
```

Jangan menambahkan `-v` pada `down`, karena itu menghapus seluruh data.

`DB_PASSWORD` hanya dipakai PostgreSQL saat volume pertama kali dibuat. Mengubahnya di `.env.sjk` setelah itu membuat aplikasi gagal masuk ke database.

## Membuka dari laptop lain

1. Sambungkan kedua laptop ke jaringan yang sama. Wi-Fi umum sering memblokir hubungan antarperangkat; hotspot ponsel biasanya bisa dipakai.
2. Di server, jalankan dengan IP LAN yang ditampilkan skrip, misalnya:

   ```bash
   docker/sjk/jalankan.sh 192.168.1.10
   ```

   IP ini dipakai untuk alamat poster. Ulangi langkah ini setiap kali IP server berubah; bila tidak, halaman terbuka tetapi poster tidak tampil.
3. Di laptop lain, buka `http://192.168.1.10`.

Bila tidak terbuka dan servernya memakai Windows, izinkan port lewat firewall dari PowerShell yang dibuka sebagai Administrator:

```powershell
New-NetFirewallRule -DisplayName "Agravent SJK" -Direction Inbound -Protocol TCP -LocalPort 80,8080,9000,9001 -RemoteAddress LocalSubnet -Action Allow
```

Docker Desktop sudah membuka port di IP Windows. Bila Docker dipasang langsung di dalam WSL, teruskan port lebih dulu, juga dari PowerShell Administrator:

```powershell
$wsl = (wsl hostname -I).Trim().Split(' ')[0]
foreach ($port in 80, 8080, 9000, 9001) {
    netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=$port connectaddress=$wsl connectport=$port
}
```

## Pemantauan dengan Nagios

Setiap pemeriksaan berjalan tiap 1 menit. Saat gagal, status langsung berubah warna sebagai **SOFT**, lalu menjadi **HARD** (dipastikan bermasalah) setelah 3 kali gagal. Lihat hasilnya di menu **Services**.

| Server | Pemeriksaan | Arti bila merah |
|---|---|---|
| `web`, `app`, `db`, `storage` | PING | Container mati atau tidak terhubung ke jaringan |
| `web` | Halaman beranda | Beranda gagal dibuka atau lebih dari 5 detik (kuning bila lebih dari 2 detik) |
| `web` | Kesehatan aplikasi (`/up`) | nginx atau Laravel tidak berjalan |
| `web` | Koneksi aplikasi ke database (`/health/db`) | Laravel tidak bisa memakai database; normalnya menjawab 200 dan `OK` |
| `app` | Port PHP-FPM (9000) | PHP-FPM tidak menerima koneksi |
| `db` | Port PostgreSQL (5432) | PostgreSQL tidak menerima koneksi |
| `storage` | Kesehatan MinIO | Poster dan dokumen tidak bisa disimpan atau dibuka |
| `nagios` | Beban CPU | Beban per inti CPU terlalu tinggi |
| `nagios` | Ruang disk | Sisa disk di bawah 10% (kuning di bawah 20%) |
| `nagios` | Jumlah proses | Lebih dari 400 proses (kuning di atas 250) |

Membaca kombinasinya:

- `/up` hijau tetapi `/health/db` merah: aplikasi hidup, masalahnya di database.
- Semua pemeriksaan `web` merah tetapi PING hijau: nginx hidup, masalahnya di `app`.

Notifikasi email tidak dipasang, jadi status dilihat lewat dashboard. Ikon lonceng dicoret di dashboard menandakan hal itu.

Konfigurasinya ada di `docker/sjk/nagios/objects/`. Setelah mengubahnya, muat ulang dengan:

```bash
docker compose -f docker-compose.sjk.yml --env-file .env.sjk restart nagios
```

## Uji pemantauan: database mati

1. Pastikan 13 pemeriksaan di menu **Services** hijau.
2. Matikan database:

   ```bash
   docker compose -f docker-compose.sjk.yml --env-file .env.sjk stop db
   ```

3. Dalam 1 sampai 2 menit, host `db` menjadi DOWN. **Port PostgreSQL**, **Halaman beranda**, dan **Koneksi aplikasi ke database** menjadi merah. PING ke `db` tampil UNKNOWN (oranye), karena nama container yang mati tidak dikenali lagi. **Kesehatan aplikasi** tetap hijau, yang menunjukkan masalahnya hanya di database.
4. Dalam sekitar 4 menit semuanya berstatus HARD.
5. Nyalakan lagi:

   ```bash
   docker compose -f docker-compose.sjk.yml --env-file .env.sjk start db
   ```

6. Dalam 1 sampai 2 menit semua kembali hijau tanpa perlu memulai ulang aplikasi. Riwayatnya ada di menu **Alerts** dan **Event Log**.

Skenario yang sama bisa dicoba dengan `web`, `app`, atau `storage`.

## Keamanan dan batasan

- `.env.sjk` berisi rahasia dan tidak masuk Git. Yang di-commit hanya `.env.sjk.example`.
- Aplikasi menolak mulai bila `DB_HOST` bukan `db`, dan skrip data demo memeriksa tujuan yang sama. Migrasi dan data demo karena itu tidak bisa masuk ke Supabase.
- Variabel `SUPABASE_S3_*` mengikuti nama di `config/filesystems.php`, tetapi isinya mengarah ke MinIO.
- Laravel memakai akun MinIO khusus yang hanya berhak atas dua bucket. Bucket `agravent-private` tidak bisa dibuka tanpa login.
- Koneksi masih HTTP. SRS (KNF-02) mewajibkan HTTPS, jadi sertifikat perlu dipasang sebelum dipakai di luar tugas ini.
- Menu backup di dalam aplikasi dimatikan karena image ini tidak memuat `pg_dump`.
