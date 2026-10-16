<?php
declare(strict_types=1);

/**
 * Thank You - What's Next & Immediate Customer Action Strip
 * Modular partial for WhatsApp, Direct Call, Print Invoice, and Live Tracking actions.
 * Global Rule 3: < 40 lines.
 */
?>
                <!-- What's Next & Immediate Customer Action Strip -->
                <section class="no-print bg-white border-2 border-dashed border-[var(--border-color)] rounded-lg p-6 text-center">
                    <h2 class="font-heading text-xl font-semibold text-[var(--secondary-color)] mb-2" data-i18n="whats_next">
                        <?= lander_t('whats_next', 'What is the Next Step?', 'পরবর্তী ধাপ কী?') ?>
                    </h2>
                    <p class="font-medium text-gray-600 leading-relaxed max-w-lg mx-auto">
                        <span data-i18n="call_confirm_notice"><?= lander_t('call_confirm_notice', 'Our representative will call your number', 'আমাদের একজন প্রতিনিধি খুব শীঘ্রই আপনার দেওয়া') ?></span> <strong class="text-gray-800"><?php echo htmlspecialchars($customerPhone); ?></strong> <span data-i18n="call_confirm_suffix"><?= lander_t('call_confirm_suffix', 'shortly to confirm your order.', 'নম্বরে কল করে অর্ডারটি কনফার্ম করবেন।') ?></span>
                    </p>
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3.5 max-w-lg mx-auto">
                        <a href="<?php echo htmlspecialchars($whatsappHref); ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-green-500 hover:bg-green-600 px-4 py-2.5 text-white font-semibold text-sm shadow-sm transition transform hover:-translate-y-0.5">
                            <i class="fab fa-whatsapp text-lg"></i> <span data-i18n="chat_whatsapp"><?= lander_t('chat_whatsapp', 'WhatsApp Support', 'WhatsApp করুন') ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($callHref); ?>" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-[var(--primary-color)] hover:opacity-90 px-4 py-2.5 text-white font-semibold text-sm shadow-sm transition transform hover:-translate-y-0.5">
                            <i class="fas fa-phone-alt"></i> <span data-i18n="call_direct"><?= lander_t('call_direct', 'Call Directly', 'সরাসরি কল করুন') ?></span>
                        </a>
                        <a href="invoice.php?token=<?= urlencode((string)($orderData['access_token'] ?? '')) ?>" target="_blank" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 px-4 py-2.5 text-white font-semibold text-sm shadow-sm transition transform hover:-translate-y-0.5 cursor-pointer">
                            <i class="fas fa-print"></i> <span data-i18n="print_invoice"><?= lander_t('print_invoice', 'Print Invoice', 'ক্যাশমেমো প্রিন্ট') ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($trackUrl); ?>" class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 px-4 py-2.5 text-white font-semibold text-sm shadow-sm transition transform hover:-translate-y-0.5">
                            <i class="fas fa-truck-fast"></i> <span data-i18n="track_order_live"><?= lander_t('track_order_live', 'Track Order Live', 'লাইভ ট্র্যাক করুন') ?></span>
                        </a>
                    </div>
                </section>
