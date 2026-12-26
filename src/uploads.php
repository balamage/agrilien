<?php
declare(strict_types=1);

function store_image_upload(array $file, string $directoryName, int $maxSize, string $sizeError): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Le transfert de la photo a échoué. Réessayez.');
    }
    if (($file['size'] ?? 0) > $maxSize) {
        throw new RuntimeException($sizeError);
    }

    $image = @getimagesize($file['tmp_name']);
    $mime = $image['mime'] ?? '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Choisissez une image JPG, PNG ou WebP valide.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $directoryName;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Le dossier de photos ne peut pas être créé.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Impossible d’enregistrer la photo. Vérifiez les permissions du serveur.');
    }

    return 'uploads/' . $directoryName . '/' . $filename;
}

function store_product_image(array $file): ?string
{
    return store_image_upload($file, 'products', 5 * 1024 * 1024, 'La photo ne peut pas dépasser 5 Mo.');
}

function store_profile_image(array $file): ?string
{
    return store_image_upload($file, 'profiles', 2 * 1024 * 1024, 'La photo de profil ne peut pas dépasser 2 Mo.');
}

function delete_stored_image(?string $path, string $directoryName): void
{
    $pattern = '~^uploads/' . preg_quote($directoryName, '~') . '/[a-f0-9]{32}\.(jpg|png|webp)$~';
    if (!$path || !preg_match($pattern, $path)) {
        return;
    }

    $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($file) && !@unlink($file)) {
        throw new RuntimeException('Impossible de supprimer l’image enregistrée.');
    }
}

function delete_product_image(?string $path): void
{
    delete_stored_image($path, 'products');
}

function delete_profile_image(?string $path): void
{
    delete_stored_image($path, 'profiles');
}
