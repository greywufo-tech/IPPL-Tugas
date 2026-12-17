<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/functions.php';

$data = wallet_data();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi E-Wallet - WalletWise</title>
    <meta name="description" content="Informasi lengkap GoPay, DANA, OVO, dan ShopeePay serta rincian biaya simulasi yang digunakan WalletWise.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/info-style.css">
</head>
<body>

<a class="skip-link" href="#info-ewallet">Lewati ke informasi</a>

<header class="navbar">
    <div class="container navbar__inner">
        <a class="brand" href="index.php" aria-label="WalletWise beranda">
            <span class="brand__logo" aria-hidden="true">W</span>
            <span class="brand__text">Wallet<em>Wise</em></span>
        </a>
                    <nav class="nav" aria-label="Navigasi utama">
            <a href="index.php">Cek Biaya</a>
            <a href="index.php?tab=riwayat">Riwayat</a>
            <a href="info.php">Informasi E-Wallet</a>
        </nav>
    </div>
</header>

<main>
    <section class="section section--results">
        <div class="container">
            <div class="section__head">
                <h2>Informasi E-Wallet</h2>
                <p>Profil singkat keempat e-wallet yang dibandingkan WalletWise, jenis transaksi yang didukung, dan rincian biaya simulasi.</p>
            </div>

            <div class="card disclaimer-info">
                <strong>Catatan penting:</strong> Semua angka yang tercantum di halaman ini adalah
                <strong>data simulasi</strong> yang digunakan WalletWise untuk pendidikan dan perbandingan.
                Bukan tarif resmi penyedia e-wallet. Selalu cek aplikasi resmi sebelum bertransaksi.
            </div>

            <h3 class="sub-h" id="info-ewallet">Keempat E-Wallet</h3>
            <div class="wallets-grid">
                <?php foreach ($data['wallets'] as $id => $wallet): ?>
                    <article class="wallet-info-card">
                        <div class="wallet-info-card__badge"
                             style="--w:<?= htmlspecialchars($wallet['warna'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($wallet['logo'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <h3 class="wallet-info-card__nama"><?= htmlspecialchars($wallet['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="wallet-info-card__intro">E-wallet digital yang didukung di WalletWise sebagai bagian dari perbandingan biaya simulasi.</p>
                        <ul class="wallet-info-card__list">
                            <?php foreach ($data['transaction_types'] as $key => $label): ?>
                                <?php $mendukung = isset($wallet['tarif'][$key]); ?>
                                <li>
                                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>:</span>
                            <span><?= $mendukung ? 'didukung' : 'tidak didukung' ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>

            <h3 class="sub-h" id="info-tarif">Rincian Biaya Simulasi Per Jenis Transaksi</h3>
            <div class="card">
                <p class="hint">Tabel di bawah ini menunjukkan biaya administrasi dan diskon simulasi yang digunakan sistem untuk setiap e-wallet dan jenis transaksi.</p>
                <div class="tariff-table-wrap">
                    <table class="tariff-table">
                        <thead>
                        <tr>
                            <th>E-Wallet</th>
                            <?php foreach ($data['transaction_types'] as $key => $label): ?>
                                <th><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($data['wallets'] as $id => $wallet): ?>
                            <tr>
                                <th><span class="wallet-mini-badge"
                                           style="--w:<?= htmlspecialchars($wallet['warna'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($wallet['logo'], ENT_QUOTES, 'UTF-8') ?>
                                   </span>
                                    <?= htmlspecialchars($wallet['nama'], ENT_QUOTES, 'UTF-8') ?>
                                </th>
                                <?php foreach ($data['transaction_types'] as $key => $label): ?>
                                    <?php $t = $wallet['tarif'][$key] ?? null; ?>
                                    <td class="tariff-cell">
                                        <?php if ($t === null): ?>
                                            <span class="tariff-na">-</span>
                                        <?php else: ?>
                                            <span class="tariff-biaya"><?= rupiah((int) $t['biaya']) ?></span>
                                            <?php if ((int) $t['diskon'] > 0): ?>
                                                <span class="tariff-diskon">diskon <?= rupiah((int) $t['diskon']) ?></span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <h3 class="sub-h" id="info-batas">Batas Nominal Transaksi</h3>
            <div class="card">
                <ul class="info-list">
                    <li>
                        <strong>Nominal minimum:</strong>
                        <?= rupiah((int) $data['nominal_min']) ?>
                        &mdash; nominal di bawah ini akan ditolak oleh sistem.
                    </li>
                    <li>
                        <strong>Nominal maksimum:</strong>
                        <?= rupiah((int) $data['nominal_max']) ?>
                        &mdash; nominal di atas ini akan ditolak oleh sistem.
                    </li>
                    <li>
                        <strong>Rentang diterima:</strong>
                        <?= rupiah((int) $data['nominal_min']) ?>
                        sampai
                        <?= rupiah((int) $data['nominal_max']) ?>.
                    </li>
                </ul>
                <p class="hint">Validasi dilakukan di sisi server (PHP), bukan hanya di browser.</p>
            </div>

            <h3 class="sub-h" id="info-bva">Boundary Value Analysis (BVA) - Validasi Nominal</h3>
            <div class="card">
                <p class="hint">Sistem divalidasi menggunakan metode Boundary Value Analysis dengan enam skenario uji:</p>
                <table class="bva-table">
                    <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nilai Input</th>
                        <th>Hasil yang Diharapkan</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($data['bva'] as $i => $skenario): ?>
                        <?php $hasilLower = strtolower($skenario['hasil']); ?>
                        <?php $cls = ($hasilLower === 'diterima') ? 'bva-accept' : (($hasilLower === 'ditolak') ? 'bva-reject' : ''); ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>Rp<?= number_format((int) $skenario['nilai'], 0, ',', '.') ?></td>
                            <td class="<?= $cls ?>"><?= htmlspecialchars($skenario['hasil'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="hint">Pengecualian: nominal nol, negatif, atau bukan angka juga ditolak.</p>
            </div>

            <h3 class="sub-h" id="info-rumus">Rumus Perhitungan Biaya</h3>
            <div class="card">
                <ul class="info-list">
                    <li>
                        <strong>Total biaya =</strong>
                        biaya administrasi &minus; diskon simulasi
                    </li>
                    <li>
                        Diskon dibatasi tidak melebihi biaya administrasi, sehingga total biaya tidak pernah negatif.
                    </li>
                </ul>
            </div>

            <div class="info-footer-links">
                <a class="btn btn--primary" href="index.php">Kembali ke Cek Biaya</a>
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container footer__inner">
        <div>
            <span class="brand brand--footer"><span class="brand__logo" aria-hidden="true">W</span> WalletWise</span>
            <p class="footer__note">
                Aplikasi pembanding biaya transaksi e-wallet dengan data simulasi.
                Tidak memerlukan login dan tidak menyimpan data pengguna secara permanen.
            </p>
        </div>
        <div class="footer__links">
            <a href="index.php">Cek biaya</a>
            <a href="index.php?tab=riwayat">Riwayat</a>
            <a href="info.php">Informasi E-Wallet</a>
        </div>
    </div>
    <div class="container footer__bottom">
        <p>&copy; <?= date('Y') ?> WalletWise. Data simulasi — bukan tarif resmi penyedia e-wallet.</p>
    </div>
</footer>

</body>
</html>
