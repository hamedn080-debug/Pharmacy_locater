'use strict';

/* Helpers shared by every page. Data from the server is always added as text,
   never as HTML, so a medicine called "<script>" is only a strange name. */

const $ = (selector, root = document) => root.querySelector(selector);

/** Arabic has one form for 1, one for 2, one for 3 to 10 (also 103 to 110) and one for the rest. */
function plural(n) {
    if (n === 1 || n === 2) return n - 1;
    return n % 100 >= 3 && n % 100 <= 10 ? 2 : 3;
}

/** t('found', {n: 3}) reads lang/ar/js.php. */
function t(key, values = {}) {
    let text = PC.t[key] ?? key;
    if (values.n !== undefined && text.includes('|')) text = text.split('|')[plural(Number(values.n))];
    for (const [name, value] of Object.entries(values)) {
        text = text.replaceAll(':' + name, value);
    }
    return text;
}

/** el('button.primary', {onclick: f}, 'text', childNode, null) */
function el(tag, props = {}, ...children) {
    const [name, ...classes] = tag.split('.');
    const node = document.createElement(name || 'div');
    if (classes.length) node.className = classes.join(' ');
    for (const [key, value] of Object.entries(props)) {
        if (value === null || value === undefined || value === false) continue;
        if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
        else if (key === 'value') node.value = value;
        else node.setAttribute(key, value === true ? '' : value);
    }
    node.append(...children.flat().filter((c) => c !== null && c !== undefined && c !== false));
    return node;
}

/** An icon from the sprite in resources/views/partials/icons.blade.php */
function icon(name) {
    const NS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(NS, 'svg');
    const use = document.createElementNS(NS, 'use');
    use.setAttribute('href', '#i-' + name);
    svg.setAttribute('class', 'i');
    svg.setAttribute('aria-hidden', 'true');
    svg.append(use);
    return svg;
}

const ART = { capsule: 'capsule', suppository: 'capsule', syrup: 'bottle', suspension: 'bottle', drops: 'bottle', powder: 'bottle', injection: 'injection', inhaler: 'inhaler', cream: 'tube' };

/** A drawn tile for the dosage form, not a photo: a photo of another pack could mislead. */
const medicineArt = (form) => el('span.art', {}, icon(ART[form] ?? 'tablet'));

/** heads: ['...'], rows: [[cell, ...]]. On a phone every row becomes a card that repeats the heads. */
function table(heads, rows) {
    return el('.scroll', {}, el('table', {},
        el('thead', {}, el('tr', {}, heads.map((h) => el('th', {}, h)))),
        el('tbody', {}, rows.map((cells) => el('tr', {}, cells.map((c, i) => el('td', { 'data-head': heads[i] }, el('', {}, c ?? ''))))))));
}

/** A coloured tile with one number. */
const stat = (color, name, label, value) => el('.stat.' + color, {}, icon(name), el('strong', {}, value), el('span', {}, label));

class ApiError extends Error {
    constructor(status, message, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

/** Calls /api/v1. Throws ApiError with a message that can be shown as it is. */
async function api(path, { method = 'GET', body = null, signal = null } = {}) {
    let response;
    try {
        response = await fetch('/api/v1/' + path, {
            method,
            signal,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
                'X-CSRF-TOKEN': $('meta[name=csrf-token]').content,
            },
            body: body ? JSON.stringify(body) : null,
        });
    } catch (error) {
        if (error.name === 'AbortError') throw error;
        throw new ApiError(0, t('error_network'));
    }
    const data = await response.json().catch(() => ({}));
    if (response.ok) return data;

    const known = { 401: 'error_login', 403: 'error_forbidden', 404: 'error_missing', 419: 'error_login', 429: 'error_busy' };
    const firstError = Object.values(data.errors ?? {})[0]?.[0];
    throw new ApiError(
        response.status,
        response.status === 422 ? firstError ?? data.message : t(known[response.status] ?? 'error_server'),
        data.errors,
    );
}

function toast(message, kind = 'ok') {
    const node = el('p.toast.' + kind, {}, message);
    $('#toasts').append(node);
    setTimeout(() => node.remove(), kind === 'ok' ? 3500 : 6000);
}

/** Runs an action from a button: no double clicks, and errors reach the user. */
async function run(button, action) {
    button.disabled = true;
    try {
        return await action();
    } catch (error) {
        toast(error.message, 'bad');
    } finally {
        button.disabled = false;
    }
}

/** Shows "loading", then the result or an error with a retry button. */
async function load(box, action) {
    box.replaceChildren(el('p.muted', {}, t('loading')));
    try {
        box.replaceChildren(...[await action()].flat().filter(Boolean));
    } catch (error) {
        if (error.name === 'AbortError') return;
        box.replaceChildren(el('.empty', { role: 'alert' }, el('p', {}, error.message),
            el('button', { type: 'button', onclick: () => load(box, action) }, t('retry'))));
    }
}

/* Dialogs */

function dialog(title, ...content) {
    const box = el('dialog', { 'aria-label': title },
        el('.dialog-head', {}, el('h2', {}, title), el('button.round', { type: 'button', 'aria-label': t('close'), onclick: () => box.close() }, icon('close'))),
        ...content);
    box.addEventListener('close', () => box.remove());
    box.addEventListener('click', (event) => event.target === box && box.close());
    document.body.append(box);
    box.showModal();
    return box;
}

/**
 * fields: [{name, label, type, value, options: [{value, label}], help, required, ...attributes}]
 * onsubmit(values, dialog) may throw ApiError; its messages appear next to the fields.
 */
function formDialog({ title, note = null, fields = [], submit = t('save'), danger = false, onsubmit }) {
    const error = el('p.form-error', { role: 'alert', hidden: true });
    const button = el('button.wide.' + (danger ? 'danger' : 'primary'), {}, submit);
    const form = el('form', {}, note && el('p', {}, note), ...fields.map(field), error, button);
    const box = dialog(title, form);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;
        error.hidden = true;
        try {
            await onsubmit(formValues(form), box);
            box.close();
        } catch (problem) {
            error.textContent = problem.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    });
    return box;
}

