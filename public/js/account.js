'use strict';

const boxes = { reservations: $('#reservations'), requests: $('#requests'), notifications: $('#notifications') };

function reservation(r) {
    const active = r.status === 'active';
    return el('.item', {},
        el('.item-main', {},
            el('h3', {}, r.medicine, ' ', el('span.tag.' + r.status, {}, t('status_' + r.status))),
            el('p.muted', {}, r.pharmacy, '، ', t('units', { n: r.quantity }), '، ', money(r.quantity * r.unit_price)),
            active && el('p.code', { dir: 'ltr' }, r.code),
            active && el('p', {}, t('show_code'), ' ', t('until', { time: clock(r.expires_at) })),
            active && r.dispensing_type === 'prescription' && el('p.notice', {}, t('prescription_note')),
            active && el('.actions', {},
                el('a.button', { href: 'tel:' + r.phone }, t('call')),
                el('a.button', { href: directionsUrl(r), target: '_blank', rel: 'noopener' }, t('directions')),
                el('button', {
                    type: 'button',
                    onclick: () => confirmDialog(t('cancel_reservation'), t('cancel_sure'), t('cancel_reservation'), async () => {
                        await api('reservations/' + r.id, { method: 'DELETE' });
                        toast(t('cancelled_ok'));
                        showReservations();
                    }),
                }, t('cancel_reservation')))));
}

const showReservations = () => load(boxes.reservations, async () => {
    const { reservations } = await api('reservations');
    return reservations.length ? reservations.map(reservation) : el('p.empty', {}, t('no_reservations'));
});

const showRequests = () => load(boxes.requests, async () => {
    const { requests } = await api('availability-requests');
    return requests.length ? requests.map((r) => el('.item', {},
        el('.item-main', {}, el('h3', {}, r.medicine, ' ', el('span.tag', {}, t('request_' + r.status))), el('p.muted', {}, r.city)),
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
            onclick: (event) => run(event.currentTarget, async () => { await api('notifications/read', { method: 'POST' }); $('#unread').hidden = true; showNotifications(); }),
        }, t('mark_read')),
        ...notifications.map((n) => el('a.item' + (n.read ? '' : '.unread'), { href: n.url },
            el('.item-main', {}, el('h3', {}, n.title), el('p', {}, n.body)), el('small.muted', {}, ago(n.at)))),
    ];
});

if (boxes.reservations) { showReservations(); showRequests(); }
showNotifications();
