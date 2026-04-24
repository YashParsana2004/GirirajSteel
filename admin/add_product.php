<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$admin_active_page = 'add_product';

$form = [
    'title' => '',
    'photo_url' => '',
    'type' => 'sheet',
    'material' => 'Stainless Steel',
    'grade' => '',
    'weight_min' => '',
    'weight_max' => '',
    'is_visible' => '1',
    'thickness' => '',
    'size' => '',
    'polish' => 'Natural (Mill Finish)',
    'pipe_type' => 'welded',
    'shape' => 'square',
    'pipe_length' => '',
    'side_length' => '',
    'pipe_thickness' => '',
    'rectangle_length' => '',
    'breadth' => '',
    'circle_diameter' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $posted = $_POST[$key] ?? $value;
        $form[$key] = is_string($posted) ? trim($posted) : (string) $posted;
    }

    $title = $form['title'];
    $photoUrl = $form['photo_url'];
    $type = $form['type'] === 'pipe' ? 'pipe' : 'sheet';
    $material = $form['material'] !== '' ? $form['material'] : 'Stainless Steel';
    $grade = $form['grade'];
    $weightMin = $form['weight_min'];
    $weightMax = $form['weight_max'];
    $isVisible = $form['is_visible'] === '0' ? 0 : 1;

    if ($title === '' || $grade === '') {
        set_flash('error', 'Product title and grade are required.');
        redirect('/GiriRajSteel/admin/add_product.php');
    }

    if (!is_numeric($grade)) {
        set_flash('error', 'Grade must be numeric, such as 304 or 316.');
        redirect('/GiriRajSteel/admin/add_product.php');
    }

    if ($weightMin !== '' && !is_numeric($weightMin)) {
        set_flash('error', 'Minimum weight must be numeric.');
        redirect('/GiriRajSteel/admin/add_product.php');
    }

    if ($weightMax !== '' && !is_numeric($weightMax)) {
        set_flash('error', 'Maximum weight must be numeric.');
        redirect('/GiriRajSteel/admin/add_product.php');
    }

    try {
        $conn->begin_transaction();

        $productStmt = $conn->prepare('INSERT INTO products (title, photo_url, type, material, grade, weight_min, weight_max, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$productStmt) {
            throw new RuntimeException('Unable to prepare product insert: ' . $conn->error);
        }

        $titleValue = $title;
        $photoUrlValue = $photoUrl !== '' ? $photoUrl : null;
        $typeValue = $type;
        $materialValue = $material;
        $gradeValue = (int) $grade;
        $weightMinValue = $weightMin !== '' ? (float) $weightMin : null;
        $weightMaxValue = $weightMax !== '' ? (float) $weightMax : null;
        $isVisibleValue = $isVisible;

        $productStmt->bind_param(
            'ssssiddi',
            $titleValue,
            $photoUrlValue,
            $typeValue,
            $materialValue,
            $gradeValue,
            $weightMinValue,
            $weightMaxValue,
            $isVisibleValue
        );

        if (!$productStmt->execute()) {
            throw new RuntimeException('Unable to insert product: ' . $productStmt->error);
        }

        $productId = (int) $conn->insert_id;
        $productStmt->close();

        if ($type === 'sheet') {
            $thickness = $form['thickness'];
            $size = $form['size'];
            $polish = $form['polish'];

            if ($thickness === '' || !is_numeric($thickness) || $size === '') {
                throw new RuntimeException('Sheet thickness and size are required.');
            }

            $sheetStmt = $conn->prepare('INSERT INTO sheets (product_id, thickness, size, polish) VALUES (?, ?, ?, ?)');
            if (!$sheetStmt) {
                throw new RuntimeException('Unable to prepare sheet insert: ' . $conn->error);
            }

            $thicknessValue = (float) $thickness;
            $sheetStmt->bind_param('idss', $productId, $thicknessValue, $size, $polish);
            if (!$sheetStmt->execute()) {
                throw new RuntimeException('Unable to insert sheet details: ' . $sheetStmt->error);
            }
            $sheetStmt->close();
        } else {
            $pipeType = $form['pipe_type'] !== '' ? $form['pipe_type'] : 'welded';
            $shape = $form['shape'] !== '' ? $form['shape'] : 'square';
            $pipeLength = $form['pipe_length'];
            $pipeThickness = $form['pipe_thickness'];
            $polish = $form['polish'];

            if ($pipeLength === '' || $pipeThickness === '' || !is_numeric($pipeLength) || !is_numeric($pipeThickness)) {
                throw new RuntimeException('Pipe length and thickness are required.');
            }

            if (!in_array($shape, ['square', 'rectangle', 'circle'], true)) {
                throw new RuntimeException('Invalid pipe shape selected.');
            }

            $pipeStmt = $conn->prepare('INSERT INTO pipes (product_id, length, polish, pipe_type, shape) VALUES (?, ?, ?, ?, ?)');
            if (!$pipeStmt) {
                throw new RuntimeException('Unable to prepare pipe insert: ' . $conn->error);
            }

            $pipeLengthValue = (string) $pipeLength;
            $pipeStmt->bind_param('issss', $productId, $pipeLengthValue, $polish, $pipeType, $shape);
            if (!$pipeStmt->execute()) {
                throw new RuntimeException('Unable to insert pipe details: ' . $pipeStmt->error);
            }

            $pipeId = (int) $conn->insert_id;
            $pipeStmt->close();

            $thicknessValue = (float) $pipeThickness;

            if ($shape === 'square') {
                $sideLength = $form['side_length'];
                if ($sideLength === '' || !is_numeric($sideLength)) {
                    throw new RuntimeException('Square pipe side length is required.');
                }

                $shapeStmt = $conn->prepare('INSERT INTO square_pipes (pipe_id, side_length, thickness) VALUES (?, ?, ?)');
                if (!$shapeStmt) {
                    throw new RuntimeException('Unable to prepare square pipe insert: ' . $conn->error);
                }

                $sideLengthValue = (float) $sideLength;
                $shapeStmt->bind_param('idd', $pipeId, $sideLengthValue, $thicknessValue);
                if (!$shapeStmt->execute()) {
                    throw new RuntimeException('Unable to insert square pipe details: ' . $shapeStmt->error);
                }
                $shapeStmt->close();
            } elseif ($shape === 'rectangle') {
                $rectangleLength = $form['rectangle_length'];
                $breadth = $form['breadth'];
                if ($rectangleLength === '' || $breadth === '' || !is_numeric($rectangleLength) || !is_numeric($breadth)) {
                    throw new RuntimeException('Rectangle pipe length and breadth are required.');
                }

                $shapeStmt = $conn->prepare('INSERT INTO rectangle_pipes (pipe_id, length, breadth, thickness) VALUES (?, ?, ?, ?)');
                if (!$shapeStmt) {
                    throw new RuntimeException('Unable to prepare rectangle pipe insert: ' . $conn->error);
                }

                $rectangleLengthValue = (float) $rectangleLength;
                $breadthValue = (float) $breadth;
                $shapeStmt->bind_param('iddd', $pipeId, $rectangleLengthValue, $breadthValue, $thicknessValue);
                if (!$shapeStmt->execute()) {
                    throw new RuntimeException('Unable to insert rectangle pipe details: ' . $shapeStmt->error);
                }
                $shapeStmt->close();
            } else {
                $circleDiameter = $form['circle_diameter'];
                if ($circleDiameter === '' || !is_numeric($circleDiameter)) {
                    throw new RuntimeException('Circle pipe diameter is required.');
                }

                $shapeStmt = $conn->prepare('INSERT INTO circle_pipes (pipe_id, outer_diameter, thickness) VALUES (?, ?, ?)');
                if (!$shapeStmt) {
                    throw new RuntimeException('Unable to prepare circle pipe insert: ' . $conn->error);
                }

                $circleDiameterValue = (float) $circleDiameter;
                $shapeStmt->bind_param('idd', $pipeId, $circleDiameterValue, $thicknessValue);
                if (!$shapeStmt->execute()) {
                    throw new RuntimeException('Unable to insert circle pipe details: ' . $shapeStmt->error);
                }
                $shapeStmt->close();
            }
        }

        $conn->commit();
        set_flash('success', 'Product created successfully.');
        redirect('/GiriRajSteel/admin/dashboard.php');
    } catch (Throwable $throwable) {
        if ($conn->errno === 0) {
            $conn->rollback();
        } else {
            $conn->rollback();
        }
        set_flash('error', $throwable->getMessage());
        redirect('/GiriRajSteel/admin/add_product.php');
    }
}
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>SteelCore Admin - Add Product</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Work+Sans:wght@400;500;600;700;800;900&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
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
            vertical-align: middle;
        }
        .btn-machined {
            box-shadow: inset 0 1px 0 0 rgba(255,255,255,0.1), 0 1px 3px 0 rgba(0,0,0,0.2);
            transition: all 0.2s ease;
        }
        .btn-machined:hover {
            filter: brightness(1.1);
        }
        .input-glow:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(19, 27, 46, 0.15);
        }
    </style>
