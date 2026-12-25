'use strict';

const panel = $('#panel');
let pharmacies = [];
let current = null;

const post = (path, body = {}) => api(path, { method: 'POST', body });
const mine = (path) => `owner/pharmacies/${current.id}/${path}`;

/* Today */

async function today() {
    const [board, { reservations }] = await Promise.all([api(mine('dashboard')), api(mine('reservations'))]);
    return [
        el('.stats', {},
            stat('coral', 'ticket', t('pickups'), board.active_reservations),
            stat('violet', 'box', t('low_stock'), board.low_stock.length),
            stat('amber', 'calendar', t('expiring_short'), board.expiring.length),
            stat('purple', 'chat', t('open_messages'), board.open_messages)),
        el('section.card', {}, el('h2', {}, t('pickups')), reservations.length
            ? table([t('col_medicine'), t('quantity'), t('col_customer'), t('total'), t('valid_until'), ''], reservations.map(pickup))
            : el('p.empty', {}, t('no_pickups'))),
        el('.columns', {},
            lineChart({ title: t('chart_units'), width: innerWidth < 900 ? 420 : 560, rows: board.daily, series: [{ key: 'units', label: t('units_word'), color: '#8f44f6' }] }),
            el('section.card', {}, el('h2', {}, t('expiring')), board.expiring.length ? board.expiring.map(expiring) : el('p.empty', {}, t('no_expiring')))),
        el('.columns', {},
            el('section.card', {}, el('h2', {}, t('low_stock')), board.low_stock.length ? board.low_stock.map((i) => el('.item', {},
                el('.item-main', {}, el('h3', {}, i.label), el('p.muted', {}, t('low_line', { n: i.available, level: i.reorder_level }))),
                el('button', { type: 'button', onclick: () => addBatch(i) }, t('add_batch')))) : el('p.empty', {}, t('no_low'))),
            el('section.card', {}, el('h2', {}, t('waiting')), board.waiting.length ? board.waiting.map((w) => el('.item', {},
                el('.item-main', {}, el('h3', {}, w.medicine)), el('span.pill', {}, t('people', { n: w.people })))) : el('p.empty', {}, t('no_waiting')))),
    ];
}

function pickup(r) {
    return [
        [el('b', {}, r.medicine), r.dispensing_type === 'prescription' && el('span.pill.limited', {}, t('prescription'))],
        r.quantity,
        [r.customer, ' ', el('a', { href: 'tel:' + r.phone, dir: 'ltr' }, r.phone ?? '')],
        money(r.quantity * r.unit_price),
        el('span.pill.available', {}, clock(r.expires_at)),
        el('.actions', {},
            el('button.primary', {
                type: 'button',
                onclick: () => formDialog({
                    title: t('hand_over'), note: `${r.medicine}، ${t('units', { n: r.quantity })}`, submit: t('hand_over'),
                    fields: [{ name: 'code', label: t('code'), help: t('code_help'), minlength: 8, maxlength: 8, dir: 'ltr', autocomplete: 'off', autocapitalize: 'characters' }],
                    onsubmit: async (values) => { await post(`owner/reservations/${r.id}/pick-up`, values); toast(t('handed_over')); open(); },
                }),
            }, t('hand_over')),
            el('button', {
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
        b.stage === 'expired' && el('button', {
            type: 'button',
            onclick: () => confirmDialog(t('dispose'), t('dispose_sure', { n: b.quantity, batch: b.batch_number }), t('dispose'), async () => {
                await post(`owner/batches/${b.batch_id}/dispose`);
                toast(t('disposed'));
                open();
            }),
        }, t('dispose')));
}

/* Stock */

async function stock() {
    const { items } = await api(mine('inventory'));
    const list = table([t('col_medicine'), t('available_n'), t('held_n'), t('shelf_n'), t('price'), t('col_state'), ''], items.map(stockItem));
    const filter = el('input', {
        type: 'search', placeholder: t('filter_stock'), 'aria-label': t('filter_stock'),
        oninput: () => list.querySelectorAll('tbody tr').forEach((row, i) => {
            row.hidden = !(items[i].name_ar + ' ' + items[i].name_en).toLowerCase().includes(filter.value.trim().toLowerCase());
        }),
    });
    return el('section.card', {},
        el('.bar', {}, filter, el('button.primary', { type: 'button', onclick: addMedicine }, t('add_medicine'))),
        items.length ? list : el('p.empty', {}, t('empty_stock')));
}

function stockItem(i) {
    return [
        [el('.name', {}, medicineArt(i.dosage_form), el('', {}, el('b', {}, i.name_ar), el('small', {}, el('bdi', {}, i.name_en)))),
            i.batches.length > 0 && el('details', {}, el('summary', {}, t('batches', { n: i.batches.length })), i.batches.map((b) => el('p.batch', {},
                el('bdi', {}, b.batch_number), el('span', {}, b.expiry_date.slice(0, 10)), el('span', {}, t('units', { n: b.quantity })),
                el('button', { type: 'button', onclick: () => countBatch(b) }, t('count')))))],
        el('b', {}, i.available), i.held, i.shelf, Number(i.price).toLocaleString('en'),
        i.hidden_because ? el('span.pill.none', { title: t('hidden_' + i.hidden_because) }, t('short_' + i.hidden_because))
            : i.available < i.reorder_level ? el('span.pill.limited', {}, t('low_stock')) : el('span.pill.available', {}, t('level_available')),
        el('.actions', {},
            el('button.primary', { type: 'button', onclick: () => sell(i) }, t('sell')),
            el('button', { type: 'button', onclick: () => addBatch(i) }, t('add_batch')),
            el('button', { type: 'button', onclick: () => editItem(i) }, t('edit_price'))),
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

async function logs() {
    const { logs: rows } = await api(mine('logs'));
    if (!rows.length) return el('p.empty', {}, t('no_logs'));
    const signed = (n) => el('bdi', { dir: 'ltr' }, n > 0 ? '+' + n : String(n));
    const color = { stock_in: 'available', dispense: 'violet', hold: 'limited', release: 'none', adjustment: 'violet', expired_disposal: 'bad' };
    return el('section.card', {}, table(['col_time', 'col_type', 'col_medicine', 'col_change', 'col_after', 'col_user', 'reason'].map((k) => t(k)), rows.map((r) => [
        dayTime(r.created_at), el('span.pill.' + color[r.type], {}, t('log_' + r.type)),
        [r.medicine, r.batch_number && el('small', {}, el('bdi', {}, r.batch_number))],
        signed(r.type === 'hold' || r.type === 'release' ? r.held_change : r.quantity_change),
        r.quantity_after ?? '', r.user ?? t('system'), r.reason ?? '',
    ])));
}

/* Messages from customers */

async function messages() {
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
    panel.replaceChildren(el('.bar', {}, el('h2', {}, t('new_pharmacy')), pharmacies.length > 0 && el('button', { type: 'button', onclick: () => refresh(current.id) }, t('back'))), pharmacyForm(null, {
        submit: t('send_review'),
        onsubmit: async (values) => { const { id } = await post('owner/pharmacies', values); toast(t('sent_review')); location.hash = 'pharmacy'; await refresh(id); },
    }));
}

/* Start */

const pages = { today, stock, logs, messages, pharmacy: async () => pharmacyPage() };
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
        el('button', { type: 'button', onclick: newPharmacy }, t('new_pharmacy')));
    choose(chosen);
}

load(panel, () => refresh().then(() => [...panel.childNodes]));
