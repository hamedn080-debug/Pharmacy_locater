'use strict';

const boxes = { reservations: $('#reservations'), requests: $('#requests'), notifications: $('#notifications') };
let mine = [];

/* ---------- Lists ---------- */

const KIND = { active: 'available', picked_up: 'violet', cancelled: 'none', expired: 'none' };

/** The same card as in the search, with the state of the reservation instead of the stock. */
const reservationCard = (r) => el('article.offer', {},
    el('img', { src: '/img/store.svg', alt: '', width: 68, height: 68 }),
    el('.offer-text', {}, el('h3', {}, r.status === 'active' ? el('a.cover', { href: '#r' + r.id }, r.pharmacy) : r.pharmacy), el('p', {}, r.medicine), el('p', {}, t('units', { n: r.quantity }), '، ', dayTime(r.expires_at))),
    el('.offer-foot', {}, el('strong.price', {}, money(r.quantity * r.unit_price)), el('span.pill.' + KIND[r.status], {}, t('status_' + r.status))));

const showReservations = () => load(boxes.reservations, async () => {
    mine = (await api('reservations')).reservations.sort((a, b) => (b.status === 'active') - (a.status === 'active'));
    openTicket();
    return mine.length ? el('.cards', {}, mine.map(reservationCard)) : el('p.empty', {}, t('no_reservations'));
});

const showRequests = () => load(boxes.requests, async () => {
    const { requests } = await api('availability-requests');
    return requests.length ? requests.map((r) => el('.item', {},
        el('.item-main', {}, el('h3', {}, r.medicine), el('p.muted', {}, r.city)), el('span.pill.' + (r.status === 'open' ? 'limited' : 'available'), {}, t('request_' + r.status)),
        el('button', {
            type: 'button',
            onclick: (event) => run(event.currentTarget, async () => { await api('availability-requests/' + r.id, { method: 'DELETE' }); showRequests(); }),
        }, t('remove')))) : el('p.empty', {}, t('no_requests'));
});

const showNotifications = () => load(boxes.notifications, async () => {
    const { notifications, unread } = await api('notifications');
    if (!notifications.length) return el('p.empty', {}, t('no_notifications'));
    return [
        unread > 0 && el('button', {
            type: 'button',
            onclick: (event) => run(event.currentTarget, async () => {
                await api('notifications/read', { method: 'POST' });
                document.querySelectorAll('[data-unread]').forEach((node) => { node.hidden = true; });
                showNotifications();
            }),
        }, t('mark_read')),
        ...notifications.map((n) => el('a.item' + (n.read ? '' : '.unread'), { href: n.url },
            el('.item-main', {}, el('h3', {}, n.title), el('p.muted', {}, n.body)), el('small', {}, ago(n.at)))),
    ];
});

/* ---------- Details of one active reservation: /account#r12 ---------- */

function remaining(until) {
    const minutes = Math.max(0, Math.ceil((toDate(until) - Date.now()) / 60000));
    return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
}

function openTicket() {
    const r = mine.find((x) => x.status === 'active' && location.hash === '#r' + x.id);
    $('#lists').hidden = Boolean(r);
    $('#ticket').hidden = !r;
    document.body.classList.toggle('viewing', Boolean(r));
    if (!r) {
        showHeading(null);
        return;
    }
    showHeading(t('ticket_title'), () => { location.hash = 'reservations'; });
    const step = (name, text, state) => el('li.' + state, {}, el('span', {}, icon(name)), text);
    const part = (top, small, bold) => el('', {}, top, el('small', {}, small), el('b', {}, bold));
    $('#ticket').replaceChildren(
        el('section.block', {},
            el('.ticket-head', {}, el('img', { src: '/img/store.svg', alt: '', width: 72, height: 72 }), el('', {}, el('h2', {}, r.pharmacy), el('p', {}, r.medicine), el('p', {}, r.address))),
            el('.ticket-code', {}, barcode(r.code), el('p', { dir: 'ltr' }, r.code), el('small', {}, t('show_code'))),
            el('.trio', {},
                part(icon('box'), t('quantity'), t('units', { n: r.quantity })),
                part(el('strong', { 'data-until': r.expires_at }, remaining(r.expires_at)), t('time_left'), t('hour_minute')),
                part(icon('shield'), t('valid_until'), clock(r.expires_at)))),
        el('section.block', {}, el('h2', {}, t('ticket_state')), el('ol.steps', {},
            step('ticket', t('step_reserved'), 'done'), step('bell', t('step_told'), 'done'), step('box', t('step_kept'), 'done'), step('route', t('step_go'), 'next'), step('check', t('step_collect'), 'todo'))),
        r.dispensing_type === 'prescription' ? el('p.notice', {}, t('prescription_note')) : '',
        el('section.block', {}, el('h2', {}, t('ticket_sum')), el('dl.sum', {},
            el('dt', {}, t('unit_price')), el('dd', {}, money(r.unit_price)), el('dt', {}, t('total')), el('dd', {}, money(r.quantity * r.unit_price)))),
        el('a.button.primary.wide', { href: directionsUrl(r), target: '_blank', rel: 'noopener' }, t('go_collect')),
        el('.actions.even', {},
            el('a.button', { href: 'tel:' + r.phone }, icon('phone'), t('call')),
            el('button', {
                type: 'button',
                onclick: () => confirmDialog(t('cancel_reservation'), t('cancel_sure'), t('cancel_reservation'), async () => {
                    await api('reservations/' + r.id, { method: 'DELETE' });
                    toast(t('cancelled_ok'));
                    location.hash = 'reservations';
                    showReservations();
                }),
            }, icon('close'), t('cancel_reservation'))),
    );
    scrollTo({ top: 0 });
}

setInterval(() => document.querySelectorAll('[data-until]').forEach((node) => { node.textContent = remaining(node.dataset.until); }), 20000);
addEventListener('hashchange', openTicket);

if (boxes.reservations) { showReservations(); showRequests(); }
showNotifications();
if (location.hash && !/^#r\d+$/.test(location.hash)) $(location.hash)?.scrollIntoView();
