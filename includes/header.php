<?php
/**
 * Shared Page Header
 * EWU Smart Parking Management System
 *
 * Expects optional: $pageTitle, $pageSubtitle
 */

declare(strict_types=1);

if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
$role = current_role();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EWU Smart Parking Management System - East West University">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= asset('images/favicon.svg') ?>">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdn.datatables.net" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">
</head>
<body class="app-body">

<div class="app-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-content">
        <?php require __DIR__ . '/navbar.php'; ?>

        <main class="content-area">
            <div class="page-header mb-4">
                <div>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <?php if (!empty($pageSubtitle)): ?>
                        <p class="page-subtitle mb-0"><?= e($pageSubtitle) ?></p>
                    <?php endif; ?>
                </div>
                <?php if (!empty($pageActions)): ?>
                    <div class="page-actions"><?= $pageActions ?></div>
                <?php endif; ?>
            </div>

            <?php render_flash(); ?>
