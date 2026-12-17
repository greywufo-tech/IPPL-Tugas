/* WalletWise - validasi sisi klien (pendamping; validasi utama ada di PHP). */
(function () {
    'use strict';

    const form = document.getElementById('rekomendasi-form');
    if (!form) return;

    const nominalInput = document.getElementById('nominal');
    const jenisSelect = document.getElementById('jenis');
    const walletInputs = form.querySelectorAll('input[name="wallets[]"]');
    const MIN = 1000;
    const MAX = 10000000;

    const errorEl = {
        nominal: document.getElementById('err-nominal'),
        jenis: document.getElementById('err-jenis'),
        wallets: document.getElementById('err-wallets'),
    };

    function setError(key, message) {
        const el = errorEl[key];
        if (el) {
            el.textContent = message || '';
            el.hidden = !message;
        }
        const group = el ? el.closest('.form__group') : null;
        if (group) group.classList.toggle('has-error', Boolean(message));
    }

    function nominalErrorMessage(reason) {
        if (reason === 'empty') return 'Nominal transaksi wajib diisi.';
        if (reason === 'non-positive') return 'Nominal negatif atau nol tidak boleh dipakai.';
        if (reason === 'min') return 'Nominal minimal Rp' + MIN.toLocaleString('id-ID') + '.';
        if (reason === 'max') return 'Nominal maksimal Rp' + MAX.toLocaleString('id-ID') + '.';
        return 'Nominal harus berupa angka bulat dan lebih besar dari nol.';
    }

    function parseNominal(value) {
        const raw = String(value).trim();
        if (raw === '') return { ok: false, reason: 'empty' };
        // Izinkan format ribuan; angkanya harus numeric.
        const cleaned = raw.replace(/\./g, '').replace(/,/g, '');
        if (!/^\d+$/.test(cleaned)) return { ok: false, reason: 'not-number' };
        const n = parseInt(cleaned, 10);
        if (n <= 0) return { ok: false, reason: 'non-positive' };
        if (n < MIN) return { ok: false, reason: 'min' };
        if (n > MAX) return { ok: false, reason: 'max' };
        return { ok: true, value: n };
    }

    function formatNominal(value) {
        const n = parseInt(String(value).replace(/\D/g, ''), 10);
        if (!n || n <= 0) return '';
        return n.toLocaleString('id-ID');
    }

    // Format otomatis saat mengetik/berklik (hanya angka + ribuan).
    nominalInput.addEventListener('input', function () {
        const caret = nominalInput.selectionStart;
        const digits = nominalInput.value.replace(/\D/g, '');
        const formatted = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
        if (nominalInput.value !== formatted) {
            nominalInput.value = formatted;
        }
        // Pertahankan posisi caret kira-kira.
        if (caret != null) {
            const before = nominalInput.value.slice(0, caret).replace(/\D/g, '').length;
            let pos = 0;
            let seen = 0;
            while (pos < nominalInput.value.length && seen < before) {
                if (/\d/.test(nominalInput.value[pos])) seen++;
                pos++;
            }
            nominalInput.setSelectionRange(pos, pos);
        }
    });

    // Validasi nominal saat keluar dari field.
    nominalInput.addEventListener('blur', function () {
        const r = parseNominal(nominalInput.value);
        if (!r.ok) {
            setError('nominal', nominalErrorMessage(r.reason));
        } else {
            setError('nominal', '');
        }
    });

    jenisSelect.addEventListener('change', function () {
        if (jenisSelect.value !== '') setError('jenis', '');
    });

    // Pilih semua / batal pilih.
    form.querySelectorAll('[data-select-all]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const selectAll = btn.getAttribute('data-select-all') === 'true';
            walletInputs.forEach(function (cb) { cb.checked = selectAll; });
            if (selectAll) setError('wallets', '');
        });
    });

    walletInputs.forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const anyWallet = Array.prototype.some.call(walletInputs, function (cb) { return cb.checked; });
            if (anyWallet) setError('wallets', '');
        });
    });

    // Validasi pilihan e-wallet saat submit (klien); PHP tetap penentu akhir.
    form.addEventListener('submit', function (event) {
        let valid = true;

        const nominalResult = parseNominal(nominalInput.value);
        if (!nominalResult.ok) {
            setError('nominal', nominalErrorMessage(nominalResult.reason));
            valid = false;
        } else {
            setError('nominal', '');
        }

        if (jenisSelect.value === '') {
            setError('jenis', 'Jenis transaksi wajib dipilih.');
            valid = false;
        } else {
            setError('jenis', '');
        }

        const anyWallet = Array.prototype.some.call(walletInputs, function (cb) { return cb.checked; });
        if (!anyWallet) {
            setError('wallets', 'Pilih minimal satu e-wallet untuk dibandingkan.');
            valid = false;
        } else {
            setError('wallets', '');
        }

        if (!valid) {
            event.preventDefault();
            const firstInvalid = form.querySelector('.has-error input, .has-error select');
            if (firstInvalid) firstInvalid.focus();
        }
    });

    // Bersihkan error saat mengubah nominal.
    nominalInput.addEventListener('input', function () {
        if (errorEl.nominal && !errorEl.nominal.hidden) {
            const r = parseNominal(nominalInput.value);
            setError('nominal', r.ok ? '' : nominalErrorMessage(r.reason));
        }
    });
})();
