<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/functions.php';

$data = wallet_data();

// Token CSRF.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$hasil = [];
$errorGlobal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $token)) {
        $errorGlobal = 'Sesi tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $hasil = proses_rekomendasi($_POST);
    }
}

// Nilai awal form (pemulihan setelah validasi gagal).
$oldNominal = $hasil['input'] ?? (string) ($_POST['nominal'] ?? '');
$oldJenis   = $hasil['jenis'] ?? (string) ($_POST['jenis'] ?? '');
$oldWallets = [];
$submitted  = isset($_POST['wallets']);
if ($submitted) {
    $oldWallets = (array) ($_POST['wallets'] ?? []);
} elseif (!empty($hasil['wallets'])) {
    $oldWallets = array_column($hasil['wallets'], 'id');
}
if (!is_array($oldWallets)) {
    $oldWallets = [$oldWallets];
}
$oldWallets = array_values(array_intersect($oldWallets, array_keys($data['wallets'])));

// Tangani penghapusan riwayat (satu entri atau seluruh riwayat).
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete_history'])) {
    $delId = (string) ($_GET['delete_history'] ?? '');
    if ($delId !== '' && preg_match('/^[a-f0-9]{16}$/', $delId)) {
        history_delete($delId);
        // Refresh halaman agar terhapus dari tampilan.
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($_GET));
        exit;
    }
}

// Hapus seluruh riwayat lewat form di dalam render_history.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_history']) && $_POST['clear_history'] === '1') {
    history_clear();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}
$showResults = $submitted && $errorGlobal === '';

// Tab sederhana untuk fokus ke riwayat (tanpa form).
$tab = (string) ($_GET['tab'] ?? '');
$showHistoryOnly = ($tab === 'riwayat');

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WalletWise - Rekomendasi E-Wallet Berdasarkan Biaya Transaksi</title>
    <meta name="description" content="Bandringkan biaya transaksi di GoPay, DANA, OVO, dan ShopeePay, lalu temukan e-wallet termurah untuk kebutuhan Anda.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/history-style.css">
</head>
<body>

<a class="skip-link" href="index.php#form-rekomendasi">Lewati ke form</a>

<header class="navbar">
    <div class="container navbar__inner">
        <a class="brand" href="index.php" aria-label="WalletWise beranda">
            <span class="brand__logo" aria-hidden="true">W</span>
            <span class="brand__text">Wallet<em>Wise</em></span>
        </a>
                    <nav class="nav" aria-label="Navigasi utama">
            <a href="index.php#form-rekomendasi">Cek Biaya</a>
            <a href="index.php?tab=riwayat">Riwayat</a>
            <a href="info.php">Informasi E-Wallet</a>
            <a href="#cara-pakai">Cara Pakai</a>
            <a href="#metode">Metode</a>
        </nav>
    </div>
</header>

