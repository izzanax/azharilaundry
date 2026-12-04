const kunciTransaksiMenunggu = 'azharilaundry.transaksi-menunggu-konfirmasi-berhasil';

export function isAsciiDigitString(value) {
    return typeof value === 'string' && Array.from(value).every((character) => character >= '0' && character <= '9');
}

export function initializeNumericPhoneInput(input, errorElement) {
    if (!input) return;

    const message = 'Nomor telepon hanya boleh berisi angka 0–9.';
    const setInvalid = () => {
        input.setCustomValidity(message);
        if (errorElement) errorElement.hidden = false;
    };
    const clearInvalid = () => {
        input.setCustomValidity('');
        if (errorElement) errorElement.hidden = true;
    };
    const validateValue = () => {
        if (isAsciiDigitString(input.value)) clearInvalid();
        else setInvalid();
    };
    const rejectInvalidInsertion = (event, value) => {
        if (!isAsciiDigitString(value)) {
            event.preventDefault();
            setInvalid();
            return;
        }

        clearInvalid();
    };

    input.addEventListener('beforeinput', (event) => {
        if (event.inputType?.startsWith('insert') && typeof event.data === 'string') {
            rejectInvalidInsertion(event, event.data);
        }
    });
    input.addEventListener('paste', (event) => {
        rejectInvalidInsertion(event, event.clipboardData?.getData('text') ?? '');
    });
    input.addEventListener('drop', (event) => {
        rejectInvalidInsertion(event, event.dataTransfer?.getData('text') ?? '');
    });
    input.addEventListener('input', validateValue);
    input.addEventListener('change', validateValue);
}

export function showTransactionSuccessNotice(documentRef, pathname, storage) {
    const transaksiMenunggu = storage.getItem(kunciTransaksiMenunggu);
    if (!transaksiMenunggu) return;

    storage.removeItem(kunciTransaksiMenunggu);
    if (!/(?:^|\/)transaksi\/\d+\/selesai\/?$/.test(pathname)) return;

    const konten = documentRef.querySelector('#konten-utama');
    if (!konten) return;
    const notifikasi = documentRef.createElement('div');
    notifikasi.className = 'alert alert-success';
    notifikasi.setAttribute('role', 'status');
    notifikasi.textContent = 'Transaksi berhasil disimpan.';
    konten.prepend(notifikasi);
}

