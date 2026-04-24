<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$admin_active_page = 'inventory';

$search = post_value('search');
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = trim((string) ($_GET['search'] ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedStocks = $_POST['stock_quantity'] ?? [];

    if (!is_array($postedStocks)) {
        $postedStocks = [];
    }

    try {
        $conn->begin_transaction();

        foreach ($postedStocks as $productId => $quantityValue) {
            if (!is_numeric($productId) || !is_scalar($quantityValue)) {
                continue;
            }

            $productIdInt = (int) $productId;
            $quantity = max(0, (int) $quantityValue);

            $existing = fetch_one($conn, 'SELECT id FROM inventory WHERE product_id = ? LIMIT 1', 'i', [$productIdInt]);

            if ($existing) {
                execute_stmt($conn, 'UPDATE inventory SET stock_quantity = ?, last_updated = CURRENT_TIMESTAMP WHERE product_id = ?', 'ii', [$quantity, $productIdInt]);
            } else {
                execute_stmt($conn, 'INSERT INTO inventory (product_id, stock_quantity) VALUES (?, ?)', 'ii', [$productIdInt, $quantity]);
            }
        }

        $conn->commit();
        set_flash('success', 'Inventory updated successfully.');
        redirect('/GiriRajSteel/admin/inventory.php');
    } catch (Throwable $throwable) {
        $conn->rollback();
        set_flash('error', 'Inventory update failed: ' . $throwable->getMessage());
        redirect('/GiriRajSteel/admin/inventory.php');
    }
}

$sql = 'SELECT p.id, p.title, p.type, p.grade, p.material, p.photo_url, COALESCE(i.stock_quantity, 0) AS stock_quantity, i.last_updated FROM products p LEFT JOIN inventory i ON i.product_id = p.id';
$params = [];
$types = '';

if ($search !== '') {
    $sql .= ' WHERE p.title LIKE ? OR p.material LIKE ? OR p.type LIKE ? OR CAST(p.grade AS CHAR) LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
    $types = 'ssss';
}

$sql .= ' ORDER BY p.created_at DESC';

$products = fetch_all($conn, $sql, $types, $params);

$totalProducts = count($products);
$inStock = 0;
$lowStock = 0;
$outOfStock = 0;
foreach ($products as $product) {
    $quantity = (int) $product['stock_quantity'];
    if ($quantity <= 0) {
        $outOfStock++;
    } elseif ($quantity < 50) {
        $lowStock++;
    } else {
        $inStock++;
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>SteelCore Admin - Inventory Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Work+Sans:wght@600;700;800;900&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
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
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            line-height: 1;
            vertical-align: middle;
        }
        .machined-edge {
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .atmospheric-softness {
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.08);
        }
        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
        }
    </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-background text-on-background font-body-md min-h-screen">
<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<div class="flex pt-16">
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="flex-1 md:ml-64 p-base md:p-gutter pb-32">
<div class="max-w-container-max mx-auto mb-lg">
<div class="flex flex-col md:flex-row md:items-end justify-between gap-md mb-md">
<div>
<span class="font-label-caps text-label-caps text-outline uppercase">Stock Control</span>
<h2 class="font-h2 text-h2 text-on-surface mt-xs">Active Inventory</h2>
</div>
<div class="flex items-center gap-sm bg-surface-container-low px-4 py-2 rounded border border-outline-variant">
<span class="material-symbols-outlined text-outline">history</span>
<span class="text-body-sm text-on-surface-variant italic"><?= date('M d, Y') ?></span>
</div>
</div>
<div class="flex flex-wrap gap-sm mb-gutter">
<form class="flex flex-wrap gap-sm w-full" method="get" action="">
<div class="flex-1 min-w-[200px] relative">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">search</span>
<input name="search" value="<?= e($search) ?>" class="w-full pl-10 pr-4 py-2 bg-white border border-outline rounded-lg focus:ring-2 focus:ring-primary-container focus:ring-opacity-20 outline-none transition-all" placeholder="Search by SKU or material..." type="text"/>
</div>
<button class="bg-surface-container-high border border-outline-variant px-4 py-2 rounded-lg flex items-center gap-2 hover:bg-surface-container-highest transition-colors" type="submit">
<span class="material-symbols-outlined">filter_list</span>
<span class="font-label-caps text-label-caps">Filters</span>
</button>
<a class="bg-primary-container text-white px-4 py-2 rounded-lg flex items-center gap-2 hover:brightness-110 transition-all" href="/GiriRajSteel/admin/inventory.php">
<span class="material-symbols-outlined">refresh</span>
<span class="font-label-caps text-label-caps">Reset</span>
</a>
</form>
</div>
<div class="grid grid-cols-1 md:grid-cols-4 gap-md mb-lg">
<div class="bg-white border border-outline-variant rounded p-md atmospheric-softness machined-edge">
<p class="text-label-caps text-outline uppercase">Products</p>
<p class="font-h2 text-h2 text-on-surface mt-xs"><?= $totalProducts ?></p>
</div>
<div class="bg-white border border-outline-variant rounded p-md atmospheric-softness machined-edge">
<p class="text-label-caps text-outline uppercase">In Stock</p>
<p class="font-h2 text-h2 text-on-surface mt-xs"><?= $inStock ?></p>
</div>
<div class="bg-white border border-outline-variant rounded p-md atmospheric-softness machined-edge">
<p class="text-label-caps text-outline uppercase">Low Stock</p>
<p class="font-h2 text-h2 text-on-surface mt-xs"><?= $lowStock ?></p>
</div>
<div class="bg-white border border-outline-variant rounded p-md atmospheric-softness machined-edge">
<p class="text-label-caps text-outline uppercase">Out of Stock</p>
<p class="font-h2 text-h2 text-on-surface mt-xs"><?= $outOfStock ?></p>
</div>
</div>
<form method="post" action="">
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-md">
<?php foreach ($products as $product): ?>
<?php
    $quantity = (int) $product['stock_quantity'];
    $badgeClass = $quantity <= 0 ? 'bg-red-100 text-red-800' : ($quantity < 50 ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800');
    $statusText = $quantity <= 0 ? 'Stockout' : ($quantity < 50 ? 'Low Stock' : 'In Stock');
?>
<div class="bg-white border border-outline-variant rounded p-md hover:border-primary-container transition-all hover:shadow-lg atmospheric-softness group">
<div class="flex justify-between items-start mb-sm">
<div class="w-12 h-12 bg-surface-container-low rounded flex items-center justify-center text-primary-container border border-outline-variant overflow-hidden">
<?php if (!empty($product['photo_url'])): ?>
<img src="<?= e((string) $product['photo_url']) ?>" alt="<?= e((string) $product['title']) ?>" class="w-full h-full object-cover"/>
<?php else: ?>
<span class="material-symbols-outlined">inventory_2</span>
<?php endif; ?>
</div>
<div class="px-2 py-1 <?= $badgeClass ?> text-[10px] font-bold rounded uppercase"><?= e($statusText) ?></div>
</div>
<h3 class="font-h3 text-h3 text-on-surface mb-xs"><?= e((string) $product['title']) ?></h3>
<p class="text-body-sm text-outline mb-md">Type: <?= e((string) $product['type']) ?> • Grade: <?= e((string) $product['grade']) ?></p>
<div class="grid grid-cols-2 gap-sm py-md border-y border-slate-100 mb-md">
<div>
<span class="block font-label-caps text-[10px] text-outline uppercase mb-1">Current Stock</span>
<span class="text-h2 font-h2 text-on-surface"><?= $quantity ?><span class="text-body-sm font-normal ml-1">units</span></span>
</div>
<div class="flex flex-col justify-center">
<span class="block font-label-caps text-[10px] text-outline uppercase mb-1">Update Qty</span>
<input name="stock_quantity[<?= (int) $product['id'] ?>]" class="w-full text-center border border-outline-variant rounded p-2 text-body-sm font-bold focus:ring-0" type="number" min="0" value="<?= $quantity ?>"/>
</div>
</div>
<div class="flex items-center justify-between">
<span class="text-[10px] text-outline italic">Updated <?= e((string) ($product['last_updated'] ?? '—')) ?></span>
<a class="text-primary-container hover:underline font-label-caps text-label-caps" href="/GiriRajSteel/product_details.php?id=<?= (int) $product['id'] ?>">Details</a>
</div>
</div>
<?php endforeach; ?>
</div>
<div class="mt-lg pt-md border-t border-surface-container-high flex justify-between items-center flex-wrap gap-md">
<div class="flex items-center gap-base">
<span class="material-symbols-outlined text-outline">info</span>
<p class="font-body-sm text-outline">Save updates to write stock quantities to the live inventory table.</p>
</div>
<button class="fixed bottom-gutter right-gutter bg-primary-container text-on-primary-fixed-variant px-6 py-4 rounded-full shadow-xl machined-edge flex items-center gap-3 active:scale-95 transition-transform z-50 group" type="submit">
<span class="material-symbols-outlined text-white" style="font-variation-settings: 'FILL' 1;">save</span>
<span class="font-label-caps text-label-caps font-bold tracking-widest text-white">SAVE ALL CHANGES</span>
</button>
</div>
</form>
</div>
</main>
<nav class="md:hidden fixed bottom-0 left-0 w-full bg-white border-t border-outline-variant flex justify-around items-center h-16 z-40">
<a class="flex flex-col items-center gap-1 text-outline" href="/GiriRajSteel/admin/dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
<span class="text-[10px] uppercase font-bold">Home</span>
</a>
<a class="flex flex-col items-center gap-1 text-primary-container" href="/GiriRajSteel/admin/inventory.php">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">inventory_2</span>
<span class="text-[10px] uppercase font-bold border-b-2 border-primary-container">Stock</span>
</a>
<a class="flex flex-col items-center gap-1 text-outline" href="/GiriRajSteel/admin/orders.php">
<span class="material-symbols-outlined">shopping_cart</span>
<span class="text-[10px] uppercase font-bold">Orders</span>
</a>
<a class="flex flex-col items-center gap-1 text-outline" href="/GiriRajSteel/admin/policies.php">
<span class="material-symbols-outlined">settings</span>
<span class="text-[10px] uppercase font-bold">Config</span>
</a>
</nav>
</body></html>
