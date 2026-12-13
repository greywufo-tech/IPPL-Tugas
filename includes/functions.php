<?php
declare(strict_types=1);

/**
 * WalletWise - logika perhitungan dan validasi.
 */

const WALLET_DATA_FILE = __DIR__ . '/../config/data.php';

/**
 * Memuat data tarif simulasi (di-cache satu kali per request).
 */
function wallet_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require WALLET_DATA_FILE;
    }
    return $data;
}

/** Format angka rupiah: Rp10.000 */
function rupiah(int|float $angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Hitung biaya untuk satu e-wallet.
 * Mengembalikan null bila penyedia tidak mendukung jenis transaksi.
 *
 * @return array{id:string,nama:string,logo:string,warna:string,biaya_admin:int,diskon:int,total:int}|null
 */
function hitung_biaya(string $walletId, string $jenis, int $nominal): ?array
{
    $wallets = wallet_data()['wallets'];

    if (!isset($wallets[$walletId]['tarif'][$jenis])) {
        return null;
    }

    $tarif = $wallets[$walletId]['tarif'][$jenis];
    $biayaAdmin = max(0, (int) $tarif['biaya']);
    $diskon = min(max(0, (int) $tarif['diskon']), $biayaAdmin);

    return [
        'id'           => $walletId,
        'nama'         => $wallets[$walletId]['nama'],
        'logo'         => $wallets[$walletId]['logo'],
        'warna'        => $wallets[$walletId]['warna'],
        'biaya_admin'  => $biayaAdmin,
        'diskon'       => $diskon,
        'total'        => $biayaAdmin - $diskon,
        'nominal'      => $nominal,
        'jenis'        => $jenis,
    ];
}

/**
 * Validasi dan normalisasi nominal yang diketik pengguna.
 *
 * Menerima: "5000", "5.000", "5,000", "5.000,00".
 * Mengembalikan int, atau null bila tidak valid (bukan angka / nol / negatif).
 */
function parse_nominal(string $input): ?int
{
    $nilai = trim($input);

    if ($nilai === '') {
        return null;
    }

    $koma = strpos($nilai, ',');
    $titik = strpos($nilai, '.');

    if ($koma !== false && $titik !== false) {
        // Salah satu pemisah ribuan, satu pemisah desimal.
        if ($titik < $koma) {
            $nilai = str_replace('.', '', $nilai); // 5.000,50
        } else {
            $nilai = str_replace(',', '', $nilai); // 5,000.50
        }
    } elseif ($titik !== false) {
        // Hanya titik: ribuan bila pola 1.234.567, jika bukan desimal.
        $bagian = explode('.', $nilai);
        if (count($bagian) > 2) {
            $nilai = str_replace('.', '', $nilai);
        } elseif (count($bagian) === 2 && strlen($bagian[1]) === 3 && $bagian[0] !== '') {
            $nilai = str_replace('.', '', $nilai); // 5.000
        }
    } elseif ($koma !== false) {
        // Koma adalah pemisah ribuan bila 3 digit di belakangnya.
        $bagian = explode(',', $nilai);
        if (count($bagian) === 2 && strlen($bagian[1]) === 3) {
            $nilai = str_replace(',', '', $nilai);
        } else {
            return null; // pecahan (mis. 5,50) tidak didukung
        }
    }

    // Menerima hanya angka bulat rupiah; pecahan ditolak.
    if (!preg_match('/^\d+$/', $nilai)) {
        return null;
    }

    $angka = (int) $nilai;

    // Nol / negatif ditolak (negatif sudah tidak lolos regex di atas).
    return $angka > 0 ? $angka : null;
}

/**
 * Proses seluruh permintaan perhitungan.
 *
 * @param array<string,mixed> $input Data $_POST yang dinormalkan.
 * @return array<string,mixed> Hasil: ok, errors, input, nominal, jenis,
 *         wallets (urut termurah), rekomendasi (array), simpanan.
 */
function proses_rekomendasi(array $input): array
{
    $data = wallet_data();
    $jenisValid = array_keys($data['transaction_types']);
    $walletValid = array_keys($data['wallets']);

    $hasil = [
        'ok'          => false,
        'errors'      => [],
        'input'       => '',
        'jenis'       => '',
        'wallets'     => [],
        'rekomendasi' => [],
        'simpanan'    => null,
    ];

    // ---- Normalisasi input ----
    $nominalRaw = trim((string) ($input['nominal'] ?? ''));
    $jenis      = trim((string) ($input['jenis'] ?? ''));
    $pilihan    = $input['wallets'] ?? [];

    if (is_string($pilihan)) {
        $pilihan = [$pilihan];
    }
    if (!is_array($pilihan)) {
        $pilihan = [];
    }
    // Buang kosong & duplikat, pertahankan urutan dan kunci asli.
    $pilihan = array_values(array_unique(array_filter(
        array_map('strval', $pilihan),
        static fn(string $v): bool => $v !== ''
    )));

    $hasil['input'] = $nominalRaw;
    $hasil['jenis'] = $jenis;

    // ---- Validasi jenis transaksi ----
    if ($jenis === '') {
        $hasil['errors']['jenis'] = 'Jenis transaksi wajib dipilih.';
    } elseif (!in_array($jenis, $jenisValid, true)) {
        $hasil['errors']['jenis'] = 'Jenis transaksi tidak dikenali.';
    }

    // ---- Validasi pilihan e-wallet ----
    if (empty($pilihan)) {
        $hasil['errors']['wallets'] = 'Pilih minimal satu e-wallet untuk dibandingkan.';
    } else {
        $invalid = array_diff($pilihan, $walletValid);
        if (!empty($invalid)) {
            $hasil['errors']['wallets'] = 'Ada e-wallet yang tidak tersedia.';
        }
    }

    // ---- Validasi nominal ----
    if ($nominalRaw === '') {
        $hasil['errors']['nominal'] = 'Nominal transaksi wajib diisi.';
    } else {
        $nominal = parse_nominal($nominalRaw);

        if ($nominal === null) {
            $hasil['errors']['nominal'] = 'Nominal harus berupa angka dan lebih besar dari nol.';
        } elseif ($nominal < $data['nominal_min']) {
            $hasil['errors']['nominal'] = 'Nominal minimal Rp1.000.';
        } elseif ($nominal > $data['nominal_max']) {
            $hasil['errors']['nominal'] = 'Nominal maksimal Rp10.000.000.';
        }
    }

    if (!empty($hasil['errors'])) {
        return $hasil;
    }

    $hasil['ok']    = true;
    $hasil['nominal'] = (int) parse_nominal($nominalRaw);

    // ---- Perhitungan per e-wallet ----
    foreach ($pilihan as $walletId) {
        $perhitungan = hitung_biaya($walletId, $jenis, $hasil['nominal']);
        if ($perhitungan === null) {
            continue; // penyedia tidak mendukung jenis transaksi ini
        }
        $hasil['wallets'][] = $perhitungan;
    }

    if (empty($hasil['wallets'])) {
        return $hasil; // tidak ada layanan yang mendukung
    }

    // ---- Urutkan termurah -> termahal ----
    usort($hasil['wallets'], static fn(array $a, array $b): int => $a['total'] <=> $b['total']);

    $terendah = $hasil['wallets'][0]['total'];
    foreach ($hasil['wallets'] as &$wallet) {
        $wallet['status'] = ($wallet['total'] === $terendah) ? 'rekomendasi' : 'bukan';
    }
    unset($wallet);

    $hasil['rekomendasi'] = array_values(array_filter(
        $hasil['wallets'],
        static fn(array $w): bool => $w['status'] === 'rekomendasi'
    ));
    $hasil['simpanan'] = $terendah;

    return $hasil;
}

/**
 * Pesan ringkas bila tidak ada penyedia yang mendukung transaksi.
 */
function pesan_tidak_dukung(array $data, string $jenis): string
{
    $namaJenis = $data['transaction_types'][$jenis] ?? $jenis;
    return 'Belum ada e-wallet pada daftar yang mendukung transaksi ' . $namaJenis . '.';
}
