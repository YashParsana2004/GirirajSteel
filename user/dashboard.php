<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();
if (is_admin()) {
    redirect('/GiriRajSteel/admin/dashboard.php');
}

$user = current_user();
$userId = (int) ($user['id'] ?? 0);

$totalOrders = (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM orders WHERE user_id = ?', 'i', [$userId])['c'] ?? 0);
$pendingOrders = (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM orders WHERE user_id = ? AND status IN ("pending", "processing", "in transit")', 'i', [$userId])['c'] ?? 0);
$completedOrders = (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM orders WHERE user_id = ? AND status IN ("completed", "delivered")', 'i', [$userId])['c'] ?? 0);
$totalInquiries = (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM inquiries WHERE user_id = ?', 'i', [$userId])['c'] ?? 0);

$recentOrders = fetch_all(
    $conn,
    'SELECT id, created_at, status FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 4',
    'i',
    [$userId]
);

$recentInquiries = fetch_all(
    $conn,
    'SELECT id, created_at, status, message FROM inquiries WHERE user_id = ? ORDER BY created_at DESC LIMIT 4',
    'i',
    [$userId]
);

$recentActivity = [];
foreach ($recentOrders as $order) {
    $recentActivity[] = [
        'entity' => '#ORD-' . (int) $order['id'],
        'type' => 'Order',
        'label' => 'Order Placement',
        'date' => (string) $order['created_at'],
        'status' => (string) ($order['status'] ?? 'pending'),
    ];
}

foreach ($recentInquiries as $inquiry) {
    $recentActivity[] = [
        'entity' => '#INQ-' . (int) $inquiry['id'],
        'type' => 'Inquiry',
        'label' => mb_strimwidth((string) ($inquiry['message'] ?? 'Support Inquiry'), 0, 28, '...'),
        'date' => (string) $inquiry['created_at'],
        'status' => (string) ($inquiry['status'] ?? 'pending'),
    ];
}

usort($recentActivity, static fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
$recentActivity = array_slice($recentActivity, 0, 4);

$featuredProducts = fetch_all(
    $conn,
    'SELECT p.id, p.title, p.type, p.photo_url, COALESCE(i.stock_quantity, 0) AS stock_quantity FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.is_visible = 1 ORDER BY p.created_at DESC LIMIT 3'
);

$statusBadgeClass = static function (string $status): string {
    $normalized = strtolower(trim($status));

    if ($normalized === 'in transit' || $normalized === 'processing' || $normalized === 'pending') {
        return 'bg-yellow-100 text-yellow-800 border-yellow-200';
    }

    if ($normalized === 'replied' || $normalized === 'responded') {
        return 'bg-blue-100 text-blue-800 border-blue-200';
    }

    if ($normalized === 'delivered' || $normalized === 'completed') {
        return 'bg-green-100 text-green-800 border-green-200';
    }

    return 'bg-slate-100 text-slate-600 border-slate-200';
};
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>SteelLogic Inventory - User Dashboard</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Work+Sans:wght@600;700&amp;family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "inverse-surface": "#303032",
                    "surface-dim": "#dcd9db",
                    "on-error": "#ffffff",
                    "inverse-primary": "#bec6e0",
                    "primary-fixed-dim": "#bec6e0",
                    "surface-container-high": "#eae7e9",
                    "on-primary": "#ffffff",
                    "outline-variant": "#c6c6cd",
                    "on-background": "#1b1b1d",
                    "surface-bright": "#fcf8fa",
                    "surface": "#fcf8fa",
                    "on-tertiary-container": "#98805d",
                    "inverse-on-surface": "#f3f0f2",
                    "background": "#fcf8fa",
                    "surface-container-lowest": "#ffffff",
                    "tertiary-fixed": "#fcdeb5",
                    "on-primary-fixed": "#131b2e",
                    "surface-variant": "#e4e2e4",
                    "on-tertiary-fixed-variant": "#574425",
                    "secondary-fixed": "#d5e3fc",
                    "primary": "#000000",
                    "surface-container-highest": "#e4e2e4",
                    "error": "#ba1a1a",
                    "surface-container": "#f0edef",
                    "secondary-container": "#d5e3fc",
                    "outline": "#76777d",
                    "on-tertiary-fixed": "#271901",
                    "on-tertiary": "#ffffff",
                    "secondary-fixed-dim": "#b9c7df",
                    "primary-container": "#131b2e",
                    "error-container": "#ffdad6",
                    "secondary": "#515f74",
                    "on-surface-variant": "#45464d",
                    "surface-container-low": "#f6f3f5",
                    "tertiary": "#000000",
                    "primary-fixed": "#dae2fd",
                    "on-surface": "#1b1b1d",
                    "on-secondary": "#ffffff",
                    "tertiary-fixed-dim": "#dec29a",
                    "on-secondary-fixed-variant": "#3a485b",
                    "on-error-container": "#93000a",
                    "tertiary-container": "#271901",
                    "surface-tint": "#565e74",
                    "on-primary-fixed-variant": "#3f465c",
                    "on-secondary-fixed": "#0d1c2e",
                    "on-secondary-container": "#57657a",
                    "on-primary-container": "#7c839b"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "container-max": "1440px",
                    "xl": "80px",
                    "gutter": "24px",
                    "lg": "48px",
                    "md": "24px",
                    "xs": "4px",
                    "base": "8px",
                    "sm": "12px"
            },
            "fontFamily": {
                    "h1": ["Work Sans"],
                    "body-md": ["Inter"],
                    "body-lg": ["Inter"],
                    "label-caps": ["Inter"],
                    "h2": ["Work Sans"],
                    "body-sm": ["Inter"],
                    "h3": ["Work Sans"]
            },
            "fontSize": {
                    "h1": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}],
                    "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                    "label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "h2": ["32px", {"lineHeight": "1.2", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "body-sm": ["14px", {"lineHeight": "1.4", "fontWeight": "400"}],
                    "h3": ["24px", {"lineHeight": "1.3", "letterSpacing": "0", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .machined-edge {
            box-shadow: inset 0 1px 0 0 rgba(255,255,255,0.1), 0 1px 2px 0 rgba(0,0,0,0.05);
        }
        .atmospheric-shadow {
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05);
        }
    </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-background text-on-background font-body-md min-h-screen pb-20 lg:pb-0 lg:pl-64">
<header class="fixed top-0 w-full z-50 flex items-center justify-between px-6 h-16 bg-slate-50 border-b border-slate-200 shadow-sm">
<div class="flex items-center gap-3">
<span class="material-symbols-outlined text-slate-900">factory</span>
<h1 class="text-xl font-black uppercase tracking-widest text-slate-900">SteelLogic Inventory</h1>
</div>
<div class="flex items-center gap-4">
<a class="material-symbols-outlined text-slate-600 p-2 rounded-full hover:bg-slate-200/50 transition-colors" href="/GiriRajSteel/user/my_inquiries.php">notifications</a>
<div class="w-8 h-8 rounded-full overflow-hidden border border-slate-200 bg-slate-800 text-white grid place-items-center text-xs font-semibold">
<?= e(strtoupper(substr((string) ($user['name'] ?? 'U'), 0, 1))) ?>
</div>
</div>
</header>
<nav class="hidden lg:flex flex-col fixed left-0 top-16 h-[calc(100vh-64px)] z-40 bg-slate-50 border-r border-slate-200 w-64 p-4">
<div class="mb-8 p-4 bg-slate-200/50 rounded-lg">
<div class="flex items-center gap-3 mb-2">
<div class="w-10 h-10 rounded-full bg-primary-container flex items-center justify-center text-white">
<span class="material-symbols-outlined">person</span>
</div>
<div>
<p class="font-sans text-sm font-bold text-slate-900"><?= e((string) ($user['name'] ?? 'User')) ?></p>
<p class="text-xs text-slate-500">Registered User</p>
</div>
</div>
<div class="text-[10px] uppercase tracking-wider font-bold text-slate-400 mt-2">GiriRaj Steel Portal</div>
</div>
<div class="space-y-1">
<a class="flex items-center gap-3 px-4 py-3 bg-slate-200 text-slate-900 border-l-4 border-slate-900 font-sans text-sm font-medium transition-transform duration-200 hover:translate-x-1" href="/GiriRajSteel/user/dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
<span>Dashboard</span>
</a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100 font-sans text-sm font-medium transition-transform duration-200 hover:translate-x-1" href="/GiriRajSteel/user/order.php">
<span class="material-symbols-outlined">precision_manufacturing</span>
<span>Place Order</span>
</a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100 font-sans text-sm font-medium transition-transform duration-200 hover:translate-x-1" href="/GiriRajSteel/user/order_history.php">
<span class="material-symbols-outlined">history_edu</span>
<span>Order History</span>
</a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100 font-sans text-sm font-medium transition-transform duration-200 hover:translate-x-1" href="/GiriRajSteel/user/my_inquiries.php">
<span class="material-symbols-outlined">contact_support</span>
<span>My Inquiries</span>
</a>
<a class="flex items-center gap-3 px-4 py-3 text-slate-600 hover:bg-slate-100 font-sans text-sm font-medium transition-transform duration-200 hover:translate-x-1" href="/GiriRajSteel/logout.php">
<span class="material-symbols-outlined">logout</span>
<span>Logout</span>
</a>
</div>
</nav>
<main class="pt-24 px-6 max-w-container-max mx-auto">
<section class="mb-8">
<h2 class="font-h2 text-h2 text-slate-900">Welcome, <?= e((string) ($user['name'] ?? 'User')) ?></h2>
<p class="text-body-md text-slate-500 font-body-md">GiriRaj Steel Management Suite</p>
</section>
<section class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
<div class="bg-white p-5 rounded-xl border border-slate-200 atmospheric-shadow flex flex-col justify-between h-32 hover:border-primary-container transition-colors cursor-pointer">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-slate-400">inventory_2</span>
<span class="text-label-caps text-slate-400">Total</span>
</div>
<div>
<p class="text-h3 font-h3 text-slate-900"><?= $totalOrders ?></p>
<p class="text-label-caps text-slate-500">Orders</p>
</div>
</div>
<div class="bg-white p-5 rounded-xl border border-slate-200 atmospheric-shadow flex flex-col justify-between h-32 border-l-4 border-l-secondary-fixed">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-secondary">pending_actions</span>
<span class="text-label-caps text-secondary">Active</span>
</div>
<div>
<p class="text-h3 font-h3 text-slate-900"><?= $pendingOrders ?></p>
<p class="text-label-caps text-slate-500">Pending</p>
</div>
</div>
<div class="bg-white p-5 rounded-xl border border-slate-200 atmospheric-shadow flex flex-col justify-between h-32">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-green-600">check_circle</span>
<span class="text-label-caps text-green-600">Finalized</span>
</div>
<div>
<p class="text-h3 font-h3 text-slate-900"><?= $completedOrders ?></p>
<p class="text-label-caps text-slate-500">Completed</p>
</div>
</div>
<div class="bg-white p-5 rounded-xl border border-slate-200 atmospheric-shadow flex flex-col justify-between h-32">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-on-tertiary-container">chat</span>
<span class="text-label-caps text-on-tertiary-container">Support</span>
</div>
<div>
<p class="text-h3 font-h3 text-slate-900"><?= $totalInquiries ?></p>
<p class="text-label-caps text-slate-500">Inquiries</p>
</div>
</div>
</section>
<section class="grid grid-cols-1 xl:grid-cols-3 gap-8 mb-12">
<div class="xl:col-span-2">
<div class="flex items-center justify-between mb-6">
<h3 class="font-h3 text-h3 text-slate-900">Recent Activity</h3>
<a class="text-label-caps text-primary border-b-2 border-primary-container pb-1" href="/GiriRajSteel/user/order_history.php">View Full Log</a>
</div>
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-primary-container text-white">
<th class="px-6 py-3 font-label-caps text-label-caps">Entity ID</th>
<th class="px-6 py-3 font-label-caps text-label-caps">Type</th>
<th class="px-6 py-3 font-label-caps text-label-caps">Date</th>
<th class="px-6 py-3 font-label-caps text-label-caps">Status</th>
</tr>
</thead>
<tbody class="divide-y divide-slate-100">
<?php if (empty($recentActivity)): ?>
<tr>
<td class="px-6 py-4 text-sm text-slate-500" colspan="4">No recent activity found.</td>
</tr>
<?php else: ?>
<?php foreach ($recentActivity as $item): ?>
<tr class="hover:bg-slate-50 transition-colors">
<td class="px-6 py-4 font-mono text-sm text-slate-900"><?= e($item['entity']) ?></td>
<td class="px-6 py-4 text-sm text-slate-600 font-medium"><?= e($item['label']) ?></td>
<td class="px-6 py-4 text-sm text-slate-500"><?= e(date('d M, Y', strtotime($item['date']))) ?></td>
<td class="px-6 py-4">
<span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase border <?= e($statusBadgeClass($item['status'])) ?>"><?= e($item['status']) ?></span>
</td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
<div class="flex flex-col gap-6">
<h3 class="font-h3 text-h3 text-slate-900">Quick Actions</h3>
<div class="bg-primary-container p-6 rounded-xl text-white shadow-lg flex flex-col justify-between gap-6 overflow-hidden relative group">
<div class="absolute -right-4 -bottom-4 opacity-10 group-hover:opacity-20 transition-opacity">
<span class="material-symbols-outlined text-[120px]">precision_manufacturing</span>
</div>
<div>
<h4 class="font-h3 text-h3 mb-2">New Procurement</h4>
<p class="text-sm text-slate-400">Instantly place a new order for industrial steel components with live pricing.</p>
</div>
<a class="bg-white text-primary-container font-bold py-3 px-6 rounded-lg machined-edge active:scale-95 transition-all text-center" href="/GiriRajSteel/user/order.php">
                        Place New Order
                    </a>
</div>
<div class="bg-white border border-slate-200 p-6 rounded-xl atmospheric-shadow">
<h4 class="font-sans font-bold text-slate-900 mb-4">Stock Alerts</h4>
<div class="space-y-4">
<div class="flex items-center gap-3 p-3 bg-red-50 border border-red-100 rounded-lg">
<span class="material-symbols-outlined text-red-600">warning</span>
<div class="flex-1">
<p class="text-sm font-bold text-red-900">Check Inventory</p>
<p class="text-[10px] text-red-700">Some products may be low in stock. Review latest catalog.</p>
</div>
</div>
<div class="flex items-center gap-3 p-3 bg-blue-50 border border-blue-100 rounded-lg">
<span class="material-symbols-outlined text-blue-600">info</span>
<div class="flex-1">
<p class="text-sm font-bold text-blue-900">Inquiry Updates</p>
<p class="text-[10px] text-blue-700">Review replies from support in My Inquiries.</p>
</div>
</div>
</div>
</div>
</div>
</section>
<section class="mb-16">
<div class="flex items-center justify-between mb-6">
<h3 class="font-h3 text-h3 text-slate-900">Featured Materials</h3>
<a class="material-symbols-outlined text-slate-400" href="/GiriRajSteel/products.php">arrow_forward</a>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
<?php if (empty($featuredProducts)): ?>
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm p-6 text-slate-500 text-sm">No featured materials available.</div>
<?php else: ?>
<?php foreach ($featuredProducts as $product): ?>
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-sm group">
<div class="h-40 bg-slate-200 overflow-hidden">
<img alt="<?= e((string) $product['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= e((string) ($product['photo_url'] ?: 'https://images.unsplash.com/photo-1597423279794-86f8455e7f44?q=80&w=1200&auto=format&fit=crop')) ?>"/>
</div>
<div class="p-4">
<p class="text-label-caps text-slate-400 mb-1"><?= e(strtoupper((string) $product['type'])) ?></p>
<h4 class="font-bold text-slate-900"><?= e((string) $product['title']) ?></h4>
<div class="flex justify-between items-center mt-3">
<span class="text-xs text-slate-500">In Stock: <?= (int) $product['stock_quantity'] ?></span>
<a class="text-sm font-bold text-primary" href="/GiriRajSteel/product_details.php?id=<?= (int) $product['id'] ?>">View</a>
</div>
</div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
</section>
</main>
<nav class="lg:hidden fixed bottom-0 left-0 w-full z-50 flex justify-around items-center px-4 h-16 pb-safe bg-slate-50/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
<a class="flex flex-col items-center justify-center text-slate-900 bg-slate-200 rounded-lg py-1 px-3 scale-90 transition-transform" href="/GiriRajSteel/user/dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
<span class="font-sans text-[10px] font-bold uppercase tracking-tighter">Home</span>
</a>
<a class="flex flex-col items-center justify-center text-slate-500 py-1 scale-90 transition-transform" href="/GiriRajSteel/user/order.php">
<span class="material-symbols-outlined">add_box</span>
<span class="font-sans text-[10px] font-bold uppercase tracking-tighter">Order</span>
</a>
<a class="flex flex-col items-center justify-center text-slate-500 py-1 scale-90 transition-transform" href="/GiriRajSteel/user/order_history.php">
<span class="material-symbols-outlined">history</span>
<span class="font-sans text-[10px] font-bold uppercase tracking-tighter">History</span>
</a>
<a class="flex flex-col items-center justify-center text-slate-500 py-1 scale-90 transition-transform" href="/GiriRajSteel/user/my_inquiries.php">
<span class="material-symbols-outlined">mail</span>
<span class="font-sans text-[10px] font-bold uppercase tracking-tighter">Inquiry</span>
</a>
<a class="flex flex-col items-center justify-center text-red-500 py-1 scale-90 transition-transform" href="/GiriRajSteel/logout.php">
<span class="material-symbols-outlined">logout</span>
<span class="font-sans text-[10px] font-bold uppercase tracking-tighter">Logout</span>
</a>
</nav>
</body></html>
