/**
 * Offline Order Queue: FAANG-Grade IndexedDB Client Store & Auto-Drain Sync
 * Guarantees zero order loss during network outages (Village/Lift offline resilience)
 * 
 * Line Limit: Strictly < 250 lines (Global Rule 3)
 * @version 1.0.0
 */

(function (window, document) {
  'use strict';

  const DB_NAME = 'kb_offline_vault';
  const DB_VERSION = 1;
  const STORE_NAME = 'offline_draft_orders';

  let dbPromise = null;
  let isDraining = false;

  function openDatabase() {
    if (dbPromise) return dbPromise;
    dbPromise = new Promise((resolve, reject) => {
      if (!('indexedDB' in window)) {
        return reject(new Error('IndexedDB not supported'));
      }
      const req = window.indexedDB.open(DB_NAME, DB_VERSION);
      req.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains(STORE_NAME)) {
          const store = db.createObjectStore(STORE_NAME, { keyPath: 'id', autoIncrement: true });
          store.createIndex('created_at', 'created_at', { unique: false });
          store.createIndex('status', 'status', { unique: false });
        }
      };
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
    return dbPromise;
  }

  const OfflineOrderQueue = {
    async saveDraft(payload) {
      const db = await openDatabase();
      const draftCode = 'DRAFT-' + Math.floor(100000 + Math.random() * 900000);
      const record = {
        draft_code: draftCode,
        payload: payload,
        created_at: new Date().toISOString(),
        status: 'pending',
        attempts: 0
      };

      return new Promise((resolve, reject) => {
        const tx = db.transaction([STORE_NAME], 'readwrite');
        const store = tx.objectStore(STORE_NAME);
        const addReq = store.add(record);
        addReq.onsuccess = () => {
          record.id = addReq.result;
          this.updateBadgeUI();
          resolve(record);
        };
        addReq.onerror = () => reject(addReq.error);
      });
    },

    async getAllDrafts() {
      const db = await openDatabase();
      return new Promise((resolve, reject) => {
        const tx = db.transaction([STORE_NAME], 'readonly');
        const store = tx.objectStore(STORE_NAME);
        const req = store.getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => reject(req.error);
      });
    },

    async deleteDraft(id) {
      const db = await openDatabase();
      return new Promise((resolve, reject) => {
        const tx = db.transaction([STORE_NAME], 'readwrite');
        const store = tx.objectStore(STORE_NAME);
        const req = store.delete(id);
        req.onsuccess = () => {
          this.updateBadgeUI();
          resolve(true);
        };
        req.onerror = () => reject(req.error);
      });
    },

    async drainQueue() {
      if (isDraining || !navigator.onLine) return;
      isDraining = true;
      this.updateBadgeUI(true);

      try {
        const drafts = await this.getAllDrafts();
        const pending = drafts.filter(d => d.status === 'pending' || d.status === 'failed');

        if (pending.length === 0) {
          isDraining = false;
          this.updateBadgeUI();
          return;
        }

        const endpoint = window.MANUAL_ORDER_ENDPOINT || 'ajax_create_order.php';
        let syncedCount = 0;

        for (const draft of pending) {
          try {
            const res = await fetch(endpoint, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(draft.payload)
            });
            const data = await res.json();

            if (data && data.success) {
              await this.deleteDraft(draft.id);
              syncedCount++;
            }
          } catch (e) {
            console.warn('[OfflineQueue] Sync failed for draft:', draft.draft_code, e);
          }
        }

        if (syncedCount > 0) {
          if (typeof playOrderChime === 'function') playOrderChime();
          if (window.VipAudio?.playChime) window.VipAudio.playChime('success');
          if (typeof notify === 'function') {
            notify(`✅ ${syncedCount}টি অফলাইন অর্ডার সফলভাবে সার্ভারে সিঙ্ক হয়েছে!`, 'success');
          }
          // Dispatch event for table refresh
          window.dispatchEvent(new CustomEvent('kb:offline_synced', { detail: { count: syncedCount } }));
        }
      } catch (err) {
        console.error('[OfflineQueue] Drain error:', err);
      } finally {
        isDraining = false;
        this.updateBadgeUI();
      }
    },

    async updateBadgeUI(syncing = false) {
      let badge = document.getElementById('offlineQueueBadge');
      const drafts = await this.getAllDrafts().catch(() => []);
      const count = drafts.length;

      if (count === 0) {
        if (badge) badge.classList.add('hidden');
        return;
      }

      if (!badge) {
        badge = document.createElement('div');
        badge.id = 'offlineQueueBadge';
        document.body.appendChild(badge);
      }

      badge.classList.remove('hidden');
      badge.innerHTML = `
        <div class="inline-flex items-center gap-2 px-3 py-2 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-lg text-xs font-bold border border-amber-300">
          <i class="fas ${syncing ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-up'} text-sm"></i>
          <span>${syncing ? 'সিঙ্ক হচ্ছে...' : `${count}টি অফলাইন ড্রাফট জমা আছে`}</span>
          ${!syncing ? `
            <button type="button" onclick="window.OfflineOrderQueue.drainQueue()" class="ml-1 px-2 py-0.5 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[10px] font-extrabold uppercase transition">
              সিঙ্ক
            </button>
          ` : ''}
        </div>
      `;
    },

    init() {
      openDatabase().then(() => {
        this.updateBadgeUI();
        if (navigator.onLine) this.drainQueue();
      }).catch(err => {
        console.warn('[OfflineQueue] Init warning:', err.message);
      });

      window.addEventListener('online', () => {
        if (typeof notify === 'function') {
          notify('ইন্টারনেট সংযোগ ফিরে এসেছে! অফলাইন অর্ডার সিঙ্ক হচ্ছে...', 'info');
        }
        this.drainQueue();
      });

      // Periodic drain check every 45s if online
      setInterval(() => {
        if (navigator.onLine) this.drainQueue();
      }, 45000);
    }
  };

  window.OfflineOrderQueue = OfflineOrderQueue;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => OfflineOrderQueue.init());
  } else {
    OfflineOrderQueue.init();
  }
})(window, document);
