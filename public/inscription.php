<?php
require_once __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect(current_user()['role'] === 'admin' ? 'admin.php' : 'tableau-de-bord.php');
}

$error = '';
$values = ['name' => '', 'email' => '', 'phone' => '', 'location' => '', 'village' => '', 'activity' => '', 'role' => ($_GET['role'] ?? '') === 'farmer' ? 'farmer' : 'buyer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['name', 'email', 'phone', 'location', 'village', 'activity', 'role'] as $field) {
        $postedValue = $_POST[$field] ?? $values[$field];
        $values[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }
    $values['email'] = $values['email'] === '' ? '' : strtolower($values['email']);
    $passwordInput = $_POST['password'] ?? '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $validRole = in_array($values['role'], ['farmer', 'buyer'], true);

    if (!$validRole || $values['name'] === '' || ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL))
        || $values['location'] === '' || strlen($password) < 8) {
        $error = 'Vérifiez les informations saisies. Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (mb_strlen($values['name'], 'UTF-8') > 120 || mb_strlen($values['email'], 'UTF-8') > 190
        || mb_strlen($values['location'], 'UTF-8') > 120 || mb_strlen($values['village'], 'UTF-8') > 120
        || mb_strlen($values['activity'], 'UTF-8') > 120) {
        $error = 'Le nom, le village et les produits cultivés sont limités à 120 caractères, l’e-mail à 190.';
    } elseif (!preg_match('/\A[0-9]{9}\z/', $values['phone'])) {
        $error = 'Le numéro doit contenir exactement 9 chiffres après +243.';
    } else {
        $profileImage = null;
        try {
            $profileImage = store_profile_image($_FILES['profile_photo'] ?? []);
            $phone = '+243' . $values['phone'];
            $statement = db()->prepare('INSERT INTO users (name, username, email, phone, password, role, location, village, activity, profile_image) VALUES (:name, :username, :email, :phone, :password, :role, :location, :village, :activity, :profile_image)');
            $statement->execute([
                'name' => $values['name'],
                'username' => $phone,
                'email' => $values['email'] === '' ? null : $values['email'],
                'phone' => $phone,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $values['role'],
                'location' => $values['location'],
                'village' => $values['village'] ?: null,
                'activity' => $values['activity'] ?: null,
                'profile_image' => $profileImage,
            ]);
            flash('success', 'Votre compte est prêt. Connectez-vous avec votre numéro de téléphone.');
            redirect('connexion.php');
        } catch (PDOException $exception) {
            delete_profile_image($profileImage);
            if ($exception->getCode() === '23000') {
                $error = 'Cette adresse e-mail ou ce numéro de téléphone est déjà associé à un compte.';
            } else {
                throw $exception;
            }
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            delete_profile_image($profileImage);
            throw $exception;
        }
    }
}

$pageTitle = 'Créer un compte — Agrilien';
require __DIR__ . '/../templates/header.php';
?>
<section class="auth">
  <div class="wrap intro-layout">
  <div class="intro">
    <p class="eyebrow">Une communauté qui grandit</p>
    <h1>Le Kivu<br>cultive <em>l’avenir.</em></h1>
    <p>Que vous cultiviez la terre ou que vous cherchiez ses meilleurs produits, votre place est ici.</p>
    <p class="intro-note"><?= icon('handshake') ?>Producteurs et acheteurs, réunis.</p>
  </div>
  <div class="panel signup">
    <h2>Rejoignez-nous</h2>
    <p class="muted">Quelques informations et vous voilà au marché.</p>
    <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?>
      <fieldset class="choices">
        <legend>Je suis</legend>
        <?php foreach (['buyer' => ['Acheteur', 'Je cherche des récoltes', 'basket'], 'farmer' => ['Agriculteur', 'Je vends ma récolte', 'cat-tubercules']] as $role => [$label, $hint, $icon]): ?>
          <label><input type="radio" name="role" value="<?= $role ?>" <?= $values['role'] === $role ? 'checked' : '' ?>><span><?= icon($icon) ?><strong><?= $label ?></strong><?= $hint ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <label><span>Nom complet ou nom de la ferme</span><input name="name" maxlength="120" value="<?= e($values['name']) ?>" autocomplete="name" required></label>
      <div class="form-row">
        <label><span>Téléphone</span><span class="prefixed"><span>+243</span><input type="tel" name="phone" value="<?= e($values['phone']) ?>" placeholder="991234567" inputmode="numeric" autocomplete="tel-national" minlength="9" maxlength="9" pattern="[0-9]{9}" data-cd-phone required></span></label>
        <label><span>E-mail <small>facultatif</small></span><input type="email" name="email" maxlength="190" value="<?= e($values['email']) ?>" autocomplete="email"></label>
      </div>
      <div class="form-row">
        <label><span>Ville ou territoire</span><select name="location" required><option value="">Choisir</option><?php foreach (TOWNS as $location): ?><option <?= $values['location'] === $location ? 'selected' : '' ?>><?= e($location) ?></option><?php endforeach; ?></select></label>
        <label><span>Village ou quartier <small>facultatif</small></span><input name="village" maxlength="120" value="<?= e($values['village']) ?>"></label>
      </div>
      <label class="farmer-only"><span>Produits que vous cultivez <small>facultatif</small></span><input name="activity" maxlength="120" value="<?= e($values['activity']) ?>" placeholder="Haricots, pommes de terre"></label>
      <label><span>Photo de profil <small>facultatif, 2 Mo maximum</small></span><input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"></label>
      <label><span>Mot de passe <small>8 caractères minimum</small></span><input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
      <button class="button" type="submit">Créer mon compte</button>
    </form>
    <p class="auth-switch">Déjà membre ? <a href="connexion.php">Connectez-vous</a></p>
  </div>
  </div>
</section>
<?php require __DIR__ . '/../templates/footer.php'; ?>
