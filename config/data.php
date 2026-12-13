<?php
/**
 * WalletWise - Data simulasi tarif e-wallet.
 *
 * CATATAN: Semua tarif di bawah ini adalah DATA SIMULASI untuk tujuan
 * pembelajaran/perbandingan. BUKAN tarif resmi penyedia e-wallet.
 * Nilai dapat diubah kapan saja tanpa mengubah logika perhitungan.
 */

return [
    // Jenis transaksi yang didukung aplikasi.
    'transaction_types' => [
        'transfer'        => 'Transfer',
        'qris'            => 'Pembayaran QRIS',
        'pulsa'           => 'Pembelian Pulsa',
        'top_up'          => 'Top Up Saldo',
    ],

    // E-wallet yang dapat dibandingkan.
    'wallets' => [
        'gopay' => [
            'nama'  => 'GoPay',
            'logo'  => 'G',
            'warna' => '#003d9c',
            'tarif' => [
                'transfer' => ['biaya' => 2000,  'diskon' => 0],
                'qris'     => ['biaya' => 0,     'diskon' => 0],
                'pulsa'    => ['biaya' => 1000,  'diskon' => 0],
                'top_up'   => ['biaya' => 6000,  'diskon' => 0],
            ],
        ],
        'dana' => [
            'nama'  => 'DANA',
            'logo'  => 'D',
            'warna' => '#0e8a4a',
            'tarif' => [
                'transfer' => ['biaya' => 2500,  'diskon' => 0],
                'qris'     => ['biaya' => 0,     'diskon' => 0],
                'pulsa'    => ['biaya' => 1500,  'diskon' => 0],
                'top_up'   => ['biaya' => 5000,  'diskon' => 0],
            ],
        ],
        'ovo' => [
            'nama'  => 'OVO',
            'logo'  => 'O',
            'warna' => '#4b3b9b',
            'tarif' => [
                'transfer' => ['biaya' => 3000,  'diskon' => 0],
                'qris'     => ['biaya' => 0,     'diskon' => 1000],
                'pulsa'    => ['biaya' => 2000,  'diskon' => 0],
                'top_up'   => ['biaya' => 4500,  'diskon' => 0],
            ],
        ],
        'shopeepay' => [
            'nama'  => 'ShopeePay',
            'logo'  => 'S',
            'warna' => '#ee4d2d',
            'tarif' => [
                'transfer' => ['biaya' => 1500,  'diskon' => 0],
                'qris'     => ['biaya' => 0,     'diskon' => 0],
                'pulsa'    => ['biaya' => 800,   'diskon' => 0],
                'top_up'   => ['biaya' => 7000,  'diskon' => 0],
            ],
        ],
    ],

    // Batas nominal transaksi (sesuai kebutuhan aplikasi).
    'nominal_min' => 1000,
    'nominal_max' => 10000000,
];
