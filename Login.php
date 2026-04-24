<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';

if (is_logged_in()) {
	redirect((current_user()['role'] ?? 'registered') === 'admin' ? '/GiriRajSteel/admin/dashboard.php' : '/GiriRajSteel/user/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$email = post_value('email');
	$password = (string) ($_POST['password'] ?? '');

	if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
		set_flash('error', 'Please provide a valid email and password.');
		redirect('/GiriRajSteel/Login.php');
	}

	$user = fetch_one($conn, 'SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1', 's', [$email]);

	if (!$user || !password_verify($password, (string) $user['password'])) {
		set_flash('error', 'Invalid email or password.');
		redirect('/GiriRajSteel/Login.php');
	}

	$_SESSION['user'] = [
		'id' => (int) $user['id'],
		'name' => (string) $user['name'],
		'email' => (string) $user['email'],
		'role' => (string) ($user['role'] ?? 'registered'),
	];

	set_flash('success', 'Login successful.');

	redirect(($user['role'] ?? 'registered') === 'admin' ? '/GiriRajSteel/admin/dashboard.php' : '/GiriRajSteel/user/dashboard.php');
}

$error = get_flash('error');
$success = get_flash('success');
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Login | STEELCORE GiriRaj Steel</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700;800;900&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
	tailwind.config = {
	  darkMode: "class",
	  theme: {
	    extend: {
	      "colors": {
		      "on-tertiary": "#ffffff",
		      "tertiary-container": "#271901",
		      "surface": "#fcf8fa",
		      "outline-variant": "#c6c6cd",
		      "on-primary": "#ffffff",
		      "inverse-on-surface": "#f3f0f2",
		      "primary-container": "#131b2e",
		      "primary": "#000000",
		      "on-secondary-fixed-variant": "#3a485b",
		      "surface-container-high": "#eae7e9",
		      "secondary-fixed-dim": "#b9c7df",
		      "background": "#fcf8fa",
		      "surface-container": "#f0edef",
		      "on-secondary": "#ffffff",
		      "secondary": "#515f74",
		      "tertiary": "#000000",
		      "surface-variant": "#e4e2e4",
		      "surface-container-lowest": "#ffffff",
		      "tertiary-fixed": "#fcdeb5",
		      "surface-tint": "#565e74",
		      "on-secondary-fixed": "#0d1c2e",
		      "secondary-container": "#d5e3fc",
		      "on-primary-fixed": "#131b2e",
		      "outline": "#76777d",
		      "on-tertiary-fixed": "#271901",
		      "on-background": "#1b1b1d",
		      "primary-fixed-dim": "#bec6e0",
		      "on-error-container": "#93000a",
		      "on-error": "#ffffff",
		      "surface-container-highest": "#e4e2e4",
		      "on-surface-variant": "#45464d",
		      "on-secondary-container": "#57657a",
		      "error-container": "#ffdad6",
		      "on-primary-container": "#7c839b",
		      "surface-dim": "#dcd9db",
		      "error": "#ba1a1a",
		      "on-surface": "#1b1b1d",
		      "on-tertiary-fixed-variant": "#574425",
		      "tertiary-fixed-dim": "#dec29a",
		      "on-tertiary-container": "#98805d",
		      "primary-fixed": "#dae2fd",
		      "surface-container-low": "#f6f3f5",
		      "secondary-fixed": "#d5e3fc",
		      "inverse-primary": "#bec6e0",
		      "surface-bright": "#fcf8fa",
		      "inverse-surface": "#303032",
		      "on-primary-fixed-variant": "#3f465c"
	      },
	      "borderRadius": {
		      "DEFAULT": "0.125rem",
		      "lg": "0.25rem",
		      "xl": "0.5rem",
		      "full": "0.75rem"
	      },
	      "spacing": {
		      "sm": "12px",
		      "xs": "4px",
		      "md": "24px",
		      "xl": "80px",
		      "gutter": "24px",
		      "container-max": "1440px",
		      "base": "8px",
		      "lg": "48px"
	      },
	      "fontFamily": {
		      "h1": ["Work Sans"],
		      "label-caps": ["Inter"],
		      "h3": ["Work Sans"],
		      "h2": ["Work Sans"],
		      "body-sm": ["Inter"],
		      "body-lg": ["Inter"],
		      "body-md": ["Inter"]
	      },
	      "fontSize": {
		      "h1": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
		      "label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "600"}],
		      "h3": ["24px", {"lineHeight": "1.3", "letterSpacing": "0", "fontWeight": "600"}],
		      "h2": ["32px", {"lineHeight": "1.2", "letterSpacing": "-0.01em", "fontWeight": "600"}],
		      "body-sm": ["14px", {"lineHeight": "1.4", "fontWeight": "400"}],
		      "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
		      "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}]
	      }
	    },
	  },
	}
      </script>
<style>
	.machined-edge {
	    box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.1), 0 1px 3px 0 rgba(0, 0, 0, 0.2);
	}
	.atmospheric-softness {
	    box-shadow: 0 10px 40px -10px rgba(0, 0, 0, 0.1);
	}
      </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-surface-container font-body-md text-on-surface flex flex-col min-h-screen">
