<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$admin_active_page = 'products';

$search = trim((string) ($_GET['search'] ?? ''));
$filter = trim((string) ($_GET['filter'] ?? 'all'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$allowedFilters = ['all', 'sheet', 'pipe', 'visible', 'hidden'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$buildProductsUrl = static function (array $overrides = []) use ($search, $filter, $page): string {
    $query = [
        'search' => $search,
        'filter' => $filter,
        'page' => $page,
    ];

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
            continue;
        }
        $query[$key] = $value;
    }

    $queryString = http_build_query($query);

    return '/GiriRajSteel/admin/products.php' . ($queryString !== '' ? ('?' . $queryString) : '');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($productId <= 0) {
        set_flash('error', 'Invalid product selected.');
        redirect($buildProductsUrl());
    }

    try {
        if ($action === 'toggle_visibility') {
            execute_stmt($conn, 'UPDATE products SET is_visible = CASE WHEN is_visible = 1 THEN 0 ELSE 1 END WHERE id = ? LIMIT 1', 'i', [$productId]);
            set_flash('success', 'Product visibility updated.');
            redirect($buildProductsUrl());
        }

        if ($action === 'delete') {
            $conn->begin_transaction();

            $pipeRows = fetch_all($conn, 'SELECT id FROM pipes WHERE product_id = ?', 'i', [$productId]);
            foreach ($pipeRows as $pipeRow) {
                $pipeId = (int) ($pipeRow['id'] ?? 0);
                if ($pipeId <= 0) {
                    continue;
                }
                execute_stmt($conn, 'DELETE FROM square_pipes WHERE pipe_id = ?', 'i', [$pipeId]);
                execute_stmt($conn, 'DELETE FROM rectangle_pipes WHERE pipe_id = ?', 'i', [$pipeId]);
                execute_stmt($conn, 'DELETE FROM circle_pipes WHERE pipe_id = ?', 'i', [$pipeId]);
            }

            execute_stmt($conn, 'DELETE FROM pipes WHERE product_id = ?', 'i', [$productId]);
            execute_stmt($conn, 'DELETE FROM sheets WHERE product_id = ?', 'i', [$productId]);
            execute_stmt($conn, 'DELETE FROM inventory WHERE product_id = ?', 'i', [$productId]);
            execute_stmt($conn, 'DELETE FROM products WHERE id = ? LIMIT 1', 'i', [$productId]);

            $conn->commit();
            set_flash('success', 'Product deleted successfully.');
            redirect($buildProductsUrl());
        }

        set_flash('error', 'Unknown action requested.');
        redirect($buildProductsUrl());
    } catch (Throwable $throwable) {
        if ($conn->errno === 0) {
            $conn->rollback();
        } else {
            $conn->rollback();
        }
        set_flash('error', 'Action failed: ' . $throwable->getMessage());
        redirect($buildProductsUrl());
    }
}

$whereParts = [];
$whereTypes = '';
$whereParams = [];

if ($search !== '') {
    $whereParts[] = '(p.title LIKE ? OR p.material LIKE ? OR p.type LIKE ? OR CAST(p.grade AS CHAR) LIKE ?)';
    $like = '%' . $search . '%';
    $whereTypes .= 'ssss';
    $whereParams[] = $like;
    $whereParams[] = $like;
    $whereParams[] = $like;
    $whereParams[] = $like;
}

if ($filter === 'sheet' || $filter === 'pipe') {
    $whereParts[] = 'p.type = ?';
    $whereTypes .= 's';
    $whereParams[] = $filter;
}

if ($filter === 'visible') {
    $whereParts[] = 'p.is_visible = 1';
}

if ($filter === 'hidden') {
    $whereParts[] = 'p.is_visible = 0';
}

$whereSql = $whereParts ? (' WHERE ' . implode(' AND ', $whereParts)) : '';

$countRow = fetch_one($conn, 'SELECT COUNT(*) AS total FROM products p' . $whereSql, $whereTypes, $whereParams);
$totalProducts = (int) ($countRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$searchStatsWhere = '';
$searchStatsTypes = '';
$searchStatsParams = [];
if ($search !== '') {
    $searchStatsWhere = ' WHERE (p.title LIKE ? OR p.material LIKE ? OR p.type LIKE ? OR CAST(p.grade AS CHAR) LIKE ?)';
    $like = '%' . $search . '%';
    $searchStatsTypes = 'ssss';
    $searchStatsParams = [$like, $like, $like, $like];
}

$stats = fetch_one(
    $conn,
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN p.type = "sheet" THEN 1 ELSE 0 END) AS sheet_count,
            SUM(CASE WHEN p.type = "pipe" THEN 1 ELSE 0 END) AS pipe_count,
            SUM(CASE WHEN p.is_visible = 1 THEN 1 ELSE 0 END) AS visible_count,
            SUM(CASE WHEN p.is_visible = 0 THEN 1 ELSE 0 END) AS hidden_count
     FROM products p' . $searchStatsWhere,
    $searchStatsTypes,
    $searchStatsParams
) ?: [];

$allCount = (int) ($stats['total'] ?? 0);
$sheetCount = (int) ($stats['sheet_count'] ?? 0);
$pipeCount = (int) ($stats['pipe_count'] ?? 0);
$visibleCount = (int) ($stats['visible_count'] ?? 0);
$hiddenCount = (int) ($stats['hidden_count'] ?? 0);

$types = $whereTypes . 'ii';
$params = $whereParams;
$params[] = $perPage;
$params[] = $offset;

$products = fetch_all(
    $conn,
    'SELECT p.id, p.title, p.photo_url, p.type, p.material, p.grade, p.is_visible, p.created_at,
            COALESCE(i.stock_quantity, 0) AS stock_quantity
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id' .
    $whereSql .
    ' ORDER BY p.created_at DESC LIMIT ? OFFSET ?',
    $types,
    $params
);

$startItem = $totalProducts > 0 ? $offset + 1 : 0;
$endItem = $totalProducts > 0 ? min($offset + $perPage, $totalProducts) : 0;
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>SteelCore Admin - Product Management</title>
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
                }
            }
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }
        .machined-edge {
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }
        .atmospheric-softness {
            box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.1);
        }
    </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-background font-body-md text-on-background">
