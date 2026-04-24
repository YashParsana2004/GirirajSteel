<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
	redirect('/GiriRajSteel/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$name = post_value('name');
	$email = post_value('email');
	$password = (string) ($_POST['password'] ?? '');
	$confirm = (string) ($_POST['confirm_password'] ?? '');

	if ($name === '' || $email === '' || $password === '' || $confirm === '') {
		set_flash('error', 'All fields are required.');
		redirect('/GiriRajSteel/Register.php');
	}

	if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		set_flash('error', 'Please provide a valid email address.');
		redirect('/GiriRajSteel/Register.php');
	}

	if (mb_strlen($name) < 2) {
		set_flash('error', 'Please provide a valid full name.');
		redirect('/GiriRajSteel/Register.php');
	}

	if (strlen($password) < 8) {
		set_flash('error', 'Password must be at least 8 characters long.');
		redirect('/GiriRajSteel/Register.php');
	}

	if ($password !== $confirm) {
		set_flash('error', 'Password and confirm password do not match.');
		redirect('/GiriRajSteel/Register.php');
	}

	$existing = fetch_one($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1', 's', [$email]);
	if ($existing) {
		set_flash('error', 'An account with this email already exists.');
		redirect('/GiriRajSteel/Register.php');
	}

	$hash = password_hash($password, PASSWORD_DEFAULT);

	$inserted = execute_stmt(
		$conn,
		'INSERT INTO users(name, email, password, role) VALUES (?, ?, ?, "registered")',
		'sss',
		[$name, $email, $hash]
	);

	if (!$inserted) {
		set_flash('error', 'Registration failed. Please try again.');
		redirect('/GiriRajSteel/Register.php');
	}

	set_flash('success', 'Registration completed successfully. Please login.');
	redirect('/GiriRajSteel/Login.php');
}

