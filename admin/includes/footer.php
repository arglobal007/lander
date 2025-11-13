</div> <!-- .px wrapper -->
        </main>
    </div> <!-- .flex flex-col -->
</div> <!-- Main layout container -->

<footer class="hidden md:flex items-center justify-between px-6 py-4 bg-white border-t border-slate-200 text-xs text-slate-500">
    <span>© <?php echo date('Y'); ?> <?php echo htmlspecialchars($projectName); ?>. All rights reserved.</span>
    <span>Crafted with ❤️ for high-converting landing pages.</span>
</footer>

<nav class="md:hidden fixed bottom-0 left-0 right-0 z-30 bg-white border-t border-slate-200 shadow-lg">
    <ul class="grid grid-cols-4 text-xs font-semibold text-center">
        <?php
        $mobileNavLinks = [
            ['href' => 'index.php', 'icon' => 'fa-solid fa-house', 'label' => 'Home', 'match' => ['index.php']],
            ['href' => 'orders.php', 'icon' => 'fa-solid fa-box-archive', 'label' => 'Orders', 'match' => ['orders.php'], 'badge' => $pendingOrdersBadgeCount],
            ['href' => 'products.php', 'icon' => 'fa-solid fa-tags', 'label' => 'Products', 'match' => ['products.php']],
            ['href' => 'edit_landing_page.php?mode=create', 'icon' => 'fa-solid fa-plus', 'label' => 'New Page', 'match' => ['edit_landing_page.php']],
        ];
        foreach ($mobileNavLinks as $link):
            $isActive = in_array($currentAdminScript, $link['match'], true);
            $classes = $isActive ? $mobileActiveClasses : $mobileInactiveClasses;
        ?>
            <li>
                <a href="<?php echo htmlspecialchars($link['href']); ?>" class="relative <?php echo $classes; ?> py-2">
                    <i class="<?php echo htmlspecialchars($link['icon']); ?> text-lg mb-1"></i>
                    <span><?php echo htmlspecialchars($link['label']); ?></span>
                    <?php if (!empty($link['badge'])): ?>
                        <span class="absolute top-1 right-4 bg-rose-500 text-white text-[10px] font-semibold px-1.5 rounded-full">
                            <?php echo $link['badge'] > 99 ? '99+' : (int)$link['badge']; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.getElementById('mobile-menu-button');
    const sidebar = document.getElementById('mobile-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const profileButton = document.getElementById('profile-menu-button');
    const profileDropdown = document.getElementById('profile-dropdown');

    const toggleMenu = () => {
        sidebar?.classList.toggle('-translate-x-full');
        overlay?.classList.toggle('hidden');
    };

    if (menuButton && sidebar && overlay) {
        sidebar.classList.add('transition-transform', 'duration-200', '-translate-x-full', 'md:translate-x-0');
        menuButton.addEventListener('click', toggleMenu);
        overlay.addEventListener('click', toggleMenu);
    }

    const closeProfileMenu = () => {
        profileDropdown?.classList.add('hidden');
        profileButton?.setAttribute('aria-expanded', 'false');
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
                profileDropdown &&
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
