'use strict';

const form = $('#search');
const results = $('#results');
const detail = $('#detail');
const state = { point: null, map: null, layer: null, route: null, dot: null, points: [], request: null, lastTerm: '', open: null };

/* ---------- Search ---------- */

function query() {
    const data = new FormData(form);
    const params = new URLSearchParams();
    for (const [key, value] of data) if (value !== '') params.set(key, value);
    if (!data.has('available_only')) params.set('available_only', '0');
    if (state.point) {
        params.set('lat', state.point.lat);
        params.set('lng', state.point.lng);
    }
    return params;
}

async function search() {
    const params = query();
    const term = (params.get('q') ?? '').trim();
    state.request?.abort();
    state.request = new AbortController();
    const { signal } = state.request;

    if (term.length < 2) {
        params.delete('q');
        history.replaceState(null, '', '/' + location.hash);
        await load(results, async () => {
            const data = await api('nearby?' + params, { signal });
            drawPins(data, true);
            return data.offers.length
                ? [el('h2', {}, t('nearest')), carousel(data.offers, data)]
                : el('p.empty', {}, t('none_open'));
        });
        return;
    }
    if (term === state.lastTerm) params.set('refine', '1');     // same question, other filters
    history.replaceState(null, '', '/?q=' + encodeURIComponent(term) + location.hash);
    await load(results, async () => {
        const data = await api('search?' + params, { signal });
        state.lastTerm = term;
        drawPins(data);
        return render(data, term);
    });
}

function render(data, term) {
    if (data.did_you_mean.length) {
        return el('.empty', {}, el('p', {}, t('did_you_mean', { q: term })),
            el('.actions', {}, data.did_you_mean.map((name) => el('button.chip.violet', { type: 'button', onclick: () => ask(name) }, name))));
    }
    if (!data.medicines.length) return el('p.empty', {}, t('nothing_known', { q: term }));

    const block = (medicine, alternative = false) => {
        const offers = data.offers.filter((o) => o.medicine_id === medicine.id);
        if (alternative && !offers.length) return null;            // an alternative nobody has is no help
        return el('article.medicine', {}, el('h2', {}, medicine.name_ar, ' ', el('small', {}, el('bdi', {}, medicine.name_en), offers.length ? '، ' + t('found', { n: offers.length }) : '')),
            offers.length ? carousel(offers, data) : nothing(medicine));
    };
    const alternatives = data.alternatives.map((m) => block(m, true)).filter(Boolean);

    return [
        ...data.medicines.map((m) => block(m)),
        ...(alternatives.length ? [el('h2.apart', {}, t('alternatives')), el('p.notice', {}, t('ask_pharmacist')), ...alternatives] : []),
    ];
}

function ask(term) {
    form.elements.q.value = term;
    search();
}

function nothing(medicine) {
    return el('.empty', {}, el('p', {}, t('nothing_available', { medicine: medicine.name_ar })), el('p.muted', {}, t('widen')),
        medicine.dispensing !== 'controlled' && (!PC.role || PC.role === 'customer')
            && el('button', { type: 'button', onclick: () => tellMe(medicine) }, t('tell_me')));
}

/* ---------- Cards ---------- */

const label = (medicine) => `${medicine.name_ar} (${medicine.name_en})`;
const levelText = (offer) => (offer.level === 'limited' ? t('level_limited', { n: offer.available }) : t('level_' + offer.level));

function carousel(offers, data) {
    const byId = new Map([...data.medicines, ...(data.alternatives ?? [])].map((m) => [m.id, m]));
    return el('.carousel', {}, offers.map((o) => {
        const medicine = byId.get(o.medicine_id);
        const pharmacy = data.pharmacies[o.pharmacy_id];
        return card(o, medicine, pharmacy, () => openView(pharmacy, o, medicine));
    }));
}

/** Second line of a card: where it is, how far, and whether somebody is there now. */
const place = (p) => [p.address, p.distance_km === null ? null : t('km', { n: p.distance_km.toFixed(1) }), t(p.is_open ? 'open' : 'closed')].filter(Boolean).join('، ');