<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="pt-24 pb-24 px-6 md:ml-64 transition-all duration-300">
<?php $successFlash = get_flash('success'); ?>
<?php $errorFlash = get_flash('error'); ?>
<?php if ($successFlash !== null): ?>
<div class="mb-4 rounded border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
<?= e($successFlash) ?>
</div>
<?php endif; ?>
<?php if ($errorFlash !== null): ?>
<div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
<?= e($errorFlash) ?>
</div>
<?php endif; ?>
<div class="mb-lg flex flex-col md:flex-row md:items-end justify-between gap-gutter">
<div class="flex-1">
<nav class="flex items-center gap-2 text-on-surface-variant font-label-caps mb-2">
<span>Admin</span>
<span class="material-symbols-outlined text-[12px]">chevron_right</span>
<span>Inventory</span>
<span class="material-symbols-outlined text-[12px]">chevron_right</span>
<span class="text-primary font-bold">Products</span>
</nav>
<h2 class="font-h2 text-h2 text-on-surface mb-2">Product Management</h2>
<p class="font-body-md text-on-surface-variant max-w-2xl">Precision control over your steel catalog. Monitor stock visibility, grades, and structural classifications.</p>
</div>
<div class="flex flex-col sm:flex-row items-center gap-4 w-full md:w-auto">
<form class="relative w-full sm:w-80 group" method="get" action="">
<input type="hidden" name="filter" value="<?= e($filter) ?>"/>
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline group-focus-within:text-primary transition-colors">search</span>
<input class="w-full pl-10 pr-4 py-2 bg-white border border-outline-variant rounded focus:ring-4 focus:ring-primary/15 focus:border-primary transition-all font-body-sm outline-none" name="search" value="<?= e($search) ?>" placeholder="Search industrial catalog..." type="text"/>
</form>
<a class="w-full sm:w-auto flex items-center justify-center gap-2 bg-primary-container text-white px-6 py-2 rounded font-label-caps machined-edge hover:brightness-110 active:opacity-90 transition-all" href="/GiriRajSteel/admin/add_product.php">
<span class="material-symbols-outlined text-[18px]">add</span>
ADD PRODUCT
</a>
</div>
</div>
<div class="flex flex-wrap gap-2 mb-md border-b border-surface-container-high pb-4">
<a class="<?= $filter === 'all' ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-highest' ?> px-4 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1 transition-colors" href="<?= e($buildProductsUrl(['filter' => 'all', 'page' => 1])) ?>">All Products <span class="<?= $filter === 'all' ? 'bg-white/20' : 'bg-on-surface-variant/10' ?> px-1.5 rounded text-[10px]"><?= $allCount ?></span></a>
<a class="<?= $filter === 'sheet' ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-highest' ?> px-4 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1 transition-colors" href="<?= e($buildProductsUrl(['filter' => 'sheet', 'page' => 1])) ?>">Sheet Steel <span class="<?= $filter === 'sheet' ? 'bg-white/20' : 'bg-on-surface-variant/10' ?> px-1.5 rounded text-[10px]"><?= $sheetCount ?></span></a>
<a class="<?= $filter === 'pipe' ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-highest' ?> px-4 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1 transition-colors" href="<?= e($buildProductsUrl(['filter' => 'pipe', 'page' => 1])) ?>">Structural Pipes <span class="<?= $filter === 'pipe' ? 'bg-white/20' : 'bg-on-surface-variant/10' ?> px-1.5 rounded text-[10px]"><?= $pipeCount ?></span></a>
<a class="<?= $filter === 'visible' ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-highest' ?> px-4 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1 transition-colors" href="<?= e($buildProductsUrl(['filter' => 'visible', 'page' => 1])) ?>">Visible <span class="<?= $filter === 'visible' ? 'bg-white/20' : 'bg-on-surface-variant/10' ?> px-1.5 rounded text-[10px]"><?= $visibleCount ?></span></a>
<a class="<?= $filter === 'hidden' ? 'bg-primary-container text-white' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-highest' ?> px-4 py-1.5 rounded-full text-xs font-semibold flex items-center gap-1 transition-colors" href="<?= e($buildProductsUrl(['filter' => 'hidden', 'page' => 1])) ?>">Hidden <span class="<?= $filter === 'hidden' ? 'bg-white/20' : 'bg-on-surface-variant/10' ?> px-1.5 rounded text-[10px]"><?= $hiddenCount ?></span></a>
<a class="ml-auto text-on-surface-variant hover:text-primary flex items-center gap-1 text-xs font-bold transition-colors" href="<?= e($buildProductsUrl(['search' => null, 'filter' => 'all', 'page' => 1])) ?>">
<span class="material-symbols-outlined text-sm">filter_list</span>
RESET FILTERS
</a>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-gutter">
<?php foreach ($products as $product): ?>
<?php
    $productId = (int) $product['id'];
    $stock = (int) $product['stock_quantity'];
    $isVisible = (int) $product['is_visible'] === 1;

    $statusText = 'IN STOCK';
    $statusClass = 'bg-green-100 text-green-700 border-green-200';
    if ($stock <= 0) {
        $statusText = 'OUT OF STOCK';
        $statusClass = 'bg-surface-dim text-on-surface-variant border-outline-variant';
    } elseif ($stock < 50) {
        $statusText = 'LOW STOCK';
        $statusClass = 'bg-orange-100 text-orange-700 border-orange-200';
    }
