<?php

require __DIR__ . '/includes/bootstrap.php';

/* ── Auth guard: must be logged in ── */
if (empty($_SESSION['telenote_authed'])) {
    header('Location: ' . telenote_url('/index.php'));
    exit;
}

$allowedPages = ['feed', 'notes', 'files', 'favorites', 'settings'];
$currentPage  = $_GET['page'] ?? 'feed';
if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'feed';
}

telenote_render('dashboard', [
    'appName'     => 'TeleNote',
    'currentPage' => $currentPage,
    'user'        => [
        'id'         => 0,
        'first_name' => 'Local',
        'last_name'  => 'Workspace',
        'username'   => $_SESSION['telenote_bot_username'] ?? 'telenote',
    ],
]);
