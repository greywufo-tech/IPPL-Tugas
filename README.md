# WalletWise – Sistem Rekomendasi E-Wallet Berdasarkan Biaya Transaksi

Aplikasi web sederhana berbasis **PHP Native** yang membantu pengguna membandingkan biaya transaksi
di beberapa e-wallet dan menemukan e-wallet dengan **total biaya paling rendah** untuk kebutuhan mereka.
Aplikasi ini dirancang untuk masyarakat umum, khususnya mahasiswa yang sering menggunakan pembayaran digital.

> ⚠️ **Penting:** Semua tarif yang digunakan adalah **data simulasi** untuk tujuan pembelajaran dan
> perbandingan. Bukan tarif resmi GoPay, DANA, OVO, atau ShopeePay. Selalu merujuk ke aplikasi resmi
> penyedia sebelum melakukan transaksi nyata.

---

## 1. Deskripsi & Tujuan

Banyak pilihan dompet digital membuat pengguna sulit menentukan e-wallet yang paling ekonomis. Setiap
penyedia memiliki ketentuan biaya yang berbeda, dan biaya bisa bergantung pada jenis transaksi serta nominal.

**WalletWise** memandu pengguna memasukkan jenis transaksi dan nominal, lalu menghitung biaya administrasi
(bersama diskon simulasi bila ada) untuk setiap e-wallet terpilih. Hasil diurutkan dari biaya terendah dan
e-wallet termurah ditandai sebagai rekomendasi.

**Tujuan:**
- Membantu pengguna membandingkan biaya transaksi secara transparan.
- Menunjukkan e-wallet dengan biaya paling rendah untuk kasus tertentu.
- Menjadi contoh aplikasi web PHP Native yang lengkap (form, validasi, perhitungan, tampilan responsif).

---

## 2. Masalah yang Diselesaikan

- Kesulitan membandingkan biaya antar e-wallet tanpa satu tempat yang seragam.
- Biaya berbeda per jenis transaksi (transfer, QRIS, pulsa, top up) sehingga perbandingan manual rawan salah.
- Kebutuhan edukasi bahwa tarif e-wallet dapat berbeda dan bersifat simulasi.

**Pengguna sasaran:** mahasiswa dan umum yang sering membayar digital (transfer, QRIS, pulsa, top up).

---

## 3. Fitur Utama

1. Pilih **jenis transaksi**: transfer, pembayaran QRIS, pembelian pulsa, atau top up saldo.
2. Masukkan **nominal transaksi** (Rp1.000 – Rp10.000.000).
3. Pilih **e-wallet** yang ingin dibandingkan (GoPay, DANA, OVO, ShopeePay) atau **semua**.
4. Tekan **Rekomendasikan** untuk menghitung biaya berdasarkan data simulasi.
5. Lihat **hasil perbandingan** dan **rekomendasi** e-wallet dengan total biaya terendah.

**Yang ditampilkan per e-wallet:**
- Nama e-wallet.
- Nominal transaksi.
- Biaya administrasi.
- Diskon simulasi (jika ada).
- Total biaya.
- Status rekomendasi (termurah / bukan).

**Aturan tampilan hasil:**
- Diurutkan dari biaya paling rendah ke paling tinggi.
- Jika ada biaya sama, **semua** pilihan termurah ditampilkan sebagai rekomendasi.
- Jika tidak ada layanan yang mendukung jenis transaksi tersebut, pesan yang sesuai ditampilkan.

**Lainnya:**
- Validasi di **PHP sebagai validasi utama** (JavaScript hanya pendamping).
- Tidak ada login; langsung dapat mencoba.
- Tampilan modern, profesional, sederhana, dan responsif.
- Penjelasan singkat cara penggunaan dan metode perhitungan.
- Footer dan penandaan bahwa data bersifat simulasi.

---

## 4. Teknologi yang Digunakan

| Kategori | Teknologi |
| --- | --- |
| Backend | PHP Native (PHP 7.4+ / PHP 8, tanpa framework) |
| Frontend | HTML5, CSS3, JavaScript (Vanilla) |
| Database | Tidak digunakan (data tarif di `config/data.php`) |
| Login | Tidak digunakan |
| Server lokal | Laragon (Apache/Nginx + PHP) |

Struktur kode dibuat rapi dan mudah dikembangkan: data tarif terpisah dari logika, dan logika
perhitungan/validasi dikelompokkan di `includes/functions.php`.

---

## 5. Struktur Folder

```
walletwise/
├── index.php                 # Halaman utama: form, hasil perbandingan, cara pakai, footer
├── config/
│   └── data.php              # Data simulasi tarif e-wallet per jenis transaksi
├── includes/
│   └── functions.php         # Validasi, normalisasi nominal, perhitungan biaya, pemesanan
├── assets/
│   ├── style.css             # Tampilan (warna biru tua, putih, aksen biru muda)
│   └── script.js             # Validasi klien (pendamping) & format nominal
├── README.md
└── walletwise.zip            # Proyek dalam bentuk ZIP
```

---

## 6. Cara Menjalankan dengan Laragon

1. **Instal Laragon** dan pastikan server (Apache/Nginx) serta PHP berjalan.
   - Unduh: https://laragon.org/
2. **Salin folder proyek** ke dalam direktori document root Laragon (`www`):
   - Windows default: `C:\laragon\www\walletwise`
   - (Folder proyek ini bisa dinamakan apa saja; contoh di bawah memakai `walletwise`.)