?>
<div class="bg-white border border-outline-variant rounded group hover:border-primary transition-all atmospheric-softness overflow-hidden flex flex-col">
<div class="h-48 overflow-hidden relative <?= $stock <= 0 ? 'opacity-70 grayscale-[0.3]' : '' ?>">
<?php if (!empty($product['photo_url'])): ?>
<img alt="<?= e((string) $product['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= e((string) $product['photo_url']) ?>"/>
<?php else: ?>
<div class="w-full h-full bg-gradient-to-br from-slate-700 via-slate-800 to-slate-900 flex items-center justify-center">
<span class="material-symbols-outlined text-slate-100 text-6xl">inventory_2</span>
</div>
<?php endif; ?>
<div class="absolute top-3 left-3 bg-white/90 backdrop-blur-md px-2 py-1 rounded shadow-sm">
<span class="text-[10px] font-black uppercase tracking-tighter text-slate-900">REF: SC-<?= str_pad((string) $productId, 4, '0', STR_PAD_LEFT) ?></span>
</div>
<div class="absolute top-3 right-3">
<span class="<?= $statusClass ?> px-3 py-1 rounded-full text-[10px] font-bold border"><?= e($statusText) ?></span>
</div>
</div>
<div class="p-md flex-1 flex flex-col">
<div class="flex justify-between items-start mb-2 gap-2">
<div>
<p class="font-label-caps text-on-tertiary-container mb-1 uppercase"><?= e((string) $product['type']) ?></p>
<h3 class="font-h3 text-xl font-bold text-on-surface line-clamp-2"><?= e((string) $product['title']) ?></h3>
</div>
<a class="text-outline hover:text-primary transition-colors" href="/GiriRajSteel/product_details.php?id=<?= $productId ?>">
<span class="material-symbols-outlined">more_vert</span>
</a>
</div>
<div class="grid grid-cols-2 gap-4 mb-lg pt-4 border-t border-surface-container">
<div>
<p class="text-[10px] text-outline font-bold uppercase mb-1">Grade</p>
<p class="text-sm font-semibold text-on-surface"><?= e((string) $product['grade']) ?></p>
</div>
<div>
<p class="text-[10px] text-outline font-bold uppercase mb-1">Visibility</p>
<div class="flex items-center gap-1.5 <?= $isVisible ? 'text-green-600' : 'text-outline' ?>">
<span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;"><?= $isVisible ? 'visibility' : 'visibility_off' ?></span>
<span class="text-sm font-semibold"><?= $isVisible ? 'Public' : 'Hidden' ?></span>
</div>
</div>
</div>
<div class="text-xs text-on-surface-variant mb-3">Material: <span class="font-semibold text-on-surface"><?= e((string) $product['material']) ?></span> · Stock: <span class="font-semibold text-on-surface"><?= $stock ?></span></div>
<div class="mt-auto flex items-center border-t border-surface-container pt-4 gap-2">
<a class="flex-1 bg-surface-container-low hover:bg-surface-container text-on-surface font-label-caps py-2 rounded transition-colors text-[11px] font-bold text-center" href="/GiriRajSteel/product_details.php?id=<?= $productId ?>">EDIT DETAILS</a>
<form method="post" action="" class="inline-flex">
<input type="hidden" name="product_id" value="<?= $productId ?>"/>
<input type="hidden" name="action" value="delete"/>
<button class="bg-surface-container-low hover:bg-error-container hover:text-error text-on-surface-variant p-2 rounded transition-all" type="submit" onclick="return confirm('Delete this product permanently?');">
<span class="material-symbols-outlined text-[20px]">delete</span>
</button>
</form>
<form method="post" action="" class="inline-flex">
<input type="hidden" name="product_id" value="<?= $productId ?>"/>
<input type="hidden" name="action" value="toggle_visibility"/>
<button class="<?= $isVisible ? 'bg-surface-container-low hover:bg-primary-container hover:text-white text-on-surface-variant' : 'bg-primary-container text-white' ?> p-2 rounded transition-all" type="submit">
<span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;"><?= $isVisible ? 'visibility_off' : 'visibility' ?></span>
</button>
</form>
</div>
</div>
</div>
<?php endforeach; ?>
<?php if (empty($products)): ?>
<div class="bg-transparent border-2 border-dashed border-outline-variant/40 rounded flex flex-col items-center justify-center p-md min-h-[260px] text-center sm:col-span-2 lg:col-span-3 2xl:col-span-4">
<div class="w-16 h-16 rounded-full bg-surface-container flex items-center justify-center mb-4">
<span class="material-symbols-outlined text-outline text-3xl">inventory_2</span>
</div>
<p class="font-label-caps text-outline mb-1">NO PRODUCTS FOUND</p>
<p class="text-xs text-on-surface-variant px-12">Try a different search or filter, or add a new product to your catalog.</p>
<a class="mt-6 text-primary font-bold text-sm underline hover:text-primary-container transition-colors" href="/GiriRajSteel/admin/add_product.php">Start New Entry</a>
</div>
<?php endif; ?>
</div>
<div class="mt-lg flex items-center justify-between border-t border-surface-container pt-6 flex-wrap gap-4">
<p class="text-sm font-body-sm text-on-surface-variant">Showing <span class="font-bold text-on-surface"><?= $startItem ?>-<?= $endItem ?></span> of <span class="font-bold text-on-surface"><?= $totalProducts ?></span> industrial products</p>
<div class="flex items-center gap-1">
<a class="w-10 h-10 flex items-center justify-center rounded border border-outline-variant <?= $page <= 1 ? 'text-outline opacity-50 pointer-events-none' : 'text-outline hover:bg-surface-container transition-colors' ?>" href="<?= e($buildProductsUrl(['page' => max(1, $page - 1)])) ?>">
<span class="material-symbols-outlined">chevron_left</span>
</a>
<?php
$windowStart = max(1, $page - 1);
$windowEnd = min($totalPages, $page + 1);
for ($i = $windowStart; $i <= $windowEnd; $i++):
?>
<a class="w-10 h-10 flex items-center justify-center rounded font-bold text-sm <?= $i === $page ? 'bg-primary-container text-white' : 'border border-outline-variant text-on-surface hover:bg-surface-container transition-colors' ?>" href="<?= e($buildProductsUrl(['page' => $i])) ?>"><?= $i ?></a>
<?php endfor; ?>
<a class="w-10 h-10 flex items-center justify-center rounded border border-outline-variant <?= $page >= $totalPages ? 'text-outline opacity-50 pointer-events-none' : 'text-outline hover:bg-surface-container transition-colors' ?>" href="<?= e($buildProductsUrl(['page' => min($totalPages, $page + 1)])) ?>">
<span class="material-symbols-outlined">chevron_right</span>
</a>
</div>
</div>
</main>
<div class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 z-50 px-6 py-2 flex justify-between items-center shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
<a class="flex flex-col items-center gap-1 text-slate-500" href="/GiriRajSteel/admin/dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
<span class="text-[10px] font-bold">DASH</span>
</a>
<a class="flex flex-col items-center gap-1 text-slate-900 border-t-2 border-slate-900 pt-1 -mt-1" href="/GiriRajSteel/admin/products.php">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">inventory_2</span>
<span class="text-[10px] font-bold">PRODS</span>
</a>
<a class="bg-primary-container text-white w-12 h-12 rounded-full -translate-y-4 shadow-lg flex items-center justify-center machined-edge" href="/GiriRajSteel/admin/add_product.php">
<span class="material-symbols-outlined">add</span>
</a>
<a class="flex flex-col items-center gap-1 text-slate-500" href="/GiriRajSteel/admin/inventory.php">
<span class="material-symbols-outlined">warehouse</span>
<span class="text-[10px] font-bold">STOCK</span>
</a>
<a class="flex flex-col items-center gap-1 text-slate-500" href="/GiriRajSteel/logout.php">
<span class="material-symbols-outlined">person</span>
<span class="text-[10px] font-bold">USER</span>
</a>
</div>
</body></html>
