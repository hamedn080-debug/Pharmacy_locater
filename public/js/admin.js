'use strict';

const panel = $('#panel');
const post = (path, body = {}) => api('admin/' + path, { method: 'POST', body });

/* Pharmacies */

const reviews = async () => {
    setTitle(t('page_reviews'));
    const page = tablePage({
        choices: { label: t('f_status'), options: Object.keys(REVIEW).map((s) => ({ value: s, label: t(s) })) },
        search: t('find_pharmacy'),
        action: { label: t('refresh'), run: (reload) => reload() },
        load: async (text, status) => {
            const { pharmacies, decisions } = await api('admin/pharmacies?status=' + status);
            const rows = matching(pharmacies, text, 'name_ar', 'city', 'owner', 'license_number', 'phone');
            return rows.length ? { heads: [t('f_name'), t('f_city'), t('license'), t('owner'), t('f_phone'), t('f_status'), ''], rows: rows.map((p) => reviewRow(p, decisions, () => page.reload())) } : t('none_here');
        },
    });
    return page;
};

const REVIEW = { pending: 'limited', approved: 'available', rejected: 'bad', suspended: 'none' };

function reviewRow(p, decisions, done) {
    return [
        nameCell(p.name_ar, p.address_ar, el('a', { href: `https://www.openstreetmap.org/?mlat=${p.latitude}&mlon=${p.longitude}#map=17/${p.latitude}/${p.longitude}`, target: '_blank', rel: 'noopener' }, t('see_on_map'))),
        p.city, el('bdi', {}, p.license_number), p.owner, el('a', { href: 'tel:' + p.phone, dir: 'ltr' }, p.phone),
        el('span.pill.' + REVIEW[p.status], {}, t(p.status)),
        el('.acts', {}, decisions.map((d) => el('button.act.' + (d === 'approved' ? 'violet' : 'coral'), {
            type: 'button',
            onclick: () => formDialog({
                title: t('decide_' + d) + ': ' + p.name_ar, submit: t('decide_' + d), danger: d !== 'approved',
                note: d === 'approved' ? t('approve_sure', { name: p.name_ar }) : null,
                fields: d === 'approved' ? [] : [{ name: 'reason', label: t('decision_reason'), type: 'textarea', minlength: 3, maxlength: 500 }],
                onsubmit: async (values) => { await post(`pharmacies/${p.id}/decision`, { decision: d, ...values }); toast(t('decided')); done(); },
            }),
        }, t('decide_' + d)))),
    ];
}

/* Medicines */

let ingredients = [];

const medicines = async () => {
    setTitle(t('page_medicines'));
    const page = tablePage({
        choices: { label: t('m_dispensing'), options: [{ value: '', label: t('all') }, ...Object.keys(DISPENSING).map((k) => ({ value: k, label: t(k) }))] },
        search: t('find_medicine'),
        action: { label: t('new_medicine'), run: newMedicine },
        load: async (text, kind) => {
            const data = await api('admin/medicines?q=' + encodeURIComponent(text));
            ingredients = data.ingredients.map((i) => ({ value: i.id, label: `${i.name_ar} - ${i.name_en}` }));
            const rows = data.medicines.filter((m) => !kind || m.dispensing_type === kind);
            return rows.length ? { heads: [t('col_medicine'), t('m_form'), t('m_dispensing'), t('barcode'), t('f_status'), ''], rows: rows.map((m) => medicineRow(m, () => page.reload())) } : t('no_medicines');
        },
    });
    return page;
};

const DISPENSING = { otc: 'available', prescription: 'limited', controlled: 'bad' };

