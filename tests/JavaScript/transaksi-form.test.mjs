import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

class Element {
    constructor(tagName, attributes = {}, textContent = '') {
        this.tagName = tagName.toLowerCase();
        this.attributes = { ...attributes };
        this.textContent = textContent;
        this.children = [];
        this.listeners = {};
        this.parent = null;
        this._value = '';
    }

    get id() { return this.attributes.id ?? ''; }
    set id(value) { this.attributes.id = value; }
    get name() { return this.attributes.name ?? ''; }
    set name(value) { this.attributes.name = value; }
    get value() { return this.tagName === 'option' ? (this.attributes.value ?? this._value) : this._value; }
    set value(value) {
        if (this.tagName === 'option') this.attributes.value = String(value);
        else this._value = String(value);
    }
    get dataset() {
        return Object.fromEntries(Object.entries(this.attributes)
            .filter(([key]) => key.startsWith('data-'))
            .map(([key, value]) => [key.slice(5).replace(/-([a-z])/g, (_, letter) => letter.toUpperCase()), value]));
    }
    get selectedOptions() {
        return this.querySelectorAll('option').filter((option) => option.value === this.value);
    }

    append(element) {
        element.parent = this;
        this.children.push(element);
    }

    addEventListener(event, listener) {
        (this.listeners[event] ??= []).push(listener);
    }

    dispatch(event) {
        for (const listener of this.listeners[event] ?? []) listener({ target: this });
    }

    focus() {}

    remove() {
        if (!this.parent) return;
        this.parent.children = this.parent.children.filter((child) => child !== this);
    }

    cloneNode(deep = false) {
        const clone = new Element(this.tagName, this.attributes, this.textContent);
        clone.value = this.value;
        if (deep) for (const child of this.children) clone.append(child.cloneNode(true));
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

function makeRow() {
    const row = new Element('div', { 'data-baris': '' });
    const select = new Element('select', { id: 'layanan-0', name: 'rincian[0][nomor_layanan]' });
    select.append(new Element('option', { value: '' }, 'Pilih layanan'));
    select.append(new Element('option', { value: '1', 'data-harga': '7000', 'data-satuan': 'kg' }, 'Cuci Reguler'));
    select.append(new Element('option', { value: '2', 'data-harga': '35000', 'data-satuan': 'pasang' }, 'Cuci Sepatu'));
    const quantity = new Element('input', { id: 'jumlah-0', name: 'rincian[0][jumlah_layanan]' });
    const unit = new Element('span', { 'data-role': 'satuan' }, '—');
    const price = new Element('div', { 'data-role': 'harga' }, 'Rp0');
    const subtotal = new Element('div', { 'data-role': 'subtotal' }, 'Rp0');
    const remove = new Element('button', { 'data-hapus': '' });
    for (const element of [select, quantity, unit, price, subtotal, remove]) row.append(element);
    return row;
}

test('satu dan beberapa layanan mempertahankan label serta memperbarui preview setelah cloneNode', () => {
    const html = readFileSync(new URL('../../resources/views/transaksi/buat.blade.php', import.meta.url), 'utf8');
    const script = html.match(/@push\('scripts'\)\s*<script>([\s\S]*?)<\/script>/)?.[1];
    assert.ok(script, 'inline transaksi form script harus ditemukan');

    const container = new Element('div', { id: 'rincian' });
    const firstRow = makeRow();
    container.append(firstRow);
    const addButton = new Element('button', { id: 'tambah-rincian' });
    const total = new Element('p', { id: 'total' });
    const document = {
        querySelector(selector) {
            return ({ '#rincian': container, '#tambah-rincian': addButton, '#total': total })[selector] ?? null;
        },
    };

    vm.runInNewContext(script, { document, Intl });
    const setLine = (row, serviceId, quantity) => {
        const select = row.querySelector('select');
        select.value = serviceId;
        select.dispatch('change');
        const input = row.querySelector('input');
        input.value = String(quantity);
        input.dispatch('input');
    };

    setLine(firstRow, '1', 2);
    assert.equal(firstRow.querySelector('[data-role="satuan"]').textContent, 'kg');
    assert.equal(firstRow.querySelector('[data-role="harga"]').textContent, 'Rp7.000');
    assert.equal(firstRow.querySelector('[data-role="subtotal"]').textContent, 'Rp14.000');
    assert.equal(firstRow.querySelector('option').textContent, 'Pilih layanan');
    assert.equal(firstRow.querySelectorAll('option')[1].textContent, 'Cuci Reguler');

    addButton.dispatch('click');
    const secondRow = container.querySelectorAll('[data-baris]')[1];
    setLine(secondRow, '2', 3);
    assert.equal(secondRow.querySelector('[data-role="satuan"]').textContent, 'pasang');
    assert.equal(secondRow.querySelector('[data-role="harga"]').textContent, 'Rp35.000');
    assert.equal(secondRow.querySelector('[data-role="subtotal"]').textContent, 'Rp105.000');
    assert.equal(secondRow.querySelectorAll('option')[2].textContent, 'Cuci Sepatu');
    assert.equal(total.textContent, 'Total preview: Rp119.000');
});
