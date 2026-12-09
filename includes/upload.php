<?php
/**
 * Safe image upload for menu items.
 * Checks: upload succeeded, size ≤ 2 MB, the file really is a JPEG/PNG/WebP
 * image (by reading it, not by trusting the file name), then saves it with a
 * random name so users can't overwrite files or upload scripts.
 */
const UPLOAD_DIR = __DIR__ . '/../assets/images/food/uploads/';
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;

/**
 * @return array [savedPath|null, errorMessage|''] — savedPath is relative to
 *               assets/images/food/, e.g. "uploads/3f9a1c2b7d.jpg"
 */
function save_uploaded_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, ''];   // nothing chosen
    if ($file['error'] !== UPLOAD_ERR_OK)        return [null, 'The image could not be uploaded. Please try again.'];
    if ($file['size'] > MAX_UPLOAD_BYTES)        return [null, 'The image must be 2 MB or smaller.'];
    if (!is_uploaded_file($file['tmp_name']))    return [null, 'Invalid upload.'];

    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]]))      return [null, 'Please upload a JPG, PNG or WebP image.'];

    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return [null, 'The image could not be saved on the server.'];
    }
    return ['uploads/' . $name, ''];
}

/** Delete an uploaded image (only files inside uploads/ — never the built-in art). */
function delete_uploaded_image(?string $path): void
{
    if ($path && preg_match('#^uploads/[a-f0-9]{16}\.(jpg|png|webp)$#', $path)) {
        $full = UPLOAD_DIR . basename($path);
        if (is_file($full)) unlink($full);
    }
}
