<?php
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
$priorities = ['basse' => 'Basse', 'moyenne' => 'Moyenne', 'haute' => 'Haute'];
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


$task = null;
$taskId = 0;
if (isset($_GET['id'])) {
    $taskId = $_GET['id'];
}
if ($taskId > 0) {
    $task = task_find($taskId);
    if ($task === null) {
        http_response_code(404);
        $title = '404 - Tâche introuvable';
        require __DIR__ . '/error.php';
        exit;
    }
    $projectId = $task['project_id'];
} else {
    $projectId = 0;
    if (isset($_GET['project_id'])) {
        $projectId = $_GET['project_id'];
    }
}
$project = project_find_for_user($projectId, $user['id']);
if ($project === null) {
    http_response_code(403);
    $title = '403 - Accès refusé : vous ne participez pas à ce projet.';
    require __DIR__ . '/error.php';
    exit;
}
$columns = columns_for_project($projectId);
$members = project_members($projectId);
if (!$columns) {
    http_response_code(404);
    $title = '404 - Ce projet n\'a aucune colonne.';
    require __DIR__ . '/error.php';
    exit;
}

$errors = [];
$form = $task ? [
    'title' => $task['title'], 'description' => $task['description'], 'deadline' => $task['deadline'],
    'priority' => $task['priority'], 'assigned_to' => $task['assigned_to'], 'column_id' => $task['column_id'],
] : [
    'title' => '', 'description' => '', 'deadline' => '', 'priority' => 'moyenne', 'assigned_to' => '',
    'column_id' => $columns[0]['id'],

];

