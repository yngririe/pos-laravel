/**
 * Manual receipt printing for the Orders and Served pages.
 *
 * Any element with [data-print-order="<order id>"] prints that order's receipt on click. It works even
 * when "print automatically" is off in Settings > Printer, and the paper width and copies still follow
 * the branch's printer settings. The Bluetooth connection is owned by the POS shell (parent window), so
 * it stays alive between pages.
 *
 * Pages set window.ORDER_RECEIPT_URL (with __ID__ in place of the id) and window.RECEIPT_SETTINGS_URL.
 */
(function () {
    'use strict';

    function printer() {
        if (window.BluetoothPrinter) return window.BluetoothPrinter;
        try {
            if (window.parent !== window && window.parent.BluetoothPrinter) return window.parent.BluetoothPrinter;
        } catch (e) { /* cross-origin parent: no shared printer */ }
        return null;
    }

    function toast(message, type) {
        if (typeof window.showToast === 'function') { window.showToast(message, type || 'success'); return; }
        let el = document.getElementById('manual-print-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'manual-print-toast';
            el.setAttribute('role', 'status');
            el.style.cssText = 'position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:9999;padding:12px 18px;border-radius:12px;color:#fff;font:600 14px Poppins,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:90vw;text-align:center';
            document.body.appendChild(el);
        }
        el.style.background = type === 'error' ? '#B3392B' : '#1C3924';
        el.textContent = message;
        el.style.display = 'block';
        clearTimeout(el._t);
        el._t = setTimeout(function () { el.style.display = 'none'; }, 3500);
    }

    async function getJson(url) {
        const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        let data = null;
        try { data = await res.json(); } catch (e) { /* not JSON */ }
        if (!res.ok || !data || data.success === false) {
            throw new Error((data && data.message) || 'Could not load the order.');
        }
        return data;
    }

    let busy = false;

    async function printOrder(orderId, button) {
        if (busy) return;
        const bt = printer();
        if (!bt) { toast('Bluetooth printer is not available on this page.', 'error'); return; }

        busy = true;
        const label = button.textContent;
        button.disabled = true;
        button.textContent = 'Printing…';

        try {
            // Connect first: opening the Bluetooth chooser needs the tap that started this action.
            if (!bt.isConnected()) {
                if (localStorage.getItem('twistroll_printer_id')) {
                    try { await bt.reconnect(); } catch (e) { await bt.connect(); }
                } else {
                    await bt.connect();
                }
            }

            const [orderRes, settingsRes] = await Promise.all([
                getJson(String(window.ORDER_RECEIPT_URL || '').replace('__ID__', encodeURIComponent(orderId))),
                getJson(window.RECEIPT_SETTINGS_URL || '/receipt-settings'),
            ]);

            await bt.print(orderRes.order, settingsRes.settings || {});
            toast('Receipt printed.', 'success');
        } catch (err) {
            console.error('[Printer] Manual print failed:', err);
            toast(err && err.message ? 'Print failed: ' + err.message : 'Print failed. Check the printer and try again.', 'error');
        } finally {
            button.disabled = false;
            button.textContent = label;
            busy = false;
        }
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-print-order]');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation(); // do not trigger a card click or close a menu underneath
        printOrder(button.getAttribute('data-print-order'), button);
    });
})();
