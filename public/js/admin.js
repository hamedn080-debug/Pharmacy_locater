'use strict';

const panel = $('#panel');
const post = (path, body = {}) => api('admin/' + path, { method: 'POST', body });

/** A page with a control on top and a list that reloads when the control changes. */
function searchPage(placeholder, fetchRows, ...extra) {
    const list = el('.list');
    let timer;
    const input = el('input', { type: 'search', placeholder, 'aria-label': placeholder, oninput: () => { clearTimeout(timer); timer = setTimeout(show, 300); } });
    const show = () => load(list, () => fetchRows(encodeURIComponent(input.value.trim()), show));
    show();
    return [el('.bar', {}, input, ...extra.map((make) => make(show))), list];
}

/* Pharmacies */

async function reviews() {
    const list = el('.list');
    const show = () => load(list, async () => {
        const { pharmacies, decisions } = await api('admin/pharmacies?status=' + status.value);
        return pharmacies.length ? pharmacies.map((p) => reviewCard(p, decisions, show)) : el('p.empty', {}, t('none_here'));
    });
    const status = el('select', { 'aria-label': t('f_status'), onchange: show }, ['pending', 'approved', 'rejected', 'suspended'].map((s) => el('option', { value: s }, t(s))));
    show();
    return [el('.bar', {}, status), list];
}

function reviewCard(p, decisions, done) {
    return el('.item', {},
        el('.item-main', {},
            el('h3', {}, p.name_ar),
            el('p.muted', {}, p.city, '، ', p.address_ar),
            el('p', {}, t('license'), ': ', el('bdi', {}, p.license_number), '، ', t('owner'), ': ', p.owner, '، ', el('a', { href: 'tel:' + p.phone, dir: 'ltr' }, p.phone)),
            el('a', { href: `https://www.openstreetmap.org/?mlat=${p.latitude}&mlon=${p.longitude}#map=17/${p.latitude}/${p.longitude}`, target: '_blank', rel: 'noopener' }, t('see_on_map'))),
        el('.actions', {}, decisions.map((d) => el('button' + (d === 'approved' ? '.primary' : ''), {
            type: 'button',
            onclick: () => formDialog({
                title: t('decide_' + d) + ': ' + p.name_ar, submit: t('decide_' + d), danger: d !== 'approved',
                note: d === 'approved' ? t('approve_sure', { name: p.name_ar }) : null,
                fields: d === 'approved' ? [] : [{ name: 'reason', label: t('decision_reason'), type: 'textarea', minlength: 3, maxlength: 500 }],
                onsubmit: async (values) => { await post(`pharmacies/${p.id}/decision`, { decision: d, ...values }); toast(t('decided')); done(); },
            }),
        }, t('decide_' + d)))));
}

/* Medicines */

let ingredients = [];

const medicines = async () => searchPage(t('find_medicine'), async (q, reload) => {
    const data = await api('admin/medicines?q=' + q);
    ingredients = data.ingredients.map((i) => ({ value: i.id, label: `${i.name_ar} - ${i.name_en}` }));
    return data.medicines.length ? data.medicines.map((m) => medicineRow(m, reload)) : el('p.empty', {}, t('no_medicines'));
}, (reload) => el('button.primary', { type: 'button', onclick: () => newMedicine(reload) }, t('new_medicine')));

function medicineRow(m, reload) {
    const toggle = (body) => post(`medicines/${m.id}/toggle`, body).then(() => { toast(t('saved')); reload(); });
    return el('.item', {},
        el('.item-main', {},
            el('h3', {}, m.name_ar, ' ', el('small.muted', {}, el('bdi', {}, m.name_en)), ' ', !m.is_active && el('span.tag.bad', {}, t('inactive'))),
            el('p.muted', {}, t('form_' + m.dosage_form), '، ', t(m.dispensing_type), m.barcode ? '، ' : '', el('bdi', {}, m.barcode ?? '')),
            m.deactivation_reason && el('p', {}, m.deactivation_reason)),
        m.is_active
            ? el('button', {
                type: 'button',
                onclick: () => formDialog({
                    title: t('deactivate_title', { name: m.name_ar }), note: t('deactivate_note'), submit: t('deactivate'), danger: true,
                    fields: [{ name: 'reason', label: t('reason'), minlength: 3, maxlength: 255 }],
                    onsubmit: ({ reason }) => toggle({ is_active: false, reason }),
                }),
            }, t('deactivate'))
            : el('button', { type: 'button', onclick: (event) => run(event.currentTarget, () => toggle({ is_active: true })) }, t('activate')));
}

