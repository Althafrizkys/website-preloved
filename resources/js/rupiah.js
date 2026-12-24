// <input type="text" inputmode="numeric" data-rupiah> diberi titik ribuan saat diketik: 100000 -> 100.000.
// data-rupiah-min dan data-rupiah-max (opsional) menggantikan min/max milik input angka.
// Server membaca kembali nominalnya lewat App\Support\Rupiah.
const FIELD = 'input[data-rupiah]';

const group = (digits) => digits.replace(/\B(?=(\d{3})+$)/g, '.');

// Koma dengan 0-2 angka di ujung adalah sen, misalnya "100.000,00". Selain itu koma dianggap pemisah ribuan.
const split = (value) => {
    const [, amount, cents = ''] = String(value).match(/^(.*?)(,\d{0,2})?$/s);

    return { digits: amount.replace(/\D/g, '').replace(/^0+(?=\d)/, ''), cents };
};

export const rupiahDigits = (value) => split(value).digits;

const validate = (field) => {
    const digits = rupiahDigits(field.value);
    const { rupiahMin: min, rupiahMax: max } = field.dataset;
    let message = '';

    if (digits && min && Number(digits) < Number(min)) {
        message = `Minimal Rp ${group(min)}.`;
    } else if (digits && max && Number(digits) > Number(max)) {
        message = `Maksimal Rp ${group(max)}.`;
    }

    field.setCustomValidity(message);
};

const render = (field, keepCents, deletingForward = false) => {
    const { digits, cents } = split(field.value);
    const next = group(digits) + (keepCents && digits ? cents : '');

    if (next !== field.value) {
        // Kursor tetap di angka yang sama walau jumlah titiknya berubah.
        const after = field.value.slice(field.selectionEnd).replace(/[^\d,]/g, '').length;
        field.value = next;

        if (document.activeElement === field) {
            let caret = next.length;
            for (let left = after; left > 0 && caret > 0; caret -= 1) {
                if (next[caret - 1] !== '.') left -= 1;
            }
            // Kursor tidak berhenti di belakang titik, supaya Backspace berikutnya mengenai angka.
            if (!deletingForward && next[caret - 1] === '.') caret -= 1;
            field.setSelectionRange(caret, caret);
        }
    }

    validate(field);
};

const isField = (target) => target instanceof HTMLInputElement && target.matches(FIELD);

// Fase capture: pratinjau harga di halaman jual membaca nilai yang sudah dirapikan.
document.addEventListener('input', (event) => {
    if (isField(event.target) && !event.isComposing) render(event.target, true, event.inputType === 'deleteContentForward');
}, true);

// Sen dibuang saat kolom ditinggalkan.
document.addEventListener('focusout', (event) => {
    if (isField(event.target)) render(event.target, false);
}, true);
