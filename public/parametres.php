<?php
require_once __DIR__ . '/../src/bootstrap.php';
$user = require_login();

$statement = db()->prepare('SELECT id, name, username, email, phone, password, role, location, village, activity, profile_image FROM users WHERE id = :id');
$statement->execute(['id' => $user['id']]);
$profile = $statement->fetch();
if (!$profile) {
    abort(404, 'Compte introuvable.');
}

$locations = TOWNS;
if (!in_array($profile['location'], $locations, true)) {
    $locations[] = $profile['location'];
}
$phoneLocal = preg_replace('/^\+?243/', '', $profile['phone']) ?? $profile['phone'];
$values = [
    'name' => $profile['name'],
    'email' => $profile['email'] ?? '',
    'phone' => $phoneLocal,
    'location' => $profile['location'],
    'village' => $profile['village'] ?? '',
    'activity' => $profile['activity'] ?? '',
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($values) as $field) {
        $postedValue = $_POST[$field] ?? '';
        $values[$field] = is_string($postedValue) ? trim($postedValue) : '';
    }
    $values['email'] = strtolower($values['email']);
    $currentPasswordInput = $_POST['current_password'] ?? '';
    $newPasswordInput = $_POST['new_password'] ?? '';
    $confirmPasswordInput = $_POST['confirm_password'] ?? '';
    $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : '';
    $newPassword = is_string($newPasswordInput) ? $newPasswordInput : '';
    $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : '';
    $phone = '+243' . $values['phone'];
    $passwordChangeRequested = $currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '';

    if ($values['name'] === '' || mb_strlen($values['name'], 'UTF-8') > 120
        || ($values['email'] !== '' && (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email'], 'UTF-8') > 190))
        || !preg_match('/\A[0-9]{9}\z/', $values['phone'])
        || !in_array($values['location'], $locations, true)
        || mb_strlen($values['village'], 'UTF-8') > 120
        || mb_strlen($values['activity'], 'UTF-8') > 120) {
        $error = 'Vérifiez votre nom, votre e-mail, votre numéro +243 et votre localisation.';
    } elseif ($passwordChangeRequested && !password_verify($currentPassword, $profile['password'])) {
        $error = 'Le mot de passe actuel est incorrect.';
    } elseif ($passwordChangeRequested && strlen($newPassword) < 8) {
        $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
    } elseif ($passwordChangeRequested && $newPassword !== $confirmPassword) {
        $error = 'La confirmation du nouveau mot de passe ne correspond pas.';
    } else {
        $phoneStatement = db()->prepare('SELECT id FROM users WHERE phone = :phone AND id <> :id LIMIT 1');
        $phoneStatement->execute(['phone' => $phone, 'id' => $profile['id']]);
        if ($phoneStatement->fetchColumn() !== false) {
            $error = 'Ce numéro de téléphone est déjà associé à un autre compte.';
        } else {
            $newProfileImage = null;
            try {
                $newProfileImage = store_profile_image($_FILES['profile_photo'] ?? []);
                $profileImage = $newProfileImage ?? $profile['profile_image'];
                $username = $profile['username'] === $profile['phone'] ? $phone : $profile['username'];
                $passwordHash = $passwordChangeRequested ? password_hash($newPassword, PASSWORD_DEFAULT) : $profile['password'];
                $updateStatement = db()->prepare('UPDATE users SET name = :name, username = :username, email = :email, phone = :phone, location = :location, village = :village, activity = :activity, profile_image = :profile_image, password = :password WHERE id = :id');
                $updateStatement->execute([
                    'name' => $values['name'],
                    'username' => $username,
                    'email' => $values['email'] === '' ? null : $values['email'],
                    'phone' => $phone,
                    'location' => $values['location'],
                    'village' => $values['village'] ?: null,
                    'activity' => $values['activity'] ?: null,
                    'profile_image' => $profileImage,
                    'password' => $passwordHash,
                    'id' => $profile['id'],
                ]);
            } catch (PDOException $exception) {
                delete_profile_image($newProfileImage);
                if ($exception->getCode() === '23000') {
                    $error = 'Cet e-mail ou ce numéro est déjà associé à un compte.';
                } else {
                    throw $exception;
                }
            } catch (RuntimeException $exception) {
                delete_profile_image($newProfileImage);
                $error = $exception->getMessage();
            } catch (Throwable $exception) {
                delete_profile_image($newProfileImage);
                throw $exception;
            }

            if ($error === '') {
                if ($newProfileImage) {
                    try {
                        delete_profile_image($profile['profile_image']);
                    } catch (RuntimeException $exception) {
                        error_log('Agrilien profile image cleanup failed: ' . $exception->getMessage());
                    }
                }
                $_SESSION['user']['name'] = $values['name'];
                $_SESSION['user']['email'] = $values['email'] === '' ? null : $values['email'];
                $_SESSION['user']['phone'] = $phone;
                $_SESSION['user']['location'] = $values['location'];
                $_SESSION['user']['village'] = $values['village'] ?: null;
                $_SESSION['user']['activity'] = $values['activity'] ?: null;
                $_SESSION['user']['profile_image'] = $newProfileImage ?? $profile['profile_image'];
                flash('success', 'Vos informations ont été mises à jour.');
                redirect('parametres.php');
            }
        }
    }
}

$pageTitle = 'Paramètres — Agrilien';
$workspaceLayout = true;
require __DIR__ . '/../templates/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Profil et sécurité</p><h1>Paramètres <em>du compte.</em></h1></div></div>
<form method="post" enctype="multipart/form-data" class="form panel narrow">
  <?php if ($error): ?><p class="form-error" role="alert"><?= icon('warning-circle') ?><?= e($error) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <div class="settings-photo"><?= avatar($profile['name'], $profile['profile_image']) ?><label><span>Photo de profil <small>2 Mo maximum</small></span><input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"></label></div>
  <label><span>Nom complet ou nom de la ferme</span><input name="name" value="<?= e($values['name']) ?>" maxlength="120" autocomplete="name" required></label>
  <div class="form-row">
    <label><span>Téléphone</span><span class="prefixed"><span>+243</span><input type="tel" name="phone" value="<?= e($values['phone']) ?>" inputmode="numeric" autocomplete="tel-national" minlength="9" maxlength="9" pattern="[0-9]{9}" data-cd-phone required></span></label>
    <label><span>E-mail</span><input type="email" name="email" value="<?= e($values['email']) ?>" maxlength="190" autocomplete="email"></label>
  </div>
  <div class="form-row">
    <label><span>Ville ou territoire</span><select name="location" required><?php foreach ($locations as $location): ?><option <?= $values['location'] === $location ? 'selected' : '' ?>><?= e($location) ?></option><?php endforeach; ?></select></label>
    <label><span>Village ou quartier</span><input name="village" value="<?= e($values['village']) ?>" maxlength="120"></label>
  </div>
  <?php if ($user['role'] === 'farmer'): ?><label><span>Produits que vous cultivez</span><input name="activity" value="<?= e($values['activity']) ?>" maxlength="120"></label><?php else: ?><input type="hidden" name="activity" value="<?= e($values['activity']) ?>"><?php endif; ?>
  <fieldset>
    <legend>Changer le mot de passe</legend>
    <label><span>Mot de passe actuel</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <div class="form-row">
      <label><span>Nouveau mot de passe</span><input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
      <label><span>Répétez-le</span><input type="password" name="confirm_password" minlength="8" autocomplete="new-password"></label>
    </div>
  </fieldset>
  <button class="button" type="submit">Enregistrer</button>
</form>
<?php require __DIR__ . '/../templates/footer.php'; ?>
