<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>AKILIMO phone test</title>
    <style>
        :root{--g:#1f7a4d;--bg:#f6f8f6;--card:#fff;--line:#d9e2dc;--txt:#1d2a22}
        *{box-sizing:border-box}body{margin:0;font-family:Arial,Helvetica,sans-serif;background:var(--bg);color:var(--txt);line-height:1.45}
        .wrap{max-width:880px;margin:0 auto;padding:16px}
        h1{color:var(--g);margin:8px 0 2px;font-size:26px}.sub{font-size:13px;color:#5b6b61;margin-bottom:14px}
        .card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:12px}
        .steps li{margin:4px 0}.who{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
        label{font-size:12px;font-weight:bold;color:#5b6b61;display:block;margin-bottom:3px}
        input,textarea{width:100%;font:inherit;padding:8px;border:1px solid var(--line);border-radius:8px;background:#fffdf0}
        .tabs{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0}.tab{flex:1;min-width:30%;padding:8px;border-radius:10px;border:2px solid var(--g);background:#fff;color:var(--g);font-weight:bold;font-size:15px;cursor:pointer}
        .tab.on{background:var(--g);color:#fff}
        .bar{height:12px;background:#e3e9e5;border-radius:6px;overflow:hidden;margin:6px 0 10px}.bar>i{display:block;height:100%;background:var(--g)}
        .stats{font-size:14px}.stats b{color:var(--g)}
        .sec{background:#e3f1e9;padding:8px 12px;border-radius:8px;font-weight:bold;margin:18px 0 8px}
        .chk{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px}
        .chk .n{display:inline-block;background:var(--g);color:#fff;border-radius:50%;width:24px;height:24px;text-align:center;font-size:13px;line-height:24px;margin-right:6px}
        .do{font-weight:bold}.see{font-size:14px;color:#44544a;margin:6px 0 10px;padding-left:10px;border-left:3px solid var(--line)}
        .langs{display:flex;flex-wrap:wrap;gap:12px}.lg{flex:1;min-width:200px;border:1px solid var(--line);border-radius:10px;padding:8px;background:#fafcfa}.lg .t{font-size:12px;font-weight:bold;color:#5b6b61;margin-bottom:4px}
        .btns{display:flex;gap:16px}.btns button{flex:1;padding:12px 6px;border-radius:999px;border:2px solid var(--line);background:#fff;font-size:15px;font-weight:bold;cursor:pointer}.btns .p{border-color:#7fc79a;color:#2e8b57}.btns .x{border-color:#e39a93;color:#c0392b}
        .btns .p.on{background:#2e8b57;border-color:#2e8b57;color:#fff}.btns .x.on{background:#c0392b;border-color:#c0392b;color:#fff}
        textarea{margin-top:8px;min-height:42px}.gaps{font-size:13px;color:#44544a}
        .shots{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}.shot{position:relative}.shot img{width:96px;height:96px;object-fit:cover;border-radius:8px;border:1px solid var(--line)}
        .shot button{position:absolute;top:-6px;right:-6px;width:22px;height:22px;border-radius:50%;border:0;background:#c0392b;color:#fff;cursor:pointer;font-weight:bold}
        .add{display:inline-block;margin-top:8px;padding:9px 12px;border:2px dashed var(--g);border-radius:8px;color:var(--g);font-weight:bold;font-size:14px;cursor:pointer}.add input{display:none}
        #app{--c:#1f7a4d;padding-bottom:84px}
        .dots{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 12px}.dot{width:34px;height:34px;border-radius:50%;border:2px solid var(--d);background:#fff;color:var(--d);font-weight:bold;font-size:13px;cursor:pointer;padding:0}
        .dot.part{background:color-mix(in srgb,var(--d) 20%,#fff)}.dot.fin{background:var(--d);color:#fff}.dot.cur{box-shadow:0 0 0 3px #fff,0 0 0 5px var(--d);transform:scale(1.1)}
        .stepcard{background:var(--card);border:1px solid var(--line);border-top:6px solid var(--c);border-radius:12px;overflow:hidden}
        .stephead{background:color-mix(in srgb,var(--c) 12%,#fff);padding:12px 14px}.stephead h2{margin:2px 0 0;font-size:20px;color:var(--c)}.stephead .k{font-size:12px;font-weight:bold;text-transform:uppercase;color:#5b6b61}.stephead .k2{display:block;font-size:13px;color:#44544a;margin-top:2px}
        .stepbody{padding:12px}.lead{margin:0 0 12px}.q{font-weight:bold;margin:14px 0 4px}.hint{font-size:13px;margin-top:12px}
        .stepbody .chk{border-left:5px solid var(--c)}.chk .n,.tab.on{background:var(--c)}.tab{border-color:var(--c);color:var(--c)}.tab.on{color:#fff}.bar>i{background:var(--c)}.stats b,.more,.add{color:var(--c)}.add{border-color:var(--c)}
        .tab small{display:block;font-size:11px;font-weight:normal}.more{margin-top:8px;background:none;border:0;font-weight:bold;font-size:14px;cursor:pointer;padding:6px 0}
        input.bad{border-color:#c0392b;background:#fff4f2}.err{color:#c0392b;font-size:12px;margin-top:3px}
        .nav{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);padding:10px 16px;display:flex;gap:10px;justify-content:center;z-index:5}
        .nav button{flex:1;max-width:420px;padding:14px;border-radius:10px;font-size:16px;font-weight:bold;cursor:pointer}.nav .bk{background:#fff;border:2px solid var(--c);color:var(--c)}.nav .bk:disabled{opacity:.35;cursor:default}.nav .nx{background:var(--c);border:2px solid var(--c);color:#fff}
        .saved{position:fixed;right:12px;bottom:12px;background:#222;color:#fff;font-size:12px;padding:6px 10px;border-radius:8px;opacity:.85}
        .link{font-size:12px;word-break:break-all;background:#f1f5f2;padding:8px;border-radius:8px}
    </style>
</head>
<body>
<div class="wrap"><div id="app"></div></div>
<script>
const CHECKS = @json($checks);
const COUNTRIES = @json(\App\Support\PhoneTestChecklist::COUNTRIES);
const COUNTRY_LANGS = @json(\App\Support\PhoneTestChecklist::COUNTRY_LANGUAGES);
const LANGS = [['en', 'English'], ['sw', 'Kiswahili'], ['rw', 'Kinyarwanda']];
const BASE = @json(url('/phone-test'));
let CSRF = document.querySelector('meta[name=csrf-token]').content;
const KEY = 'akilimo_phone_test_run';
function today() { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') }
let S = {who: {name: '', phone: '', android: '', app: '', date: today()}, results: {}, notes: {}, shots: []};
let token = null, tab = 'NG', timer = null;
const app = document.getElementById('app');

function el(t, c, x) { const e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e }
function flash(m) { let s = document.querySelector('.saved'); if (!s) { s = el('div', 'saved'); document.body.appendChild(s) } s.textContent = m; clearTimeout(flash.t); flash.t = setTimeout(() => s.remove(), 2500) }
async function call(method, path, body, keepalive, again) {
    const opt = {method, headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'}};
    if (keepalive) opt.keepalive = true;
    if (body instanceof FormData) opt.body = body; else if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body) }
    const r = await fetch(BASE + path, opt);
    // An expired session refuses the old CSRF token (419): get a new one once and send the same request again
    if (r.status === 419 && !again) {
        const t = await fetch(BASE + '/csrf', {headers: {'Accept': 'application/json'}});
        if (t.ok) { CSRF = (await t.json()).token; return call(method, path, body, keepalive, true) }
    }
    if (!r.ok) { const e = new Error('http ' + r.status); e.status = r.status; try { e.data = await r.json() } catch (_) {} throw e }
    return r.json();
}
function langs(k, c) { return k.languages.filter(l => (COUNTRY_LANGS[c] || []).includes(l)) }
function list(c) { const o = []; let i = 0; CHECKS.forEach((k, idx) => { if ((k.country === 'ALL' || k.country === c) && langs(k, c).length) { i++; o.push({k, idx, n: i}) } }); return o }
function counts(c) { let tot = 0, p = 0, f = 0; list(c).forEach(({k, idx}) => { for (const l of langs(k, c)) { tot++; const v = S.results[c + '.' + idx + '.' + l]; if (v === 'pass') p++; else if (v === 'fail') f++ } }); return {tot, p, f} }

let dirty = false, saving = false;
const PENDING = KEY + '_pending';
// Answers not yet saved are also kept in this browser, so closing the page during a save cannot lose them
// Only the fields this browser changed since the last confirmed save are kept (null = cleared), so restoring them later
// cannot replace answers another phone saved in the meantime
let CH = {who: {}, results: {}, notes: {}};
function hasChanges() { return Object.values(CH).some(o => Object.keys(o).length) }
function keepPending() { try { if (hasChanges()) localStorage.setItem(PENDING, JSON.stringify({token, changes: CH})); else localStorage.removeItem(PENDING) } catch (_) {} }
function changed(part, key) { CH[part][key] = S[part][key] === undefined ? null : S[part][key] }
function settle(sent) { for (const part in sent) for (const k in sent[part]) if (CH[part][k] === sent[part][k]) delete CH[part][k] }
function firstError(e) { const m = e.data && e.data.errors ? Object.values(e.data.errors)[0] : null; return m ? m[0] : (e.data && e.data.message) || 'The server did not accept this' }
// One save at a time, so an older request can never finish after a newer one and overwrite it. Changes made while a save
// runs are sent right after it; a refused or failed save keeps them pending and is retried.
async function flush(keepalive) {
    clearTimeout(timer); timer = null;
    if (!token || !dirty || saving) return;
    saving = true; dirty = false;
    keepPending();
    let rejected = false;
    const sent = JSON.parse(JSON.stringify(CH));
    try { await call('PUT', '/runs/' + token, {who: S.who, results: S.results, notes: S.notes}, keepalive === true); settle(sent); flash('Saved') }
    catch (e) {
        dirty = true;
        if (e.status === 422) { rejected = true; flash('Not saved: ' + firstError(e) + '. Please correct it.') } // retrying the same refused values never works; the next edit tries again
        else { flash('Could not save. Check your internet; we will try again.'); timer = setTimeout(() => { timer = null; flush() }, 5000) }
    }
    saving = false;
    keepPending();
    if (dirty && !timer && !rejected) flush();
}
function save(part, key) { if (part) changed(part, key); dirty = true; keepPending(); clearTimeout(timer); timer = setTimeout(() => { timer = null; flush() }, 600) }
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flush(true); else if (dirty) flush() });
function shrink(file) {
    return new Promise((res, rej) => {
        const img = new Image(), u = URL.createObjectURL(file);
        img.onload = () => {
            const r = Math.min(1, 1600 / Math.max(img.width, img.height)), c = document.createElement('canvas');
            c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
            c.toBlob(b => b ? res(b) : rej(new Error('image')), 'image/jpeg', 0.85);
        };
        img.onerror = () => { URL.revokeObjectURL(u); rej(new Error('image')) };
        img.src = u;
    });
}
async function addShots(check, files) {
    flash('Uploading...');
    try {
        for (const f of files) {
            const fd = new FormData(); fd.append('check', check); fd.append('image', await shrink(f), 'screenshot.jpg');
            const r = await call('POST', '/runs/' + token + '/screenshots', fd); S.shots.push({id: r.id, check: r.check});
        }
        flash('Uploaded');
    } catch (e) { flash(e.data && e.data.message ? e.data.message : 'Could not upload that picture') }
    render(); // pictures saved before a failed one must show too
}
async function removeShot(id) {
    try { await call('DELETE', '/runs/' + token + '/screenshots/' + id); S.shots = S.shots.filter(s => s.id !== id); render() }
    catch (e) { flash('Could not remove that picture') }
}
const PALETTE = ['#1f7a4d', '#2563a8', '#c26a00', '#7b3fa0', '#0e8a8a', '#a0522d', '#5b7a00', '#b0338a'];
const UI = {step: null, more: {}};
function secStats(c, items) { let tot = 0, done = 0; items.forEach(({k, idx}) => { for (const l of langs(k, c)) { tot++; if (S.results[c + '.' + idx + '.' + l]) done++ } }); return {tot, done} }
function groupsFor(c) {
    const groups = [];
    list(c).forEach(it => { let g = groups.find(x => x.name === it.k.section); if (!g) { g = {name: it.k.section, items: []}; groups.push(g) } g.items.push(it) });
    return groups;
}
const MAXLEN = {name: 120, phone: 120, android: 40, app: 40};
const REQUIRED = [['name', 'Your name'], ['phone', 'Phone make and model'], ['android', 'Android version'], ['app', 'AKILIMO app version'], ['date', 'Date of the test']];
function missing() { return REQUIRED.filter(([k]) => !String(S.who[k] || '').trim()).map(([k]) => k) }
function go(n) {
    if (UI.step === 0 && n > 0 && missing().length) { UI.showErr = true; render(); const e = document.querySelector('.err'); if (e) e.scrollIntoView({block: 'center'}); return }
    flush(); UI.step = n; render(); window.scrollTo(0, 0)
}
function checkCard(c, k, idx, n) {
    const card = el('div', 'chk'), t = el('div', 'do'); t.append(el('span', 'n', n), document.createTextNode(k.todo)); card.append(t);
    card.append(el('div', 'see', 'You should see: ' + k.see));
    const lg = el('div', 'langs'); let failed = false;
    LANGS.forEach(([code, nm]) => {
        const ls = langs(k, c); if (!ls.includes(code)) return;
        const key = c + '.' + idx + '.' + code, w = el('div', 'lg'); if (ls.length > 1) w.append(el('div', 't', nm));
        if (S.results[key] === 'fail') failed = true;
        const bt = el('div', 'btns');
        [['pass', '✓ Pass', 'p'], ['fail', '✕ Fail', 'x']].forEach(([v, lbl, cl]) => {
            const b = el('button', cl + (S.results[key] === v ? ' on' : ''), lbl);
            b.onclick = () => { if (S.results[key] === v) delete S.results[key]; else S.results[key] = v; save('results', key); render() };
            bt.append(b);
        });
        w.append(bt); lg.append(w);
    });
    card.append(lg);
    const nk = c + '.' + idx, mine = S.shots.filter(s => s.check === nk);
    if (failed || UI.more[nk] || S.notes[nk] || mine.length) {
        const ta = document.createElement('textarea');
        ta.maxLength = 1000; ta.placeholder = 'What went wrong?'; ta.value = S.notes[nk] || ''; ta.oninput = () => { S.notes[nk] = ta.value; save('notes', nk) }; card.append(ta);
        const sh = el('div', 'shots');
        mine.forEach(s => {
            const w = el('div', 'shot'), im = document.createElement('img');
            im.src = BASE + '/runs/' + token + '/screenshots/' + s.id; im.alt = 'Screenshot';
            const x = el('button', '', 'x'); x.title = 'Remove'; x.onclick = () => removeShot(s.id); w.append(im, x); sh.append(w);
        });
        if (sh.childNodes.length) card.append(sh);
        const lab = el('label', 'add', '+ Add a photo'), fi = document.createElement('input');
        fi.type = 'file'; fi.accept = 'image/*'; fi.multiple = true; fi.onchange = () => { if (fi.files.length) addShots(nk, [...fi.files]) };
        lab.append(fi); card.append(lab);
    } else {
        const m = el('button', 'more', '+ Add a note or photo'); m.onclick = () => { UI.more[nk] = true; render() }; card.append(m);
    }
    return card;
}
function startStep() {
    const body = el('div');
    body.append(el('p', 'lead', 'Thank you for testing AKILIMO. This takes a few minutes for each part. Do what each line says on your phone, then press Pass or Fail. Your answers are saved as you go.'));
    const g = el('div', 'who'), hints = {android: ' (Settings > About phone)', app: ' (in Settings)'}, miss = UI.showErr ? missing() : [];
    REQUIRED.forEach(([k, l]) => {
        const w = el('div'); w.append(el('label', '', l + (hints[k] || '') + ' *')); const i = document.createElement('input'); if (k === 'date') i.type = 'date'; if (MAXLEN[k]) i.maxLength = MAXLEN[k]; i.value = S.who[k] || '';
        if (miss.includes(k)) { i.className = 'bad'; w.append(i, el('div', 'err', 'Please fill this in.')) }
        else w.append(i);
        i.oninput = () => { S.who[k] = i.value; i.classList.remove('bad'); const e = w.querySelector('.err'); if (e) e.remove(); save('who', k) };
        g.append(w);
    });
    body.append(g, el('div', 'q', 'Which country are you testing? *'));
    const tabs = el('div', 'tabs');
    Object.entries(COUNTRIES).forEach(([c, nm]) => {
        const cn = counts(c), pct = cn.tot ? Math.round((cn.p + cn.f) / cn.tot * 100) : 0;
        const b = el('button', 'tab' + (tab === c ? ' on' : ''), nm); b.append(el('small', '', pct + '% done'));
        b.onclick = () => { tab = c; UI.step = 0; render() }; tabs.append(b);
    });
    body.append(tabs);
    if (token) { body.append(el('div', 'hint', 'To come back on another phone, open this link:')); body.append(el('div', 'link', BASE + '?run=' + token)) }
    return body;
}
function finishStep() {
    const body = el('div'), cn = counts(tab), pct = cn.tot ? Math.round((cn.p + cn.f) / cn.tot * 100) : 0;
    body.append(el('p', 'lead', pct === 100 ? 'All done. Thank you!' : 'You are ' + pct + '% done with ' + COUNTRIES[tab] + '. You can go back to any part with the dots at the top.'));
    const st = el('div', 'stats'); st.append(el('b', '', COUNTRIES[tab] + ': '), document.createTextNode(cn.p + ' passed, ' + cn.f + ' failed, ' + (cn.tot - cn.p - cn.f) + ' still to do.'));
    const bar = el('div', 'bar'), bi = el('i'); bi.style.width = pct + '%'; bar.append(bi); body.append(st, bar);
    const other = Object.entries(COUNTRIES).filter(([c]) => c !== tab);
    body.append(el('div', 'q', 'Test another country?'));
    const tabs = el('div', 'tabs');
    other.forEach(([c, nm]) => { const b = el('button', 'tab', nm); b.onclick = () => { tab = c; go(1) }; tabs.append(b) });
    body.append(tabs);
    const gp = el('div', 'gaps'); gp.append(el('b', '', 'Known gaps (not your fault if you see them)'));
    ['The long legal texts (consent, deleting your account) are still in English only.', 'The Kiswahili and Kinyarwanda words still need to be checked by a native speaker.', 'Urea and NPK 15:15:15 in Nigeria only show once the AKILIMO team has updated the server.', 'Someone who already accepted the legal pages and then restarts part way through the first set-up does not see the language page again.', 'Tractor access and weed control keep showing as completed even if the answer is changed later.'].forEach(t => gp.append(el('div', '', '- ' + t)));
    body.append(gp);
    return body;
}
function render() {
    app.innerHTML = '';
    const groups = groupsFor(tab), last = groups.length + 1;
    if (UI.step === null) {
        const f = groups.findIndex(g => { const q = secStats(tab, g.items); return q.done < q.tot });
        UI.step = !S.who.name ? 0 : (f < 0 ? last : f + 1);
    }
    if (UI.step > last) UI.step = last;
    const step = UI.step, color = step === 0 || step === last ? PALETTE[0] : PALETTE[(step - 1) % PALETTE.length];
    app.style.setProperty('--c', color);
    app.append(el('h1', '', 'AKILIMO phone test'), el('div', 'sub', 'IITA Internal Use' + (step > 0 ? ' · ' + COUNTRIES[tab] : '')));
    const dots = el('div', 'dots');
    for (let i = 0; i <= last; i++) {
        const col = i === 0 || i === last ? PALETTE[0] : PALETTE[(i - 1) % PALETTE.length];
        let cls = 'dot';
        if (i > 0 && i < last) { const q = secStats(tab, groups[i - 1].items); if (q.done === q.tot) cls += ' fin'; else if (q.done > 0) cls += ' part' }
        if (i === step) cls += ' cur';
        const d = el('button', cls, i === 0 ? '★' : i === last ? '✓' : String(i)); d.style.setProperty('--d', col);
        d.title = i === 0 ? 'Start' : i === last ? 'Finish' : groups[i - 1].name.replace(/^\d+\.\s*/, '');
        d.onclick = () => go(i); dots.append(d);
    }
    app.append(dots);
    const card = el('div', 'stepcard');
    const title = step === 0 ? 'About you and your phone' : step === last ? 'Finish' : groups[step - 1].name.replace(/^\d+\.\s*/, '');
    const head = el('div', 'stephead'); head.append(el('span', 'k', step === 0 ? 'Start' : step === last ? 'Done' : 'Part ' + step + ' of ' + (last - 1)), el('h2', '', title));
    if (step > 0 && step < last) { const q = secStats(tab, groups[step - 1].items); head.append(el('span', 'k2', q.done + ' of ' + q.tot + ' answered')) }
    card.append(head);
    const body = el('div', 'stepbody');
    if (step === 0) body.append(startStep());
    else if (step === last) body.append(finishStep());
    else groups[step - 1].items.forEach(({k, idx, n}) => body.append(checkCard(tab, k, idx, n)));
    card.append(body); app.append(card);
    const nav = el('div', 'nav');
    const back = el('button', 'bk', 'Back'); back.disabled = step === 0; back.onclick = () => go(step - 1);
    const next = el('button', 'nx', step === last ? 'Back to start' : step === last - 1 ? 'Finish' : 'Next'); next.onclick = () => go(step === last ? 0 : step + 1);
    nav.append(back, next); app.append(nav);
}
function restorePending() {
    try {
        const p = JSON.parse(localStorage.getItem(PENDING) || 'null');
        if (!p || p.token !== token || !p.changes) return;
        for (const part of ['who', 'results', 'notes']) for (const [k, v] of Object.entries(p.changes[part] || {})) { if (v === null) delete S[part][k]; else S[part][k] = v; CH[part][k] = v }
        if (hasChanges()) { dirty = true; setTimeout(flush, 0) }
    } catch (_) {}
}
async function start() {
    // The form stays out of reach until the saved run is loaded, so nothing typed can be replaced by the older server copy
    app.replaceChildren(el('p', null, 'Loading...'));
    const fromUrl = new URLSearchParams(location.search).get('run');
    let saved = null; try { saved = localStorage.getItem(KEY) } catch (_) {}
    for (const t of [fromUrl, saved]) {
        if (!t) continue;
        try { S = await call('GET', '/runs/' + t); S.who = Object.assign({name: '', phone: '', android: '', app: '', date: ''}, S.who); S.results = Array.isArray(S.results) || !S.results ? {} : S.results; S.notes = Array.isArray(S.notes) || !S.notes ? {} : S.notes; if (!S.who.date) S.who.date = today(); token = t; restorePending(); break }
        catch (e) {
            if (e.status === 404) continue; // this run is gone: try the next one, then start a new one
            // A busy server or no internet is not a missing run: keep the saved link and let the tester try again
            const msg = el('p', null, 'Could not open your saved test. Check your internet and try again.'), retry = el('button', 'nx', 'Try again'); retry.onclick = start;
            app.replaceChildren(msg, retry); return;
        }
    }
    if (!token) { try { token = (await call('POST', '/runs')).token } catch (_) { flash('Could not start. Check your internet and reload the page.') } }
    if (token) { try { localStorage.setItem(KEY, token) } catch (_) {} }
    UI.step = null;
    render();
}
start();
</script>
</body>
</html>
