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

    $data = wallet_data();
    $minN = (int) $data['nominal_min'];
    $maxN = (int) $data['nominal_max'];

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

    // ---- Validasi nominal (server-side, sesuai BVA) ----
    if ($nominalRaw === '') {
        $hasil['errors']['nominal'] = 'Nominal transaksi wajib diisi.';
    } else {
        $nominal = parse_nominal($nominalRaw);

        if ($nominal === null) {
            $hasil['errors']['nominal'] = 'Nominal harus berupa angka bulat dan lebih besar dari nol.';
        } elseif ($nominal < $minN) {
            $hasil['errors']['nominal'] = 'Nominal tidak valid: di bawah Rp' . number_format($minN, 0, ',', '.') . ' (minimum ' . rupiah($minN) . ').';
        } elseif ($nominal > $maxN) {
            $hasil['errors']['nominal'] = 'Nominal tidak valid: di atas Rp' . number_format($maxN, 0, ',', '.') . ' (maksimum ' . rupiah($maxN) . ').';
        } elseif ($nominal < $minN) {
            $hasil['errors']['nominal'] = 'Nominal minimal Rp' . number_format($minN, 0, ',', '.') . '.';
        } elseif ($nominal > $maxN) {
            $hasil['errors']['nominal'] = 'Nominal maksimal Rp' . number_format($maxN, 0, ',', '.') . '.';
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
 * Riwayat perbandingan (disimpan di session).
 * Wheelchair-friendly: penyimpanan sementara sampai ada database.
 */
function history_key(): string
{
    return 'walletwise.history';
}

/**
 * Tambahkan satu entri riwayat.
 */
function history_add(array $entry): void
{
    $list = history_list();
    $entry = [
        'id'            => bin2hex(random_bytes(8)),
        'jenis'        => $entry['jenis'] ?? '',
        'nominal'      => isset($entry['nominal']) ? (int) $entry['nominal'] : 0,
        'wallets'      => $entry['wallets'] ?? [],
        'rekomendasi'  => $entry['rekomendasi'] ?? [],
        'simpanan'     => isset($entry['simpanan']) ? (int) $entry['simpanan'] : 0,
        'tgl'          => date('Y-m-d H:i:s'),
    ];
    $list[] = $entry;
    $_SESSION[history_key()] = $list;
}

/**
 * Ambil seluruh riwayat (baru ke lama).
 */
function history_list(): array
{
    if (isset($_SESSION[history_key()]) && is_array($_SESSION[history_key()])) {
        $list = $_SESSION[history_key()];
    } else {
        $list = [];
    }
    return array_reverse($list);
}

/**
 * Hapus seluruh riwayat.
 */
function history_clear(): void
{
    unset($_SESSION[history_key()]);
}

/**
 * Hapus satu entri berdasarkan id.
 */
function history_delete(string $id): void
{
    $list = history_list();
    $_SESSION[history_key()] = array_values(array_filter(
        $list,
        static fn(array $e): bool => ($e['id'] ?? '') !== $id
    ));
    if (empty($_SESSION[history_key()])) {
        unset($_SESSION[history_key()]);
    }
}

/**
 * Permintaan riwayat dibatalkan (nama transaksi / label).
 */
function history_entry_has_valid_result(array $entry): bool
{
    return !empty($entry['rekomendasi']);
}

/**
 * Render ringkasan riwayat dalam bentuk HTML.
 * Dipanggil dari index.php.
 */
function render_history(array $history): string
{
    if (empty($history)) {
        return '<p class="history-empty">Belum ada riwayat perbandingan. Hasil perbandingan akan muncul di sini setelah Anda melakukan rekomendasi.</p>';
    }

    $rows = '';
    foreach ($history as $idx => $e) {
        $labelJenis = wallet_data()['transaction_types'][$e['jenis']] ?? $e['jenis'];
        $recCount = count($e['rekomendasi'] ?? []);

        $recris = '';
        if ($recCount > 0) {
            $recNames = array_column($e['rekomendasi'], 'nama');
            if ($recCount > 1) {
                $recris = '<strong>' . count($e['rekomendasi']) . ' e-wallet terendah</strong>: ' . implode(', ', $recNames);
            } else {
                $recris = '<strong>Rekomendasi:</strong> ' . htmlspecialchars(reset($recNames), ENT_QUOTES, 'UTF-8');
            }
            $recris .= ' &mdash; biaya terendah <strong>' . rupiah((int) ($e['simpanan'] ?? 0)) . '</strong>';
        }

        $deleteUrl = htmlspecialchars(
            strtok($_SERVER['REQUEST_URI'], '?') . '?delete_history=' . ($e['id'] ?? ''),
            ENT_QUOTES, 'UTF-8'
        );

        $safeLabelJenis = htmlspecialchars($labelJenis, ENT_QUOTES, 'UTF-8');
        $safeTanggal = htmlspecialchars((string) ($e['tgl'] ?? ''), ENT_QUOTES, 'UTF-8');
        $walletRows = '';

        if (!empty($e['wallets'])) {
            foreach ($e['wallets'] as $w) {
                $warna = htmlspecialchars((string) ($w['warna'] ?? ''), ENT_QUOTES, 'UTF-8');
                $logo = htmlspecialchars((string) ($w['logo'] ?? ''), ENT_QUOTES, 'UTF-8');
                $diskon = (int) ($w['diskon'] ?? 0) > 0
                    ? '-' . rupiah((int) $w['diskon'])
                    : 'Tidak ada';

                $walletRows .= '<li>
            <span class="history-detail-list__wallet" style="--w:' . $warna . '">' . $logo . '</span>
            <span class="history-detail-list__biaya">Biaya administrasi: ' . rupiah((int) ($w['biaya_admin'] ?? 0)) . '</span>
            <span class="history-detail-list__diskon">Diskon simulasi: ' . htmlspecialchars($diskon, ENT_QUOTES, 'UTF-8') . '</span>
            <span class="history-detail-list__total">Total: ' . rupiah((int) ($w['total'] ?? 0)) . '</span>';

                if (($w['status'] ?? '') === 'rekomendasi') {
                    $walletRows .= '<span class="badge badge--rec">★ Rekomendasi</span>';
                }

                $walletRows .= '</li>';
            }
            $walletRows = '<ul class="history-detail-list">' . $walletRows . '</ul>';
        }

        $rows .= '<article class="history-entry">
  <div class="history-entry__top">
    <div class="history-entry__info">
      <span class="history-entry__badge">#' . ($idx + 1) . '</span>
      <span class="history-entry__label">' . $safeLabelJenis . '</span>
      <span class="history-entry__nominal">' . rupiah((int) ($e['nominal'] ?? 0)) . '</span>
      <time class="history-entry__tgl" datetime="' . $safeTanggal . '">' . $safeTanggal . '</time>
    </div>
    <div class="history-entry__meta">' . $recris . '</div>
  </div>
  <div class="history-entry__detail">
    ' . $walletRows . '
    <div class="history-entry__actions">
      <a class="btn btn--tiny btn--ghost" href="' . $deleteUrl . '" role="button"
         aria-label="Hapus riwayat ini">Hapus riwayat</a>
    </div>
  </div>
</article>';
      }

    return '<div class="history-box">
  <div class="history-box__head">
    <h2>Riwayat Perbandingan</h2>
    <p class="hint">Riwayat tersimpan sementara di peramban (session). Hilang bila peramban di-reset.</p>
    <form method="post" action="" class="history-box__clear-form">
      <input type="hidden" name="clear_history" value="1">
      <button type="submit" class="btn btn--tiny btn--ghost">Hapus seluruh riwayat</button>
    </form>
  </div>
  ' . $rows . '
</div>';
}

/**
 * Pesan ringkas bila tidak ada penyedia yang mendukung transaksi.
 */
function pesan_tidak_dukung(array $data, string $jenis): string
{
    $namaJenis = $data['transaction_types'][$jenis] ?? $jenis;
    return 'Belum ada e-wallet pada daftar yang mendukung transaksi ' . $namaJenis . '.';
}
