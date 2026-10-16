<?php declare(strict_types=1);

/**
 * Media File Mutation Operations Helper (Delete & Rename)
 * Modularized sub-helper for media_post_handler (< 150 lines, Global Rule 3).
 */

function baby_katha_media_handle_delete(PDO $pdo, string $mediaDirectoryReal, array $payload): void
{
    $ids = $payload['ids'] ?? [];
    if (!is_array($ids) || $ids === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Select at least one file to delete.',
        ], 422);
    }

    $ids = array_values(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0));
    if ($ids === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid selection provided.',
        ], 422);
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, filepath FROM media WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if ($rows === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Media files no longer exist.',
        ], 404);
    }

    $deletedIds = [];
    foreach ($rows as $row) {
        $id = (int)($row['id'] ?? 0);
        $relativePath = (string)($row['filepath'] ?? '');
        $absolutePath = LANDER_ROOT_PATH . '/' . ltrim($relativePath, '/');
        $real = realpath($absolutePath) ?: $absolutePath;
        if (strpos($real, $mediaDirectoryReal) === 0 && is_file($real)) {
            @unlink($real);
        }
        $deletedIds[] = $id;
    }

    $deleteStmt = $pdo->prepare("DELETE FROM media WHERE id IN ($placeholders)");
    $deleteStmt->execute($ids);

    baby_katha_json_response([
        'status' => 'ok',
        'removed' => $deletedIds,
        'message' => sprintf('%d file%s deleted.', count($deletedIds), count($deletedIds) === 1 ? '' : 's'),
    ]);
}

function baby_katha_media_handle_rename(PDO $pdo, string $mediaDirectoryReal, array $payload): void
{
    $id = (int)($payload['file_id'] ?? $payload['id'] ?? 0);
    $newFilenameRaw = baby_katha_array_string($payload, 'new_filename');
    if ($newFilenameRaw === '') {
        $newFilenameRaw = baby_katha_array_string($payload, 'filename');
    }
    if ($id <= 0 || $newFilenameRaw === '') {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Provide a valid media ID and filename.',
        ], 422);
    }

    if (preg_match('#[\\\\/]#', $newFilenameRaw) || str_contains($newFilenameRaw, '..')) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid characters detected in filename.',
        ], 422);
    }

    $stmt = $pdo->prepare('SELECT id, filename, filepath, filetype, filesize_kb, dimensions, created_at FROM media WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Media file not found.',
        ], 404);
    }

    $currentFilename = (string)$record['filename'];
    $extension = strtolower(pathinfo($currentFilename, PATHINFO_EXTENSION));
    $safeFilename = baby_katha_media_clean_filename($newFilenameRaw, $extension);

    if ($safeFilename === $currentFilename) {
        $item = baby_katha_media_build_item_payload($record);
        baby_katha_json_response(['status' => 'ok', 'item' => $item, 'message' => 'Filename updated.']);
    }

    $duplicateCheck = $pdo->prepare('SELECT id FROM media WHERE filename = :filename AND id <> :id LIMIT 1');
    $duplicateCheck->execute(['filename' => $safeFilename, 'id' => $id]);
    if ($duplicateCheck->fetchColumn()) {
        baby_katha_json_response(['status' => 'error', 'message' => 'Another file already uses that name.'], 409);
    }

    $relativeDirectory = 'storage/uploads/media/';
    $oldRelative = (string)$record['filepath'];
    $oldAbsolute = LANDER_ROOT_PATH . '/' . ltrim($oldRelative, '/');
    if (!is_file($oldAbsolute)) {
        baby_katha_json_response(['status' => 'error', 'message' => 'File missing on server.'], 404);
    }

    $newRelative = $relativeDirectory . $safeFilename;
    $newAbsolute = rtrim($mediaDirectoryReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeFilename;

    if (is_file($newAbsolute)) {
        baby_katha_json_response(['status' => 'error', 'message' => 'A file with that name already exists.'], 409);
    }
    if (!@rename($oldAbsolute, $newAbsolute)) {
        baby_katha_json_response(['status' => 'error', 'message' => 'Unable to rename file on disk.'], 500);
    }

    $update = $pdo->prepare('UPDATE media SET filename = :filename, filepath = :filepath WHERE id = :id');
    $update->execute(['filename' => $safeFilename, 'filepath' => $newRelative, 'id' => $id]);

    $record['filename'] = $safeFilename;
    $record['filepath'] = $newRelative;

    baby_katha_json_response([
        'status' => 'ok',
        'item' => baby_katha_media_build_item_payload($record),
        'message' => 'Filename updated successfully.',
    ]);
}
