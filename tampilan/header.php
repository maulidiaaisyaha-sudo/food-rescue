<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($MENU[$menu]) ?> | Food Rescue Platform</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="topbar">
    <a class="brand" href="index.php">Food Rescue Platform</a>
    <nav class="nav">
        <?php foreach ($MENU as $k => $label): ?>
            <a href="?menu=<?= e($k) ?>" class="<?= $menu === $k ? 'aktif' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
</div>
<div class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash[0]) ?>"><?= e($flash[1]) ?></div>
<?php endif; ?>