function card(offer, medicine, pharmacy, onclick) {
    return el('article.offer', {},
        el('img', { src: '/img/store.svg', alt: '', width: 68, height: 68 }),
        el('.offer-text', {},
            el('h3', {}, onclick ? el('button.cover', { type: 'button', onclick }, pharmacy.name) : pharmacy.name),
            el('p', {}, medicine.name_ar, ' ', el('bdi', {}, medicine.name_en), medicine.pack ? '، ' + medicine.pack : ''), el('p', {}, place(pharmacy))),
        el('.offer-foot', {}, el('strong.price', {}, money(offer.price)), el('span.pill.' + offer.level, {}, levelText(offer))));
}

/* ---------- One pharmacy: the map with the way to it, and everything about the offer ---------- */

function openView(pharmacy, offer = null, medicine = null) {
    if (!state.open) history.pushState({ view: true }, '', location.pathname + location.search + '#view');
    state.open = { pharmacy, offer, medicine };
    showHeading(pharmacy.name, () => history.back());
    document.body.classList.add('viewing');
    results.hidden = true;
    detail.hidden = false;

    const canReserve = offer?.can_reserve && (!PC.role || PC.role === 'customer');
    detail.replaceChildren(...[
        el('h2', {}, t(offer ? 'medicine_info' : 'pharmacy_info')), el('hr'),
        offer && el('p.muted', {}, t(medicine.dispensing), '، ', t('form_' + medicine.form)),
        offer ? card(offer, medicine, pharmacy) : el('p', {}, place(pharmacy)),
        el('h4', {}, t('trust_title')),
        el('p.trust.' + pharmacy.trust, {}, t('trust_' + pharmacy.trust, { ago: ago(pharmacy.stock_updated_at) })),
        offer?.needs_prescription && el('p.notice', {}, t('prescription_note')),
        canReserve && el('button.primary.wide', { type: 'button', onclick: () => reserve(offer, medicine, pharmacy) }, t('reserve_now')),
        el('.quicks', {},
            quick('phone', t('call'), { href: 'tel:' + pharmacy.phone }),
            quick('route', t('directions'), { href: directionsUrl(pharmacy), target: '_blank', rel: 'noopener' }),
            offer && quick('share', t('share'), { onclick: () => share(offer, medicine, pharmacy) }),
            PC.role === 'customer' && quick('chat', t('message_short'), { onclick: () => writeTo(pharmacy) })),
    ].filter(Boolean));
    drawView();
    scrollTo({ top: 0 });
    $('.sheet').scrollTop = 0;
}

function closeView() {
    if (!state.open) return;
    state.open = null;
    document.body.classList.remove('viewing');
    detail.hidden = true;
    results.hidden = false;
    showHeading(null);
    state.route?.remove();
    state.route = null;
    drawAll();
    fit();
}

const quick = (name, text, props) => el(props.href ? 'a.quick' : 'button.quick', props.href ? props : { type: 'button', ...props }, icon(name), text);

/* ---------- Actions ---------- */

function reserve(offer, medicine, pharmacy) {
    if (!PC.role) {
        dialog(t('login_first'), el('p', {}, t('login_first_text')), el('a.button.primary.wide', { href: '/login' }, t('login_first')));
        return;
    }
    const total = el('strong.price', {}, money(offer.price));
    const box = formDialog({
        title: t('reserve_title', { medicine: label(medicine) }),
        note: pharmacy.name + '. ' + t('reserve_note', { hours: duration(PC.rules.hold_minutes) }),
        fields: [{
            name: 'quantity', label: t('quantity'), type: 'number', value: 1, min: 1, max: Math.min(PC.rules.max_units, offer.available), inputmode: 'numeric',
            oninput: (event) => { total.textContent = money(offer.price * (Number(event.target.value) || 0)); },
        }],
        submit: t('confirm_reserve'),
        onsubmit: async ({ quantity }) => {
            const done = await api('reservations', { method: 'POST', body: { offer_id: offer.offer_id, quantity: Number(quantity) } });
            location.href = '/account#r' + done.id;
        },
    });
    $('form button', box).before(el('p.total', {}, t('total'), total), offer.needs_prescription ? el('p.notice', {}, t('prescription_note')) : '');
}

