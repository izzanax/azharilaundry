import assert from 'node:assert/strict';
import test from 'node:test';
import { initializeTransactionForm, showTransactionSuccessNotice } from '../../resources/js/transaksi.js';

const attributeName = (name) => `data-${name.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}`;

class Element {
    constructor(tagName, attributes = {}, textContent = '') {
        this.tagName = tagName.toLowerCase();
        this.attributes = { ...attributes };
        this.textContent = textContent;
        this.children = [];
        this.listeners = {};
        this.parent = null;
        this._value = '';
        this.open = false;
        this.disabled = false;
        this.hidden = false;
        this.submitted = false;
        this.successfulSubmissions = 0;
        this.className = '';
        this.dataset = new Proxy({}, {
            get: (_, property) => this.attributes[attributeName(String(property))],
            set: (_, property, value) => {
                this.attributes[attributeName(String(property))] = String(value);
                return true;
            },
        });
    }

    get id() { return this.attributes.id ?? ''; }
    set id(value) { this.attributes.id = value; }
    get name() { return this.attributes.name ?? ''; }
    set name(value) { this.attributes.name = value; }
    get htmlFor() { return this.attributes.for ?? ''; }
    set htmlFor(value) { this.attributes.for = value; }
    get value() { return this.tagName === 'option' ? (this.attributes.value ?? this._value) : this._value; }
    set value(value) {
        if (this.tagName === 'option') this.attributes.value = String(value);
        else this._value = String(value);
    }
    get selectedOptions() {
        return this.querySelectorAll('option').filter((option) => option.value === this.value);
    }

    append(...elements) {
        elements.forEach((element) => {
            element.parent = this;
            this.children.push(element);
        });
    }

    prepend(element) {
        element.parent = this;
        this.children.unshift(element);
    }

    replaceChildren(...elements) {
        this.children.forEach((element) => { element.parent = null; });
        this.children = [];
        this.append(...elements);
    }

    addEventListener(event, listener) {
        (this.listeners[event] ??= []).push(listener);
    }

    dispatch(eventName) {
        const event = {
            target: this,
            defaultPrevented: false,
            preventDefault() { this.defaultPrevented = true; },
        };
        for (const listener of this.listeners[eventName] ?? []) listener(event);
        if (eventName === 'submit' && !event.defaultPrevented) {
            this.submitted = true;
            this.successfulSubmissions += 1;
        }
        return event;
    }

    focus() {}
    setAttribute(name, value) { this.attributes[name] = String(value); }
    reportValidity() { return true; }
    requestSubmit() { this.dispatch('submit'); }
    showModal() { this.open = true; }
    close() { this.open = false; }
    requestSubmit() { this.dispatch('submit'); }

    remove() {
        if (this.parent) this.parent.children = this.parent.children.filter((child) => child !== this);
    }

    cloneNode(deep = false) {
        const clone = new Element(this.tagName, this.attributes, this.textContent);
        clone.value = this.value;
        if (deep) clone.append(...this.children.map((child) => child.cloneNode(true)));
        return clone;
    }

    querySelector(selector) {
        return this.querySelectorAll(selector)[0] ?? null;
    }

    querySelectorAll(selector) {
        const matches = [];
        const visit = (element) => {
            for (const child of element.children) {
                if (matchesSelector(child, selector)) matches.push(child);
                visit(child);
            }
        };
        visit(this);
        return matches;
    }
}

function matchesSelector(element, selector) {
    if (selector.startsWith('#')) return element.id === selector.slice(1);
    if (selector.startsWith('[')) {
        const match = selector.match(/^\[([^=\]]+)(?:="([^"]+)")?\]$/);
        if (!match) throw new Error(`Unsupported selector: ${selector}`);
        return match[2] === undefined
            ? Object.hasOwn(element.attributes, match[1])
            : element.attributes[match[1]] === match[2];
    }
    return element.tagName === selector.toLowerCase();
}