function field({ name, label, type = 'text', options = null, help = null, required = true, value = null, ...attributes }) {
    const input = options
        ? el('select', { name, required, ...attributes }, options.map((o) => el('option', { value: o.value }, o.label)))
        : type === 'textarea'
            ? el('textarea', { name, required, rows: 3, ...attributes })
            : el('input', { name, type, required, ...attributes });
    if (value !== null && value !== undefined) input.value = value;
    return el('label', {}, label, input, help && el('small', {}, help));
}

function formValues(form) {
    return Object.fromEntries([...new FormData(form)].map(([key, value]) => [key, value === '' ? null : value]));
}

/** A yes/no question for actions that cannot be undone. */
function confirmDialog(title, question, submit, action) {
    formDialog({ title, note: question, submit, danger: true, onsubmit: action });
}

/* Formatting. Server times are Khartoum wall-clock time: "2026-12-25 14:30:00". */

const KHARTOUM = '+02:00';
const toDate = (text) => new Date(text.replace(' ', 'T') + KHARTOUM);
const money = (n) => t('sdg', { n: Number(n).toLocaleString('en') });
const clock = (text) => new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', timeZone: 'Africa/Khartoum' }).format(toDate(text));
const dayTime = (text) => text.slice(0, 16);

function ago(text) {
    if (!text) return t('never');
    const minutes = Math.max(0, Math.round((Date.now() - toDate(text)) / 60000));
    if (minutes < 1) return t('just_now');
    if (minutes < 60) return t('minutes_ago', { n: minutes });
    if (minutes < 48 * 60) return t('hours_ago', { n: Math.round(minutes / 60) });
    return t('days_ago', { n: Math.round(minutes / 1440) });
}

function duration(minutes) {
    return minutes % 60 === 0 ? t('hours', { n: minutes / 60 }) : t('minutes', { n: minutes });
}

const directionsUrl = (p) => `https://www.google.com/maps/dir/?api=1&destination=${p.lat ?? p.latitude},${p.lng ?? p.longitude}`;

/* Tabs: <div id="tabs"><button data-tab="x">. The open tab is kept in the address. */
function tabs(show) {
    const buttons = [...document.querySelectorAll('#tabs [data-tab]')];
    const open = (name) => {
        const chosen = buttons.find((b) => b.dataset.tab === name) ?? buttons[0];
        buttons.forEach((b) => b.setAttribute('aria-pressed', b === chosen));
        history.replaceState(null, '', '#' + chosen.dataset.tab);
        show(chosen.dataset.tab);
    };
    buttons.forEach((b) => b.addEventListener('click', () => open(b.dataset.tab)));
    return () => open(location.hash.slice(1));
}

if (PC.role) {
    api('notifications').then(({ unread }) => {
        document.querySelectorAll('[data-unread]').forEach((node) => { node.textContent = unread; node.hidden = unread === 0; });
    }).catch(() => {});
}

/* The bar at the bottom of the phone: which page is open? */
function markDock() {
    const here = location.pathname + (location.pathname === '/account' && !location.hash ? '#reservations' : location.pathname === '/' && location.hash !== '#map' ? '' : location.hash);
    document.querySelectorAll('.dock a').forEach((a) => a.toggleAttribute('aria-current', a.getAttribute('href') === here));
}
addEventListener('hashchange', markDock);
markDock();
