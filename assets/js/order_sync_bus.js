/**
 * Sector 1: Unified Cross-Panel Order Sync Event Bus (FAANG-Grade Architecture)
 * Instant synchronization between Orders Hub, Courier Hub, Admin Dashboard, and Employee Desk.
 * Uses BroadcastChannel API with localStorage and CustomEvent fallback.
 * Strictly adheres to Rule 3 (< 150 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
(function() {
    'use strict';

    const CHANNEL_NAME = 'kb_order_sync_channel';
    const STORAGE_KEY = 'kb_order_sync_payload';
    let channel = null;

    try {
        if (typeof window !== 'undefined' && 'BroadcastChannel' in window) {
            channel = new BroadcastChannel(CHANNEL_NAME);
        }
    } catch (e) {
        console.warn('[OrderSyncBus] BroadcastChannel unavailable, fallback to storage:', e);
    }

    const listeners = new Set();

    function notify(eventData) {
        listeners.forEach(cb => {
            try {
                cb(eventData);
            } catch (err) {
                console.error('[OrderSyncBus] Listener error:', err);
            }
        });
    }

    const OrderSyncBus = {
        broadcast(type, payload = {}) {
            const message = {
                type: String(type || 'order_updated'),
                payload: payload || {},
                timestamp: Date.now()
            };

            // 1. Dispatch locally to current window
            try {
                window.dispatchEvent(new CustomEvent('kb:order_sync', { detail: message }));
            } catch (e) {}

            // 2. Broadcast across tabs via BroadcastChannel
            if (channel) {
                try {
                    channel.postMessage(message);
                } catch (e) {}
            }

            // 3. Fallback broadcast via localStorage
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify(message));
            } catch (e) {}
        },

        subscribe(callback) {
            if (typeof callback === 'function') {
                listeners.add(callback);
            }
            return () => listeners.delete(callback);
        }
    };

    // Internal Listeners
    window.addEventListener('kb:order_sync', (e) => {
        if (e && e.detail) notify(e.detail);
    });

    if (channel) {
        channel.onmessage = (e) => {
            if (e && e.data) notify(e.data);
        };
    }

    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY && e.newValue) {
            try {
                const data = JSON.parse(e.newValue);
                notify(data);
            } catch (err) {}
        }
    });

    window.OrderSyncBus = OrderSyncBus;
})();
