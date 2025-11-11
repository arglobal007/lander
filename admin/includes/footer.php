</div> <!-- .p-4 md:p-6 বন্ধ করা হলো -->
            </main>
            <!-- মূল কন্টেন্ট এলাকা শেষ -->

        </div> <!-- .flex.flex-col.flex-1 বন্ধ করা হলো -->
    </div> <!-- .flex.h-screen বন্ধ করা হলো -->

    <!-- শুধুমাত্র মোবাইল ডিভাইসের জন্য ফুটার নেভিগেশন -->
    <footer class="md:hidden fixed bottom-0 left-0 z-20 w-full h-16 bg-white border-t border-gray-200 shadow-lg">
        <div class="grid h-full max-w-lg grid-cols-6 mx-auto font-oswald font-medium uppercase">
            <a href="index.php" class="<?php echo $currentAdminScript === 'index.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?>">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
                <span class="text-xs tracking-wider">Dashboard</span>
            </a>
            <a href="orders.php" class="relative <?php echo $currentAdminScript === 'orders.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?> group">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                <span class="text-xs tracking-wider">Orders</span>
                <?php if (!empty($pendingOrdersBadgeCount)): ?>
                    <span class="absolute top-1 right-2 px-2 py-0.5 bg-red-500 text-white text-xs rounded-full">
                        <?php echo $pendingOrdersBadgeCount > 99 ? '99+' : (int)$pendingOrdersBadgeCount; ?>
                    </span>
                <?php endif; ?>
            </a>
            <a href="products.php" class="<?php echo $currentAdminScript === 'products.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?> group">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                <span class="text-xs tracking-wider">Products</span>
            </a>
            <a href="media.php" class="<?php echo $currentAdminScript === 'media.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?> group">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4-4 4 4m8 4h-8a4 4 0 01-4-4V4h12a2 2 0 012 2v12a2 2 0 01-2 2z"></path>
                </svg>
                <span class="text-xs tracking-wider">Media</span>
            </a>
            <a href="api_tracking.php" class="<?php echo $currentAdminScript === 'api_tracking.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?> group">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6M20 20v-6h-6M5 19l5-5M19 5l-5 5"></path>
                </svg>
                <span class="text-xs tracking-wider">API</span>
            </a>
            <a href="settings.php" class="<?php echo $currentAdminScript === 'settings.php' ? $mobileActiveClasses : $mobileInactiveClasses; ?> group">
                <svg class="w-6 h-6 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l.518 1.592a1 1 0 00.95.69h1.675c.969 0 1.371 1.24.588 1.81l-1.355.985a1 1 0 00-.364 1.118l.518 1.592c.3.921-.755 1.688-1.54 1.118l-1.355-.985a1 1 0 00-1.175 0l-1.355.985c-.784.57-1.838-.197-1.539-1.118l.518-1.592a1 1 0 00-.364-1.118l-1.355-.985c-.783-.57-.38-1.81.588-1.81h1.675a1 1 0 00.95-.69l.518-1.592z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span class="text-xs tracking-wider">Settings</span>
            </a>
        </div>
    </footer>

    <!-- মোবাইল মেনু টগলের জন্য জাভাস্ক্রিপ্ট -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const menuButton = document.getElementById('mobile-menu-button');
            const sidebar = document.getElementById('mobile-sidebar');
            const overlay = document.getElementById('sidebar-overlay');

            const toggleMenu = () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            };

            // বাটন এবং ওভারলেতে ক্লিক ইভেন্ট যোগ করা হচ্ছে
            if (menuButton && sidebar && overlay) {
                menuButton.addEventListener('click', toggleMenu);
                overlay.addEventListener('click', toggleMenu);
            }

            const profileButton = document.getElementById('profile-menu-button');
            const profileDropdown = document.getElementById('profile-dropdown');

            const closeProfileMenu = () => {
                if (!profileDropdown) {
                    return;
                }

                profileDropdown.classList.add('hidden');
                if (profileButton) {
                    profileButton.setAttribute('aria-expanded', 'false');
                }
            };

            if (profileButton && profileDropdown) {
                profileButton.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const isHidden = profileDropdown.classList.toggle('hidden');
                    profileButton.setAttribute('aria-expanded', (!isHidden).toString());
                });

                document.addEventListener('click', (event) => {
                    const target = event.target;

                    if (
                        !profileDropdown.classList.contains('hidden') &&
                        target instanceof Node &&
                        !profileDropdown.contains(target) &&
                        !profileButton.contains(target)
                    ) {
                        closeProfileMenu();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        closeProfileMenu();
                    }
                });
            }
        });
    </script>
</body>
</html>
