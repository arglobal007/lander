/**
 * Order Edit Text Copier & Messenger Formatter Module
 * Formats multi-product order info for 1-click clipboard & WhatsApp synchronization.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    function copyEditOrderInfo(btn = null) {
        const getVal = id => document.getElementById(id)?.value?.trim() || '';
        const name = getVal('editCustomerName');
        let phone = getVal('editCustomerPhone').replace(/\D+/g, '');
        if (phone.startsWith('880')) phone = phone.slice(2); else if (phone.startsWith('88')) phone = phone.slice(2);
        if (phone && !phone.startsWith('0')) phone = '0' + phone;

        const addr = getVal('editShippingAddress'), size = getVal('editCustomerSize'), color = getVal('editCustomerColor'), note = getVal('editCustomerNote');
        const calcRes = typeof window.recalcEditOrderTotal === 'function' ? window.recalcEditOrderTotal() : { total: 0 };
        const total = calcRes.total || 0, lines = [name, phone, addr], prodLines = [];

        document.querySelectorAll('#editProductRows .edit-item-row').forEach(row => {
            const sel = row.querySelector('.edit-prod-select'), qty = Math.max(1, Number(row.querySelector('.edit-prod-qty')?.value || 1));
            const isCustom = sel?.value === 'custom', pName = isCustom ? (row.querySelector('.edit-custom-name')?.value?.trim() || 'কাস্টম পণ্য') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
            let itemStr = `${pName} × ${qty}`;
            if (size) itemStr += ` [সাইজ: ${size}]`;
            if (color) itemStr += ` [কালার: ${color}]`;
            prodLines.push(itemStr);
        });
        if (prodLines.length > 0) lines.push(prodLines.join('\n'));
        lines.push(`COD: ৳${total.toLocaleString('en-IN')}`);
        if (note) lines.push(`নোট: ${note}`);
        const textToCopy = lines.filter(Boolean).join('\n');
        if (typeof window.copyToClipboard === 'function') {
            window.copyToClipboard(textToCopy, btn || document.getElementById('editCopyMessengerBtn'));
        }
        return textToCopy;
    }

    window.OrderEditCopier = {
        copyEditOrderInfo
    };
    window.copyEditOrderInfo = copyEditOrderInfo;
})(window);
