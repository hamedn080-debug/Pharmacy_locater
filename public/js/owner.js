'use strict';

const panel = $('#panel');
let pharmacies = [];
let current = null;

const post = (path, body = {}) => api(path, { method: 'POST', body });
const mine = (path) => `owner/pharmacies/${current.id}/${path}`;

const wide = innerWidth >= 900;

/* Dashboard */

async function today() {
    setTitle(t('page_dashboard') + ' · ' + current.name_ar);
    const board = await api(mine('dashboard'));
    return [
        el('.stats', {},
            stat('violet', 'bag', t('pickups'), board.active_reservations),
            stat('amber', 'chart', t('low_stock'), board.low_stock.length),
            stat('violet2', 'calendar', t('expiring_short'), board.expiring.length),
            stat('coral', 'chat', t('open_messages'), board.open_messages)),
        el('.board', {},
            lineChart({ title: t('chart_units'), width: wide ? 640 : 420, rows: board.daily, series: [{ key: 'units', label: t('units_word'), color: '#7d2fb8' }] }),
            el('section.card.lines', {}, el('header', {}, el('h2', {}, t('expiring'))), board.expiring.length ? board.expiring.map(expiring) : el('p.empty', {}, t('no_expiring')))),
        el('.board', {},
            feed(t('low_stock'), t('available_n'), board.low_stock.map((i, k) => ({ icon: 'box', color: ['coral', 'violet'][k % 2], title: i.label, sub: t('reorder_level') + ' ' + i.reorder_level, side: i.available })), t('no_low')),
            feed(t('waiting'), t('people_short'), board.waiting.map((w, k) => ({ icon: 'user', color: ['violet', 'coral'][k % 2], title: w.medicine, sub: t('waiting_sub'), side: w.people })), t('no_waiting'))),
    ];
}

/* Reservations */

const bookings = async () => {
    setTitle(t('page_bookings'));
    return tablePage({
        choices: { label: t('m_dispensing'), options: [{ value: '', label: t('all') }, { value: 'otc', label: t('otc') }, { value: 'prescription', label: t('prescription') }] },
        search: t('find_booking'),
        action: { label: t('refresh'), run: (reload) => reload() },
        load: async (text, kind) => {
            const { reservations } = await api(mine('reservations'));
            if (!reservations.length) return t('no_pickups');
            const rows = matching(reservations, text, 'medicine', 'customer', 'phone').filter((r) => !kind || r.dispensing_type === kind);
            return rows.length ? { heads: [t('col_medicine'), t('col_customer'), t('f_phone'), t('quantity'), t('total_short'), t('valid_until'), t('col_state'), ''], rows: rows.map(pickup) } : t('no_match');
        },
    });
};

function pickup(r) {
    return [
        nameCell(r.medicine, t('until', { time: clock(r.expires_at) })),
        r.customer, el('a', { href: 'tel:' + r.phone, dir: 'ltr' }, r.phone ?? ''), r.quantity, money(r.quantity * r.unit_price), clock(r.expires_at),
        r.dispensing_type === 'prescription' ? el('span.pill.limited', {}, t('prescription')) : el('span.pill.available', {}, t('status_active')),
        el('.acts', {},
            el('button.act.violet', {
                type: 'button',
                onclick: () => formDialog({
                    title: t('hand_over'), note: `${r.medicine}، ${t('units', { n: r.quantity })}`, submit: t('hand_over'),
                    fields: [{ name: 'code', label: t('code'), help: t('code_help'), minlength: 8, maxlength: 8, dir: 'ltr', autocomplete: 'off', autocapitalize: 'characters' }],
                    onsubmit: async (values) => { await post(`owner/reservations/${r.id}/pick-up`, values); toast(t('handed_over')); open(); },
                }),
            }, t('hand_over_short')),
            el('button.act.coral', {
                type: 'button',
                onclick: () => formDialog({
                    title: t('refuse_title'), submit: t('refuse_title'), danger: true,
                    fields: [{ name: 'reason', label: t('reason_customer'), minlength: 3, maxlength: 255 }],
                    onsubmit: async (values) => { await post(`owner/reservations/${r.id}/cancel`, values); toast(t('cancelled_ok')); open(); },
                }),
            }, t('refuse'))),
    ];
}

