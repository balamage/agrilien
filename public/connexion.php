<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'tableau-de-bord.php');
}

$error = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $phoneLogin = preg_match('/\A[0-9]{9}\z/', $login) ? '+243' . $login : $login;
    $statement = db()->prepare('SELECT id, name, email, phone, password, role, location, status, verified_at, profile_image FROM users WHERE email = :email OR username = :username OR username = :phone_username LIMIT 1');
    $statement->execute(['email' => $login, 'username' => $login, 'phone_username' => $phoneLogin]);
    $user = $statement->fetch();
    if ($user && $user['status'] === 'active' && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($user['password']);
        $_SESSION['user'] = $user;
        $next = $_SESSION['after_login'] ?? ($user['role'] === 'admin' ? 'admin.php' : 'tableau-de-bord.php');
        unset($_SESSION['after_login']);
        redirect($next);
    }
    $error = 'Identifiant ou mot de passe incorrect.';
}

$pageTitle = 'Connexion — Agrilien';
require __DIR__ . '/../templates/header.php';
?>
<section class="auth">
  <div class="wrap intro-layout">
  <div class="intro">
    <p class="eyebrow">Bienvenue au Kivu</p>
    <h1>Le marché<br>est à <em>vous.</em></h1>
    <p>Retrouvez votre espace et continuez à faire grandir les liens entre nos champs et nos marchés.</p>
    <p class="intro-note"><?= icon('cat-tubercules') ?>Cultivons les liens, ensemble.</p>
  </div>
  <div class="panel">
    <h2>Heureux de vous revoir</h2>
    <p class="muted">Connectez-vous à votre compte Agrilien.</p>
    <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label><span>Téléphone ou e-mail</span><input name="login" value="<?= e($login) ?>" placeholder="991234567" autocomplete="username" required></label>
      <label><span>Mot de passe</span><input type="password" name="password" autocomplete="current-password" required></label>
      <button class="button" type="submit">Se connecter</button>
    </form>
    <p class="auth-switch">Pas encore de compte ? <a href="inscription.php">Rejoignez Agrilien</a></p>
  </div>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
