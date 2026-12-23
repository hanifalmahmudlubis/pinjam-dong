import { gsap, motion } from './motion';
import { showFieldsFor } from './fields';

// Formulir ------------------------------------------------------------------

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    // Mencegah pengajuan ganda karena tombol ditekan dua kali.
    if ('busy' in form.dataset) {
        form.querySelectorAll('button:not([type="button"])').forEach((button) => (button.disabled = true));
    }
});

// Tombol dihidupkan lagi bila halaman dibuka dari riwayat peramban.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form[data-busy] button').forEach((button) => (button.disabled = false));
});

document.querySelectorAll('[data-autosubmit]').forEach((select) => {
    select.addEventListener('change', () => select.form.requestSubmit());
});

document.querySelectorAll('[data-collapsed]').forEach((form) => (form.hidden = true));
document.querySelectorAll('[data-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.getElementById(button.dataset.toggle);
        target.hidden = !target.hidden;
        button.setAttribute('aria-expanded', String(!target.hidden));
        if (target.hidden) return;
        target.querySelector('input[name="note"]').focus();
        motion(() => {
            gsap.from(target, { y: -8, opacity: 0, duration: 0.25, ease: 'power2.out' });
        });
    });
});

document.querySelectorAll('[data-type-switch]').forEach((select) => {
    const update = () => showFieldsFor(select.form, select.value);
    select.addEventListener('change', update);
    update();
});

// Gerak ---------------------------------------------------------------------

const toast = document.querySelector('[data-toast]');
if (toast) setTimeout(() => toast.remove(), 6000);

motion(() => {
    if (toast) {
        gsap.from(toast, { y: 40, opacity: 0, duration: 0.45, ease: 'back.out(1.6)' });
        gsap.to(toast, { y: 24, opacity: 0, duration: 0.3, delay: 5.5, ease: 'power1.in' });
    }

    const rows = gsap.utils.toArray('[data-row]').slice(0, 14);
    if (rows.length) gsap.from(rows, { opacity: 0, y: 10, duration: 0.35, stagger: 0.03, ease: 'power2.out', clearProps: 'all' });

    const pops = gsap.utils.toArray('[data-pop]');
    if (pops.length) gsap.from(pops, { scale: 0, duration: 0.4, delay: 0.25, ease: 'back.out(2.5)' });

    const grow = gsap.utils.toArray('[data-grow]');
    if (grow.length) gsap.from(grow, { scaleX: 0, duration: 0.7, stagger: 0.04, ease: 'power3.out' });

    document.querySelectorAll('[data-count]').forEach((element) => {
        const end = Number(element.textContent);
        const counter = { value: 0 };
        gsap.to(counter, { value: end, duration: 0.8, ease: 'power2.out', snap: 'value', onUpdate: () => (element.textContent = counter.value) });
    });

    const stamp = document.querySelector('[data-stamp]');
    if (stamp) {
        gsap.timeline({ delay: 0.35 })
            .from(stamp, { scale: 2.6, opacity: 0, rotation: 14, duration: 0.32, ease: 'power4.in' })
            .fromTo(stamp.closest('article'), { y: 0 }, { keyframes: { y: [0, 4, -2, 0] }, duration: 0.25, clearProps: 'transform' });
    }

    animateBoard();
});

/** Balok tumbuh sesuai urutan jam sementara garis "kini" menyapu dari pagi. */
function animateBoard() {
    const board = document.querySelector('[data-board]');
    if (!board) return;

    const bars = gsap.utils.toArray('[data-bar]', board).sort((a, b) => parseFloat(a.style.left) - parseFloat(b.style.left));
    if (bars.length) {
        gsap.from(bars, { scaleX: 0, opacity: 0, duration: 0.55, stagger: { amount: 0.6 }, ease: 'power3.out', clearProps: 'transform,opacity' });
    }
    const now = board.querySelector('[data-now]');
    if (now) gsap.from(now, { x: -now.offsetLeft, duration: 1.1, ease: 'power2.inOut' });
}

// Di layar kecil, papan langsung digeser ke jam sekarang.
const board = document.querySelector('[data-board]');
const now = board?.querySelector('[data-now]');
if (now) board.scrollLeft = Math.max(0, now.offsetLeft - 60);