function tellMe(medicine) {
    if (!PC.role) {
        dialog(t('tell_me'), el('a.button.primary.wide', { href: '/login' }, t('login_first')));
        return;
    }
    const options = [...form.elements.city_id.options].slice(1).map((o) => ({ value: o.value, label: o.text }));
    formDialog({
        title: t('tell_me'), note: label(medicine), submit: t('tell_me'),
        fields: [{ name: 'city_id', label: t('choose_city'), options, value: form.elements.city_id.value || options[0].value }],
        onsubmit: async ({ city_id }) => {
            await api('availability-requests', { method: 'POST', body: { medicine_id: medicine.id, city_id: Number(city_id) } });
            toast(t('tell_me_done', { city: options.find((o) => o.value === city_id).label }));
        },
    });
}

async function share(offer, medicine, pharmacy) {
    const text = t('share_text', { medicine: label(medicine), pharmacy: pharmacy.name, address: pharmacy.address, price: money(offer.price), phone: pharmacy.phone });
    if (navigator.share) {
        await navigator.share({ text }).catch(() => {});     // closing the share sheet is not an error
        return;
    }
    dialog(t('share'), el('p', {}, text), el('.actions', {},
        el('a.button.primary', { href: 'https://wa.me/?text=' + encodeURIComponent(text), target: '_blank', rel: 'noopener' }, t('whatsapp')),
        el('button', { type: 'button', onclick: async () => { await navigator.clipboard?.writeText(text); toast(t('copied')); } }, t('copy'))));
}

function writeTo(pharmacy) {
    formDialog({
        title: t('message_title', { pharmacy: pharmacy.name }), submit: t('send'),
        fields: [
            { name: 'type', label: t('message_type'), options: ['inquiry', 'complaint'].map((v) => ({ value: v, label: t('type_' + v) })) },
            { name: 'subject', label: t('subject'), maxlength: 150 },
            { name: 'notes', label: t('notes'), type: 'textarea', required: false, maxlength: 1000 },
        ],
        onsubmit: async (values) => {
            await api(`pharmacies/${pharmacy.id}/messages`, { method: 'POST', body: values });
            toast(t('message_sent'));
        },
    });
}

/* ---------- Map ---------- */

/** One pin per pharmacy: what was asked for wins over an alternative. */
function drawPins({ offers, pharmacies, medicines, alternatives = [] }, everyPharmacy = false) {
    const byId = new Map([...medicines, ...alternatives].map((m) => [m.id, m]));
    const asked = new Set(medicines.map((m) => m.id));
    const best = new Map();
    for (const o of offers) {
        const old = best.get(o.pharmacy_id);
        if (!old || (asked.has(o.medicine_id) && !asked.has(old.medicine_id))) best.set(o.pharmacy_id, o);
    }
    state.pins = (everyPharmacy ? Object.values(pharmacies).map((p) => p.id) : [...best.keys()]).map((id) => {
        const pharmacy = pharmacies[id];
        const offer = best.get(id) ?? null;
        return { pharmacy, offer, medicine: offer && byId.get(offer.medicine_id), kind: !pharmacy.is_open ? 'shut' : offer?.level ?? 'available' };
    });
    state.points = state.pins.map(({ pharmacy }) => [pharmacy.lat, pharmacy.lng]);
    if (!state.open) { drawAll(); fit(); }
}

function drawAll() {
    if (!state.map) return;
    state.layer.clearLayers();
    for (const { pharmacy, offer, medicine, kind } of state.pins ?? []) {
        const marker = PharmaMap.pin({ ...pharmacy, kind, title: offer ? `${pharmacy.name}، ${money(offer.price)}` : pharmacy.name });
        marker.on('click', () => openView(pharmacy, offer, medicine));
        state.layer.addLayer(marker);
    }
}

