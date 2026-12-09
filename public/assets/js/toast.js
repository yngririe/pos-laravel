/**
 * Shared toast for pages that don't load main.js (Orders, Served).
 * window.showToast(message, 'success' | 'error'). If main.js already defined it, that one is kept.
 */
(function () {
    'use strict';
    if (typeof window.showToast === 'function') return;

    window.showToast = function (msg, type) {
        let toast = document.getElementById('pos-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'pos-toast';
            toast.setAttribute('role', 'status');
            toast.style.cssText = 'position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);'
                + 'color:#fff;padding:13px 22px;border-radius:10px;font-size:13.5px;font-family:"DM Sans",Poppins,sans-serif;'
                + 'line-height:1.5;white-space:pre-line;max-width:min(320px,90vw);text-align:center;z-index:9999;opacity:0;'
                + 'transition:opacity .25s,transform .25s;box-shadow:0 8px 24px rgba(0,0,0,.25);';
            document.body.appendChild(toast);
        }
        toast.style.background = type === 'error' ? '#c0392b' : '#2D6A4F';
        toast.textContent = msg;
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) translateY(0)';
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-50%) translateY(10px)';
        }, type === 'error' ? 4500 : 3500);
    };
})();
