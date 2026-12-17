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

    // Label skenario Boundary Value Analysis (BVA) untuk dokumentasi & pesan error.
    // Sesuai tugas UTS: 6 skenario di antar muka nominal_min dan nominal_max.
    'bva' => [
        // skenario 1
        ['nilai' => 999,       'hasil' => 'Ditolak', 'alasan' => 'di bawah nominal minimum'],
        // skenario 2
        ['nilai' => 1000,      'hasil' => 'Diterima', 'alasan' => 'tepat di nominal minimum'],
        // skenario 3
        ['nilai' => 1001,      'hasil' => 'Diterima', 'alasan' => 'di dalam rentang'],
        // skenario 4
        ['nilai' => 9999999,   'hasil' => 'Diterima', 'alasan' => 'di dalam rentang'],
        // skenario 5
        ['nilai' => 10000000,  'hasil' => 'Diterima', 'alasan' => 'tepat di nominal maksimum'],
        // skenario 6
        ['nilai' => 10000001,  'hasil' => 'Ditolak', 'alasan' => 'di atas nominal maksimum'],
    ],
];
