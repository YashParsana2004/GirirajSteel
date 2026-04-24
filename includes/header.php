<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$title = $title ?? 'GiriRaj Steel';
$user = current_user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';

$isActive = static function (array $paths) use ($currentPath): bool {
    foreach ($paths as $path) {
        if ($path !== '' && str_starts_with($currentPath, $path)) {
            return true;
        }
    }

    return false;
};
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?= e($title) ?> | GiriRaj Steel</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700;900&amp;family=Inter:wght@400;600&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            colors: {
              "on-tertiary-fixed": "#271901",
              "primary-container": "#131b2e",
              "on-secondary-container": "#57657a",
              "inverse-surface": "#303032",
              "secondary": "#515f74",
              "primary": "#000000",
              "secondary-container": "#d5e3fc",
              "on-primary": "#ffffff",
              "on-surface": "#1b1b1d",
              "tertiary-fixed": "#fcdeb5",
              "primary-fixed": "#dae2fd",
              "tertiary-fixed-dim": "#dec29a",
              "tertiary-container": "#271901",
              "on-tertiary-fixed-variant": "#574425",
              "on-secondary": "#ffffff",
              "surface-variant": "#e4e2e4",
              "error-container": "#ffdad6",
              "surface-container-highest": "#e4e2e4",
              "on-secondary-fixed": "#0d1c2e",
              "on-tertiary-container": "#98805d",
              "inverse-on-surface": "#f3f0f2",
              "on-primary-fixed": "#131b2e",
              "on-primary-container": "#7c839b",
              "primary-fixed-dim": "#bec6e0",
              "outline": "#76777d",
              "surface-container-high": "#eae7e9",
              "on-error-container": "#93000a",
              "on-secondary-fixed-variant": "#3a485b",
              "on-background": "#1b1b1d",
              "error": "#ba1a1a",
              "surface-container-low": "#f6f3f5",
              "on-tertiary": "#ffffff",
              "surface-tint": "#565e74",
              "surface-container": "#f0edef",
              "outline-variant": "#c6c6cd",
              "on-surface-variant": "#45464d",
              "tertiary": "#000000",
              "on-error": "#ffffff",
              "surface-dim": "#dcd9db",
              "on-primary-fixed-variant": "#3f465c",
              "surface-bright": "#fcf8fa",
              "secondary-fixed": "#d5e3fc",
              "surface-container-lowest": "#ffffff",
              "background": "#fcf8fa",
              "secondary-fixed-dim": "#b9c7df",
              "inverse-primary": "#bec6e0",
              "surface": "#fcf8fa"
            }
          }
        }
      };
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
        }
        .metallic-shine {
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 50%, rgba(255,255,255,0.1) 100%);
        }
        .atmospheric-softness {
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="bg-background text-on-background font-['Inter']">
<header class="sticky top-0 w-full z-50 bg-white/90 dark:bg-slate-950/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 shadow-sm">
    <div class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-primary-container" style="font-size: 28px;">precision_manufacturing</span>
            <a class="text-xl font-black uppercase tracking-tighter text-slate-900 dark:text-slate-50 font-['Work_Sans']" href="/GiriRajSteel/index.php">GiriRaj Steel</a>
        </div>
        <div class="flex items-center gap-4">
            <?php if (!$user): ?>
                <a class="bg-primary-container text-on-primary text-xs font-semibold tracking-wide px-4 py-2 rounded-lg hover:brightness-110 transition-all" href="/GiriRajSteel/Login.php">Login / Register</a>
            <?php else: ?>
                <?php if (($user['role'] ?? 'registered') === 'admin'): ?>
                    <a class="bg-primary-container text-on-primary text-xs font-semibold tracking-wide px-4 py-2 rounded-lg hover:brightness-110 transition-all" href="/GiriRajSteel/admin/dashboard.php">Admin Panel</a>
                <?php else: ?>
                    <a class="bg-primary-container text-on-primary text-xs font-semibold tracking-wide px-4 py-2 rounded-lg hover:brightness-110 transition-all" href="/GiriRajSteel/user/dashboard.php">My Dashboard</a>
                <?php endif; ?>
                <a class="text-slate-600 hover:text-slate-900 text-sm font-semibold" href="/GiriRajSteel/logout.php">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
    <div class="fixed top-24 right-4 z-[90] w-[min(92vw,420px)] space-y-2 pointer-events-none">
        <?php if ($error = get_flash('error')): ?>
            <div class="pointer-events-auto rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success = get_flash('success')): ?>
            <div class="pointer-events-auto rounded border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 shadow-lg"><?= e($success) ?></div>
        <?php endif; ?>
    </div>