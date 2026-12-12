/* ফটো কার্ড বিডি — প্লাগইনের পাতার ছোট কাজ: পরীক্ষা/আবার চেষ্টা, ডিফল্ট ছবি বাছাই, কপি */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var run = e.target.closest && e.target.closest('.pcbd-run');
        if (run) {
            e.preventDefault();
            if (!window.PCBDQueue) { alert('পাতাটা রিফ্রেশ করে আবার চাপুন।'); return; }
            var id = parseInt(run.getAttribute('data-post'), 10);
            run.classList.add('is-busy');
            window.PCBDQueue.create(id).then(function (r) { if (!r || !r.ok) run.classList.remove('is-busy'); });
            return;
        }
        var cp = e.target.closest && e.target.closest('.pcbd-copy');
        if (cp) {
            var t = document.querySelector(cp.getAttribute('data-target'));
            if (t) { t.select(); try { navigator.clipboard.writeText(t.value); } catch (x) { document.execCommand('copy'); } cp.textContent = 'কপি হয়েছে ✓'; }
        }
    });
    // কার্ড শেষ হলে (ফেসবুকেও) পাতা হালনাগাদ — নতুন ছবি ও হিসাব দেখাতে
    window.addEventListener('pcbd:update', function (ev) {
        var s = ev.detail || {};
        if (s.status === 'done' || s.status === 'failed') setTimeout(function () { location.reload(); }, 2500);
    });

    // সেটিংস: ডিফল্ট ছবি
    var pick = document.getElementById('pcbdFbPick');
    if (pick && window.wp && wp.media) {
        var input = document.getElementById('pcbdFb'), box = document.getElementById('pcbdFbImg'), clear = document.getElementById('pcbdFbClear'), frame;
        pick.addEventListener('click', function () {
            if (!frame) {
                frame = wp.media({ title: 'ডিফল্ট ছবি বাছুন', button: { text: 'এই ছবি' }, library: { type: 'image' }, multiple: false });
                frame.on('select', function () {
                    var a = frame.state().get('selection').first().toJSON();
                    input.value = a.id;
                    var u = (a.sizes && (a.sizes.medium || a.sizes.full) || a).url;
                    box.innerHTML = '<img src="' + u + '" alt="">';
                    clear.hidden = false;
                });
            }
            frame.open();
        });
        clear.addEventListener('click', function () { input.value = 0; box.innerHTML = '<span class="dashicons dashicons-format-image"></span>'; clear.hidden = true; });
    }
})();