function medicineRow(m, reload) {
    const toggle = (body) => post(`medicines/${m.id}/toggle`, body).then(() => { toast(t('saved')); reload(); });
    return [
        nameCell(m.name_ar, el('bdi', {}, m.name_en)),
        t('form_' + m.dosage_form), el('span.pill.' + DISPENSING[m.dispensing_type], {}, t(m.dispensing_type)),
        el('bdi', {}, m.barcode ?? ''),
        m.is_active ? el('span.pill.available', {}, t('active')) : [el('span.pill.none', {}, t('inactive')), el('small', {}, m.deactivation_reason)],
        m.is_active
            ? el('button.act.coral', {
                type: 'button',
                onclick: () => formDialog({
                    title: t('deactivate_title', { name: m.name_ar }), note: t('deactivate_note'), submit: t('deactivate'), danger: true,
                    fields: [{ name: 'reason', label: t('reason'), minlength: 3, maxlength: 255 }],
                    onsubmit: ({ reason }) => toggle({ is_active: false, reason }),
                }),
            }, t('deactivate'))
            : el('button.act.violet', { type: 'button', onclick: (event) => run(event.currentTarget, () => toggle({ is_active: true })) }, t('activate')),
    ];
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

const ROLE = { customer: 'violet', pharmacy_owner: 'limited', admin: 'available' };

const users = async () => {
    setTitle(t('page_users'));
    const page = tablePage({
        choices: { label: t('col_role'), options: [{ value: '', label: t('all') }, ...Object.keys(ROLE).map((k) => ({ value: k, label: t('role_' + k) }))] },
        search: t('find_user'),
        action: { label: t('refresh'), run: (reload) => reload() },
        load: async (text, role) => {
            const { users: all } = await api('admin/users?q=' + encodeURIComponent(text));
            const rows = all.filter((u) => !role || u.role === role);
            return rows.length ? { heads: [t('col_user_name'), t('f_phone'), t('col_role'), t('f_status'), ''], rows: rows.map((u) => userRow(u, () => page.reload())) } : t('no_users');
        },
    });
    return page;
};

function userRow(u, reload) {
    const change = (status) => post(`users/${u.id}/status`, { status }).then(() => { toast(t('saved')); reload(); });
    return [
        nameCell(u.name, el('bdi', {}, u.email)), el('bdi', {}, u.phone ?? ''), el('span.pill.' + ROLE[u.role], {}, t('role_' + u.role)),
        el('span.pill.' + (u.status === 'active' ? 'available' : 'bad'), {}, t(u.status === 'active' ? 'active' : 'user_suspended')),
        u.role !== 'admin' && el('button.act.' + (u.status === 'active' ? 'coral' : 'violet'), {
            type: 'button',
            onclick: (event) => {
                if (u.status === 'active') confirmDialog(t('suspend'), t('suspend_sure', { name: u.name }), t('suspend'), () => change('suspended'));
                else run(event.currentTarget, () => change('active'));
            },
        }, t(u.status === 'active' ? 'suspend' : 'unsuspend')),
    ];
}

/* Overview */

async function overview() {
    setTitle(t('page_dashboard') + ' · ' + t('app'));
    const [{ counts, missing, daily }, { pharmacies }] = await Promise.all([api('admin/overview'), api('admin/pharmacies?status=pending')]);
    return [
        el('.stats', {},
            stat('violet', 'user', t('n_customers'), counts.customers),
            stat('amber', 'chart', t('n_medicines'), counts.medicines),
            stat('violet2', 'bag', t('n_approved'), counts.approved),
            stat('coral', 'calendar', t('n_pending'), counts.pending)),
        el('.board', {},
            lineChart({ title: t('chart_searches'), width: innerWidth >= 900 ? 640 : 420, rows: daily, series: [{ key: 'searches', label: t('all_searches'), color: '#7d2fb8' }, { key: 'not_found', label: t('not_found'), color: '#e8713c' }] }),
            feed(t('missing'), t('searches_short'), missing.slice(0, 5).map((m, k) => ({ icon: 'search', color: ['coral', 'violet'][k % 2], title: m.term, sub: t('missing_sub'), side: m.searches })), t('no_missing'))),
        feed(t('latest_pharmacies'), t('f_city'), pharmacies.map((p, k) => ({ icon: 'store', color: ['coral', 'violet'][k % 2], title: p.name_ar, sub: `${p.owner}، ${p.license_number}`, side: p.city })), t('none_here')),
    ];
}

const pages = { overview, reviews, medicines, users };
tabs((name) => load(panel, pages[name]))();
