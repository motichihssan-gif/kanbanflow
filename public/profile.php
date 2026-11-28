<?php
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
$user = null;
if (isset($_SESSION['user_id'])) {
    $user = user_find($_SESSION['user_id']);
}
if ($user === null) {
    unset($_SESSION['user_id']);
    $_SESSION['flash'][] = ['type' => 'error', 'msg' => 'Connectez-vous pour continuer.'];
    header('Location: login.php');
    exit;
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] === 'POST')) {
    
    $name  = $_POST['name'];
    $email = strtolower($_POST['email']);
    $current = $_POST['current_password'];
    $avatarPath = $user['avatar_path'];
    if (!empty($_FILES['avatar']['name'])) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['avatar']['tmp_name']);
        if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK || !isset($allowed[$mime]) || $_FILES['avatar']['size'] > 2 * 1024 * 1024) { $errors[] = 'Photo invalide : JPG, PNG ou WEBP, 2 Mo maximum.'; }
        else {
            $dir = __DIR__ . '/uploads/avatars';
            if (!is_dir($dir)) { mkdir($dir, 0755, true); }
            $filename = 'user_' . $user['id'] . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dir . '/' . $filename)) { $avatarPath = 'uploads/avatars/' . $filename; }
            else { $errors[] = 'Impossible d’enregistrer la photo.'; }
        }
    }
    $new     = $_POST['new_password'];

    if ($name === '' || strlen($name) > 100) { $errors[] = 'Le nom est obligatoire.'; }
    if (strpos($email, '@') === false || strpos($email, '.') === false) { $errors[] = 'Adresse e-mail invalide.'; }
    else {
        $other = user_find_by_email($email);
        if ($other && $other['id'] !== $user['id']) { $errors[] = 'Cet e-mail est déjà utilisé.'; }
    }
    if ($new !== '') {
        if (!user_password_ok($user['id'], $current)) { $errors[] = 'Mot de passe actuel incorrect.'; }
        if (strlen($new) < 8) { $errors[] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.'; }
    }
    if (!$errors) {
        user_update($user['id'], $name, $email);
        if ($avatarPath !== $user['avatar_path']) { db_exec('UPDATE users SET avatar_path = ? WHERE id = ?', [$avatarPath, $user['id']]); }
        if ($new !== '') { user_update_password($user['id'], $new); }
        $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Profil mis à jour.'];
        header('Location: profile.php'); exit;
    }
    $user['name'] = $name; $user['email'] = $email;
}
$title = 'Mon profil';
?>
<?php $mainClass = 'container narrow'; ?>
<?php
$u = null;
if (isset($_SESSION['user_id'])) { $u = user_find($_SESSION['user_id']); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#FFFBF4">
  <?php if (!isset($title)) { $title = 'KanbanFlow'; } ?>
  <title><?= $title ?> · <?= 'KanbanFlow' ?></title>
  <link rel="preconnect" href="https://unpkg.com">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&family=Instrument+Serif:ital@1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= $u ? 'projects.php' : 'index.php' ?>">
    <span class="brand-mark"><i data-lucide="layout-dashboard"></i></span>
    <span>Kanban<span class="brand-light">Flow</span><small>WORKSPACE</small></span>
  </a>
  <div class="topbar-right">
    <?php if ($u): ?>
      <nav class="main-nav">
        <a href="projects.php"><i data-lucide="folders"></i> Mes projets</a>
        <a href="profile.php"><i data-lucide="user-round"></i> <?= $u['name'] ?></a>
      </nav>
      <?php $notifHeader = notifications_header($u['id'], 6); $navNotifications = $notifHeader['items']; $unreadNotifications = $notifHeader['unread']; ?>
      <div class="notification-wrap">
        <button class="notification-toggle" id="notification-toggle" type="button" aria-expanded="false" aria-controls="notification-panel" title="Notifications">
          <i data-lucide="bell"></i><?php if ($unreadNotifications): ?><span class="notification-count"><?= $unreadNotifications > 9 ? '9+' : $unreadNotifications ?></span><?php endif; ?>
        </button>
        <div class="notification-panel" id="notification-panel" hidden>
          <div class="notification-heading"><div><strong>Notifications</strong><small><?= $unreadNotifications ?> non lue(s)</small></div>
            <?php if ($unreadNotifications): ?><form method="post" action="notifications.php"><input type="hidden" name="action" value="read_all"><button class="notification-read-all" type="submit">Tout lire</button></form><?php endif; ?>
          </div>
          <?php if (!$navNotifications): ?><p class="notification-empty">Vous êtes à jour. Aucune notification.</p><?php else: foreach ($navNotifications as $notice): ?>
            <form class="notification-item <?= !$notice['is_read'] ? 'unread' : '' ?>" method="post" action="notifications.php">
              <input type="hidden" name="action" value="open"><input type="hidden" name="id" value="<?= $notice['id'] ?>">
              <button type="submit"><span class="notification-icon"><i data-lucide="clipboard-list"></i></span><span><strong><?= $notice['title'] ?></strong><small><?= $notice['message'] ?></small><time><?= date('d/m/Y H:i', strtotime($notice['created_at'])) ?></time></span></button>
            </form>
          <?php endforeach; endif; ?>
        </div>
      </div>
      <a class="nav-profile" href="profile.php" title="Mon profil"><?php if (!empty($u['avatar_path'])): ?><img src="<?= $u['avatar_path'] ?>" alt=""><?php else: ?><span class="nav-avatar-fallback"><?= strtoupper(substr($u['name'], 0, 1)) ?></span><?php endif; ?></a>
    <?php endif; ?>
    <?php if ($u): ?>
      <form method="post" action="logout.php" class="inline logout-form">
        <button class="logout-btn" type="submit" title="Se déconnecter"><i data-lucide="log-out"></i><span>Déconnexion</span></button>
      </form>
    <?php else: ?>
      <a class="header-login" href="login.php">Connexion</a>
      <a class="btn primary header-signup" href="register.php">Créer un compte</a>
    <?php endif; ?>
  </div>
</header>
<?php if (!isset($mainClass)) { $mainClass = 'container'; } ?>
<main class="<?= $mainClass ?>">
<?php
$flashMessages = [];
if (isset($_SESSION['flash'])) { $flashMessages = $_SESSION['flash']; }
unset($_SESSION['flash']);
foreach ($flashMessages as $f): ?>
  <div class="flash <?= $f['type'] ?>" role="status"><?= $f['msg'] ?></div>
<?php endforeach; ?>
<?php if (!empty($errors)): ?>
  <div class="flash error" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= $er ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php ?>
<section class="profile-heading"><div class="profile-avatar-large"><?php if (!empty($user['avatar_path'])): ?><img src="<?= $user['avatar_path'] ?>" alt="Photo de profil"><?php else: ?><i data-lucide="user-round"></i><?php endif; ?></div><div><span class="eyebrow">VOTRE ESPACE PERSONNEL</span><h1>Mon profil</h1><p class="muted">Personnalisez votre identité et vos informations de compte.</p></div></section>
<form method="post" class="stack profile-form" enctype="multipart/form-data">
  
  <label>Photo de profil <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"><small>Formats JPG, PNG ou WEBP · 2 Mo maximum.</small></label>
  <label>Nom complet <input name="name" value="<?= $user['name'] ?>" required maxlength="100"></label>
  <label>Adresse e-mail <input type="email" name="email" value="<?= $user['email'] ?>" required></label>
  <fieldset><legend>Changer de mot de passe <small>(facultatif)</small></legend>
    <label>Mot de passe actuel <input type="password" name="current_password" autocomplete="current-password"></label>
    <label>Nouveau mot de passe <input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
  </fieldset>
  <button class="btn primary" type="submit">Enregistrer mon profil</button>
</form>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> KanbanFlow</span><span>Organisez. Collaborez. Réussissez.</span></footer>
<!-- Scripts en defer : ils ne bloquent plus l'affichage ni les autres scripts. Version de lucide figée (cache navigateur long, pas de redirection @latest) ; repli sur @latest si le fichier est introuvable. -->
<script src="https://unpkg.com/lucide@0.555.0/dist/umd/lucide.min.js" defer onerror="var s=document.createElement('script');s.src='https://unpkg.com/lucide@latest';s.onload=function(){if(window.lucide){window.lucide.createIcons();}};document.head.appendChild(s);"></script>
<script src="assets/nav.js" defer></script>
<script src="assets/app.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { window.lucide.createIcons(); } });</script>
</body>
</html>


