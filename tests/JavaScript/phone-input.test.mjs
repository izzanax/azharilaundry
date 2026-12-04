import assert from 'node:assert/strict';
import test from 'node:test';
import { initializeNumericPhoneInput, isAsciiDigitString } from '../../resources/js/transaksi.js';

class FakeInput {
    listeners = new Map();
    value = '';
    validationMessage = '';

    addEventListener(name, listener) {
        const listeners = this.listeners.get(name) ?? [];
        listeners.push(listener);
        this.listeners.set(name, listeners);
    }

    setCustomValidity(message) {
        this.validationMessage = message;
    }

    dispatch(name, properties = {}) {
        let defaultPrevented = false;
        const event = {
            ...properties,
            preventDefault() {
                defaultPrevented = true;
            },
            get defaultPrevented() {
                return defaultPrevented;
            },
        };
        this.listeners.get(name)?.forEach((listener) => listener(event));

        return event;
    }
}

test('phone input allows only ASCII digits', () => {
    assert.equal(isAsciiDigitString('081234567890'), true);
    assert.equal(isAsciiDigitString('085712345678'), true);
    assert.equal(isAsciiDigitString('08123abc'), false);
    assert.equal(isAsciiDigitString('08123-45678'), false);
    assert.equal(isAsciiDigitString('+628123456789'), false);
    assert.equal(isAsciiDigitString('08123 45678'), false);
    assert.equal(isAsciiDigitString('08123\n'), false);
    assert.equal(isAsciiDigitString('٠٨١٢٣'), false);
});

test('phone input rejects invalid typing, paste, and dropped text with a clear error', () => {
    const input = new FakeInput();
    const error = { hidden: true };
    initializeNumericPhoneInput(input, error);

    const typed = input.dispatch('beforeinput', { inputType: 'insertText', data: 'a' });
    assert.equal(typed.defaultPrevented, true);
    assert.match(input.validationMessage, /hanya boleh berisi angka 0–9/);
    assert.equal(error.hidden, false);

    const pasted = input.dispatch('paste', {
        clipboardData: { getData: () => '+628123456789' },
    });
    assert.equal(pasted.defaultPrevented, true);
    assert.equal(error.hidden, false);

    const dropped = input.dispatch('drop', {
        dataTransfer: { getData: () => '08123 45678' },
    });
    assert.equal(dropped.defaultPrevented, true);
});

test('phone input accepts digit-only paste and flags invalid values entered by other means', () => {
    const input = new FakeInput();
    const error = { hidden: true };
    initializeNumericPhoneInput(input, error);

    const pasted = input.dispatch('paste', {
        clipboardData: { getData: () => '081234567890' },
    });
    assert.equal(pasted.defaultPrevented, false);

    input.value = '08123abc';
    input.dispatch('input');
    assert.match(input.validationMessage, /hanya boleh berisi angka 0–9/);
    assert.equal(error.hidden, false);

    input.value = '085712345678';
    input.dispatch('input');
    assert.equal(input.validationMessage, '');
    assert.equal(error.hidden, true);
});
