<?php
declare(strict_types=1);
/**
 * Orders Hub - Modals & Drawers Component
 * Houses the Fraud Check, Delete Confirmation, Pathao Push, Courier Tracking, and Order Spotlight Drawer.
 */
?>
<div id="ordersToastHost" class="fixed right-6 top-20 z-50 flex flex-col gap-3"></div>

<!-- Fraud Check Modal -->
<div id="fraudCheckModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-500 bg-opacity-75 transition-opacity" aria-hidden="true" data-modal-close="fraudCheckModal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>
        <div class="inline-block transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fa-solid fa-shield-halved text-indigo-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg font-medium leading-6 text-slate-900" id="modal-title">Manual Fraud Check</h3>
                        <div class="mt-2">
                            <p class="text-sm text-slate-500 mb-4">Enter a phone number to check fraud status across all couriers.</p>
                            <form id="fraudCheckForm" class="space-y-4">
                                <div>
                                    <label for="fraudPhone" class="block text-sm font-medium text-slate-700">Phone Number</label>
                                    <input type="tel" id="fraudPhone" name="phone" autocomplete="tel" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" placeholder="01XXXXXXXXX" required>
                                </div>
                                <div id="fraudResult" class="hidden rounded-md bg-slate-50 p-4 text-sm">
                                    <!-- Results will be injected here -->
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <button type="submit" form="fraudCheckForm" class="inline-flex w-full justify-center rounded-md border border-transparent bg-indigo-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-sm">Check</button>
                <button type="button" class="mt-3 inline-flex w-full justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-base font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm" data-modal-close="fraudCheckModal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirm Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 p-4" role="dialog" aria-modal="true">
    <div class="mx-auto flex h-full max-w-md items-center justify-center">
        <div class="w-full rounded-2xl bg-white p-6 shadow-xl">
            <h2 class="text-lg font-semibold text-slate-900 mb-2">Confirm Deletion</h2>
            <p class="text-sm text-slate-600" data-confirm-message>Are you sure you want to delete the selected orders?</p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-900" data-confirm="cancel">Cancel</button>
                <button type="button" class="rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700" data-confirm="accept">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Pathao Push Modal -->
<div id="pathaoPushModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex min-h-screen items-end justify-center px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-slate-500 bg-opacity-75 transition-opacity" aria-hidden="true" data-modal-close="pathaoPushModal"></div>
        <span class="hidden sm:inline-block sm:h-screen sm:align-middle" aria-hidden="true">&#8203;</span>
        <div class="inline-block transform overflow-hidden rounded-2xl bg-white text-left align-bottom shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:align-middle">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fa-solid fa-motorcycle text-red-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg font-medium leading-6 text-slate-900" id="modal-title">Push to Pathao</h3>
                        <div class="mt-2">
                            <p class="text-sm text-slate-500 mb-4">Select City and Zone to create order in Pathao.</p>
                            <form id="pathaoPushForm" class="space-y-4">
                                <input type="hidden" name="order_id" id="pathaoOrderId">
                                <div>
                                    <label for="pathaoCity" class="block text-sm font-medium text-slate-700">City</label>
                                    <select id="pathaoCity" name="city_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm" required>
                                        <option value="">Select City</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="pathaoZone" class="block text-sm font-medium text-slate-700">Zone</label>
                                    <select id="pathaoZone" name="zone_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-red-500 focus:ring-red-500 sm:text-sm" required disabled>
                                        <option value="">Select Zone</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                <button type="submit" form="pathaoPushForm" class="inline-flex w-full justify-center rounded-md border border-transparent bg-red-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-sm">Confirm Push</button>
                <button type="button" class="mt-3 inline-flex w-full justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-base font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm" data-modal-close="pathaoPushModal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/courier_tracking_modal.php'; ?>

<!-- Order Spotlight Drawer -->
<div id="orderDrawer" class="pointer-events-none fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-2xs hidden" role="dialog" aria-modal="true">
    <aside class="ml-auto flex h-full w-full max-w-xl flex-col bg-white shadow-2xl transition-transform duration-300 translate-x-full" data-drawer="panel">
        <header class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Order Spotlight</p>
                <h2 class="text-lg font-semibold text-slate-900" data-drawer="title">—</h2>
            </div>
            <button type="button" class="rounded-full border border-slate-200 p-2 text-slate-500 hover:text-slate-900" data-drawer="close">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </header>
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6" data-drawer="body">
            <div class="space-y-2">
                <div class="h-6 w-2/3 animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="h-4 w-full animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="h-4 w-3/4 animate-pulse rounded-2xl bg-slate-100"></div>
            </div>
        </div>
        <footer class="border-t border-slate-100 px-6 py-4 text-xs text-slate-400">
            Collaborate on notes & fulfilment tasks without leaving the queue.
        </footer>
    </aside>
</div>