function newMedicine(reload) {
    const choices = (names, prefix = '') => names.map((v) => ({ value: v, label: t(prefix + v) }));
    const ingredientRow = () => el('fieldset.columns', { 'data-ingredient': true },
        field({ name: 'ingredient_id', label: t('m_ingredient'), options: [{ value: '', label: '…' }, ...ingredients] }),       // no default: a wrong ingredient is a dangerous mistake
        field({ name: 'value', label: t('m_strength'), type: 'number', min: 0, step: 'any' }),
        field({ name: 'unit', label: t('m_unit'), options: ['mg', 'mcg', 'g', 'iu', 'percent'].map((v) => ({ value: v, label: v })) }),
        field({ name: 'per_ml', label: t('m_per_ml'), type: 'number', min: 0, step: 'any', required: false }));
    const box = formDialog({
        title: t('new_medicine'),
        fields: [
            { name: 'name_ar', label: t('m_name_ar'), maxlength: 150 },
            { name: 'name_en', label: t('m_name_en'), maxlength: 150, dir: 'ltr' },
            { name: 'dosage_form', label: t('m_form'), options: choices(['tablet', 'capsule', 'syrup', 'suspension', 'injection', 'inhaler', 'cream', 'drops', 'suppository', 'powder'], 'form_') },
            { name: 'pack_size', label: t('m_pack'), maxlength: 60, required: false },
            { name: 'barcode', label: t('m_barcode'), required: false, inputmode: 'numeric', dir: 'ltr' },
            { name: 'dispensing_type', label: t('m_dispensing'), options: choices(['otc', 'prescription', 'controlled']) },
        ],
        onsubmit: async ({ name_ar, name_en, dosage_form, pack_size, barcode, dispensing_type }) => {
            const rows = [...box.querySelectorAll('[data-ingredient]')].map((row) => Object.fromEntries(
                [...row.querySelectorAll('input, select')].map((i) => [i.name, i.value === '' ? null : i.value])));
            await post('medicines', { name_ar, name_en, dosage_form, pack_size, barcode, dispensing_type, ingredients: rows });
            toast(t('saved'));
            reload();
        },
    });
    const more = el('button', { type: 'button', onclick: () => more.before(ingredientRow()) }, t('add_ingredient'));
    $('form .form-error', box).before(ingredientRow(), more);
}

/* Users */

const users = async () => searchPage(t('find_user'), async (q, reload) => {
    const { users: rows } = await api('admin/users?q=' + q);
    return rows.length ? rows.map((u) => el('.item', {},
        el('.item-main', {},
            el('h3', {}, u.name, ' ', el('span.tag', {}, t('role_' + u.role)), ' ', u.status === 'suspended' && el('span.tag.bad', {}, t('user_suspended'))),
            el('p.muted', {}, el('bdi', {}, u.email), '، ', el('bdi', {}, u.phone ?? ''))),
        u.role !== 'admin' && el('button', {
            type: 'button',
            onclick: (event) => {
                const change = (status) => post(`users/${u.id}/status`, { status }).then(() => { toast(t('saved')); reload(); });
                if (u.status === 'active') confirmDialog(t('suspend'), t('suspend_sure', { name: u.name }), t('suspend'), () => change('suspended'));
                else run(event.currentTarget, () => change('active'));
            },
        }, t(u.status === 'active' ? 'suspend' : 'unsuspend')))) : el('p.empty', {}, t('no_users'));
});

/* Overview */

async function overview() {
    const { counts, missing } = await api('admin/overview');
    return [
        el('.numbers', {}, Object.entries(counts).map(([key, n]) => el('.number', {}, el('strong', {}, n), el('span', {}, t('n_' + key))))),
        el('section', {}, el('h2', {}, t('missing')), missing.length
            ? missing.map((m) => el('.item', {}, el('.item-main', {}, el('h3', {}, m.term)), el('span.tag', {}, t('searches', { n: m.searches }))))
            : el('p.empty', {}, t('no_missing'))),
    ];
}

const pages = { reviews, medicines, users, overview };
tabs((name) => load(panel, pages[name]))();