3. **Pastikan folder** `C:\laragon\www\walletwise` berisi `index.php`, `config/`, `includes/`, dan `assets/`.
4. **Jalankan server** dari kontrol panel Laragon (klik *Start All*).
5. **Buka di browser:**
   ```
   http://walletwise.test/
   ```
   Dengan Laragon, folder di `www` biasanya otomatis punya domain `.test` (mis. `walletwise.test`).
   Bila domain otomatis tidak aktif, buka `http://localhost/walletwise/`.
6. Isi form dan tekan **Rekomendasikan** untuk melihat hasil.

   **Alternatif dengan Virtual Host (Laragon):** klik *New* / *Virtual Host* di Laragon, beri nama
   `walletwise.test`, arahkan root ke `C:\laragon\www\walletwise`, lalu buka `http://walletwise.test/`.

**Catatan (Laragon):**
- Laragon menyertakan PHP, Apache/Nginx, dan MySQL. Untuk aplikasi ini hanya **server web (Apache/Nginx)**
  dan **PHP** yang dibutuhkan; MySQL tidak diperlukan.
- Pastikan versi PHP di Laragon memenuhi persyaratan (PHP 7.4+ disarankan; kode memakai fitur PHP 8).
- Jika halaman tidak muncul, pastikan folder ada di `C:\laragon\www` dan server berjalan.

**Cara cepat dengan PHP built-in (tanpa server web Laragon):**
```
php -S localhost:8000 -t C:\laragon\www\walletwise
```
lalu buka `http://localhost:8000/`.

- Tidak diperlukan konfigurasi database.

---

## 7. Informasi Data Simulasi

Data tarif disimpan di `config/data.php`. Struktur top-level:

- `transaction_types`: daftar jenis transaksi (`transfer`, `qris`, `pulsa`, `top_up`) dan labelnya.
- `wallets`: data tiap e-wallet (`nama`, `logo`, `warna`, dan `tarif` per jenis transaksi).
- `nominal_min` / `nominal_max`: batas nominal (1.000 dan 10.000.000).

Setiap entri tarif berisi `biaya` (biaya administrasi dalam rupiah) dan `diskon` (diskon simulasi).
Diskon dibatasi tidak melewati biaya administrasi, sehingga total biaya tidak pernah negatif.

**Contoh tarif (data simulasi):**

| E-wallet | Transfer | QRIS | Pulsa | Top Up Saldo |
| --- | --- | ---: | ---: | ---: |
| GoPay | Rp2.000 | Rp0 (diskon Rp0) | Rp1.000 | Rp6.000 |
| DANA | Rp2.500 | Rp0 (diskon Rp0) | Rp1.500 | Rp5.000 |
| OVO | Rp3.000 | Rp0 (diskon Rp1.000) | Rp2.000 | Rp4.500 |
| ShopeePay | Rp1.500 | Rp0 (diskon Rp0) | Rp800 | Rp7.000 |

> Angka di atas hanya ilustrasi data simulasi. Ubah `config/data.php` untuk menyesuaikan tarif
> tanpa mengubah logika perhitungan.

**Rumus:**
```
Total biaya = Biaya administrasi − Diskon simulasi
(kapas: diskon ≤ biaya administrasi)
```

---

## 8. Aturan Validasi (PHP)

Validasi utama dilakukan di server (`includes/functions.php` → `proses_rekomendasi()`):

- **Nominal wajib diisi** — pesan: "Nominal transaksi wajib diisi."
- **Nominal harus berupa angka** — nol, negatif, huruf, atau pecahan ditolak.
- **Minimum Rp1.000** — di bawah ini ditolak.
- **Maksimum Rp10.000.000** — di atas ini ditolak.
- **Jenis transaksi wajib dipilih** — pilihan tidak dikenal ditolak.
- **Pilihan e-wallet harus sesuai daftar** — minimal satu, dan nilai harus ada dalam daftar.

Format nominal yang diterima: angka polos (`50000`), dengan titik ribuan (`5.000`), atau koma
ribuan (`5,000`). Nominal desimal tidak didukung karena aplikasi bekerja dengan rupiah bulat.

JavaScript (`assets/script.js`) hanya **mempercepat umpan balik** (format ribuan & validasi cepat).
Ketika JavaScript dimatikan atau dimalat, PHP tetap menolak input yang tidak valid.

---

## 9. Alur Perhitungan & Urutan Hasil

1. Normalisasi dan validasi input (jenis, nominal, daftar e-wallet).
2. Untuk setiap e-wallet terpilih, hitung biaya (`biaya − diskon`). E-wallet yang tidak mendukung
   jenis transaksi dilewati.
3. Jika tidak ada e-wallet yang mendukung, tampilkan pesan "Belum ada e-wallet ... yang mendukung transaksi ...".
4. Urutkan hasil dari total biaya terendah ke tertinggi.
5. Tandai semua e-wallet dengan total sama sebagai **rekomendasi** (bisa lebih dari satu).
6. Tampilkan kesimpulan: e-wallet termurah (atau beberapa e-wallet saat seri) beserta totalnya.

---

## 10. Keterbatasan & Catatan

- Tarif bersifat **simulasi**; tidak terkoneksi ke API penyedia.
- Nominal dibatasi Rp1.000–Rp10.000.000 sesuai kebutuhan aplikasi ini.
- Aplikasi tidak menyimpan data pengguna dan tidak memerlukan akun.
- Untuk produksi nyata, ganti `config/data.php` dengan tarif resmi dan tambahkan kredibilitas/legal
  serta penyedia layanan sesuai kebutuhan.

---

## 11. Lisensi

Proyek ini dibuat untuk tujuan pembelajaran. Silakan kustomisasi sesuai kebutuhan.