function expiring(b) {
    const text = b.days_left < 0 ? t('expired_since', { n: -b.days_left }) : b.days_left === 0 ? t('expires_today') : t('expires_in', { n: b.days_left });
    return el('.item', {},
        el('.item-main', {}, el('h3', {}, b.label), el('p.muted', {}, el('bdi', {}, b.batch_number), '، ', t('units', { n: b.quantity })),
            el('span.pill.' + (b.stage === 'expired' ? 'bad' : 'limited'), {}, text)),
        b.stage === 'expired' && el('button.act.coral', {
            type: 'button',
            onclick: () => confirmDialog(t('dispose'), t('dispose_sure', { n: b.quantity, batch: b.batch_number }), t('dispose'), async () => {
                await post(`owner/batches/${b.batch_id}/dispose`);
                toast(t('disposed'));
                open();
            }),
        }, t('dispose')));
}

/* Stock */

const HIDDEN = { expired: 'bad', out_of_stock: 'bad', medicine_inactive: 'none', pharmacy_not_approved: 'none', pharmacy_closed: 'none' };
const isLow = (i) => !i.hidden_because && i.available < i.reorder_level;

const stock = async () => {
    setTitle(t('page_stock'));
    return tablePage({
        choices: { label: t('col_state'), options: [{ value: '', label: t('all') }, { value: 'ok', label: t('level_available') }, { value: 'low', label: t('low_stock') }, { value: 'hidden', label: t('not_visible') }] },
        search: t('filter_stock'),
        action: { label: t('add_medicine'), run: addMedicine },
        load: async (text, state) => {
            const { items } = await api(mine('inventory'));
            if (!items.length) return t('empty_stock');
            const rows = matching(items, text, 'name_ar', 'name_en').filter((i) => !state || state === (i.hidden_because ? 'hidden' : isLow(i) ? 'low' : 'ok'));
            return rows.length ? { heads: [t('col_medicine'), t('available_n'), t('held_n'), t('shelf_n'), t('price'), t('col_state'), ''], rows: rows.map(stockItem) } : t('no_match');
        },
    });
};

function stockItem(i) {
    return [
        nameCell(i.name_ar, el('bdi', {}, i.name_en), i.batches.length > 0 && el('details', {}, el('summary', {}, t('batches', { n: i.batches.length })), i.batches.map((b) => el('p.batch', {},
            el('bdi', {}, b.batch_number), el('span', {}, b.expiry_date.slice(0, 10)), el('span', {}, t('units', { n: b.quantity })),
            el('button.link', { type: 'button', onclick: () => countBatch(b) }, t('count')))))),
        i.available, i.held, i.shelf, Number(i.price).toLocaleString('en'),
        i.hidden_because ? el('span.pill.' + HIDDEN[i.hidden_because], { title: t('hidden_' + i.hidden_because) }, t('short_' + i.hidden_because))
            : el('span.pill.' + (isLow(i) ? 'limited' : 'available'), {}, t(isLow(i) ? 'low_stock' : 'level_available')),
        el('.acts', {},
            el('button.act.violet', { type: 'button', onclick: () => sell(i) }, t('sell')),
            el('button.act.coral', { type: 'button', onclick: () => addBatch(i) }, t('add_batch')),
            el('button.act.plain', { type: 'button', onclick: () => editItem(i) }, t('price_short'))),
    ];
}

const priceFields = (item = {}) => [
    { name: 'price', label: t('price'), type: 'number', min: 1, step: '0.01', inputmode: 'decimal', value: item.price },
    { name: 'reorder_level', label: t('reorder_level'), type: 'number', min: 0, inputmode: 'numeric', value: item.reorder_level ?? 5, help: t('reorder_help') },
];

function addMedicine() {
    const found = el('.list', { 'aria-live': 'polite' });
    let timer;
    const box = dialog(t('add_medicine'), el('label', {}, t('pick_medicine'), el('input', {
        type: 'search', autofocus: true,
        oninput: (event) => {
            clearTimeout(timer);
            const term = event.target.value.trim();
            if (term.length < 2) { found.replaceChildren(); return; }
            timer = setTimeout(() => load(found, async () => {
                const { medicines } = await api('owner/catalogue?q=' + encodeURIComponent(term));
                return medicines.length ? medicines.map((m) => el('button.row', { type: 'button', onclick: () => { box.close(); priceOf(m); } }, m.name, m.pack ? '، ' + m.pack : ''))
                    : el('p.empty', {}, t('not_in_catalogue'));
            }), 300);
        },
    })), found);
}

