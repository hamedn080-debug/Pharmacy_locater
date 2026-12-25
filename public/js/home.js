'use strict';

const form = $('#search');
const results = $('#results');
const state = { point: null, map: null, layer: null, you: null, points: [], request: null, lastTerm: '' };

/* Search */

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
        history.replaceState(null, '', '/' + location.hash);
        params.delete('q');
        await load(results, async () => {
            const { pharmacies } = await api('pharmacies?' + params, { signal });
            const list = Object.values(pharmacies).sort((a, b) => (a.distance_km ?? 0) - (b.distance_km ?? 0));
            draw(list.map((p) => ({ pharmacy: p, text: '＋', kind: 'plain' })));
            return [el('h2', {}, t(state.point ? 'nearest' : 'pharmacies'), ' ', el('small', {}, t('start'))), ...list.map(pharmacyCard)];
        });
        return;
    }
    if (term === state.lastTerm) params.set('refine', '1');     // same question, other filters
    history.replaceState(null, '', '/?q=' + encodeURIComponent(term) + location.hash);
    await load(results, async () => {
        const data = await api('search?' + params, { signal });
        state.lastTerm = term;
        drawOffers(data);
        return render(data, term);
    });
}

function render(data, term) {
    if (data.did_you_mean.length) {
        return el('.empty', {}, el('p', {}, t('did_you_mean', { q: term })),
            el('.actions', {}, data.did_you_mean.map((name) => el('button.chip', { type: 'button', onclick: () => ask(name) }, name))));
    }
    if (!data.medicines.length) return el('p.empty', {}, t('nothing_known', { q: term }));

    const block = (medicine, note = null) => {
        const offers = data.offers.filter((o) => o.medicine_id === medicine.id);
        if (note && !offers.length) return null;            // an alternative nobody has is no help
        return el('article.medicine', {},
            el('header', {}, medicineArt(medicine.form),
                el('', {}, el('h3', {}, medicine.name_ar, ' ', el('bdi', {}, medicine.name_en)),
                    el('p.muted', {}, [medicine.pack, t(medicine.dispensing)].filter(Boolean).join('، ')))),
            offers.length ? offers.map((o) => offerCard(o, medicine, data.pharmacies[o.pharmacy_id])) : nothing(medicine));
    };
    const alternatives = data.alternatives.map((m) => block(m, true)).filter(Boolean);

    return [
        el('h2', {}, t('same_medicine'), ' ', el('small', {}, t('found', { n: data.offers.filter((o) => data.medicines.some((m) => m.id === o.medicine_id)).length }))),
        ...data.medicines.map((m) => block(m)),
        ...(alternatives.length ? [el('h2', {}, t('alternatives')), el('p.notice', {}, t('ask_pharmacist')), ...alternatives] : []),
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

const facts = (pharmacy) => el('p.facts', {},
    el('span.' + (pharmacy.is_open ? 'is-open' : 'is-shut'), {}, t(pharmacy.is_open ? 'open' : 'closed')),
    pharmacy.distance_km !== null && el('span', {}, icon('map'), t('km', { n: pharmacy.distance_km.toFixed(1) })));

const quick = (name, label, props) => el(props.href ? 'a.quick' : 'button.quick', props.href ? props : { type: 'button', ...props }, icon(name), label);

const quickContact = (pharmacy) => [
    quick('phone', t('call'), { href: 'tel:' + pharmacy.phone }),
    quick('route', t('directions'), { href: directionsUrl(pharmacy), target: '_blank', rel: 'noopener' }),
];

/** Before a search the list shows the pharmacies themselves. */
function pharmacyCard(pharmacy) {
    return el('.offer', {}, el('.offer-head', {}, el('span.art', {}, icon('store')),
        el('.offer-main', {}, el('h4', {}, pharmacy.name), el('p.muted', {}, pharmacy.address), facts(pharmacy))),
    el('.quicks', {}, quickContact(pharmacy)));
}

function offerCard(offer, medicine, pharmacy) {
    const level = offer.level === 'limited' ? t('level_limited', { n: offer.available }) : t('level_' + offer.level);
    return el('.offer', { id: 'offer-' + offer.offer_id },
        el('.offer-head', {},
            el('.offer-main', {}, el('h4', {}, pharmacy.name), el('p.muted', {}, pharmacy.address), facts(pharmacy),
                el('p.trust.' + pharmacy.trust, {}, t('trust_' + pharmacy.trust, { ago: ago(pharmacy.stock_updated_at) }))),
            el('.offer-end', {}, el('span.pill.' + offer.level, {}, level), el('strong.price', {}, money(offer.price)))),
        el('.quicks', {},
            offer.can_reserve && (!PC.role || PC.role === 'customer')
                && el('button.primary', { type: 'button', onclick: () => reserve(offer, medicine, pharmacy) }, t('reserve')),
            quickContact(pharmacy),
            quick('share', t('share'), { onclick: () => share(offer, medicine, pharmacy) }),
            PC.role === 'customer' && quick('chat', t('message_short'), { onclick: () => writeTo(pharmacy) })));
}

/* Actions */

const label = (medicine) => `${medicine.name_ar} (${medicine.name_en})`;

function reserve(offer, medicine, pharmacy) {
    if (!PC.role) {
        dialog(t('login_first'), el('p', {}, t('login_first_text')), el('.actions', {}, el('a.button.primary', { href: '/login' }, t('login_first'))));
        return;
    }
    const total = el('strong', {}, money(offer.price));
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
            dialog(t('reserved'), el('p', {}, t('show_code')), el('p.code', { dir: 'ltr' }, done.code), el('.barcode', {}, barcode(done.code)), el('p', {}, pharmacy.name, '، ', t('until', { time: clock(done.expires_at) })),
                offer.needs_prescription && el('p.notice', {}, t('prescription_note')),
                el('.actions', {}, el('a.button.primary', { href: directionsUrl(pharmacy), target: '_blank', rel: 'noopener' }, t('directions')), el('a.button', { href: '/account' }, t('my_reservations'))));
            search();
        },
    });
    $('form button', box).before(el('p', {}, t('total'), ': ', total), offer.needs_prescription ? el('p.notice', {}, t('prescription_note')) : '');
}

