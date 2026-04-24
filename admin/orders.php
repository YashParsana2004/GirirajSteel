<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$admin_active_page = 'orders';

$search = trim((string) ($_GET['search'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? 'all'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$allowedStatuses = ['all', 'pending', 'processing', 'completed', 'cancelled'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$buildOrdersUrl = static function (array $overrides = []) use ($search, $statusFilter, $page): string {
    $query = [
        'search' => $search,
        'status' => $statusFilter,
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

    return '/GiriRajSteel/admin/orders.php' . ($queryString !== '' ? ('?' . $queryString) : '');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $orderId = (int) ($_POST['order_id'] ?? 0);

    if ($action === 'update_status' && $orderId > 0) {
        $currentRow = fetch_one($conn, 'SELECT status FROM orders WHERE id = ? LIMIT 1', 'i', [$orderId]);

        if (!$currentRow) {
            set_flash('error', 'Order not found.');
            redirect($buildOrdersUrl());
        }

        $currentStatus = strtolower((string) ($currentRow['status'] ?? 'pending'));
        $nextStatus = match ($currentStatus) {
            'pending' => 'processing',
            'processing' => 'completed',
            'completed' => 'completed',
            'cancelled' => 'pending',
            default => 'pending',
        };

        execute_stmt($conn, 'UPDATE orders SET status = ? WHERE id = ? LIMIT 1', 'si', [$nextStatus, $orderId]);
        set_flash('success', 'Order #' . $orderId . ' moved to ' . strtoupper($nextStatus) . '.');
        redirect($buildOrdersUrl());
    }

    set_flash('error', 'Invalid order action.');
    redirect($buildOrdersUrl());
}

$whereParts = [];
$whereTypes = '';
$whereParams = [];

if ($statusFilter !== 'all') {
    $whereParts[] = 'LOWER(o.status) = ?';
    $whereTypes .= 's';
    $whereParams[] = strtolower($statusFilter);
}

if ($search !== '') {
    $searchLike = '%' . $search . '%';
    $searchId = preg_replace('/[^0-9]/', '', $search);

    if ($searchId !== '') {
        $whereParts[] = '(CAST(o.id AS CHAR) LIKE ? OR u.name LIKE ? OR p.title LIKE ?)';
        $whereTypes .= 'sss';
        $whereParams[] = '%' . $searchId . '%';
        $whereParams[] = $searchLike;
        $whereParams[] = $searchLike;
    } else {
        $whereParts[] = '(u.name LIKE ? OR p.title LIKE ? OR CAST(o.id AS CHAR) LIKE ?)';
        $whereTypes .= 'sss';
        $whereParams[] = $searchLike;
        $whereParams[] = $searchLike;
        $whereParams[] = $searchLike;
    }
}

$whereSql = $whereParts ? (' WHERE ' . implode(' AND ', $whereParts)) : '';

$countRow = fetch_one(
    $conn,
    'SELECT COUNT(DISTINCT o.id) AS total
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN products p ON p.id = oi.product_id' . $whereSql,
    $whereTypes,
    $whereParams
);

$totalOrders = (int) ($countRow['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$statusStatsRow = fetch_one(
    $conn,
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN LOWER(status) = "pending" THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN LOWER(status) = "processing" THEN 1 ELSE 0 END) AS processing_count,
            SUM(CASE WHEN LOWER(status) = "completed" THEN 1 ELSE 0 END) AS completed_count,
            SUM(CASE WHEN LOWER(status) = "cancelled" THEN 1 ELSE 0 END) AS cancelled_count
     FROM orders'
) ?: [];

$statusCounts = [
    'all' => (int) ($statusStatsRow['total'] ?? 0),
    'pending' => (int) ($statusStatsRow['pending_count'] ?? 0),
    'processing' => (int) ($statusStatsRow['processing_count'] ?? 0),
    'completed' => (int) ($statusStatsRow['completed_count'] ?? 0),
    'cancelled' => (int) ($statusStatsRow['cancelled_count'] ?? 0),
];

$queryTypes = $whereTypes . 'ii';
$queryParams = $whereParams;
$queryParams[] = $perPage;
$queryParams[] = $offset;

$orders = fetch_all(
    $conn,
    'SELECT o.id,
            o.status,
            o.created_at,
            u.name AS customer_name,
            COALESCE(SUM(oi.quantity), 0) AS total_quantity,
            COUNT(oi.id) AS item_count,
            MIN(p.title) AS first_product
     FROM orders o
     LEFT JOIN users u ON u.id = o.user_id
     LEFT JOIN order_items oi ON oi.order_id = o.id
     LEFT JOIN products p ON p.id = oi.product_id' .
    $whereSql .
    ' GROUP BY o.id, o.status, o.created_at, u.name
      ORDER BY o.created_at DESC
      LIMIT ? OFFSET ?',
    $queryTypes,
    $queryParams
);

$startItem = $totalOrders > 0 ? $offset + 1 : 0;
$endItem = $totalOrders > 0 ? min($offset + $perPage, $totalOrders) : 0;

$statusDisplay = static function (string $status): array {
    $normalized = strtolower($status);
    return match ($normalized) {
        'completed' => ['COMPLETED', 'bg-green-100 text-green-700'],
        'processing' => ['PROCESSING', 'bg-blue-100 text-blue-700'],
        'cancelled' => ['CANCELLED', 'bg-red-100 text-red-700'],
        default => ['PENDING', 'bg-amber-100 text-amber-700'],
    };
};

$statusButtonClass = static function (string $filterKey, string $activeKey): string {
    if ($filterKey === $activeKey) {
        return 'bg-primary-container text-white';
    }

    return 'bg-white text-primary-container border border-outline-variant hover:bg-surface-container transition-colors';
};
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>SteelCore Admin - Orders</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&amp;family=Work+Sans:wght@600;700;800;900&amp;display=swap" rel="stylesheet"/>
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
                    }
                }
            }
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .machined-edge {
            box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), inset 0 -1px 0 0 rgba(0, 0, 0, 0.2);
        }
        .industrial-glow:focus-within {
            box-shadow: 0 0 0 3px rgba(19, 27, 46, 0.15);
        }
    </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-surface font-body-md text-on-surface">
<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="md:ml-64 pt-24 px-6 pb-24 bg-surface-bright min-h-screen">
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
<div class="mb-10 flex flex-col md:flex-row md:items-end justify-between gap-4">
<div>
<h2 class="font-h2 text-3xl text-primary uppercase tracking-tight">Active Orders</h2>
<p class="font-body-md text-on-surface-variant mt-1">Real-time procurement tracking and fulfillment status.</p>
</div>
<div class="flex gap-2 w-full md:w-auto">
<form class="flex gap-2 w-full md:w-auto" method="get" action="">
<input type="hidden" name="status" value="<?= e($statusFilter) ?>"/>
<div class="relative industrial-glow flex-1 md:flex-none">
<input class="bg-white border border-outline-variant px-4 py-2.5 pl-10 rounded-lg text-sm w-full md:w-64 focus:border-primary-container outline-none transition-all" name="search" value="<?= e($search) ?>" placeholder="Search Order ID..." type="text"/>
<span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-sm">search</span>
</div>
<button class="bg-primary-container text-white px-4 py-2.5 rounded-lg flex items-center gap-2 machined-edge hover:opacity-90 active:opacity-80 transition-all" type="submit">
<span class="material-symbols-outlined text-sm">filter_list</span>
<span class="text-xs font-semibold uppercase tracking-wider">Search</span>
</button>
</form>
</div>
</div>
<div class="mb-6 flex flex-wrap gap-2">
<a class="<?= $statusButtonClass('all', $statusFilter) ?> px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-wider" href="<?= e($buildOrdersUrl(['status' => 'all', 'page' => 1])) ?>">All (<?= $statusCounts['all'] ?>)</a>
<a class="<?= $statusButtonClass('pending', $statusFilter) ?> px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-wider" href="<?= e($buildOrdersUrl(['status' => 'pending', 'page' => 1])) ?>">Pending (<?= $statusCounts['pending'] ?>)</a>
<a class="<?= $statusButtonClass('processing', $statusFilter) ?> px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-wider" href="<?= e($buildOrdersUrl(['status' => 'processing', 'page' => 1])) ?>">Processing (<?= $statusCounts['processing'] ?>)</a>
<a class="<?= $statusButtonClass('completed', $statusFilter) ?> px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-wider" href="<?= e($buildOrdersUrl(['status' => 'completed', 'page' => 1])) ?>">Completed (<?= $statusCounts['completed'] ?>)</a>
<a class="<?= $statusButtonClass('cancelled', $statusFilter) ?> px-3 py-1.5 rounded-full text-[11px] font-semibold uppercase tracking-wider" href="<?= e($buildOrdersUrl(['status' => 'cancelled', 'page' => 1])) ?>">Cancelled (<?= $statusCounts['cancelled'] ?>)</a>
<a class="ml-auto text-xs font-semibold uppercase tracking-wider text-primary hover:text-primary-container" href="<?= e($buildOrdersUrl(['search' => null, 'status' => 'all', 'page' => 1])) ?>">Reset</a>
</div>
<div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-gutter">
<?php foreach ($orders as $order): ?>
<?php
    $orderId = (int) $order['id'];
    $customerName = (string) ($order['customer_name'] ?? 'Guest Customer');
    $firstProduct = (string) ($order['first_product'] ?? 'Custom Steel Requirement');
    $totalQty = (int) ($order['total_quantity'] ?? 0);
    $itemCount = (int) ($order['item_count'] ?? 0);
    $orderDate = date('M d, Y', strtotime((string) $order['created_at']));
    [$statusText, $statusClass] = $statusDisplay((string) ($order['status'] ?? 'pending'));

    $iconName = 'inventory_2';
    if ($statusText === 'COMPLETED') {
        $iconName = 'verified';
    } elseif ($statusText === 'PROCESSING') {
        $iconName = 'local_shipping';
    } elseif ($statusText === 'CANCELLED') {
        $iconName = 'cancel';
    }
?>
<div class="bg-white border border-outline-variant rounded-lg p-6 hover:shadow-lg transition-all group">
<div class="flex justify-between items-start mb-6">
<div class="flex items-center gap-3">
<div class="w-12 h-12 bg-surface-container flex items-center justify-center rounded-lg">
<span class="material-symbols-outlined text-primary-container"><?= e($iconName) ?></span>
</div>
<div>
<p class="text-[11px] uppercase tracking-wider text-on-surface-variant font-semibold">Order ID</p>
<p class="text-lg font-bold text-primary">#SC-<?= str_pad((string) $orderId, 5, '0', STR_PAD_LEFT) ?></p>
</div>
</div>
<span class="<?= e($statusClass) ?> px-3 py-1 rounded-full text-[10px] font-semibold uppercase tracking-wider"><?= e($statusText) ?></span>
</div>
<div class="space-y-4 mb-8">
<div class="flex justify-between items-center border-b border-slate-50 pb-2 gap-3">
<span class="text-on-surface-variant text-sm">Customer</span>
<span class="text-primary font-bold text-sm text-right"><?= e($customerName) ?></span>
</div>
<div class="flex justify-between items-center border-b border-slate-50 pb-2 gap-3">
<span class="text-on-surface-variant text-sm">Product</span>
<span class="text-primary font-bold text-sm text-right"><?= e($firstProduct) ?></span>
</div>
<div class="flex justify-between items-center border-b border-slate-50 pb-2 gap-3">
<span class="text-on-surface-variant text-sm">Quantity</span>
<span class="text-primary font-bold text-sm text-right"><?= $totalQty ?> units (<?= $itemCount ?> items)</span>
</div>
<div class="flex justify-between items-center border-b border-slate-50 pb-2 gap-3">
<span class="text-on-surface-variant text-sm">Date</span>
<span class="text-primary font-bold text-sm text-right"><?= e($orderDate) ?></span>
</div>
</div>
<div class="flex gap-2">
<a class="flex-1 bg-surface-container-high text-primary-container text-[11px] font-semibold uppercase tracking-wider py-3 rounded-lg border border-transparent hover:bg-surface-container-highest transition-colors text-center" href="<?= e('/GiriRajSteel/admin/orders.php?search=' . urlencode((string) $orderId)) ?>">
VIEW DETAILS
</a>
<form class="flex-1" method="post" action="">
<input type="hidden" name="action" value="update_status"/>
<input type="hidden" name="order_id" value="<?= $orderId ?>"/>
<button class="w-full <?= $statusText === 'COMPLETED' ? 'bg-white border border-primary-container text-primary-container hover:bg-primary-container hover:text-white' : 'bg-primary-container text-white hover:opacity-90 machined-edge' ?> text-[11px] font-semibold uppercase tracking-wider py-3 rounded-lg transition-all" type="submit">
UPDATE STATUS
</button>
</form>
</div>
</div>
<?php endforeach; ?>
<?php if (empty($orders)): ?>
<div class="col-span-1 lg:col-span-2 xl:col-span-3 bg-white border border-outline-variant rounded-lg p-12 text-center">
<div class="w-14 h-14 mx-auto rounded-full bg-surface-container flex items-center justify-center mb-4">
<span class="material-symbols-outlined text-outline text-3xl">shopping_cart</span>
</div>
<h3 class="text-lg font-bold text-primary mb-2">No Orders Found</h3>
<p class="text-on-surface-variant text-sm">Try changing your search or filters.</p>
</div>
<?php endif; ?>
</div>
<div class="mt-12 flex items-center justify-between border-t border-outline-variant pt-6 flex-wrap gap-4">
<p class="text-sm text-on-surface-variant">Showing <?= $startItem ?> to <?= $endItem ?> of <?= $totalOrders ?> orders</p>
<div class="flex gap-2">
<a class="w-10 h-10 border border-outline-variant rounded-lg flex items-center justify-center text-primary-container <?= $page <= 1 ? 'opacity-50 pointer-events-none' : 'hover:bg-surface-container transition-colors' ?>" href="<?= e($buildOrdersUrl(['page' => max(1, $page - 1)])) ?>">
<span class="material-symbols-outlined">chevron_left</span>
</a>
<?php
$windowStart = max(1, $page - 1);
$windowEnd = min($totalPages, $page + 1);
for ($i = $windowStart; $i <= $windowEnd; $i++):
?>
<a class="w-10 h-10 rounded-lg flex items-center justify-center font-bold <?= $i === $page ? 'bg-primary-container text-white' : 'border border-outline-variant text-primary-container hover:bg-surface-container transition-colors' ?>" href="<?= e($buildOrdersUrl(['page' => $i])) ?>"><?= $i ?></a>
<?php endfor; ?>
<a class="w-10 h-10 border border-outline-variant rounded-lg flex items-center justify-center text-primary-container <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : 'hover:bg-surface-container transition-colors' ?>" href="<?= e($buildOrdersUrl(['page' => min($totalPages, $page + 1)])) ?>">
<span class="material-symbols-outlined">chevron_right</span>
</a>
</div>
</div>
</main>
<nav class="md:hidden fixed bottom-0 left-0 w-full bg-white border-t border-slate-200 flex justify-around items-center h-16 z-50">
<a class="flex flex-col items-center text-slate-400" href="/GiriRajSteel/admin/dashboard.php">
<span class="material-symbols-outlined">dashboard</span>
<span class="text-[10px] font-medium">HOME</span>
</a>
<a class="flex flex-col items-center text-slate-900" href="/GiriRajSteel/admin/orders.php">
<span class="material-symbols-outlined">shopping_cart</span>
<span class="text-[10px] font-bold">ORDERS</span>
</a>
<a class="flex flex-col items-center text-slate-400" href="/GiriRajSteel/admin/inventory.php">
<span class="material-symbols-outlined">inventory_2</span>
<span class="text-[10px] font-medium">STOCK</span>
</a>
<a class="flex flex-col items-center text-slate-400" href="/GiriRajSteel/logout.php">
<span class="material-symbols-outlined">person</span>
<span class="text-[10px] font-medium">ACCOUNT</span>
</a>
</nav>
</body></html>