function priceOf(medicine) {
    formDialog({
        title: medicine.name, fields: priceFields(),
        onsubmit: async (values) => {
            const { id } = await post(mine('inventory'), { medicine_id: medicine.id, ...values });
            open();
            addBatch({ offer_id: id, label: medicine.name });         // an item without stock is not visible yet
        },
    });
}

function editItem(i) {
    formDialog({
        title: i.label, fields: priceFields(i),
        onsubmit: async (values) => { await api('owner/inventory/' + i.offer_id, { method: 'PUT', body: values }); toast(t('saved')); open(); },
    });
}

function addBatch(i) {
    formDialog({
        title: t('add_batch_title', { medicine: i.label }),
        fields: [
            { name: 'batch_number', label: t('batch_number'), maxlength: 50, dir: 'ltr', autocomplete: 'off' },
            { name: 'expiry_date', label: t('expiry_date'), type: 'date' },
            { name: 'quantity', label: t('quantity'), type: 'number', min: 1, inputmode: 'numeric' },
        ],
        onsubmit: async (values) => {
            const { notified } = await post(`owner/inventory/${i.offer_id}/batches`, values);
            toast(notified ? t('batch_added_n', { n: notified }) : t('batch_added'));
            open();
        },
    });
}

function sell(i) {
    formDialog({
        title: t('sell_title', { medicine: i.label }), note: t('sell_help'), submit: t('sell'),
        fields: [{ name: 'quantity', label: t('quantity'), type: 'number', min: 1, value: 1, inputmode: 'numeric', help: `${t('available_n')} ${i.available}` }],
        onsubmit: async (values) => { await post(`owner/inventory/${i.offer_id}/dispense`, values); toast(t('sold')); open(); },
    });
}

function countBatch(b) {
    formDialog({
        title: t('count_title', { batch: b.batch_number }),
        fields: [
            { name: 'quantity', label: t('counted'), type: 'number', min: 0, value: b.quantity, inputmode: 'numeric' },
            { name: 'reason', label: t('reason'), minlength: 3, maxlength: 255 },
        ],
        onsubmit: async (values) => { await post(`owner/batches/${b.id}/adjust`, values); toast(t('count_done')); open(); },
    });
}

/* Audit log */

const LOG = { stock_in: 'available', dispense: 'violet', hold: 'limited', release: 'none', adjustment: 'limited', expired_disposal: 'bad' };

const logs = async () => {
    setTitle(t('page_logs'));
    return tablePage({
        choices: { label: t('col_type'), options: [{ value: '', label: t('all') }, ...Object.keys(LOG).map((k) => ({ value: k, label: t('log_' + k) }))] },
        search: t('find_log'),
        action: { label: t('refresh'), run: (reload) => reload() },
        load: async (text, type) => {
            const { logs: all } = await api(mine('logs'));
            if (!all.length) return t('no_logs');
            const rows = matching(all, text, 'medicine', 'batch_number', 'user', 'reason').filter((r) => !type || r.type === type);
            const signed = (n) => el('bdi', { dir: 'ltr' }, n > 0 ? '+' + n : String(n));
            return rows.length ? {
                heads: ['col_medicine', 'col_time', 'col_change', 'col_after', 'col_user', 'reason', 'col_type'].map((k) => t(k)),
                rows: rows.map((r) => [
                    nameCell(r.medicine, r.batch_number && el('bdi', {}, r.batch_number)), dayTime(r.created_at),
                    signed(r.type === 'hold' || r.type === 'release' ? r.held_change : r.quantity_change),
                    r.quantity_after ?? '', r.user ?? t('system'), r.reason ?? '', el('span.pill.' + LOG[r.type], {}, t('log_' + r.type)),
                ]),
            } : t('no_match');
        },
    });
};

/* Messages from customers */