<main>
    <!-- Hero / pengenalan -->
    <section class="hero">
        <div class="container hero__inner">
            <div class="hero__text">
                <span class="badge">Simulasi biaya transaksi</span>
                <h1>Temukan e-wallet termurah untuk transaksi Anda.</h1>
                <p class="hero__lead">
                    Bandingkan biaya transfer, pembayaran QRIS, pembelian pulsa, dan top up saldo
                    di GoPay, DANA, OVO, dan ShopeePay dalam satu tempat — tanpa login.
                </p>
                <div class="hero__actions">
                    <a class="btn btn--primary" href="index.php#form-rekomendasi">Mulai cek biaya</a>
                    <a class="btn btn--ghost" href="#cara-pakai">Lihat cara pakai</a>
                </div>
                <p class="hero__note">
                    Tarif di bawah merupakan <strong>data simulasi</strong>, bukan tarif resmi penyedia.
                </p>
            </div>
            <div class="hero__card" aria-hidden="true">
                <div class="hero__card-head">
                    <span class="dot dot--gopay"></span> Perbandingan cepat
                </div>
                <div class="mini-row"><span>Transfer Rp50.000</span><strong>Rp1.500</strong></div>
                <div class="mini-row"><span>QRIS Rp25.000</span><strong>Rp0</strong></div>
                <div class="mini-row"><span>Pulsa Rp100.000</span><strong>Rp800</strong></div>
                <div class="mini-row"><span>Top Up Rp2.000.000</span><strong>Rp4.500</strong></div>
            </div>
        </div>
    </section>

    <!-- Form rekomendasi -->
    <?php if (!$showHistoryOnly): ?>
    <section class="section" id="form-rekomendasi">
        <div class="container">
            <div class="section__head">
                <h2>Buat rekomendasi</h2>
                <p>Isi tiga bagian lalu tekan tombol rekomendasi. Hasil diurutkan dari biaya terendah.</p>
            </div>

            <?php if ($errorGlobal !== ''): ?>
                <div class="alert alert--error" role="alert"><?= htmlspecialchars($errorGlobal, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="index.php#hasil" class="card form" id="rekomendasi-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form__row">
                    <div class="form__group <?= isset($hasil['errors']['jenis']) ? 'has-error' : '' ?>">
                        <label for="jenis">Jenis transaksi <span class="req">*</span></label>
                        <select id="jenis" name="jenis" aria-required="true">
                            <option value="">-- Pilih jenis transaksi --</option>
                            <?php foreach ($data['transaction_types'] as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $oldJenis === $value ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="error-msg" id="err-jenis" role="alert" <?= isset($hasil['errors']['jenis']) ? '' : 'hidden' ?>><?= htmlspecialchars($hasil['errors']['jenis'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="form__group <?= isset($hasil['errors']['nominal']) ? 'has-error' : '' ?>">
                        <label for="nominal">Nominal transaksi (Rp) <span class="req">*</span></label>
                        <div class="input-wrap">
                            <span class="input-prefix">Rp</span>
                            <input
                                type="text"
                                id="nominal"
                                name="nominal"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="Contoh: 50000"
                                value="<?= htmlspecialchars($oldNominal, ENT_QUOTES, 'UTF-8') ?>"
                                aria-required="true"
                                aria-describedby="hint-nominal err-nominal">
                        </div>
                        <p class="hint" id="hint-nominal">Rentang Rp1.000 – Rp10.000.000. Pisahkan ribuan dengan titik atau koma.</p>
                        <p class="error-msg" id="err-nominal" role="alert" <?= isset($hasil['errors']['nominal']) ? '' : 'hidden' ?>><?= htmlspecialchars($hasil['errors']['nominal'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>

                <fieldset class="form__group <?= isset($hasil['errors']['wallets']) ? 'has-error' : '' ?>">
                    <legend>E-wallet yang dibandingkan <span class="req">*</span></legend>
                    <p class="hint">Pilih satu atau lebih.</p>
                    <div class="wallet-options">
                        <?php foreach ($data['wallets'] as $id => $wallet): ?>
                            <label class="wallet-option">
                                <input type="checkbox" name="wallets[]" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= in_array($id, $oldWallets, true) ? 'checked' : '' ?>>
                                <span class="wallet-option__badge" style="--w:<?= htmlspecialchars($wallet['warna'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($wallet['logo'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="wallet-option__name"><?= htmlspecialchars($wallet['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form__actions">
                        <button type="button" class="btn btn--tiny" data-select-all="true">Pilih semua</button>
                        <button type="button" class="btn btn--tiny btn--ghost" data-select-all="false">Batal pilih</button>
                    </div>
                    <p class="error-msg" id="err-wallets" role="alert" <?= isset($hasil['errors']['wallets']) ? '' : 'hidden' ?>><?= htmlspecialchars($hasil['errors']['wallets'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                </fieldset>

                <div class="form__footer">
                    <button type="submit" class="btn btn--primary btn--lg">Rekomendasikan</button>
                    <button type="reset" class="btn btn--ghost btn--lg">Reset</button>
                </div>
            </form>
        </div>
    </section>
    <?php endif; ?>

    <!-- Hasil -->
                <?php
            // Simpan riwayat bila rekomendasi berhasil.
            if ($showResults && !empty($hasil['wallets'])): 
                history_add([
                    'jenis'       => $hasil['jenis'],
                    'nominal'     => $hasil['nominal'],
                    'wallets'     => $hasil['wallets'],
                    'rekomendasi' => $hasil['rekomendasi'],
                    'simpanan'    => $hasil['simpanan'],
                ]); 
            endif; 
            ?>

            <?php if ($showResults): ?>
        <section class="section section--results" id="hasil" aria-live="polite">
            <div class="container">
                <?php if (empty($hasil['errors']) && empty($hasil['wallets'])): ?>
                    <div class="card alert alert--info">
                        <?= htmlspecialchars(pesan_tidak_dukung($data, $hasil['jenis']), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php elseif (!empty($hasil['errors'])): ?>
                    <div class="card alert alert--error" role="alert">
                        <strong>Perlu diperbaiki:</strong>
                        <ul class="error-list">
                            <?php foreach ($hasil['errors'] as $msg): ?>
                                <li><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="section__head">
                        <h2>Hasil perbandingan</h2>
                        <p>
                            Transaksi <?= htmlspecialchars($data['transaction_types'][$hasil['jenis']] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            sebesar <strong><?= htmlspecialchars(rupiah((int) $hasil['nominal']), ENT_QUOTES, 'UTF-8') ?></strong>.
                            Diurutkan dari biaya terendah.
                        </p>
                    </div>

                    <div class="results-grid">
                        <?php foreach ($hasil['wallets'] as $wallet): ?>
                            <?php $isRec = $wallet['status'] === 'rekomendasi'; ?>
                            <article class="wallet-card <?= $isRec ? 'wallet-card--rec' : '' ?>">
                                <?php if ($isRec): ?>
                                    <span class="badge badge--rec">★ Rekomendasi</span>
                                <?php endif; ?>
                                <div class="wallet-card__head">
                                    <span class="wallet-badge" style="--w:<?= htmlspecialchars($wallet['warna'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($wallet['logo'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="wallet-card__nama"><?= htmlspecialchars($wallet['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <dl class="wallet-card__stats">
                                    <div>
                                        <dt>Nominal</dt>
                                        <dd><?= htmlspecialchars(rupiah((int) $wallet['nominal']), ENT_QUOTES, 'UTF-8') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Biaya administrasi</dt>
                                        <dd><?= htmlspecialchars(rupiah((int) $wallet['biaya_admin']), ENT_QUOTES, 'UTF-8') ?></dd>
                                    </div>
                                    <div>
                                        <dt>Diskon simulasi</dt>
                                        <dd class="<?= $wallet['diskon'] > 0 ? 'text--diskon' : '' ?>">
                                            <?= $wallet['diskon'] > 0 ? '-' . htmlspecialchars(rupiah((int) $wallet['diskon']), ENT_QUOTES, 'UTF-8') : 'Tidak ada' ?>
                                        </dd>
                                    </div>
                                    <div class="wallet-card__total">
                                        <dt>Total biaya</dt>
                                        <dd><?= htmlspecialchars(rupiah((int) $wallet['total']), ENT_QUOTES, 'UTF-8') ?></dd>
                                    </div>
                                </dl>

                                <p class="wallet-card__status">
                                    <?= $isRec
                                        ? 'Pilihan termurah untuk transaksi ini.'
                                        : 'Bukan pilihan termurah.' ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="card summary">
                        <h3>Kesimpulan</h3>
                        <?php if (count($hasil['rekomendasi']) > 1): ?>
                            <p>
                                Ada <strong><?= count($hasil['rekomendasi']) ?> e-wallet</strong> dengan biaya termurah
                                sebesar <strong><?= htmlspecialchars(rupiah((int) $hasil['simpanan']), ENT_QUOTES, 'UTF-8') ?></strong>:
                                <?= htmlspecialchars(implode(', ', array_column($hasil['rekomendasi'], 'nama')), ENT_QUOTES, 'UTF-8') ?>.
                            </p>
                        <?php else: ?>
                            <p>
                                E-wallet <strong><?= htmlspecialchars($hasil['rekomendasi'][0]['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
                                memiliki biaya terendah sebesar <strong><?= htmlspecialchars(rupiah((int) $hasil['simpanan']), ENT_QUOTES, 'UTF-8') ?></strong>.
                            </p>
                        <?php endif; ?>
                        <p class="disclaimer">
                            Semua angka di atas berasal dari <strong>data simulasi</strong> dan hanya untuk
                            perbandingan edukatif. Bukan tarif resmi penyedia — selalu cek aplikasi resmi
                            sebelum melakukan transaksi.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Riwayat perbandingan -->
                <?= render_history(history_list()) ?>
            </div>
        </section>
    <?php elseif ($showHistoryOnly): ?>
        <section class="section section--results">
            <div class="container">
                <div class="section__head">
                    <h2>Riwayat Perbandingan</h2>
                    <p>Riwayat sementara dari hasil perbandingan yang pernah Anda buat.</p>
                </div>
                <?php if (empty(history_list())): ?>
                    <div class="card alert alert--info">
                        Belum ada riwayat. Kembali ke form dan buat perbandingan pertama.
                    </div>
                    <div class="history-empty" style="text-align:center;margin-top:1rem;">
                        <a class="btn btn--primary" href="index.php">Kembali ke form rekomendasi</a>
                    </div>
                <?php else: ?>
                    <?= render_history(history_list()) ?>
                    <div class="history-empty" style="text-align:center;margin-top:1rem;">
                        <a class="btn btn--ghost" href="index.php">Kembali ke form rekomendasi</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorGlobal !== ''): ?>
        <section class="section">
            <div class="container">
                <div class="card alert alert--error"><?= htmlspecialchars($errorGlobal, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Cara pakai -->
    <section class="section" id="cara-pakai">
        <div class="container">
            <div class="section__head">
                <h2>Cara pakai</h2>
                <p>Tiga langkah sederhana untuk menemukan e-wallet termurah.</p>
            </div>
            <ol class="steps">
                <li class="step">
                    <span class="step__num">1</span>
                    <h3>Pilih jenis transaksi</h3>
                    <p>Transfer, pembayaran QRIS, pembelian pulsa, atau top up saldo.</p>
                </li>
                <li class="step">
                    <span class="step__num">2</span>
                    <h3>Isi nominal &amp; pilih e-wallet</h3>
                    <p>Masukkan angka antara Rp1.000 dan Rp10.000.000, lalu centang e-wallet yang ingin dibandingkan.</p>
                </li>
                <li class="step">
                    <span class="step__num">3</span>
                    <h3>Lihat hasil &amp; rekomendasi</h3>
                    <p>Sistem mengurutkan biaya dari terendah dan menandai e-wallet termurah.</p>
                </li>
            </ol>
        </div>
    </section>

    <!-- Metode / data -->
    <section class="section" id="metode">
        <div class="container">
            <div class="section__head">
                <h2>Metode perhitungan &amp; data simulasi</h2>
                <p>Dipahami aturan dan keterbatasan aplikasi ini.</p>
            </div>
            <div class="grid-3">
                <div class="card">
                    <h3>Rumus biaya</h3>
                    <p>
                        <strong>Total biaya = biaya administrasi − diskon simulasi</strong>
                        (diskon dibatasi tidak melewati biaya administrasi).
                    </p>
                </div>
                <div class="card">
                    <h3>Batas nominal</h3>
                    <p>Nominal minimal Rp1.000 dan maksimal Rp10.000.000. Nominal nol, negatif, atau bukan angka ditolak.</p>
                </div>
                <div class="card">
                    <h3>Catatan data</h3>
                    <p>
                        Tarif adalah <strong>data simulasi</strong> untuk tujuan pembelajaran dan
                        perbandingan, bukan tarif resmi GoPay, DANA, OVO, atau ShopeePay.
                    </p>
                </div>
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
                Tidak memerlukan login dan tidak menyimpan data pengguna.
            </p>
        </div>
        <div class="footer__links">
            <a href="index.php#form-rekomendasi">Cek biaya</a>
            <a href="#cara-pakai">Cara pakai</a>
            <a href="#metode">Metode</a>
        </div>
    </div>
    <div class="container footer__bottom">
        <p>&copy; <?= date('Y') ?> WalletWise. Data simulasi — bukan tarif resmi penyedia e-wallet.</p>
    </div>
</footer>

<script src="assets/script.js"></script>
</body>
</html>