function tellMe(medicine) {
    if (!PC.role) {
        dialog(t('tell_me'), el('.actions', {}, el('a.button.primary', { href: '/login' }, t('login_first'))));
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
        el('button', { type: 'button', onclick: async () => { await navigator.clipboard?.writeText(text); toast(t('copied')); } }, t('share'))));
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

/* Map */

function drawOffers({ offers, pharmacies, medicines }) {
    const asked = new Set(medicines.map((m) => m.id));
    const best = new Map();          // one pin per pharmacy: what was asked for wins over an alternative
    for (const o of offers) {
        const old = best.get(o.pharmacy_id);
        if (!old || (asked.has(o.medicine_id) && !asked.has(old.medicine_id))) best.set(o.pharmacy_id, o);
    }
    draw([...best.values()].map((o) => ({
        pharmacy: pharmacies[o.pharmacy_id], kind: pharmacies[o.pharmacy_id].is_open ? o.level : 'shut',
        text: Number(o.price).toLocaleString('en'), offer: o.offer_id,
    })));
}

function draw(pins) {
    if (!state.map) return;
    state.layer.clearLayers();
    for (const { pharmacy, text, kind, offer } of pins) {
        const marker = PharmaMap.pin({ lat: pharmacy.lat, lng: pharmacy.lng, text, kind, title: pharmacy.name });
        marker.on('click', () => sheet(pharmacy, offer));
        state.layer.addLayer(marker);
    }
    state.points = pins.map(({ pharmacy }) => [pharmacy.lat, pharmacy.lng]);
    if (state.point) state.points.push([state.point.lat, state.point.lng]);
    fit();
}

/** Leaflet cannot measure a hidden map, so on a phone this waits until the map is opened. */
function fit() {
    if (!state.map || !state.points.length || !$('#map').clientWidth) return;
    state.map.invalidateSize();
    state.map.fitBounds(state.points, { padding: [40, 40], maxZoom: 14 });
}

/** Tapping a pin: the same card as in the list, or the pharmacy itself before a search. */
function sheet(pharmacy, offerId) {
    const card = offerId && $('#offer-' + offerId);
    dialog(pharmacy.name, card
        ? cardCopy(card)
        : pharmacyCard(pharmacy));
}

/** Buttons of a copied node have no listeners, so each copy presses its original. */
function cardCopy(card) {
    const copy = card.cloneNode(true);
    copy.removeAttribute('id');
    const originals = card.querySelectorAll('button');
    copy.querySelectorAll('button').forEach((b, i) => b.addEventListener('click', () => {
        b.closest('dialog').close();
        originals[i].click();
    }));
    return copy;
}

function near(button) {
    if (state.point) {
        state.point = null;
        state.you?.remove();
        button.setAttribute('aria-pressed', 'false');
        search();
        return;
    }
    button.disabled = true;
    const failed = () => { button.disabled = false; toast(t('location_denied'), 'bad'); };
    if (!navigator.geolocation) { failed(); return; }
    navigator.geolocation.getCurrentPosition(({ coords }) => {
        state.point = { lat: coords.latitude.toFixed(5), lng: coords.longitude.toFixed(5) };
        button.disabled = false;
        button.setAttribute('aria-pressed', 'true');
        toast(t('location_note'));
        if (state.map) state.you = PharmaMap.pin({ ...state.point, text: t('you'), kind: 'you', title: t('you') }).addTo(state.map);
        form.elements.sort.value = 'distance';
        search();
    }, failed, { timeout: 10000, maximumAge: 300000 });
}

/* Start */

form.addEventListener('submit', (event) => { event.preventDefault(); state.lastTerm = ''; document.activeElement.blur(); search(); });
form.querySelectorAll('select, [type=checkbox]').forEach((input) => input.addEventListener('change', search));
$('#near').addEventListener('click', (event) => near(event.currentTarget));

/* The dock works without reloading the page: a large map, or the search box. */
function openPart(hash) {
    $('.split').classList.toggle('big-map', hash === '#map');
    fit();
    scrollTo({ top: hash === '#map' ? $('#map').offsetTop - 8 : 0 });
    if (hash === '#search') form.elements.q.focus();
}
document.querySelectorAll('.dock a[href^="/"]').forEach((link) => link.addEventListener('click', (event) => {
    const url = new URL(link.href);
    if (url.pathname !== '/') return;
    event.preventDefault();
    history.replaceState(null, '', location.pathname + location.search + url.hash);
    markDock();
    openPart(url.hash);
}));

form.elements.q.value = new URLSearchParams(location.search).get('q') ?? '';
state.map = PharmaMap.create($('#map'), { lat: 15.55, lng: 32.53, zoom: 6 });
if (state.map) state.layer = PharmaMap.layer(state.map);
openPart(location.hash);
search();
