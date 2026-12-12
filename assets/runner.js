/* Photo Card BD — অ্যাডমিন পেজে বাকি থাকা ফটোকার্ড তৈরি (খবর প্রকাশের পর, শিডিউল করা খবরসহ) */
(function () {
    'use strict';
    var C = window.PCBD;
    if (!C || window.PCBDQueue) return;

    var queue = [], running = false, seen = {}, loader = null, pill = null;
    var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var short = function (s) { s = String(s || ''); return s.length > 48 ? s.slice(0, 46) + '…' : s; };

    function ajax(action, data) {
        var fd = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
        fd.append('action', action);
        fd.append('nonce', C.nonce);
        return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .catch(function () { return { ok: false }; });
    }

    function loadRunner() {
        if (window.PCBDRunner) return Promise.resolve();
        if (loader) return loader;
        loader = new Promise(function (res, rej) {
            var s = document.createElement('script');
            s.src = C.runner; s.async = true;
            s.onload = function () { res(); };
            s.onerror = function () { loader = null; rej(new Error('runner')); };
            document.head.appendChild(s);
        });
        return loader;
    }

    // নিচে ডানে ছোট "তৈরি হচ্ছে" চিহ্ন
    function showPill(text) {
        if (!pill) { pill = document.createElement('div'); pill.className = 'pcbd-float'; document.body.appendChild(pill); }
        pill.innerHTML = '<span class="pcbd-spin"></span><span>' + esc(text) + '</span>';
        pill.hidden = false;
    }
    function hidePill() { if (pill) pill.hidden = true; }

    function toast(kind, text, url, label) {
        var n = window.wp && wp.data && wp.data.dispatch && C.block ? wp.data.dispatch('core/notices') : null;
        if (n && n.createNotice) {
            n.createNotice(kind === 'ok' ? 'success' : kind === 'warn' ? 'warning' : 'error', text,
                { id: 'pcbd-' + Date.now(), isDismissible: true, actions: url ? [{ label: label || 'দেখুন', url: url }] : [] });
            return;
        }
        var t = document.createElement('div');
        t.className = 'pcbd-toast ' + kind;
        t.innerHTML = '<b>Photo Card BD</b><span>' + esc(text) + '</span>' + (url ? '<a href="' + esc(url) + '" target="_blank" rel="noopener">' + esc(label || 'দেখুন') + '</a>' : '') + '<button type="button" aria-label="বন্ধ">×</button>';
        t.querySelector('button').onclick = function () { t.remove(); };
        document.body.appendChild(t);
        setTimeout(function () { t.classList.add('on'); }, 20);
        setTimeout(function () { t.classList.remove('on'); setTimeout(function () { t.remove(); }, 400); }, 12000);
    }

    // এডিটরের বক্স ও পোস্টের তালিকায় অবস্থা হালনাগাদ
    function emit(state) {
        window.dispatchEvent(new CustomEvent('pcbd:update', { detail: state }));
        if (!state.html) return;
        document.querySelectorAll('.pcbd-box[data-post="' + state.post_id + '"] .pcbd-box-state').forEach(function (el) { el.innerHTML = state.html; });
        var row = document.getElementById('post-' + state.post_id);
        var cell = row && row.querySelector('td.column-pcbd');
        if (cell) cell.innerHTML = state.html;
    }
    var WORKING = '<span class="pcbd-st wait">⏳ তৈরি হচ্ছে…</span>';

    function runOne(j) {
        // সার্ভারে আঁকা (WordPress.org সংস্করণ): এখানে কিছু আঁকা হয় না, photocardbd.com-এর রোবট ১–২ মিনিটে কার্ড বানিয়ে পোস্ট করে
        if (!C.runner) {
            emit({ post_id: j.post_id, status: 'working', html: WORKING });
            var k = 'pcbd_told_' + j.job, told = false;
            try { told = !!sessionStorage.getItem(k); sessionStorage.setItem(k, '1'); } catch (e) {}
            if (!told) toast('ok', '⏳ ফটোকার্ড photocardbd.com-এ তৈরি হচ্ছে — ১–২ মিনিটে তৈরি হয়ে (চালু থাকলে) ফেসবুক পেজে যাবে: ' + short(j.title));
            return Promise.resolve();
        }
        showPill('ফটোকার্ড তৈরি হচ্ছে: ' + short(j.title));
        emit({ post_id: j.post_id, status: 'working', html: WORKING });
        return loadRunner().then(function () {
            return window.PCBDRunner.run(j.data_url, {
                image: j.image,
                onStep: function (s) { showPill((s === 'post' ? 'ফেসবুকে পোস্ট হচ্ছে: ' : 'ফটোকার্ড তৈরি হচ্ছে: ') + short(j.title)); }
            });
        }, function () {
            return { ok: false, code: 'load', message: 'Photo Card BD-এর ফাইল লোড হয়নি — ইন্টারনেট দেখে পেজ রিফ্রেশ করুন।' };
        }).then(function (res) {
            if (!res.ok && res.code === 'busy') {   // অন্য ট্যাবে চলছে বা আগের পেজে আটকে ছিল — একটু পরে আবার দেখা
                hidePill();
                if (!j.retried) setTimeout(function () { delete seen[j.job]; j.retried = 1; enqueue([j]); }, 130000);
                return;
            }
            if (res.code === 'load') { hidePill(); toast('err', res.message); return; }
            var fd = new FormData();
            fd.append('post_id', j.post_id);
            fd.append('job', j.job);
            fd.append('status', res.ok ? 'done' : 'failed');
            fd.append('message', res.message || '');
            if (res.ok && res.blob) fd.append('card', res.blob, 'card.jpg');
            return ajax('pcbd_result', fd).then(function (r) {
                hidePill();
                var st = r && r.state;
                if (st) emit(st);
                var out = res.result || {};
                if (res.ok && out.fb_ok) toast('ok', '✅ ফটোকার্ড ফেসবুক পেজে পোস্ট হয়েছে — ' + short(j.title), out.fb_url, 'ফেসবুকে দেখুন');
                else if (res.ok && out.fb_ok === false) toast('warn', '🖼️ কার্ড তৈরি হয়েছে, তবে ' + (res.message || 'ফেসবুকে পোস্ট হয়নি।'), st && st.card, 'কার্ড দেখুন');
                else if (res.ok) toast('ok', '🖼️ ফটোকার্ড তৈরি হয়েছে — ' + short(j.title), st && st.card, 'কার্ড দেখুন');
                else toast('err', 'ফটোকার্ড হয়নি: ' + (res.message || 'আবার চেষ্টা করুন।'));
            });
        }).catch(function () { hidePill(); });
    }

    function drain() {
        if (running || !queue.length) return;
        running = true;
        var j = queue.shift();
        runOne(j).then(function () { running = false; drain(); });
    }
    function enqueue(list) {
        (list || []).forEach(function (j) { if (seen[j.job]) return; seen[j.job] = 1; queue.push(j); });
        drain();
    }
    function pull(postId) {
        return ajax('pcbd_pending', postId ? { post_id: postId } : {}).then(function (r) { if (r && r.ok) enqueue(r.jobs); return r; });
    }
    function create(postId) {
        return ajax('pcbd_create', { post_id: postId }).then(function (r) {
            if (r && r.state) emit(r.state);
            if (r && r.ok && r.run) enqueue([r.run]);
            else toast('err', (r && r.message) || 'কার্ড বানানো শুরু করা যায়নি।');
            return r;
        });
    }
    window.PCBDQueue = { pull: pull, enqueue: enqueue, create: create };

    // ক্লাসিক এডিটরের "আবার কার্ড বানিয়ে পোস্ট"
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.pcbd-again');
        if (!b) return;
        e.preventDefault();
        var box = b.closest('.pcbd-box');
        b.disabled = true;
        create(parseInt(box.getAttribute('data-post'), 10)).then(function () { b.disabled = false; });
    });

    // ব্লক এডিটরে "Publish" শেষ হলেই ওই খবরের কার্ড
    if (C.block && window.wp && wp.data && wp.data.subscribe) {
        var was = null, saving = false;
        wp.data.subscribe(function () {
            var ed = wp.data.select('core/editor');
            if (!ed || !ed.getCurrentPostId) return;
            var st = ed.getCurrentPostAttribute('status');
            var sv = ed.isSavingPost() && !ed.isAutosavingPost();
            if (was === null) was = st;
            if (saving && !sv) {
                if (st === 'publish' && was !== 'publish') { var id = ed.getCurrentPostId(); setTimeout(function () { pull(id); }, 700); }
                was = st;
            }
            saving = sv;
        });
    }

    // পেজ খুললেই: আগের বাকি কাজ (শিডিউল করা খবর, মোবাইল অ্যাপ থেকে প্রকাশ, ক্লাসিক এডিটরের Publish)
    var start = function () { if (C.pending) pull(0); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
