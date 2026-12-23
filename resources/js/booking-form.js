import { shake } from './motion';
import { showFieldsFor } from './fields';

const form = document.getElementById('booking-form');
const { asset_id: asset, starts_at: startsAt, ends_at: endsAt, quantity } = form.elements;
const panel = document.getElementById('availability');
const title = document.getElementById('availability-title');
const list = document.getElementById('availability-list');
const strip = document.getElementById('strip');
const scale = document.getElementById('strip-scale');
const busy = document.getElementById('strip-busy');
const mine = document.getElementById('strip-mine');

const HOUR = 3_600_000;
const clock = (value) => value.slice(11, 16).replace(':', '.');
const pad = (number) => String(number).padStart(2, '0');
const wall = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

const day = (value) => new Date(value).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });

/** Tanggal hanya disebut bila berbeda dari hari yang dipilih. */
function when({ from, to, overdue }) {
    if (overdue) return `Belum dikembalikan sejak ${day(to)} ${clock(to)}`;
    const today = startsAt.value.slice(0, 10);
    const part = (value) => (value.startsWith(today) ? clock(value) : `${day(value)} ${clock(value)}`);
    return `${part(from)}–${part(to)}`;
}

let duration = HOUR;
let request;

function updateFields() {
    const option = asset.selectedOptions[0];
    const type = option?.dataset.type ?? '';
    showFieldsFor(form, type);
    if (type) panel.dataset.type = type;
    if (option?.dataset.quantity) quantity.max = option.dataset.quantity;
    form.elements.destination.required = type === 'vehicle';
}

/** Menggeser jam mulai ikut menggeser jam selesai supaya durasinya tetap. */
function followStart() {
    if (!startsAt.value) return;
    const end = new Date(new Date(startsAt.value).getTime() + duration);
    endsAt.value = wall(end);
}

function rememberDuration() {
    const length = new Date(endsAt.value) - new Date(startsAt.value);
    if (length > 0) duration = length;
}

async function check() {
    request?.abort();
    if (!asset.value || !startsAt.value || !endsAt.value) {
        return show('Pilih aset dan waktu untuk mengecek jadwal.');
    }
    if (endsAt.value <= startsAt.value) {
        return show('Jam selesai harus setelah jam mulai.');
    }
    request = new AbortController();
    const options = { headers: { Accept: 'application/json' }, signal: request.signal };
    const query = new URLSearchParams({ asset_id: asset.value, starts_at: startsAt.value, ends_at: endsAt.value });
    try {
        const response = await fetch(`${form.dataset.availability}?${query}`, options);
        if (!response.ok) throw new Error(response.status);
        const data = await response.json();
        drawStrip(data.conflicts);
        report(data);
    } catch (error) {
        if (error.name !== 'AbortError') show('Jadwal belum bisa dicek. Kamu tetap bisa mengirim pengajuan.');
    }
}

function report({ available, total, buffer, conflicts }) {
    const wanted = quantity.disabled ? 1 : Number(quantity.value || 1);
    const enough = available >= wanted;
    panel.dataset.state = enough ? 'free' : 'busy';
    mine.style.borderColor = enough ? 'var(--color-ok)' : 'var(--color-bad)';
    mine.style.backgroundColor = enough ? 'rgb(21 115 60 / 0.22)' : 'rgb(179 32 42 / 0.22)';

    if (enough) {
        const needsApproval = asset.selectedOptions[0].dataset.approval === '1';
        title.textContent = total > 1 ? `Tersedia ${available} dari ${total} unit.` : 'Kosong pada waktu itu.';
        list.replaceChildren(line(needsApproval ? 'Jadwal dikunci begitu pengajuan terkirim, lalu menunggu keputusan.' : 'Langsung disetujui begitu terkirim.'));
        return;
    }
    title.textContent = total > 1 ? `Hanya tersisa ${available} dari ${total} unit.` : 'Sudah dipakai pada waktu itu.';
    list.replaceChildren(
        ...conflicts.map((c) => line(`${when(c)}: ${c.purpose}, ${c.requester}${total > 1 ? ` (${c.quantity} unit)` : ''}`)),
        ...(buffer ? [line(`Aset ini butuh jeda ${buffer} menit antar pinjaman.`)] : []),
    );
    shake(mine);
}

/** Garis waktu kecil di sekitar rentang yang dipilih. */
function drawStrip(conflicts) {
    const start = new Date(startsAt.value).getTime();
    const end = new Date(endsAt.value).getTime();
    const margin = Math.max(HOUR, (end - start) / 2);
    const from = start - margin;
    const span = end + margin - from;
    const place = (element, a, b) => {
        const left = Math.max(0, ((a - from) / span) * 100);
        const right = Math.min(100, ((b - from) / span) * 100);
        element.style.left = `${left}%`;
        element.style.width = `${Math.max(0, right - left)}%`;
    };

    busy.replaceChildren(...conflicts.map((c) => {
        const bar = document.createElement('div');
        bar.className = 'bar absolute inset-y-3';
        place(bar, new Date(c.from).getTime(), c.overdue ? Math.max(Date.now(), new Date(c.to).getTime()) : new Date(c.to).getTime());
        return bar;
    }));
    place(mine, start, end);
    scale.children[0].textContent = clock(wall(new Date(from)));
    scale.children[1].textContent = clock(wall(new Date(from + span)));
    strip.hidden = scale.hidden = false;
}

function show(message) {
    title.textContent = message;
    list.replaceChildren();
    strip.hidden = scale.hidden = true;
}

function line(text) {
    const item = document.createElement('li');
    item.textContent = text;
    return item;
}

let timer;
const later = () => {
    clearTimeout(timer);
    timer = setTimeout(check, 250);
};

asset.addEventListener('change', () => { updateFields(); check(); });
startsAt.addEventListener('input', () => { followStart(); later(); });
endsAt.addEventListener('input', () => { rememberDuration(); later(); });
quantity.addEventListener('input', later);

updateFields();
if (startsAt.value && !endsAt.value) followStart();
rememberDuration();
check();
