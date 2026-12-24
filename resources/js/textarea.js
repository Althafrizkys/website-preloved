// Semua textarea mengikuti panjang teksnya. Atribut rows menjadi tinggi minimalnya.
const fit = (field) => {
    const scroll = window.scrollY;

    field.style.height = 'auto';

    // Yang sedang tersembunyi (mis. di dalam pop-up) diukur saat dibuka dan difokuskan.
    if (field.scrollHeight > 0) {
        field.style.height = `${field.scrollHeight + field.offsetHeight - field.clientHeight}px`;
    }

    if (window.scrollY !== scroll) {
        window.scrollTo({ top: scroll, behavior: 'instant' });
    }
};

const fitAll = () => document.querySelectorAll('textarea').forEach(fit);

['input', 'focusin'].forEach((name) => document.addEventListener(name, (event) => {
    if (event.target instanceof HTMLTextAreaElement) fit(event.target);
}));

document.addEventListener('DOMContentLoaded', fitAll);
document.fonts?.ready.then(fitAll);

let width = window.innerWidth;
window.addEventListener('resize', () => {
    if (window.innerWidth !== width) {
        width = window.innerWidth;
        fitAll();
    }
});
