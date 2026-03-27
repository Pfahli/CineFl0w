<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/Config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

csrf_check(true);

if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    json_response(['error' => 'No file uploaded or upload error'], 400);
}

$file = $_FILES['logo'];
$allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
$allowedExt  = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

// Validate MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!in_array($mime, $allowedMime, true)) {
    json_response(['error' => 'Invalid file type. Allowed: JPEG, PNG, WebP, SVG'], 400);
}

// Validate extension
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExt, true)) {
    json_response(['error' => 'Invalid file extension'], 400);
}

$dir = base_path('public/uploads/logos');
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

$filename = 'logo_' . time() . '.' . $ext;
$dest = $dir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) {
    json_response(['error' => 'Failed to save file'], 500);
}

$relativePath = 'uploads/logos/' . $filename;
Config::set('logo_path', $relativePath);

json_response(['success' => true, 'path' => $relativePath]);