$error = get_flash('error');
$success = get_flash('success');
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Register | STEELCORE</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@300;400;500;600;700;800;900&amp;family=Inter:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
		tailwind.config = {
			darkMode: "class",
			theme: {
				extend: {
					colors: {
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
					borderRadius: {
						"DEFAULT": "0.125rem",
						"lg": "0.25rem",
						"xl": "0.5rem",
						"full": "0.75rem"
					},
					spacing: {
						"sm": "12px",
						"xs": "4px",
						"md": "24px",
						"xl": "80px",
						"gutter": "24px",
						"container-max": "1440px",
						"base": "8px",
						"lg": "48px"
					},
					fontFamily: {
						"h1": ["Work Sans"],
						"label-caps": ["Inter"],
						"h3": ["Work Sans"],
						"h2": ["Work Sans"],
						"body-sm": ["Inter"],
						"body-lg": ["Inter"],
						"body-md": ["Inter"]
					},
					fontSize: {
						"h1": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
						"label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "600"}],
						"h3": ["24px", {"lineHeight": "1.3", "letterSpacing": "0", "fontWeight": "600"}],
						"h2": ["32px", {"lineHeight": "1.2", "letterSpacing": "-0.01em", "fontWeight": "600"}],
						"body-sm": ["14px", {"lineHeight": "1.4", "fontWeight": "400"}],
						"body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
						"body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}]
					}
				}
			}
		}
	</script>
<style>
		.material-symbols-outlined {
			font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
			display: inline-block;
			line-height: 1;
			text-transform: none;
			letter-spacing: normal;
			word-wrap: normal;
			white-space: nowrap;
			direction: ltr;
		}
		.atmospheric-shadow {
			box-shadow: 0 4px 20px -5px rgba(0, 0, 0, 0.1), 0 8px 32px -10px rgba(0, 0, 0, 0.05);
		}
		.machined-edge {
			border-top: 1px solid rgba(255, 255, 255, 0.1);
			border-bottom: 1px solid rgba(0, 0, 0, 0.2);
		}
	</style>
<style>
	body {
	  min-height: max(884px, 100dvh);
	}
  </style>
  </head>
<body class="bg-surface text-on-surface font-body-md min-h-screen flex flex-col">
<header class="fixed top-0 w-full z-50 flex items-center justify-between px-6 h-16 bg-slate-900 dark:bg-black border-b-[1px] border-slate-800 shadow-[0_4px_20px_-5px_rgba(0,0,0,0.3)]">
<div class="flex items-center space-x-3">
<span class="material-symbols-outlined text-white text-xl">factory</span>
<span class="text-xl font-black tracking-tighter text-white border-l-4 border-blue-500 pl-3">STEELCORE</span>
</div>
<a class="font-['Work_Sans'] font-semibold tracking-tight text-sm uppercase text-slate-100 active:scale-95 transition-transform" href="/GiriRajSteel/Login.php">LOGIN</a>
</header>
<main class="flex-grow pt-24 pb-12 px-6 flex flex-col items-center justify-center relative overflow-hidden">
<div class="absolute inset-0 z-0 pointer-events-none opacity-5">
<div class="absolute top-0 left-0 w-full h-full bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-secondary to-transparent opacity-20"></div>
<div class="w-full h-full" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBRHYg6HJKp2JjowyyZ_GBryUjUfMg13wK5qylCw7jG2_QtdTIYpf6k41k1OVh4vqsGTnqQS9uP_4b3RIPWh5z1FyDPBBfiXKyL6iIET0iRhLpbcRD3sCc9IbmUU3TXuODjCtYWqyUGvU5FAvgS7_CVgIPprmOcO0fE9dzZh9T7mcR8lJ-aFQzRROtf3d2TTqkBZiIAxe828sY95CCrjMGT9fR6r753u3qYnFqruxKiN6GO0apsI-vl9rH3rUMkShOEyuYi9ZXqPZ4'); background-size: cover; background-position: center;"></div>
</div>
<div class="w-full max-w-md bg-white border border-outline-variant p-8 relative z-10 atmospheric-shadow">
<div class="mb-8">
<h1 class="font-h2 text-h2 text-primary mb-2">Create Account</h1>
<p class="font-body-sm text-on-surface-variant">Join GiriRaj Steel Industrial Portal</p>
</div>

<div class="fixed top-20 right-4 z-[90] w-[min(92vw,420px)] space-y-2 pointer-events-none">
<?php if ($error): ?>
	<div class="pointer-events-auto rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 shadow-lg\"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
	<div class="pointer-events-auto rounded border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 shadow-lg\"><?= e($success) ?></div>
<?php endif; ?>
</div>

<form action="" class="space-y-6" method="POST">
<div>
<label class="block font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase" for="name">Full Name</label>
<div class="relative">
<span class="absolute inset-y-0 left-0 pl-3 flex items-center text-outline pointer-events-none">
<span class="material-symbols-outlined text-lg">person</span>
</span>
<input class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container/15 transition-all duration-200 outline-none text-body-md" id="name" name="name" placeholder="John Doe" type="text" required/>
</div>
</div>
<div>
<label class="block font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase" for="email">Email Address</label>
<div class="relative">
<span class="absolute inset-y-0 left-0 pl-3 flex items-center text-outline pointer-events-none">
<span class="material-symbols-outlined text-lg">mail</span>
</span>
<input class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container/15 transition-all duration-200 outline-none text-body-md" id="email" name="email" placeholder="john.doe@company.com" type="email" required/>
</div>
</div>
<div>
<label class="block font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase" for="password">Password</label>
<div class="relative">
<span class="absolute inset-y-0 left-0 pl-3 flex items-center text-outline pointer-events-none">
<span class="material-symbols-outlined text-lg">lock</span>
</span>
<input class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container/15 transition-all duration-200 outline-none text-body-md" id="password" name="password" placeholder="••••••••" type="password" required/>
</div>
</div>
<div>
<label class="block font-label-caps text-label-caps text-on-surface-variant mb-2 uppercase" for="confirm_password">Confirm Password</label>
<div class="relative">
<span class="absolute inset-y-0 left-0 pl-3 flex items-center text-outline pointer-events-none">
<span class="material-symbols-outlined text-lg">lock_reset</span>
</span>
<input class="w-full pl-10 pr-4 py-3 bg-surface-container-low border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container/15 transition-all duration-200 outline-none text-body-md" id="confirm_password" name="confirm_password" placeholder="••••••••" type="password" required/>
</div>
</div>
<div class="flex items-start py-2">
<input class="mt-1 h-4 w-4 text-primary-container border-outline-variant rounded-sm focus:ring-primary-container" id="terms" name="terms" type="checkbox" required/>
<label class="ml-3 font-body-sm text-on-surface-variant" for="terms">
						I agree to the <a class="text-primary font-semibold hover:underline" href="/GiriRajSteel/policies.php">Safety Standards</a> and <a class="text-primary font-semibold hover:underline" href="/GiriRajSteel/policies.php">Terms of Service</a>.
					</label>
</div>
<button class="w-full bg-slate-900 text-white font-label-caps py-4 tracking-widest machined-edge hover:bg-slate-800 active:scale-[0.98] transition-all flex items-center justify-center space-x-2 shadow-lg" type="submit">
<span>REGISTER</span>
<span class="material-symbols-outlined text-sm">arrow_forward</span>
</button>
</form>
<div class="mt-8 pt-6 border-t border-surface-variant text-center">
<p class="font-body-sm text-on-surface-variant">
					Already have an industrial account?
					<a class="text-primary font-bold hover:underline ml-1" href="/GiriRajSteel/Login.php">LOGIN HERE</a>
</p>
</div>
</div>
<div class="mt-12 grid grid-cols-2 gap-4 w-full max-w-md opacity-60">
<div class="flex items-center space-x-3 p-3 border border-outline-variant rounded-lg">
<span class="material-symbols-outlined text-secondary">verified_user</span>
<span class="font-label-caps text-[10px] uppercase">Secure Portal</span>
</div>
<div class="flex items-center space-x-3 p-3 border border-outline-variant rounded-lg">
<span class="material-symbols-outlined text-secondary">precision_manufacturing</span>
<span class="font-label-caps text-[10px] uppercase">Precision Tools</span>
</div>
</div>
</main>
<footer class="w-full flex flex-col md:flex-row justify-between items-center px-12 space-y-4 md:space-y-0 bg-slate-100 dark:bg-slate-950 border-t border-slate-300 dark:border-slate-700 py-8">
<div class="flex flex-col items-center md:items-start">
<span class="font-bold text-slate-700 dark:text-slate-300 font-['Work_Sans'] text-sm mb-2 uppercase">SteelCore Industries</span>
<p class="font-['Work_Sans'] text-xs font-light tracking-wide text-slate-500 dark:text-slate-400">© <?= date('Y') ?> SteelCore Industries. Precision Engineered.</p>
</div>
<nav class="flex space-x-6">
<a class="font-['Work_Sans'] text-xs font-light tracking-wide text-slate-500 hover:text-blue-500 transition-colors duration-200" href="/GiriRajSteel/policies.php">Privacy Policy</a>
<a class="font-['Work_Sans'] text-xs font-light tracking-wide text-slate-500 hover:text-blue-500 transition-colors duration-200" href="/GiriRajSteel/policies.php">Terms of Service</a>
<a class="font-['Work_Sans'] text-xs font-light tracking-wide text-slate-500 hover:text-blue-500 transition-colors duration-200" href="/GiriRajSteel/policies.php">Safety Standards</a>
</nav>
</footer>
</body></html>