<style>
    body {
      min-height: max(884px, 100dvh);
    }
  </style>
  </head>
<body class="bg-background text-on-background font-body-md">
<?php include __DIR__ . '/../includes/admin_header.php'; ?>
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="ml-64 pt-16 min-h-screen">
<div class="max-w-[1200px] mx-auto p-md lg:p-lg">
<div class="mb-lg flex justify-between items-end border-b border-surface-container-high pb-md">
<div>
<span class="font-label-caps text-on-primary-container mb-xs block">CATALOG MANAGEMENT</span>
<h2 class="font-h2 text-h2 text-on-surface">Add New Product</h2>
</div>
<div class="flex gap-base">
<a class="px-md py-sm border border-outline text-on-surface font-label-caps rounded hover:bg-surface-container-low transition-colors" href="/GiriRajSteel/admin/dashboard.php">DISCARD</a>
<button form="addProductForm" class="px-md py-sm bg-primary-container text-white font-label-caps rounded btn-machined flex items-center gap-2" type="submit">
<span class="material-symbols-outlined text-[18px]">save</span>
                        SAVE PRODUCT
                    </button>
</div>
</div>
<div class="grid grid-cols-12 gap-gutter">
<div class="col-span-12 lg:col-span-8 space-y-gutter">
<div class="bg-white border border-outline-variant p-md shadow-sm rounded-lg">
<div class="flex items-center gap-2 mb-md">
<span class="material-symbols-outlined text-primary-container">description</span>
<h3 class="font-h3 text-h3">General Information</h3>
</div>
<form id="addProductForm" class="space-y-md" method="POST" action="">
<div class="space-y-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">PRODUCT TITLE</label>
<input name="title" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="e.g. Hot Rolled Mild Steel Plate" type="text" value="<?= e($form['title']) ?>" required/>
</div>
<div class="grid grid-cols-2 gap-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">MATERIAL</label>
<select name="material" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<?php foreach (['Mild Steel', 'Stainless Steel', 'Galvanized Iron', 'Alloy Steel'] as $option): ?>
<option value="<?= e($option) ?>" <?= $form['material'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">GRADE</label>
<input name="grade" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="e.g. 304 / 316 / 202" type="text" value="<?= e($form['grade']) ?>" required/>
</div>
</div>
<div class="grid grid-cols-2 gap-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">PRODUCT TYPE</label>
<select name="type" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<option value="sheet" <?= $form['type'] === 'sheet' ? 'selected' : '' ?>>Sheet</option>
<option value="pipe" <?= $form['type'] === 'pipe' ? 'selected' : '' ?>>Pipe</option>
</select>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">VISIBILITY</label>
<select name="is_visible" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<option value="1" <?= $form['is_visible'] === '1' ? 'selected' : '' ?>>Visible</option>
<option value="0" <?= $form['is_visible'] === '0' ? 'selected' : '' ?>>Hidden</option>
</select>
</div>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">IMAGE URL</label>
<input name="photo_url" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="https://..." type="url" value="<?= e($form['photo_url']) ?>"/>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">WEIGHT RANGE (KG/Unit)</label>
<div class="flex items-center gap-md">
<input name="weight_min" class="flex-1 border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="Min" type="number" step="0.01" value="<?= e($form['weight_min']) ?>"/>
<span class="text-outline">to</span>
<input name="weight_max" class="flex-1 border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="Max" type="number" step="0.01" value="<?= e($form['weight_max']) ?>"/>
</div>
</div>
</div>
</div>
<div class="bg-white border border-outline-variant p-md shadow-sm rounded-lg">
<div class="flex items-center justify-between mb-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary-container">category</span>
<h3 class="font-h3 text-h3">Product Category</h3>
</div>
<div class="flex bg-surface-container rounded p-1">
<span class="px-6 py-2 rounded bg-white shadow-sm font-label-caps text-on-surface border border-outline-variant">TYPE SPECIFIC FIELDS</span>
</div>
</div>
<div id="sheetFields" class="grid grid-cols-3 gap-md border-t border-surface-container-high pt-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">THICKNESS (MM)</label>
<input name="thickness" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="0.5 - 200" type="text" value="<?= e($form['thickness']) ?>"/>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">SIZE (WIDTH X LENGTH)</label>
<input name="size" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="1250 x 2500" type="text" value="<?= e($form['size']) ?>"/>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">POLISH / FINISH</label>
<select name="polish" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<?php foreach (['Natural (Mill Finish)', 'Mirror Polish', 'Sand Blasted', 'Hairline'] as $option): ?>
<option value="<?= e($option) ?>" <?= $form['polish'] === $option ? 'selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
</select>
</div>
</div>
<div id="pipeFields" class="mt-md p-md bg-surface-container-low rounded border border-dashed border-outline-variant <?= $form['type'] === 'pipe' ? '' : 'opacity-50' ?>">
<div class="grid grid-cols-2 gap-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">PIPE TYPE</label>
<select name="pipe_type" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<option value="welded" <?= $form['pipe_type'] === 'welded' ? 'selected' : '' ?>>Welded</option>
<option value="seamless" <?= $form['pipe_type'] === 'seamless' ? 'selected' : '' ?>>Seamless</option>
</select>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">SHAPE</label>
<select name="shape" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md">
<option value="square" <?= $form['shape'] === 'square' ? 'selected' : '' ?>>Square</option>
<option value="rectangle" <?= $form['shape'] === 'rectangle' ? 'selected' : '' ?>>Rectangle</option>
<option value="circle" <?= $form['shape'] === 'circle' ? 'selected' : '' ?>>Circle</option>
</select>
</div>
</div>
<div class="grid grid-cols-3 gap-md mt-md">
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">PIPE LENGTH</label>
<input name="pipe_length" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="50" type="text" value="<?= e($form['pipe_length']) ?>"/>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">PIPE THICKNESS</label>
<input name="pipe_thickness" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="3.2" type="text" value="<?= e($form['pipe_thickness']) ?>"/>
</div>
<div class="flex flex-col gap-xs">
<label class="font-label-caps text-on-surface-variant">SHAPE SIZE</label>
<input name="side_length" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md" placeholder="Square side / circle diameter" type="text" value="<?= e($form['side_length']) ?>"/>
<input name="rectangle_length" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md mt-2" placeholder="Rectangle length" type="text" value="<?= e($form['rectangle_length']) ?>"/>
<input name="breadth" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md mt-2" placeholder="Rectangle breadth" type="text" value="<?= e($form['breadth']) ?>"/>
<input name="circle_diameter" class="border border-outline-variant rounded-lg p-sm bg-surface-bright input-glow font-body-md mt-2" placeholder="Circle outer diameter" type="text" value="<?= e($form['circle_diameter']) ?>"/>
</div>
</div>
</div>
<div class="mt-md p-md bg-surface-container-low rounded opacity-50 border border-dashed border-outline-variant">
<p class="font-label-caps text-outline text-center">Select SHEET or PIPE to fill the relevant product details</p>
</div>
</form>
</div>
</div>
<div class="col-span-12 lg:col-span-4 space-y-gutter">
<div class="bg-white border border-outline-variant p-md shadow-sm rounded-lg">
<div class="flex items-center gap-2 mb-md">
<span class="material-symbols-outlined text-primary-container">image</span>
<h3 class="font-h3 text-h3">Product Visuals</h3>
</div>
<div class="border-2 border-dashed border-outline-variant rounded-lg p-lg text-center flex flex-col items-center justify-center gap-sm bg-surface-container-lowest hover:bg-surface-container-low transition-colors cursor-pointer group">
<div class="w-16 h-16 rounded-full bg-surface-container-high flex items-center justify-center group-hover:scale-110 transition-transform">
<span class="material-symbols-outlined text-outline text-[32px]">upload_file</span>
</div>
<div>
<p class="font-body-md font-semibold">Add product image URL</p>
<p class="font-body-sm text-outline">Paste a direct image URL into the form</p>
</div>
<p class="text-[10px] font-label-caps text-outline uppercase mt-sm">JPG, PNG, TIFF UP TO 10MB</p>
</div>
<div class="mt-md grid grid-cols-2 gap-sm">
<div class="aspect-square bg-surface-container-high rounded border border-outline-variant overflow-hidden relative">
<img class="w-full h-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCBYBxAeoYc1877BM4WbzkNXnfgVj0de5T1NCglt9Y-lQn5e9AlT-NIAeOmYA5B02-U7FaQcQpMFaGhXbMZnaynr9hVPkwAyHzzKYekreXzIUr-m57REaJxtwD7Jyyt2q8dC1COgpp502KArsuq4Vc1RP5jtHsT2Ml-aCi7wkK_cQK4KA-FLKlGsh1FCJNB6uUQ12QDYoFSHb3MyLbnjC84YhiZXTP7g5Tc9dX_2T3oPUVAufhAsD8uXXjEZ4mGfGKAruuq6Qm08tQ" alt="Steel sheet"/>
</div>
<div class="aspect-square bg-surface-container-high rounded border border-outline-variant flex items-center justify-center">
<span class="material-symbols-outlined text-outline">add_a_photo</span>
</div>
</div>
</div>
<div class="bg-primary-container text-white p-md shadow-lg rounded-lg">
<div class="flex items-center gap-2 mb-md">
<span class="material-symbols-outlined">verified</span>
<h3 class="font-h3 text-h3 !text-white">Compliance &amp; Certs</h3>
</div>
<div class="space-y-sm">
<label class="flex items-center gap-base p-sm rounded hover:bg-white/10 cursor-pointer">
<input class="w-5 h-5 rounded border-white/20 bg-white/10 text-secondary focus:ring-0" type="checkbox" checked/>
<span class="font-body-sm">ISO 9001 Certified</span>
</label>
<label class="flex items-center gap-base p-sm rounded hover:bg-white/10 cursor-pointer">
<input class="w-5 h-5 rounded border-white/20 bg-white/10 text-secondary focus:ring-0" type="checkbox" checked/>
<span class="font-body-sm">Mill Test Certificate (MTC)</span>
</label>
<label class="flex items-center gap-base p-sm rounded hover:bg-white/10 cursor-pointer">
<input class="w-5 h-5 rounded border-white/20 bg-white/10 text-secondary focus:ring-0" type="checkbox" checked/>
<span class="font-body-sm">Structural Integrity Report</span>
</label>
<label class="flex items-center gap-base p-sm rounded hover:bg-white/10 cursor-pointer">
<input class="w-5 h-5 rounded border-white/20 bg-white/10 text-secondary focus:ring-0" type="checkbox" checked/>
<span class="font-body-sm">Anti-Corrosion Treated</span>
</label>
</div>
</div>
</div>
</div>
<div class="mt-lg pt-md border-t border-surface-container-high flex justify-between items-center">
<div class="flex items-center gap-base">
<span class="material-symbols-outlined text-outline">info</span>
<p class="font-body-sm text-outline">Product will be added to the live inventory upon saving.</p>
</div>
<div class="flex gap-base">
<button form="addProductForm" class="px-lg py-sm bg-primary-container text-white font-label-caps rounded btn-machined flex items-center gap-2" type="submit">
<span class="material-symbols-outlined">publish</span>
                        PUBLISH TO CATALOG
                    </button>
</div>
</div>
</div>
</main>
<script>
(function () {
    const typeSelect = document.querySelector('select[name="type"]');
    const sheetFields = document.getElementById('sheetFields');
    const pipeFields = document.getElementById('pipeFields');
    const sheetInputs = sheetFields ? sheetFields.querySelectorAll('input, select') : [];
    const pipeInputs = pipeFields ? pipeFields.querySelectorAll('input, select') : [];

    function updateVisibility() {
        const isPipe = typeSelect && typeSelect.value === 'pipe';
        if (sheetFields) {
            sheetFields.style.display = isPipe ? 'none' : 'grid';
        }
        if (pipeFields) {
            pipeFields.style.opacity = isPipe ? '1' : '0.5';
            pipeInputs.forEach(function (input) {
                input.disabled = !isPipe;
            });
            sheetInputs.forEach(function (input) {
                input.disabled = isPipe;
            });
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', updateVisibility);
        updateVisibility();
    }
})();
</script>
</body></html>