function makeRow(index = 0) {
    const row = new Element('div', { 'data-baris': '' });
    const label = new Element('label', { for: `layanan-${index}` }, 'Layanan');
    const select = new Element('select', { id: `layanan-${index}`, name: `rincian[${index}][nomor_layanan]` });
    select.append(new Element('option', { value: '' }, 'Pilih layanan'));
    select.append(new Element('option', { value: '1', 'data-harga': '7000', 'data-satuan': 'kg', 'data-durasi': '2' }, 'Cuci Reguler'));
    select.append(new Element('option', { value: '2', 'data-harga': '35000', 'data-satuan': 'pasang', 'data-durasi': '1' }, 'Cuci Sepatu'));
    const quantityLabel = new Element('label', { for: `jumlah-${index}` }, 'Jumlah');
    const quantity = new Element('input', { id: `jumlah-${index}`, name: `rincian[${index}][jumlah_layanan]` });
    const unit = new Element('span', { 'data-role': 'satuan' }, '—');
    const price = new Element('div', { 'data-role': 'harga' }, 'Rp0');
    const subtotal = new Element('div', { 'data-role': 'subtotal' }, 'Rp0');
    const remove = new Element('button', { 'data-hapus': '' });
    row.append(label, select, quantityLabel, quantity, unit, price, subtotal, remove);
    return row;
}

function makeForm() {
    const root = new Element('main', { id: 'konten-utama' });
    const form = new Element('form', { id: 'form-transaksi' });
    root.append(form);
    const customer = [
        new Element('input', { id: 'nama_pelanggan', name: 'nama_pelanggan' }),
        new Element('input', { id: 'nomor_telepon', name: 'nomor_telepon' }),
        new Element('textarea', { id: 'alamat_lengkap', name: 'alamat_lengkap' }),
    ];
    customer[0].value = 'Pelanggan Uji';
    customer[1].value = '08123456789';
    customer[2].value = 'Alamat Uji';
    form.append(...customer);

    const rows = new Element('div', { id: 'rincian' });
    rows.append(makeRow());
    form.append(rows);
    form.append(new Element('p', { id: 'total' }));
    form.append(new Element('p', { id: 'pesan-transaksi' }));
    const addButton = new Element('button', { id: 'tambah-rincian' });
    const saveButton = new Element('button', { id: 'simpan-transaksi' });
    form.append(addButton, saveButton);

    const modal = new Element('dialog', { id: 'dialog-konfirmasi-transaksi' });
    const ids = [
        'ringkasan-nama-pelanggan', 'ringkasan-telepon-pelanggan', 'ringkasan-alamat-pelanggan',
        'ringkasan-estimasi', 'ringkasan-layanan', 'ringkasan-total',
        'kembali-ringkasan-transaksi', 'setujui-simpan-transaksi',
    ];
    const dialogElements = Object.fromEntries(ids.map((id) => {
        const element = new Element(id === 'ringkasan-layanan' ? 'ul' : 'div', { id });
        modal.append(element);
        return [id, element];
    }));
    root.append(modal);

    const values = new Map();
    const storage = {
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, String(value)),
        removeItem: (key) => values.delete(key),
    };

    return {
        form,
        rows,
        addButton,
        saveButton,
        modal,
        dialogElements,
        storage,
        document: {
            defaultView: { sessionStorage: storage },
            querySelector: (selector) => (matchesSelector(root, selector) ? root : root.querySelector(selector)),
            createElement: (tagName) => new Element(tagName),
        },
    };
}

function pilih(row, serviceId, quantity) {
    const select = row.querySelector('select');
    select.value = serviceId;
    select.dispatch('change');
    const input = row.querySelector('input');
    input.value = String(quantity);
    input.dispatch('input');
}

test('layanan dapat ditambahkan dan dihapus tanpa dialog konfirmasi per pilihan', () => {
    const form = makeForm();
    initializeTransactionForm(form.document);
    const first = form.rows.querySelector('[data-baris]');
    pilih(first, '1', 2);

    form.addButton.dispatch('click');
    const second = form.rows.querySelectorAll('[data-baris]')[1];
    pilih(second, '2', 3);

    assert.equal(form.modal.open, false);
    assert.equal(form.rows.querySelectorAll('[data-baris]').length, 2);
    assert.equal(first.querySelector('[data-role="subtotal"]').textContent, 'Rp14.000');
    assert.equal(second.querySelector('[data-role="subtotal"]').textContent, 'Rp105.000');
    assert.equal(form.form.querySelector('#total').textContent, 'Total preview: Rp119.000');

    second.querySelector('[data-hapus]').dispatch('click');
    assert.equal(form.rows.querySelectorAll('[data-baris]').length, 1);
    assert.equal(form.form.querySelector('#total').textContent, 'Total preview: Rp14.000');
});

