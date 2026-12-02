<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/article-editor.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit(json_encode(['error' => 'Use the image upload button in the editor.']));
    }
    $admin = cloudsys_current_admin();
    if (!$admin || (int) $admin['must_change_password'] === 1) {
        http_response_code(401);
        exit(json_encode(['error' => 'Your session expired. Sign in again before uploading.']));
    }
    if (!$_POST && !$_FILES) throw new DomainException('The upload exceeds the hosting request limit. Choose an image smaller than 4 MB.');
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) throw new DomainException('Save your article as a draft first, then insert images.');
    if (($_POST['action'] ?? '') === 'remove') {
        $mediaId = filter_var($_POST['media_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$mediaId) throw new DomainException('Choose an article image to remove.');
        $revision = cloudsys_remove_article_media((int) $id, (int) $mediaId, (string) ($_POST['revision'] ?? ''), (string) ($_POST['csrf'] ?? ''));
        echo json_encode(['revision' => $revision], JSON_THROW_ON_ERROR);
        exit;
    }
    $mediaId = cloudsys_add_article_media((int) $id, $_FILES['image'] ?? [], (string) ($_POST['alt'] ?? ''), (string) ($_POST['csrf'] ?? ''));
    echo json_encode(['id' => $mediaId, 'url' => '/article-inline-media.php?id=' . $mediaId], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code($error instanceof DomainException ? 400 : 503);
    if (!$error instanceof DomainException) error_log('Article image upload: ' . $error->getMessage());
    echo json_encode(['error' => $error instanceof DomainException ? $error->getMessage() : 'The image could not be stored. Check the admin error log for the storage or database error.']);
}
