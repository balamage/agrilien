<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['after_login'] = basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        }
        flash('info', 'Connectez-vous ou créez un compte pour continuer.');
        redirect('connexion.php');
    }

    $statement = db()->prepare('SELECT status FROM users WHERE id = :id');
    $statement->execute(['id' => $user['id']]);
    if ($statement->fetchColumn() !== 'active') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Ce compte est suspendu. Contactez l’administration.');
        redirect('connexion.php');
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        abort(403, 'Cette page n’est pas ouverte à votre type de compte.');
    }

    return $user;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(419, 'Votre session a expiré. Rechargez la page et réessayez.');
    }
}
