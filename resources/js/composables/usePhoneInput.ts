import { ref } from 'vue';

export function normalizePhone(raw: string): string {
    let digits = raw.replace(/[^0-9]/g, '');
    if (digits.startsWith('62')) digits = '0' + digits.slice(2);
    return digits;
}

export function validatePhone(phone: string): string {
    const digits = normalizePhone(phone);
    if (!digits) return 'Nomor HP wajib diisi.';
    if (!digits.startsWith('08')) return 'Nomor HP harus diawali 08.';
    if (digits.length < 10) return 'Nomor HP terlalu pendek (min. 10 digit).';
    if (digits.length > 13) return 'Nomor HP terlalu panjang (maks. 13 digit).';
    return '';
}

export function usePhoneInput(initial = '') {
    const value = ref(initial);
    const error = ref('');

    function onInput(raw: string) {
        value.value = normalizePhone(raw);
        if (error.value) error.value = validatePhone(value.value);
    }

    function onBlur() {
        error.value = validatePhone(value.value);
    }

    function validate(): boolean {
        error.value = validatePhone(value.value);
        return error.value === '';
    }

    return { value, error, onInput, onBlur, validate };
}