function drawView() {
    if (!state.map) return;
    const { pharmacy, offer } = state.open;
    state.layer.clearLayers();
    state.layer.addLayer(PharmaMap.pin({ ...pharmacy, kind: offer?.level ?? 'available', title: pharmacy.name }));
    state.route?.remove();
    state.route = null;
    state.map.invalidateSize();
    if (!state.point) {
        state.map.setView([pharmacy.lat, pharmacy.lng], 15);
        return;
    }
    state.route = PharmaMap.line(state.point, pharmacy).addTo(state.map);
    state.layer.addLayer(PharmaMap.pin({ ...state.point, kind: 'me', title: t('you') }));
    state.map.fitBounds([[pharmacy.lat, pharmacy.lng], [state.point.lat, state.point.lng]], { paddingTopLeft: [40, 110], paddingBottomRight: [40, 50], maxZoom: 15 });
}

function fit() {
    const points = state.point ? [...state.points, [state.point.lat, state.point.lng]] : state.points;
    if (!state.map || !points.length || !$('#map').clientWidth) return;
    state.map.invalidateSize();
    state.map.fitBounds(points, { paddingTopLeft: [30, 56], paddingBottomRight: [30, 40], maxZoom: 14 });
}

function near() {
    const button = $('#near');
    if (state.point) {
        state.point = null;
        state.dot?.remove();
        button.setAttribute('aria-pressed', 'false');
        search();
        return;
    }
    button.disabled = true;
    const failed = () => { button.disabled = false; toast(t('location_denied'), 'bad'); };
    if (!navigator.geolocation) { failed(); return; }
    navigator.geolocation.getCurrentPosition(({ coords }) => {
        state.point = { lat: Number(coords.latitude.toFixed(5)), lng: Number(coords.longitude.toFixed(5)) };
        button.disabled = false;
        button.setAttribute('aria-pressed', 'true');
        toast(t('location_note'));
        if (state.map) state.dot = PharmaMap.dot(state.point).addTo(state.map);
        form.elements.sort.value = 'distance';
        search();
        if (state.open) drawView();
    }, failed, { timeout: 10000, maximumAge: 300000 });
}

/* ---------- Start ---------- */

form.addEventListener('submit', (event) => {
    event.preventDefault();
    state.lastTerm = '';
    document.activeElement.blur();
    if (state.open) history.back();
    search();
});
const filters = $('#filters');
const cityName = () => { $('#city-name').textContent = form.elements.city_id.selectedOptions[0].text; };
form.querySelectorAll('select, [type=checkbox]').forEach((input) => input.addEventListener('change', () => { cityName(); search(); }));
$('#open-filters').addEventListener('click', () => filters.showModal());
filters.addEventListener('click', (event) => { if (event.target === filters || event.target.closest('[data-close]')) filters.close(); });
$('#near').addEventListener('click', near);
$('#locate').addEventListener('click', () => { if (state.open) drawView(); else if (state.point) fit(); else near(); });
addEventListener('popstate', () => { if (location.hash !== '#view') closeView(); });

/* The bar at the bottom works without reloading the page: a large map, or the search box. */
function openPart(hash) {
    $('.split').classList.toggle('big-map', hash === '#map');
    fit();
    scrollTo({ top: hash === '#map' ? $('.map-box').offsetTop : 0 });
    if (hash === '#search') form.elements.q.focus();
}
document.querySelectorAll('.dock a').forEach((link) => link.addEventListener('click', (event) => {
    const url = new URL(link.href);
    if (url.pathname !== '/') return;
    event.preventDefault();
    history.replaceState(null, '', location.pathname + location.search + url.hash);
    markDock();
    openPart(url.hash);
}));

form.elements.q.value = new URLSearchParams(location.search).get('q') ?? '';
if (location.hash === '#view') history.replaceState(null, '', location.pathname + location.search);
state.map = PharmaMap.create($('#map'), { lat: 15.55, lng: 32.53, zoom: 6 });
if (state.map) state.layer = PharmaMap.layer(state.map);
else $('#locate').hidden = true;
openPart(location.hash);
search();