async function messages() {
    setTitle(t('page_messages'));
    const { interactions } = await api(mine('interactions'));
    return interactions.length ? interactions.map((m) => el('.item', {},
        el('.item-main', {},
            el('h3', {}, m.subject, ' ', el('span.pill' + (m.type === 'complaint' ? '.limited' : ''), {}, t('type_' + m.type)), ' ', el('span.pill.' + (m.status === 'open' ? 'violet' : 'none'), {}, t('status_' + m.status))),
            m.notes && el('p', {}, m.notes),
            el('p.muted', {}, m.customer, '، ', el('a', { href: 'tel:' + (m.phone ?? ''), dir: 'ltr' }, m.phone ?? ''), '، ', dayTime(m.created_at))),
        el('button', {
            type: 'button',
            onclick: (event) => run(event.currentTarget, async () => {
                await api('owner/interactions/' + m.id, { method: 'PUT', body: { status: m.status === 'open' ? 'closed' : 'open' } });
                open();
            }),
        }, t(m.status === 'open' ? 'done' : 'reopen')))) : el('p.empty', {}, t('no_messages'));
}

/* Pharmacy data and hours */

function pharmacyForm(p, { submit, onsubmit }) {
    const city = PC.cities.find((c) => c.value === p?.city_id) ?? PC.cities[0];
    const error = el('p.form-error', { role: 'alert', hidden: true });
    const button = el('button.primary', {}, submit);
    const map = el('.map-small');
    const form = el('form.card', {},
        el('.columns', {},
            field({ name: 'name_ar', label: t('f_name'), value: p?.name_ar, maxlength: 150 }),
            !p && field({ name: 'license_number', label: t('f_license'), maxlength: 60, dir: 'ltr' }),
            field({ name: 'city_id', label: t('f_city'), options: PC.cities, value: city.value }),
            field({ name: 'phone', label: t('f_phone'), type: 'tel', value: p?.phone, dir: 'ltr' }),
            field({ name: 'whatsapp', label: t('f_whatsapp'), type: 'tel', value: p?.whatsapp, required: false, dir: 'ltr' }),
            p && field({ name: 'operational_status', label: t('f_status'), value: p.operational_status, options: ['operating', 'temporarily_closed'].map((v) => ({ value: v, label: t(v) })) })),
        field({ name: 'address_ar', label: t('f_address'), value: p?.address_ar, maxlength: 255 }),
        el('p.hint', {}, t('location_help')),
        map,
        el('.columns', {},
            field({ name: 'latitude', label: t('f_lat'), type: 'number', step: 'any', value: p?.latitude, dir: 'ltr' }),
            field({ name: 'longitude', label: t('f_lng'), type: 'number', step: 'any', value: p?.longitude, dir: 'ltr' })),
        el('button', {
            type: 'button',
            onclick: () => navigator.geolocation?.getCurrentPosition(({ coords }) => place(coords.latitude, coords.longitude, true), () => toast(t('location_denied'), 'bad'), { enableHighAccuracy: true, timeout: 15000 }),
        }, t('use_my_location')),
        error, el('.actions', {}, button));
    let view = null;
    let pin = null;
    const place = (lat, lng, move = false) => {
        form.elements.latitude.value = Number(lat).toFixed(6);
        form.elements.longitude.value = Number(lng).toFixed(6);
        if (!view) return;
        pin?.remove();
        pin = PharmaMap.pin({ lat, lng, text: '＋', kind: 'plain', title: form.elements.name_ar.value }).addTo(view);
        if (move) view.setView([lat, lng], 16);
    };
    form.elements.city_id.addEventListener('change', (event) => {
        const c = PC.cities.find((x) => x.value === Number(event.target.value));
        view?.setView([c.lat, c.lng], 12);
    });
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        error.hidden = true;
        button.disabled = true;
        onsubmit(formValues(form)).catch((problem) => { error.textContent = problem.message; error.hidden = false; }).finally(() => { button.disabled = false; });
    });
    setTimeout(() => {                                   // the map needs its place on the page first
        view = PharmaMap.create(map, { lat: p?.latitude ?? city.lat, lng: p?.longitude ?? city.lng, zoom: p ? 15 : 12 });
        view?.on('click', ({ latlng }) => place(latlng.lat, latlng.lng));
        if (p) place(p.latitude, p.longitude);
    });
    return form;
}