<main class="flex-grow flex items-center justify-center px-gutter py-xl relative overflow-hidden">
<div class="absolute inset-0 opacity-5 pointer-events-none">
<img class="w-full h-full object-cover grayscale" src="https://lh3.googleusercontent.com/aida-public/AB6AXuA0TohBRzwsLC_5sjDkWfh5F_-61qWWUfQrgR9HLIotyI0Rs62v15FCqLqcVKpk_QxqAVnJiraKClQFUprtwn0SafdG_DyZKORFSJdnFrTX4jAwB_cXQ9VI-S47Qd3C1bI-FMwYjLdX_Xa0NFvL3rsbYa0F-I0kGO6JbfErTZMUhklcOaFM_zHpsC7slrWRMMhXyGo8dw_wDNQUZkIe8YMiHZku6yzZksu3lNMJyx6C82eoBR-zNxmqvvtLq-XS33j40poH-tAKgIA"/>
</div>
<div class="w-full max-w-md z-10">
<div class="bg-surface-container-lowest rounded-lg border border-outline-variant atmospheric-softness p-md md:p-lg">
<div class="flex flex-col items-center mb-md">
<div class="flex items-center space-x-3 mb-base">
<span class="material-symbols-outlined text-primary text-4xl">factory</span>
<span class="text-xl font-black tracking-tighter text-primary border-l-4 border-on-primary-container pl-3 font-h2">GiriRaj Steel</span>
</div>
<h2 class="font-h3 text-h3 text-on-surface text-center mb-xs">Login to Your Account</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant text-center">Industrial Integrity, Precision Engineering</p>
</div>

<div class="fixed top-20 right-4 z-[90] w-[min(92vw,420px)] space-y-2 pointer-events-none">
<?php if ($error): ?>
	<div class="pointer-events-auto rounded border border-red-200 bg-red-50 px-sm py-xs text-sm text-red-700 shadow-lg\"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
	<div class="pointer-events-auto rounded border border-green-200 bg-green-50 px-sm py-xs text-sm text-green-700 shadow-lg\"><?= e($success) ?></div>
<?php endif; ?>
</div>

<form action="" class="space-y-sm" method="POST">
<div class="space-y-xs">
<label class="font-label-caps text-label-caps text-on-surface-variant uppercase" for="email">Email Address</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-outline">mail</span>
<input class="w-full pl-xl pr-sm py-sm bg-surface rounded border border-outline-variant focus:border-on-primary-container focus:ring-3 focus:ring-on-primary-container/15 transition-all outline-none font-body-md" id="email" name="email" placeholder="name@steelcore.com" required type="email"/>
</div>
</div>
<div class="space-y-xs">
<div class="flex justify-between items-center">
<label class="font-label-caps text-label-caps text-on-surface-variant uppercase" for="password">Password</label>
<a class="font-label-caps text-label-caps text-on-primary-container hover:underline" href="#">Forgot?</a>
</div>
<div class="relative">
<span class="material-symbols-outlined absolute left-sm top-1/2 -translate-y-1/2 text-outline">lock</span>
<input class="w-full pl-xl pr-sm py-sm bg-surface rounded border border-outline-variant focus:border-on-primary-container focus:ring-3 focus:ring-on-primary-container/15 transition-all outline-none font-body-md" id="password" name="password" placeholder="••••••••" required type="password"/>
</div>
</div>
<div class="flex items-center py-xs">
<input class="w-4 h-4 rounded border-outline-variant text-primary-container focus:ring-on-primary-container" id="remember" name="remember" type="checkbox"/>
<label class="ml-2 font-body-sm text-body-sm text-on-surface" for="remember">Remember Me</label>
</div>
<button class="w-full py-sm bg-primary-container text-on-primary font-h3 text-body-lg rounded shadow-lg machined-edge hover:bg-on-primary-fixed-variant transition-all transform active:scale-95 flex items-center justify-center space-x-2" type="submit">
<span>Login</span>
<span class="material-symbols-outlined">login</span>
</button>
</form>
<div class="relative my-md">
<div class="absolute inset-0 flex items-center"><div class="w-full border-t border-outline-variant"></div></div>
<div class="relative flex justify-center"><span class="bg-surface-container-lowest px-sm font-label-caps text-label-caps text-outline">NEW TO STEELCORE?</span></div>
</div>
<div class="text-center">
<a class="inline-flex items-center font-body-md text-on-primary-container font-semibold hover:underline group" href="/GiriRajSteel/Register.php">
			Create an Account
			<span class="material-symbols-outlined ml-1 text-base group-hover:translate-x-1 transition-transform">arrow_forward</span>
</a>
</div>
</div>
<div class="mt-md text-center">
<div class="inline-flex items-center space-x-2 text-outline px-sm py-xs bg-surface-container-high rounded-full">
<span class="material-symbols-outlined text-sm">verified_user</span>
<span class="font-label-caps text-[10px]">ENCRYPTED INDUSTRIAL TERMINAL</span>
</div>
</div>
</div>
</main>
<footer class="w-full flex flex-col md:flex-row justify-between items-center px-12 py-8 space-y-4 md:space-y-0 bg-slate-100 border-t border-slate-300">
<div class="font-body-sm text-slate-500 font-light tracking-wide">
	    © <?= date('Y') ?> SteelCore Industries. Precision Engineered.
	</div>
<div class="flex space-x-6">
<a class="font-label-caps text-slate-500 hover:text-slate-900 transition-colors" href="/GiriRajSteel/policies.php">Privacy Policy</a>
<a class="font-label-caps text-slate-500 hover:text-slate-900 transition-colors" href="/GiriRajSteel/policies.php">Terms of Service</a>
<a class="font-label-caps text-slate-500 hover:text-slate-900 transition-colors" href="/GiriRajSteel/faqs.php">Safety Standards</a>
</div>
</footer>
</body></html>
