'use strict';

const boxes = { reservations: $('#reservations'), requests: $('#requests'), notifications: $('#notifications') };

function remaining(r) {
    const minutes = Math.max(0, Math.ceil((toDate(r.expires_at) - Date.now()) / 60000));
    return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
}

/** An active hold looks like a ticket: the code, the time left, the steps and the total. */
function ticket(r) {
    const clockNode = el('b', { 'data-until': r.expires_at }, remaining(r));
    const step = (name, label, done) => el('li' + (done ? '.done' : ''), {}, el('span', {}, icon(name)), label);
    return el('article.ticket', {},
        el('header', {}, medicineArt(r.dosage_form), el('', {}, el('h3', {}, r.medicine), el('p.muted', {}, r.pharmacy)), el('span.pill.available', {}, t('status_active'))),
        el('.barcode', {}, barcode(r.code)),
        el('p.code', { dir: 'ltr' }, r.code),
        el('p.muted.center', {}, t('show_code')),
        el('.trio', {},
            el('', {}, icon('box'), el('b', {}, r.quantity), el('small', {}, t('quantity'))),
            el('', {}, icon('clock'), clockNode, el('small', {}, t('time_left'))),
            el('', {}, icon('calendar'), el('b', {}, clock(r.expires_at)), el('small', {}, t('valid_until')))),
        el('ol.steps', {}, step('ticket', t('step_reserved'), true), step('store', t('step_kept'), true), step('check', t('step_collect'), false)),
        r.dispensing_type === 'prescription' && el('p.notice', {}, t('prescription_note')),
        el('dl.sum', {}, el('dt', {}, t('unit_price')), el('dd', {}, money(r.unit_price)), el('dt', {}, t('total')), el('dd', {}, money(r.quantity * r.unit_price))),
        el('a.button.primary.wide', { href: directionsUrl(r), target: '_blank', rel: 'noopener' }, t('directions')),
        el('.actions', {},
            el('a.button', { href: 'tel:' + r.phone }, t('call')),
            el('button', {
                type: 'button',
                onclick: () => confirmDialog(t('cancel_reservation'), t('cancel_sure'), t('cancel_reservation'), async () => {
                    await api('reservations/' + r.id, { method: 'DELETE' });
                    toast(t('cancelled_ok'));
                    showReservations();
                }),
            }, t('cancel_reservation'))));
}

const old = (r) => el('.item', {}, medicineArt(r.dosage_form),
    el('.item-main', {}, el('h3', {}, r.medicine), el('p.muted', {}, r.pharmacy, '، ', t('units', { n: r.quantity }), '، ', money(r.quantity * r.unit_price))),
    el('span.pill.' + (r.status === 'picked_up' ? 'available' : 'none'), {}, t('status_' + r.status)));

setInterval(() => document.querySelectorAll('[data-until]').forEach((node) => { node.textContent = remaining({ expires_at: node.dataset.until }); }), 20000);

const showReservations = () => load(boxes.reservations, async () => {
    const { reservations } = await api('reservations');
    if (!reservations.length) return el('p.empty', {}, t('no_reservations'));
    const active = reservations.filter((r) => r.status === 'active');
    return [active.length > 0 && el('.tickets', {}, active.map(ticket)), ...reservations.filter((r) => r.status !== 'active').map(old)];
});

const showRequests = () => load(boxes.requests, async () => {
    const { requests } = await api('availability-requests');
    return requests.length ? requests.map((r) => el('.item', {},
        el('.item-main', {}, el('h3', {}, r.medicine, ' ', el('span.pill', {}, t('request_' + r.status))), el('p.muted', {}, r.city)),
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
            onclick: (event) => run(event.currentTarget, async () => { await api('notifications/read', { method: 'POST' }); document.querySelectorAll('[data-unread]').forEach((node) => { node.hidden = true; }); showNotifications(); }),
        }, t('mark_read')),
        ...notifications.map((n) => el('a.item' + (n.read ? '' : '.unread'), { href: n.url },
            el('.item-main', {}, el('h3', {}, n.title), el('p', {}, n.body)), el('small.muted', {}, ago(n.at)))),
    ];
});

if (boxes.reservations) { showReservations(); showRequests(); }
showNotifications();
if (location.hash) $(location.hash)?.scrollIntoView();
