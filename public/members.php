<?php
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
$projectId = 0;
if (isset($_GET['project_id'])) {
    $projectId = $_GET['project_id'];
}
if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'][] = ['type' => 'error', 'msg' => 'Connectez-vous pour continuer.'];
    header('Location: login.php');
    exit;
}
$user = user_find($_SESSION['user_id']);
if ($user === null) {
    unset($_SESSION['user_id']);
    header('Location: login.php');
    exit;
}
$project = project_find_for_user($projectId, $user['id']);
if ($project === null) {
    http_response_code(403);
    $title = '403 - Accès refusé : vous ne participez pas à ce projet.';
    require __DIR__ . '/error.php';
    exit;
}
if ($project['role'] !== 'admin') {
    http_response_code(403);
    $title = '403 - Réservé au chef de projet.';
    require __DIR__ . '/error.php';
    exit;
}


if (($_SERVER['REQUEST_METHOD'] === 'POST')) {
    
    $action = $_POST['action'];
    if ($action === 'add') {
        $target = null;
        if ($_POST['email'] !== '') { $target = user_find_by_email(strtolower($_POST['email'])); }
        elseif ($_POST['user_id'] > 0) { $target = user_find($_POST['user_id']); }

        if ($target === null) { $_SESSION['flash'][] = ['type' => 'error', 'msg' => 'Aucun utilisateur trouvé. La personne doit d\'abord créer un compte.']; }
        elseif (project_is_member($projectId, $target['id'])) { $_SESSION['flash'][] = ['type' => 'error', 'msg' => 'Cet utilisateur fait déjà partie du projet.']; }
        else { project_add_member($projectId, $target['id']); $_SESSION['flash'][] = ['type' => 'success', 'msg' => $target['name'] . ' a rejoint le projet.']; }
    } elseif ($action === 'remove') {
        project_remove_member($projectId, $_POST['user_id']);
        $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Membre retiré du projet.'];
    }
    header('Location: members.php?project_id=' . $projectId); exit;
}
$members = project_members($projectId);
$candidates = users_not_in_project($projectId);
$title = 'Équipe — ' . $project['name'];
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
<p><a href="project.php?id=<?= $project['id'] ?>">← <?= $project['name'] ?></a></p>
<section class="team-hero"><div><span class="eyebrow"><i data-lucide="users-round"></i> ADMINISTRATION DU PROJET</span><h1>Votre équipe</h1><p class="muted">Gérez les accès et gardez les bonnes personnes au cœur de votre collaboration.</p></div><div class="team-count"><strong><?= count($members) ?></strong><span>membre(s)</span></div></section>

<table class="table">
  <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($members as $m): ?>
    <tr>
      <td><span class="member-cell"><span class="avatar-circle"><?= strtoupper(substr($m['name'], 0, 1)) ?></span><span><strong><?= $m['name'] ?></strong><small><?= $m['email'] ?></small></span></span></td><td class="member-email-cell"><?= $m['email'] ?></td>
      <td><?= $m['role'] === 'admin' ? 'Chef de projet' : 'Membre' ?></td>
      <td>
        <?php if ($m['role'] !== 'admin'): ?>
        <form method="post" class="inline" data-confirm="Retirer <?= $m['name'] ?> du projet ?">
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
          <input type="hidden" name="user_id" value="<?= $m['id'] ?>">
          <button class="link danger-text" type="submit">Retirer</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<section class="panel">
  <h2><i data-lucide="user-round-plus"></i> Ajouter un membre</h2><p class="muted">Ajoutez une personne déjà inscrite ou invitez-la avec son adresse e-mail.</p>
  <form method="post" class="stack">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
    <label>Choisir un utilisateur inscrit
      <select name="user_id">
        <option value="">—</option>
        <?php foreach ($candidates as $c): ?>
          <option value="<?= $c['id'] ?>"><?= $c['name'] ?> (<?= $c['email'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>ou saisir son adresse e-mail <input type="email" name="email" placeholder="prenom.nom@exemple.com"></label>
    <button class="btn primary" type="submit">Ajouter au projet</button>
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


