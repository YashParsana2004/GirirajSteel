<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();

$user = current_user();
$admin_active_page = 'dashboard';

$stats = [
    'products' => (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM products')['c'] ?? 0),
    'orders' => (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM orders')['c'] ?? 0),
    'pending_orders' => (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM orders WHERE status IN ("pending", "processing")')['c'] ?? 0),
    'inquiries' => (int) (fetch_one($conn, 'SELECT COUNT(*) AS c FROM inquiries')['c'] ?? 0),
];

$recentOrders = fetch_all(
    $conn,
    'SELECT o.id, o.status, o.created_at, u.name FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 5'
);

$recentInquiries = fetch_all(
    $conn,
    'SELECT i.id, i.message, i.status, i.created_at, u.name FROM inquiries i LEFT JOIN users u ON u.id = i.user_id ORDER BY i.created_at DESC LIMIT 5'
);
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>GiriRaj Steel Admin Dashboard</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Work+Sans:wght@600;700;800;900&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .machined-edge {
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }
        .atmospheric-shadow {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        }
    </style>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            colors: {
                    "outline": "#76777d",
                    "surface-container-high": "#eae7e9",
                    "surface-container-highest": "#e4e2e4",
                    "on-tertiary-fixed": "#271901",
                    "on-primary-fixed": "#131b2e",
                    "surface-variant": "#e4e2e4",
                    "on-error-container": "#93000a",
                    "secondary": "#515f74",
                    "secondary-fixed": "#d5e3fc",
                    "on-tertiary-container": "#98805d",
                    "on-secondary": "#ffffff",
                    "background": "#fcf8fa",
                    "tertiary": "#000000",
                    "surface-container-lowest": "#ffffff",
                    "surface-container": "#f0edef",
                    "error-container": "#ffdad6",
                    "on-primary-container": "#7c839b",
                    "error": "#ba1a1a",
                    "secondary-fixed-dim": "#b9c7df",
                    "on-tertiary-fixed-variant": "#574425",
                    "tertiary-fixed-dim": "#dec29a",
                    "surface-container-low": "#f6f3f5",
                    "secondary-container": "#d5e3fc",
                    "on-surface": "#1b1b1d",
                    "surface-bright": "#fcf8fa",
                    "on-primary-fixed-variant": "#3f465c",
                    "on-background": "#1b1b1d",
                    "inverse-primary": "#bec6e0",
                    "on-error": "#ffffff",
                    "inverse-surface": "#303032",
                    "primary-fixed-dim": "#bec6e0",
                    "on-secondary-container": "#57657a",
                    "on-surface-variant": "#45464d",
                    "primary-container": "#131b2e",
                    "on-tertiary": "#ffffff",
                    "primary-fixed": "#dae2fd",
                    "surface-tint": "#565e74",
                    "inverse-on-surface": "#f3f0f2",
                    "tertiary-container": "#271901",
                    "tertiary-fixed": "#fcdeb5",
                    "primary": "#000000",
                    "on-primary": "#ffffff",
                    "on-secondary-fixed": "#0d1c2e",
                    "surface": "#fcf8fa",
                    "on-secondary-fixed-variant": "#3a485b",
                    "outline-variant": "#c6c6cd",
                    "surface-dim": "#dcd9db"
            },
            borderRadius: {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            spacing: {
                    "base": "8px",
                    "container-max": "1440px",
                    "xs": "4px",
                    "md": "24px",
                    "lg": "48px",
                    "gutter": "24px",
                    "xl": "80px",
                    "sm": "12px"
            },
            fontFamily: {
                    "h1": ["Work Sans"],
                    "body-lg": ["Inter"],
                    "h2": ["Work Sans"],
                    "body-sm": ["Inter"],
                    "body-md": ["Inter"],
                    "label-caps": ["Inter"],
                    "h3": ["Work Sans"]
            },
            fontSize: {
                    "h1": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                    "h2": ["32px", {"lineHeight": "1.2", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "body-sm": ["14px", {"lineHeight": "1.4", "fontWeight": "400"}],
                    "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}],
                    "label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "600"}],
                    "h3": ["24px", {"lineHeight": "1.3", "letterSpacing": "0", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-surface font-body-md text-on-surface">
<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="md:ml-64 pt-24 px-6 pb-12">
<div class="mb-lg">
<h1 class="font-h1 text-h2 text-primary-container mb-xs uppercase">Dashboard Overview</h1>
<p class="text-on-surface-variant font-body-md">Monitoring GiriRaj Steel's operational flow and inventory levels.</p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter mb-lg">
<div class="bg-white p-md border border-outline-variant rounded-lg atmospheric-shadow machined-edge group hover:border-primary transition-colors">
<div class="flex justify-between items-start mb-sm"><div class="p-xs bg-surface-container rounded"><span class="material-symbols-outlined text-primary-container">inventory_2</span></div><span class="text-label-caps text-green-600 bg-green-50 px-2 py-1 rounded">+12%</span></div>
<h3 class="text-label-caps text-outline uppercase mb-xs">Total Products</h3><p class="font-h2 text-h2 text-primary-container"><?= $stats['products'] ?></p>
</div>
<div class="bg-white p-md border border-outline-variant rounded-lg atmospheric-shadow machined-edge group hover:border-primary transition-colors">
<div class="flex justify-between items-start mb-sm"><div class="p-xs bg-surface-container rounded"><span class="material-symbols-outlined text-primary-container">shopping_cart</span></div><span class="text-label-caps text-green-600 bg-green-50 px-2 py-1 rounded">+5%</span></div>
<h3 class="text-label-caps text-outline uppercase mb-xs">Total Orders</h3><p class="font-h2 text-h2 text-primary-container"><?= $stats['orders'] ?></p>
</div>
<div class="bg-white p-md border border-outline-variant rounded-lg atmospheric-shadow machined-edge group hover:border-primary transition-colors">
<div class="flex justify-between items-start mb-sm"><div class="p-xs bg-surface-container rounded"><span class="material-symbols-outlined text-primary-container">pending_actions</span></div><span class="text-label-caps text-amber-600 bg-amber-50 px-2 py-1 rounded">Action Required</span></div>
<h3 class="text-label-caps text-outline uppercase mb-xs">Pending Orders</h3><p class="font-h2 text-h2 text-primary-container"><?= $stats['pending_orders'] ?></p>
</div>
<div class="bg-white p-md border border-outline-variant rounded-lg atmospheric-shadow machined-edge group hover:border-primary transition-colors">
<div class="flex justify-between items-start mb-sm"><div class="p-xs bg-surface-container rounded"><span class="material-symbols-outlined text-primary-container">question_answer</span></div><span class="text-label-caps text-blue-600 bg-blue-50 px-2 py-1 rounded">New Today</span></div>
<h3 class="text-label-caps text-outline uppercase mb-xs">Total Inquiries</h3><p class="font-h2 text-h2 text-primary-container"><?= $stats['inquiries'] ?></p>
</div>
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">
<div class="lg:col-span-2 bg-white border border-outline-variant rounded-lg atmospheric-shadow overflow-hidden">
<div class="bg-primary-container p-4 flex justify-between items-center">
<h2 class="font-h3 text-h3 text-white uppercase text-sm tracking-widest">Recent Activity</h2>
<a class="text-label-caps text-white/80 hover:text-white flex items-center gap-1" href="/GiriRajSteel/admin/orders.php">VIEW ALL <span class="material-symbols-outlined text-sm">arrow_forward</span></a>
</div>
<div class="p-0">
<div class="bg-slate-50 px-6 py-2 border-b border-outline-variant"><span class="text-label-caps text-outline uppercase">LATEST ORDERS</span></div>
<?php foreach ($recentOrders as $order): ?>
<div class="px-6 py-4 flex items-center border-b border-outline-variant hover:bg-slate-50 transition-colors">
<div class="w-10 h-10 bg-blue-50 rounded flex items-center justify-center mr-4"><span class="material-symbols-outlined text-blue-600">receipt_long</span></div>
<div class="flex-1">
<p class="font-bold text-primary-container">Order #<?= (int) $order['id'] ?></p>
<p class="text-body-sm text-outline"><?= e((string) ($order['name'] ?? 'Guest')) ?> • <?= e((string) $order['created_at']) ?></p>
</div>
<div class="text-right">
<p class="font-bold text-primary-container"><?= e((string) $order['status']) ?></p>
</div>
</div>
<?php endforeach; ?>
<div class="bg-slate-50 px-6 py-2 border-b border-outline-variant mt-4"><span class="text-label-caps text-outline uppercase">LATEST INQUIRIES</span></div>
<?php foreach ($recentInquiries as $inquiry): ?>
<div class="px-6 py-4 flex items-center border-b border-outline-variant hover:bg-slate-50 transition-colors">
<div class="w-10 h-10 bg-purple-50 rounded flex items-center justify-center mr-4"><span class="material-symbols-outlined text-purple-600">contact_support</span></div>
<div class="flex-1">
<p class="font-bold text-primary-container"><?= e(mb_strimwidth((string) $inquiry['message'], 0, 60, '...')) ?></p>
<p class="text-body-sm text-outline"><?= e((string) ($inquiry['name'] ?? 'Guest')) ?> • <?= e((string) $inquiry['created_at']) ?></p>
</div>
<span class="text-[10px] bg-slate-100 text-slate-700 px-2 py-1 rounded-full font-bold uppercase"><?= e((string) $inquiry['status']) ?></span>
</div>
<?php endforeach; ?>
</div>
</div>
<div class="space-y-gutter">
<div class="bg-white border border-outline-variant rounded-lg atmospheric-shadow p-6">
<h2 class="text-label-caps text-outline uppercase mb-4">Stock Overview</h2>
<div class="relative h-48 w-full bg-slate-100 rounded mb-6 overflow-hidden">
<div class="absolute inset-0 flex items-center justify-center">
<div class="flex items-end gap-2 h-32">
<div class="w-8 bg-primary-container h-full rounded-t"></div>
<div class="w-8 bg-primary-container h-[70%] rounded-t"></div>
<div class="w-8 bg-primary-container h-[40%] rounded-t opacity-50"></div>
<div class="w-8 bg-primary-container h-[85%] rounded-t"></div>
<div class="w-8 bg-primary-container h-[60%] rounded-t"></div>
</div>
</div>
<div class="absolute bottom-2 left-0 right-0 text-center"><span class="text-[10px] text-outline font-bold tracking-widest uppercase">Weekly Stock Flux</span></div>
</div>
<div class="space-y-4">
<div class="flex justify-between items-center text-sm"><span class="text-outline">High Carbon Steel</span><span class="font-bold text-primary-container">82%</span></div>
<div class="w-full bg-slate-100 h-1 rounded-full"><div class="bg-green-500 h-full w-[82%] rounded-full"></div></div>
<div class="flex justify-between items-center text-sm"><span class="text-outline">Stainless Sheets</span><span class="font-bold text-primary-container">12%</span></div>
<div class="w-full bg-slate-100 h-1 rounded-full"><div class="bg-red-500 h-full w-[12%] rounded-full"></div></div>
</div>
<a class="w-full mt-6 bg-transparent border border-primary text-primary font-bold py-3 rounded-lg hover:bg-slate-50 transition-colors flex items-center justify-center gap-2" href="/GiriRajSteel/admin/inventory.php">
<span class="material-symbols-outlined text-sm">download</span>INVENTORY REPORT
</a>
</div>
<div class="rounded-lg overflow-hidden relative h-64 atmospheric-shadow group">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBcYVLfoaNs5Tbwngqw_MuumoRE06fDxgii0wDF6iRK9n1_i7cAVIPRqBPBmHcwcMGJ2-5sQyhXiHa7sT4An_SgYvV43NBbEyMTVmEFd76rnp52u7A5GneSDXfgGVQIy_pPefHKDc-pPeQn8xmY7h20W-Zx2dwT_nuR4mjgCBAdprDsovZr1yQBkb-mBw_iibG8xc4yMNvsiNWr1FxmZhRs4sNtjxW0m6g_kgypEk3vyb4jHUu9oeTLJtK1KkyKMf5sa6h7XeOhZmw" alt="industrial steel beams"/>
<div class="absolute inset-0 bg-gradient-to-t from-slate-900 to-transparent opacity-60"></div>
<div class="absolute bottom-0 left-0 p-6"><p class="text-white font-bold text-lg mb-1">New Shipment Arrived</p><p class="text-white/80 text-sm">40 Tons of Reinforcement Steel logged into Warehouse B.</p></div>
</div>
</div>
</div>
</main>
<button class="fixed bottom-8 right-8 bg-primary-container text-white w-14 h-14 rounded-full flex items-center justify-center shadow-lg hover:scale-110 active:scale-95 transition-all z-50">
<span class="material-symbols-outlined">add</span>
</button>
</body></html>
