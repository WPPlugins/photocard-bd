/* Photo Card BD — ব্লক এডিটরের সাইডবারে "Photo Card BD" প্যানেল (বিল্ড ছাড়া, সরাসরি wp.* দিয়ে) */
(function (wp) {
    'use strict';
    if (!wp || !wp.plugins || !wp.element) return;
    var h = wp.element.createElement, useState = wp.element.useState, useEffect = wp.element.useEffect, RawHTML = wp.element.RawHTML;
    var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
    var C = wp.components, useSelect = wp.data.useSelect, useDispatch = wp.data.useDispatch;
    var D = window.PCBDEditor || {};
    if (!Panel) return;

    var TEXT = { queued: '⏳ তৈরি হচ্ছে…', working: '⏳ তৈরি হচ্ছে…' };

    function Box() {
        var sel = useSelect(function (s) {
            var e = s('core/editor');
            return { meta: e.getEditedPostAttribute('meta') || {}, status: e.getCurrentPostAttribute('status'), id: e.getCurrentPostId() };
        }, []);
        var editPost = useDispatch('core/editor').editPost;
        var st = useState(D.state || null), state = st[0], setState = st[1];
        var bz = useState(false), busy = bz[0], setBusy = bz[1];

        useEffect(function () {
            var f = function (e) { if (e.detail && e.detail.post_id === sel.id) setState(function (old) { return Object.assign({}, old || {}, e.detail); }); };
            window.addEventListener('pcbd:update', f);
            return function () { window.removeEventListener('pcbd:update', f); };
        }, [sel.id]);

        if (!D.connected) {
            return h(Panel, { name: 'pcbd-panel', title: 'Photo Card BD', className: 'pcbd-panel' },
                h('p', null, 'অ্যাকাউন্ট যুক্ত নেই।'),
                h(C.Button, { variant: 'secondary', href: D.settings }, 'যুক্ত করুন'));
        }

        var raw = sel.meta._pcbd_on;
        var on = (raw === '' || raw === undefined || raw === null) ? !!D.auto : raw === '1';
        var published = sel.status === 'publish';
        var has = state && state.status;
        var children = [];

        if (!published || !has) {
            children.push(h(C.ToggleControl, {
                key: 't', checked: on, __nextHasNoMarginBottom: true,
                label: D.fb_ok ? 'প্রকাশের সময় ফটোকার্ড বানিয়ে ফেসবুকে পোস্ট' : 'প্রকাশের সময় ফটোকার্ড বানান',
                onChange: function (v) { editPost({ meta: { _pcbd_on: v ? '1' : '0' } }); }
            }));
        }
        children.push(h('p', { key: 'f', className: 'pcbd-help' + (D.fb_ok ? '' : ' warn') }, D.fb_text));
        if (has) {
            children.push(state.html ? h(RawHTML, { key: 's', className: 'pcbd-panel-state' }, state.html)
                                     : h('div', { key: 's', className: 'pcbd-panel-state' }, TEXT[state.status] || ''));
        }
        if (state && state.card) children.push(h('img', { key: 'c', src: state.card, alt: '', className: 'pcbd-panel-card' }));
        if (published && !(state && (state.status === 'queued' || state.status === 'working'))) {
            children.push(h(C.Button, {
                key: 'b', variant: 'secondary', isBusy: busy, disabled: busy, className: 'pcbd-panel-btn',
                onClick: function () {
                    if (!window.PCBDQueue) return;
                    setBusy(true);
                    window.PCBDQueue.create(sel.id).then(function () { setBusy(false); }, function () { setBusy(false); });
                }
            }, has ? 'আবার কার্ড বানিয়ে পোস্ট' : 'এখন কার্ড বানিয়ে পোস্ট'));
        }
        children.push(h('p', { key: 'd', className: 'pcbd-help' }, 'ডিজাইন: ' + (D.favs && D.favs.length ? '⭐ ' + D.favs.join(', ') : 'বেশি ব্যবহার করা ডিজাইন')));
        if (!published) children.push(h('p', { key: 'i', className: 'pcbd-help' }, 'ফিচার্ড ইমেজ দিন — সেই ছবি দিয়েই কার্ড হবে।'));

        return h(Panel, { name: 'pcbd-panel', title: 'Photo Card BD', className: 'pcbd-panel', initialOpen: true }, children);
    }

    wp.plugins.registerPlugin('photocard-bd', { render: Box, icon: 'format-image' });
})(window.wp);