function hoursForm(p) {
    const rows = el('.hours');
    const row = (day, from = '08:00', to = '22:00') => el('.period', { 'data-day': day },
        el('input', { type: 'time', 'aria-label': t('opens'), value: from, required: true }), el('span', {}, t('closes')),
        el('input', { type: 'time', 'aria-label': t('closes'), value: to, required: true }),
        el('button.round', { type: 'button', 'aria-label': t('remove'), onclick: (event) => event.currentTarget.parentNode.remove() }, icon('close')));
    PC.t.days.forEach((name, day) => {
        const list = el('.periods', {}, p.hours.filter((h) => h.day_of_week === day).map((h) => row(day, h.opens_at.slice(0, 5), h.closes_at.slice(0, 5))));
        rows.append(el('.opening-day', {}, el('b', {}, name), list, el('button', { type: 'button', onclick: () => list.append(row(day)) }, t('add_period'))));
    });
    const always = el('input', { type: 'checkbox', onchange: () => { rows.hidden = always.checked; } });
    always.checked = p.is_24h;
    rows.hidden = p.is_24h;
    const button = el('button.primary', {}, t('save'));
    return el('form.card', {
        onsubmit: (event) => {
            event.preventDefault();
            run(button, async () => {
                const hours = always.checked ? [] : [...rows.querySelectorAll('.period')].map((r) => {
                    const [opens, closes] = r.querySelectorAll('input');
                    return { day_of_week: Number(r.dataset.day), opens_at: opens.value, closes_at: closes.value };
                });
                await api(mine('hours'), { method: 'PUT', body: { is_24h: always.checked, hours } });
                toast(t('saved'));
                await refresh(current.id);
            });
        },
    }, el('h2', {}, t('opening')), el('label.check', {}, always, ' ', t('is_24h')), el('p.hint', {}, t('midnight_note')), rows, el('.actions', {}, button));
}

function pharmacyPage() {
    setTitle(t('page_pharmacy'));
    return [
        pharmacyForm(current, {
            submit: t('save'),
            onsubmit: async (values) => { await api('owner/pharmacies/' + current.id, { method: 'PUT', body: values }); toast(t('saved')); await refresh(current.id); },
        }),
        hoursForm(current),
    ];
}

function newPharmacy() {
    $('#banner').replaceChildren();
    setTitle(t('new_pharmacy'));
    panel.replaceChildren(pharmacies.length > 0 ? el('p', {}, el('button', { type: 'button', onclick: () => refresh(current.id) }, t('back'))) : '', pharmacyForm(null, {
        submit: t('send_review'),
        onsubmit: async (values) => { const { id } = await post('owner/pharmacies', values); toast(t('sent_review')); location.hash = 'pharmacy'; await refresh(id); },
    }));
}

/* Start */

const pages = { today, bookings, stock, logs, messages, pharmacy: async () => pharmacyPage() };
const open = tabs((name) => load(panel, pages[name]));

function choose(pharmacy) {
    current = pharmacy;
    const text = current.review_status !== 'approved' ? t('review_' + current.review_status)
        : current.operational_status !== 'operating' ? t('closed_banner') : null;
    $('#banner').replaceChildren(...(text ? [el('p.notice', {}, text)] : []));
    open();
}

async function refresh(id = null) {
    ({ pharmacies } = await api('owner/pharmacies'));
    if (!pharmacies.length) {
        $('#tabs').inert = true;
        newPharmacy();
        panel.prepend(el('p.empty', {}, t('no_pharmacy')));
        return;
    }
    $('#tabs').inert = false;
    const chosen = pharmacies.find((p) => p.id === id) ?? pharmacies[0];
    $('#picker').replaceChildren(
        el('select', { 'aria-label': t('f_name'), onchange: (event) => choose(pharmacies.find((p) => p.id === Number(event.target.value))) },
            pharmacies.map((p) => el('option', { value: p.id, selected: p.id === chosen.id }, p.name_ar))),
        el('button.act.violet', { type: 'button', onclick: newPharmacy }, t('new_pharmacy')));
    choose(chosen);
}

load(panel, () => refresh().then(() => [...panel.childNodes]));