export function initializeTransactionForm(documentRef) {
    const form = documentRef.querySelector('#form-transaksi');
    if (!form) return;

    const daftar = documentRef.querySelector('#rincian');
    const dialog = documentRef.querySelector('#dialog-konfirmasi-transaksi');
    const tombolSimpan = documentRef.querySelector('#simpan-transaksi');
    const tombolSetujui = documentRef.querySelector('#setujui-simpan-transaksi');
    const pesan = documentRef.querySelector('#pesan-transaksi');
    initializeNumericPhoneInput(
        form.querySelector('#nomor_telepon'),
        form.querySelector('#pesan-nomor-telepon'),
    );
    const templatBaris = daftar.querySelector('[data-baris]').cloneNode(true);
    const format = (nilai) => `Rp${new Intl.NumberFormat('id-ID').format(nilai)}`;
    let urutan = daftar.querySelectorAll('[data-baris]').length;
    let disetujui = false;

    const barisAktif = () => Array.from(daftar.querySelectorAll('[data-baris]'));

    const hitung = () => {
        let total = 0;
        barisAktif().forEach((baris) => {
            const pilih = baris.querySelector('select');
            const opsi = pilih.selectedOptions[0];
            const jumlah = Number(baris.querySelector('input').value || 0);
            const harga = Number(opsi?.dataset.harga || 0);
            const subtotal = harga * jumlah;
            total += subtotal;
            baris.querySelector('[data-role="harga"]').textContent = format(harga);
            baris.querySelector('[data-role="satuan"]').textContent = opsi?.dataset.satuan || '—';
            baris.querySelector('[data-role="subtotal"]').textContent = format(subtotal);
        });
        documentRef.querySelector('#total').textContent = `Total preview: ${format(total)}`;
        return total;
    };

    const tanggalEstimasi = (durasiHari) => {
        const hariJakarta = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).formatToParts(new Date()).reduce((bagian, nilai) => {
            if (nilai.type !== 'literal') bagian[nilai.type] = Number(nilai.value);
            return bagian;
        }, {});
        const tanggal = new Date(Date.UTC(hariJakarta.year, hariJakarta.month - 1, hariJakarta.day));
        tanggal.setUTCDate(tanggal.getUTCDate() + durasiHari);

        return new Intl.DateTimeFormat('id-ID', {
            timeZone: 'UTC',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }).format(tanggal);
    };

    const ringkasanAkhir = () => {
        const baris = barisAktif();
        let durasiTerpanjang = 0;
        const daftarRingkasan = documentRef.querySelector('#ringkasan-layanan');
        daftarRingkasan.replaceChildren();

        documentRef.querySelector('#ringkasan-nama-pelanggan').textContent = form.querySelector('#nama_pelanggan').value;
        documentRef.querySelector('#ringkasan-telepon-pelanggan').textContent = form.querySelector('#nomor_telepon').value;
        documentRef.querySelector('#ringkasan-alamat-pelanggan').textContent = form.querySelector('#alamat_lengkap').value;

        baris.forEach((item) => {
            const pilih = item.querySelector('select');
            const opsi = pilih.selectedOptions[0];
            const jumlah = Number(item.querySelector('input').value);
            const harga = Number(opsi?.dataset.harga || 0);
            const subtotal = harga * jumlah;
            durasiTerpanjang = Math.max(durasiTerpanjang, Number(opsi?.dataset.durasi || 0));

            const entri = documentRef.createElement('li');
            const deskripsi = documentRef.createElement('span');
            deskripsi.textContent = `${opsi?.textContent.trim() || 'Layanan'} — ${jumlah} ${opsi?.dataset.satuan || ''} × ${format(harga)}`;
            const nilaiSubtotal = documentRef.createElement('strong');
            nilaiSubtotal.textContent = format(subtotal);
            entri.append(deskripsi, nilaiSubtotal);
            daftarRingkasan.append(entri);
        });

        documentRef.querySelector('#ringkasan-total').textContent = format(hitung());
        documentRef.querySelector('#ringkasan-estimasi').textContent = durasiTerpanjang > 0
            ? tanggalEstimasi(durasiTerpanjang)
            : 'Belum dapat dihitung';
    };

    const pasang = (baris, indeks) => {
        baris.querySelectorAll('[name]').forEach((elemen) => {
            elemen.name = elemen.name.replace(/rincian\[\d+\]/, `rincian[${indeks}]`);
        });
        baris.querySelectorAll('[id]').forEach((elemen) => {
            elemen.id = elemen.id.replace(/-\d+$/, `-${indeks}`);
        });
        baris.querySelectorAll('[for]').forEach((elemen) => {
            elemen.htmlFor = elemen.htmlFor.replace(/-\d+$/, `-${indeks}`);
        });
        const pilih = baris.querySelector('select');
        const jumlah = baris.querySelector('input');
        pilih.addEventListener('change', hitung);
        jumlah.addEventListener('input', hitung);
        baris.querySelector('[data-hapus]').addEventListener('click', () => {
            baris.remove();
            hitung();
            documentRef.querySelector('#tambah-rincian').focus();
        });
    };

    barisAktif().forEach((baris, indeks) => pasang(baris, indeks));
    documentRef.querySelector('#tambah-rincian').addEventListener('click', () => {
        const baris = templatBaris.cloneNode(true);
        baris.querySelector('select').value = '';
        baris.querySelector('input').value = '';
        daftar.append(baris);
        pasang(baris, urutan++);
        hitung();
        baris.querySelector('select').focus();
    });

    form.addEventListener('submit', (event) => {
        if (disetujui) return;
        event.preventDefault();

        if (barisAktif().length === 0) {
            pesan.hidden = false;
            pesan.textContent = 'Tambahkan minimal satu layanan sebelum menyimpan transaksi.';
            documentRef.querySelector('#tambah-rincian').focus();
            return;
        }

        if (!form.reportValidity()) return;

        pesan.hidden = true;
        ringkasanAkhir();
        dialog.showModal();
        documentRef.querySelector('#kembali-ringkasan-transaksi').focus();
    });

    documentRef.querySelector('#kembali-ringkasan-transaksi').addEventListener('click', () => {
        dialog.close();
        tombolSimpan.focus();
    });

    tombolSetujui.addEventListener('click', () => {
        if (disetujui) return;
        disetujui = true;
        tombolSetujui.disabled = true;
        tombolSetujui.textContent = 'Menyimpan...';
        tombolSimpan.disabled = true;
        dialog.close();
        documentRef.defaultView.sessionStorage.setItem(kunciTransaksiMenunggu, 'true');
        form.requestSubmit();
    });

    hitung();
}