if (($_SERVER['REQUEST_METHOD'] === 'POST')) {
    
    $action = 'save';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if ($action === 'comment' && $task) {
        $content = $_POST['content'];
        if ($content === '' || strlen($content) > 2000) {
            $_SESSION['flash'][] = ['type' => 'error', 'msg' => 'Le commentaire doit contenir entre 1 et 2000 caractères.'];
        } else {
            comment_add($taskId, $user['id'], $content);
            $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Commentaire ajouté.'];
        }
        header('Location: task.php?id=' . $taskId . '#comments'); exit;
    }

    if ($action === 'delete' && $task) {
        if ($project['role'] !== 'admin' && $task['created_by'] !== $user['id']) {
            http_response_code(403);
            $title = '403 - Seul le chef de projet ou l\'auteur peut supprimer cette tâche.';
            require __DIR__ . '/error.php';
            exit;
        }
        task_delete($taskId);
        $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Tâche supprimée.'];
        header('Location: project.php?id=' . $projectId); exit;
    }

    if ($action === 'save') {
        $form = [
            'title' => $_POST['title'], 'description' => $_POST['description'], 'deadline' => $_POST['deadline'],
            'priority' => $_POST['priority'], 'assigned_to' => $_POST['assigned_to'], 'column_id' => $_POST['column_id'],
        ];
        if ($form['title'] === '' || strlen($form['title']) > 200) { $errors[] = 'Le titre est obligatoire (200 caractères max).'; }
        if (!isset($priorities[$form['priority']])) { $errors[] = 'Priorité invalide.'; }
        $deadlineTimestamp = strtotime($form['deadline']);
        if ($form['deadline'] !== '' && ($deadlineTimestamp === false || date('Y-m-d', $deadlineTimestamp) !== $form['deadline'])) {
            $errors[] = 'Date limite invalide.';
        }
        if (column_find($form['column_id'], $projectId) === null) { $errors[] = 'Colonne invalide.'; }
        if ($form['assigned_to'] !== '' && !project_is_member($projectId, $form['assigned_to'])) {
            $errors[] = 'La tâche ne peut être assignée qu\'à un membre du projet.';
        }
        if (!$errors) {
            $form['project_id'] = $projectId;
            $newAssignee = $form['assigned_to'] !== '' ? $form['assigned_to'] : null;
            $oldAssignee = $task && $task['assigned_to'] ? $task['assigned_to'] : null;

            if ($task) { task_update($taskId, $form); $savedId = $taskId; $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Tâche mise à jour.']; }
            else       { $savedId = task_create($form, $user['id']); $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Tâche créée.']; }

            if ($newAssignee && $newAssignee !== $oldAssignee && $newAssignee !== $user['id']) {
                $assignee = user_find($newAssignee);
                if ($assignee) {
                    notification_create($newAssignee, 'Nouvelle tâche assignée', 'Vous avez été assigné(e) à « ' . $form['title'] . ' » dans le projet ' . $project['name'] . '.', 'task.php?id=' . $savedId);
                    if ($user['id'] !== $newAssignee) { notification_create($user['id'], 'Assignation effectuée', 'La tâche « ' . $form['title'] . ' » a été assignée à ' . $assignee['name'] . '.', 'task.php?id=' . $savedId); }
                }
            }
            header('Location: project.php?id=' . $projectId); exit;
        }
    }
}

$comments = $task ? comments_for_task($taskId) : [];
$canDelete = $task && ($project['role'] === 'admin' || $task['created_by'] === $user['id']);
$title = $task ? $task['title'] : 'Nouvelle tâche';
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
<h1><?= $task ? 'Modifier la tâche' : 'Nouvelle tâche' ?></h1>

<form method="post" class="stack" action="<?= 'task.php' . ($task ? '?id=' . $task['id'] : '?project_id=' . $project['id']) ?>">
  
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
  <label>Titre <input name="title" value="<?= $form['title'] ?>" required maxlength="200"></label>
  <label>Description <textarea name="description" rows="4"><?= $form['description'] ?></textarea></label>
  <div class="row">
    <label>Date limite <input type="date" name="deadline" value="<?= $form['deadline'] ?>"></label>
    <label>Priorité
      <select name="priority">
        <?php foreach ($priorities as $k => $label): ?>
          <option value="<?= $k ?>" <?= $form['priority'] === $k ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <div class="row">
    <label>Statut (colonne)
      <select name="column_id">
        <?php foreach ($columns as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $form['column_id'] === $c['id'] ? 'selected' : '' ?>><?= $c['name'] ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Assignée à
      <select name="assigned_to">
        <option value="">Personne</option>
        <?php foreach ($members as $m): ?>
          <option value="<?= $m['id'] ?>" <?= $form['assigned_to'] === $m['id'] ? 'selected' : '' ?>><?= $m['name'] ?></option>
        <?php endforeach; ?>
      </select>
    </label>
  </div>
  <button class="btn primary" type="submit"><?= $task ? 'Enregistrer les modifications' : 'Créer la tâche' ?></button>
</form>

<?php if ($task): ?>
<section id="comments" class="panel">
  <h2>Commentaires (<?= count($comments) ?>)</h2>
  <?php if (!$comments): ?><p class="empty">Aucun commentaire. Lancez la discussion.</p><?php endif; ?>
  <?php foreach ($comments as $c): ?>
    <article class="comment">
      <p class="meta"><strong><?= $c['author'] ?></strong> · <?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></p>
      <p><?= nl2br($c['content']) ?></p>
    </article>
  <?php endforeach; ?>
  <form method="post" class="stack" action="<?= 'task.php?id=' . $task['id'] ?>">
    
    <input type="hidden" name="action" value="comment">
    <label>Votre commentaire <textarea name="content" rows="3" required maxlength="2000"></textarea></label>
    <button class="btn" type="submit">Publier le commentaire</button>
  </form>
</section>

<?php if ($canDelete): ?>
<form method="post" class="danger-zone" action="<?= 'task.php?id=' . $task['id'] ?>" data-confirm="Supprimer définitivement cette tâche ?">
  <input type="hidden" name="action" value="delete">
  <button class="btn danger" type="submit">Supprimer la tâche</button>
</form>
<?php endif; ?>
<?php endif; ?>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> KanbanFlow</span><span>Organisez. Collaborez. Réussissez.</span></footer>
<!-- Scripts en defer : ils ne bloquent plus l'affichage ni les autres scripts. Version de lucide figée (cache navigateur long, pas de redirection @latest) ; repli sur @latest si le fichier est introuvable. -->
<script src="https://unpkg.com/lucide@0.555.0/dist/umd/lucide.min.js" defer onerror="var s=document.createElement('script');s.src='https://unpkg.com/lucide@latest';s.onload=function(){if(window.lucide){window.lucide.createIcons();}};document.head.appendChild(s);"></script>
<script src="assets/nav.js" defer></script>
<script src="assets/app.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { window.lucide.createIcons(); } });</script>
</body>
</html>


