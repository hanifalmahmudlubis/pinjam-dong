import { Calendar } from 'fullcalendar';
import dayGridPlugin from 'fullcalendar/daygrid';
import timeGridPlugin from 'fullcalendar/timegrid';
import listPlugin from 'fullcalendar/list';
import interactionPlugin from 'fullcalendar/interaction';
import theme from 'fullcalendar/themes/breezy';
import id from 'fullcalendar/locales/id';
import 'fullcalendar/skeleton.css';
import 'fullcalendar/themes/breezy/theme.css';
import 'fullcalendar/themes/breezy/palettes/indigo.css';
import { gsap, motion } from './motion';

const element = document.getElementById('calendar');
const filter = document.getElementById('calendar-filter');
const error = document.getElementById('calendar-error');
const colors = { room: '#0b7a75', vehicle: '#c3272f', tool: '#9a5b00' };
const narrow = window.matchMedia('(max-width: 640px)').matches;

// Jam kantor dari server: jam atau zona waktu perangkat bisa berbeda.
const officeOffset = new Date(element.dataset.now) - Date.now();
const officeNow = () => new Date(Date.now() + officeOffset);
const startOfToday = () => new Date(officeNow().setHours(0, 0, 0, 0));

const calendar = new Calendar(element, {
    plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin, theme],
    locale: id,
    initialView: narrow ? 'listWeek' : 'timeGridWeek',
    headerToolbar: narrow
        ? { start: 'prev,next', center: 'title', end: 'listWeek,timeGridDay,dayGridMonth' }
        : { start: 'prev,next today', center: 'title', end: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
    // Seluruh hari bisa digulir supaya pinjaman malam tetap terlihat.
    height: narrow ? 620 : 760,
    scrollTime: '06:30',
    now: officeNow,
    nowIndicator: true,
    allDaySlot: false,
    slotEventOverlap: false,
    todayText: 'Hari ini',
    dayMaxEvents: 3,
    selectable: true,
    selectMirror: true,
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    slotHeaderFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
    events: {
        url: element.dataset.events,
        extraParams: () => Object.fromEntries([...new FormData(filter)].filter(([, value]) => value)),
        failure: () => (error.hidden = false),
        success: () => {
            error.hidden = true;
        },
    },
    eventDataTransform: (event) => ({
        ...event,
        title: `${event.title}: ${event.extendedProps.purpose}`,
        color: colors[event.extendedProps.type],
        contrastColor: '#ffffff',
    }),
    eventClass: ({ event }) => `event-${event.extendedProps.status}`,
    eventDidMount: ({ el, event }) => {
        const { requester, statusLabel } = event.extendedProps;
        el.style.outlineColor = event.color;
        el.title = `${event.title}\n${requester}, ${statusLabel}`;
    },
    selectAllow: ({ start, allDay }) => start >= (allDay ? startOfToday() : officeNow()),
    select: ({ start, end, allDay, view }) => {
        // Di tampilan bulan yang dipilih adalah tanggal, jadi jamnya diisi jam kerja.
        const from = new Date(start);
        const to = new Date(end);
        if (allDay || view.type.startsWith('dayGrid')) {
            from.setHours(9, 0);
            to.setDate(to.getDate() - 1);
            to.setHours(10, 0);
            // Hari ini setelah jam 9: mulai dari jam berikutnya.
            if (from < officeNow()) {
                const next = officeNow();
                from.setHours(next.getHours() + 1, 0);
                if (to <= from) to.setTime(from.getTime() + 3_600_000);
            }
        }
        const query = new URLSearchParams({ starts_at: wall(from), ends_at: wall(to) });
        const asset = filter.elements.asset_id.value;
        if (asset) query.set('asset_id', asset);
        window.location.assign(`${element.dataset.create}?${query}`);
    },
    datesSet: () => motion(() => {
        // fromTo, bukan from: tampilan bisa berganti lagi sebelum animasi sebelumnya selesai.
        gsap.fromTo(element, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.3, ease: 'power2.out', overwrite: true, clearProps: 'opacity,transform' });
    }),
});
calendar.render();

/** Jam dinding tanpa offset, format datetime-local. */
function wall(date) {
    const pad = (number) => String(number).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

const select = filter.elements.asset_id;
filter.addEventListener('submit', (event) => event.preventDefault());
filter.addEventListener('change', (event) => {
    const type = new FormData(filter).get('type');
    if (event.target.name === 'type') {
        for (const option of select.options) option.hidden = Boolean(type && option.value && option.dataset.type !== type);
        if (select.selectedOptions[0].hidden) select.value = '';
    }
    calendar.refetchEvents();
});
