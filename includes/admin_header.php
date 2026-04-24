<?php

$admin_header_user = current_user();
?>
<header class="bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-['Work_Sans'] uppercase tracking-wider font-semibold fixed top-0 w-full z-50 border-b border-slate-200 dark:border-slate-800 shadow-sm shadow-slate-200/50 dark:shadow-none flex justify-between items-center h-16 px-6">
<div class="flex items-center gap-4">
<button class="material-symbols-outlined text-slate-900 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-900 transition-colors p-2 rounded" type="button">menu</button>
<span class="text-lg font-black text-slate-900 dark:text-slate-100 tracking-tighter">STEELCORE ADMIN</span>
</div>
<div class="flex items-center gap-4">
<a class="material-symbols-outlined p-2 hover:bg-slate-50 transition-colors" href="/GiriRajSteel/logout.php" title="Logout" aria-label="Logout">notifications</a>
<div class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center overflow-hidden text-white text-xs font-bold">
<?= e(strtoupper(substr((string) ($admin_header_user['name'] ?? 'A'), 0, 1))) ?>
</div>
</div>
</header>