test('dialog hanya muncul saat simpan dan tindakan kembali tidak mengirim transaksi', () => {
    const form = makeForm();
    initializeTransactionForm(form.document);
    pilih(form.rows.querySelector('[data-baris]'), '1', 2);

    assert.equal(form.modal.open, false);
    form.form.dispatch('submit');
    assert.equal(form.modal.open, true);
    assert.equal(form.form.submitted, false);
    assert.equal(form.dialogElements['ringkasan-nama-pelanggan'].textContent, 'Pelanggan Uji');
    assert.equal(form.dialogElements['ringkasan-telepon-pelanggan'].textContent, '08123456789');
    assert.equal(form.dialogElements['ringkasan-alamat-pelanggan'].textContent, 'Alamat Uji');
    assert.equal(form.dialogElements['ringkasan-total'].textContent, 'Rp14.000');
    assert.match(form.dialogElements['ringkasan-estimasi'].textContent, /\d{4}/);
    assert.equal(form.dialogElements['ringkasan-layanan'].querySelectorAll('li').length, 1);

    form.dialogElements['kembali-ringkasan-transaksi'].dispatch('click');
    assert.equal(form.modal.open, false);
    assert.equal(form.form.submitted, false);
    assert.equal(form.saveButton.disabled, false);
});

test('persetujuan mengirim satu kali dan menonaktifkan tombol selama proses simpan', () => {
    const form = makeForm();
    initializeTransactionForm(form.document);
    pilih(form.rows.querySelector('[data-baris]'), '1', 2);
    form.form.dispatch('submit');

    form.dialogElements['setujui-simpan-transaksi'].dispatch('click');
    assert.equal(form.form.submitted, true);
    assert.equal(form.form.successfulSubmissions, 1);
    assert.equal(form.storage.getItem('azharilaundry.transaksi-menunggu-konfirmasi-berhasil'), 'true');
    assert.equal(form.dialogElements['setujui-simpan-transaksi'].disabled, true);
    assert.equal(form.saveButton.disabled, true);
    assert.equal(form.dialogElements['setujui-simpan-transaksi'].textContent, 'Menyimpan...');

    form.dialogElements['setujui-simpan-transaksi'].dispatch('click');
    assert.equal(form.form.submitted, true);
    assert.equal(form.form.successfulSubmissions, 1);
});

test('notifikasi berhasil hanya muncul pada halaman tujuan setelah respons berhasil', () => {
    const form = makeForm();
    const key = 'azharilaundry.transaksi-menunggu-konfirmasi-berhasil';
    form.storage.setItem(key, 'true');

    showTransactionSuccessNotice(form.document, '/transaksi/17/selesai', form.storage);
    const konten = form.document.querySelector('#konten-utama');
    assert.equal(konten.children[0].className, 'alert alert-success');
    assert.equal(konten.children[0].textContent, 'Transaksi berhasil disimpan.');
    assert.equal(form.storage.getItem(key), null);

    form.storage.setItem(key, 'true');
    showTransactionSuccessNotice(form.document, '/transaksi/buat', form.storage);
    assert.equal(form.storage.getItem(key), null);
    assert.equal(konten.children[1], form.form);
});

test('transaksi tanpa rincian tidak dapat masuk ke dialog konfirmasi', () => {
    const form = makeForm();
    initializeTransactionForm(form.document);
    form.rows.querySelector('[data-baris]').querySelector('[data-hapus]').dispatch('click');
    form.form.dispatch('submit');

    assert.equal(form.modal.open, false);
    assert.match(form.form.querySelector('#pesan-transaksi').textContent, /minimal satu layanan/);
    assert.equal(form.form.submitted, false);
});
