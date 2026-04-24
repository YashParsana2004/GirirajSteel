<?php

$admin_user = current_user();
$admin_active_page = $admin_active_page ?? 'dashboard';

$admin_nav_items = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard', 'href' => '/GiriRajSteel/admin/dashboard.php'],
    ['key' => 'products', 'label' => 'Products', 'icon' => 'inventory_2', 'href' => '/GiriRajSteel/admin/products.php'],
    ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'warehouse', 'href' => '/GiriRajSteel/admin/inventory.php'],
    ['key' => 'add_product', 'label' => 'Add Product', 'icon' => 'add_box', 'href' => '/GiriRajSteel/admin/add_product.php'],
    ['key' => 'orders', 'label' => 'Orders', 'icon' => 'shopping_cart', 'href' => '/GiriRajSteel/admin/orders.php'],
    ['key' => 'inquiries', 'label' => 'Inquiries', 'icon' => 'question_answer', 'href' => '/GiriRajSteel/admin/inquiries.php'],
    ['key' => 'faqs', 'label' => 'FAQs', 'icon' => 'help', 'href' => '/GiriRajSteel/admin/faqs.php'],
    ['key' => 'policies', 'label' => 'Policies', 'icon' => 'policy', 'href' => '/GiriRajSteel/admin/policies.php'],
];
?>
<aside class="hidden md:flex bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 font-['Work_Sans'] text-sm font-medium h-full w-64 border-r border-slate-200 dark:border-slate-800 fixed left-0 top-16 h-[calc(100vh-64px)] overflow-y-auto flex-col pt-4 z-40">
    <div class="px-6 py-4">
        <span class="text-slate-900 dark:text-slate-100 font-bold uppercase tracking-widest text-xs">INVENTORY MGMT</span>
    </div>
    <div class="px-6 pb-4">
        <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 px-3 py-2 shadow-sm">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center overflow-hidden text-white text-xs font-bold shrink-0">
                    <?= e(strtoupper(substr((string) ($admin_user['name'] ?? 'A'), 0, 1))) ?>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 dark:text-slate-100 truncate"><?= e((string) ($admin_user['name'] ?? 'Admin User')) ?></p>
                    <p class="text-[10px] uppercase tracking-widest text-slate-500 dark:text-slate-400">Admin</p>
                </div>
            </div>
            <a class="inline-flex items-center justify-center w-9 h-9 rounded-full text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors" href="/GiriRajSteel/logout.php" title="Logout" aria-label="Logout">
                <span class="material-symbols-outlined text-[20px]">logout</span>
            </a>
        </div>
    </div>
    <nav class="flex flex-col">
        <?php foreach ($admin_nav_items as $item): ?>
            <?php $isActive = $admin_active_page === $item['key']; ?>
            <a class="<?= $isActive ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white border-l-4 border-slate-900 dark:border-slate-100' : 'text-slate-600 dark:text-slate-400 border-l-4 border-transparent hover:bg-slate-100 dark:hover:bg-slate-800/50 hover:text-slate-900 dark:hover:text-white' ?> py-3 px-4 flex items-center gap-3 transition-all duration-200 ease-in-out" href="<?= e($item['href']) ?>">
                <span class="material-symbols-outlined"><?= e($item['icon']) ?></span>
                <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
