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
$old = ['name' => '', 'description' => '', 'start_date' => '', 'end_date' => ''];

if (($_SERVER['REQUEST_METHOD'] === 'POST')) {
    
    $old = [
        'name' => $_POST['name'], 'description' => $_POST['description'],
        'start_date' => $_POST['start_date'], 'end_date' => $_POST['end_date'],
    ];
    if ($old['name'] === '' || strlen($old['name']) > 150) { $errors[] = 'Le nom du projet est obligatoire (150 caractères max).'; }
    foreach (['start_date' => 'de début', 'end_date' => 'de fin'] as $k => $label) {
        $dateTimestamp = strtotime($old[$k]);
        if ($old[$k] !== '' && ($dateTimestamp === false || date('Y-m-d', $dateTimestamp) !== $old[$k])) {
            $errors[] = "Date $label invalide.";
        }
    }
    if (!$errors && $old['start_date'] !== '' && $old['end_date'] !== '' && $old['end_date'] < $old['start_date']) {
        $errors[] = 'La date de fin doit être postérieure à la date de début.';
    }
    if (!$errors) {
        $id = project_create($old, $user['id']);
        $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Projet créé. Vous en êtes le chef de projet.'];
        header('Location: project.php?id=' . $id); exit;
    }
}
$projects = projects_for_user($user['id']);
$title = 'Mes projets';
?>
<?php ?>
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
<div class="workspace-welcome">
  <div>
    <span class="eyebrow"><i data-lucide="panels-top-left"></i> VOTRE ESPACE DE TRAVAIL</span>
    <h1>Bonjour <?= explode(' ', $user['name'])[0] ?> 👋</h1>
    <p class="muted">Retrouvez vos projets, suivez vos objectifs et avancez avec votre équipe.</p>
  </div>
  <div class="welcome-mark"><i data-lucide="workflow"></i></div>
</div>
<div class="page-head">
  <div><h2>Mes projets</h2><p class="muted">Tous vos espaces de collaboration au même endroit.</p></div>
  <a class="btn primary" href="#nouveau">Nouveau projet</a>
</div>

<?php if (!$projects): ?>
  <div class="empty-visual">
  <img src="assets/img/notes.jpg" alt="Des mains qui organisent des post-it sur un mur" loading="lazy">
  <div>
    <h2>Votre premier projet vous attend</h2>
    <p class="muted">Vous ne participez à aucun projet pour le moment. Créez-en un ci-dessous : vos colonnes sont prêtes, il ne reste qu’à inviter l’équipe.</p>
    <a class="btn primary" href="#nouveau">Créer mon premier projet</a>
  </div>
</div>
<?php else: ?>
<div class="project-list">
  <?php foreach ($projects as $p):
    $pct = 0;
    if ($p['total_tasks'] > 0) {
        $pct = round($p['done_tasks'] * 100 / $p['total_tasks']);
    }
    $startDate = '—';
    $endDate = '—';
    if (!empty($p['start_date'])) {
        $startDate = date('d/m/Y', strtotime($p['start_date']));
    }
    if (!empty($p['end_date'])) {
        $endDate = date('d/m/Y', strtotime($p['end_date']));
    }
  ?>
    <a class="project" href="project.php?id=<?= $p['id'] ?>">
      <div class="project-card-top"><span class="project-icon"><i data-lucide="folder-kanban"></i></span><span class="role-pill <?= $p['role'] === 'admin' ? 'role-admin' : 'role-member' ?>"><?= $p['role'] === 'admin' ? 'Administrateur' : 'Membre' ?></span></div>
      <h2><?= $p['name'] ?></h2>
      <p class="muted"><?= substr($p['description'], 0, 110) ?></p>
      <div class="progress" aria-label="Progression <?= $pct ?>%"><span style="width:<?= $pct ?>%"></span></div>
      <p class="meta">
        <?= $p['done_tasks'] ?>/<?= $p['total_tasks'] ?> tâches terminées ·
        <?= $p['members_count'] ?> membre(s) ·
        <?= $p['role'] === 'admin' ? 'Chef de projet' : 'Membre de l’équipe' ?>
      </p>
      <p class="meta">Du <?= $startDate ?> au <?= $endDate ?></p>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<section id="nouveau" class="panel">
  <h2>Créer un projet</h2>
  <form method="post" class="stack">
    
    <label>Nom du projet <input name="name" value="<?= $old['name'] ?>" required maxlength="150"></label>
    <label>Description <textarea name="description" rows="3"><?= $old['description'] ?></textarea></label>
    <div class="row">
      <label>Date de début <input type="date" name="start_date" value="<?= $old['start_date'] ?>"></label>
      <label>Date de fin <input type="date" name="end_date" value="<?= $old['end_date'] ?>"></label>
    </div>
    <button class="btn primary" type="submit">Créer le projet</button>
  </form>
</section>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> KanbanFlow</span><span>Organisez. Collaborez. Réussissez.</span></footer>
<!-- Scripts en defer : ils ne bloquent plus l'affichage ni les autres scripts. Version de lucide figée (cache navigateur long, pas de redirection @latest) ; repli sur @latest si le fichier est introuvable. -->
<script src="https://unpkg.com/lucide@0.555.0/dist/umd/lucide.min.js" defer onerror="var s=document.createElement('script');s.src='https://unpkg.com/lucide@latest';s.onload=function(){if(window.lucide){window.lucide.createIcons();}};document.head.appendChild(s);"></script>
<script src="assets/nav.js" defer></script>
<script src="assets/app.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { window.lucide.createIcons(); } });</script>
</body>
</html>


