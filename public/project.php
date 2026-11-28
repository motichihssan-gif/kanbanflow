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
$projectId = 0;
if (isset($_GET['id'])) {
    $projectId = $_GET['id'];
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

$user = user_find($_SESSION['user_id']);
$isAdmin = $project['role'] === 'admin';

$columns = columns_for_project($project['id']);
$byColumn = [];
foreach (tasks_for_project($project['id']) as $t) { $byColumn[$t['column_id']][] = $t; }
$stats = project_stats($project['id']);
$members = project_members($project['id']);
$myTasks = $isAdmin ? [] : tasks_assigned_to_member($project['id'], $user['id']);
$myOpenTasks = 0;
foreach ($myTasks as $myTask) {
    if (!$myTask['is_done']) {
        $myOpenTasks++;
    }
}
$teamCount = count($members);

$title = $project['name'];
$startDate = '—';
$endDate = '—';
if (!empty($project['start_date'])) {
    $startDate = date('d/m/Y', strtotime($project['start_date']));
}
if (!empty($project['end_date'])) {
    $endDate = date('d/m/Y', strtotime($project['end_date']));
}
?>
<?php $mainClass = 'wide'; ?>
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
<section class="project-hero <?= $isAdmin ? 'admin-hero' : 'member-hero' ?>">
  <div class="project-hero-copy">
    <span class="eyebrow"><i data-lucide="<?= $isAdmin ? 'shield-check' : 'users' ?>"></i> <?= $isAdmin ? 'ESPACE ADMINISTRATEUR' : 'ESPACE MEMBRE' ?></span>
    <h1><?= $project['name'] ?></h1>
    <p><?= $isAdmin ? 'Pilotez votre projet, coordonnez votre équipe et gardez une vue claire sur les résultats.' : 'Retrouvez vos missions, suivez vos échéances et collaborez avec votre équipe.' ?></p>
    <div class="hero-meta"><span><i data-lucide="calendar-days"></i> <?= $startDate ?> – <?= $endDate ?></span><span><i data-lucide="users"></i> <?= $teamCount ?> membre(s)</span></div>
  </div>
  <div class="hero-art"><i data-lucide="<?= $isAdmin ? 'chart-no-axes-combined' : 'clipboard-check' ?>"></i></div>
</section>
<div class="page-head project-toolbar">
  <div><h2><?= $isAdmin ? 'Vue générale du projet' : 'Votre espace de travail' ?></h2><p class="muted"><?= $isAdmin ? 'Les indicateurs essentiels pour prendre les bonnes décisions.' : 'Vos tâches et la progression collective en un coup d’œil.' ?></p></div>
  <?php if ($isAdmin): ?>
  <div class="actions">
    <a class="btn" href="members.php?project_id=<?= $project['id'] ?>">Équipe</a>
    <a class="btn" href="columns.php?project_id=<?= $project['id'] ?>">Colonnes</a>
  </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<section class="role-dashboard admin-dashboard">
  <div class="role-dashboard-heading"><div><span class="eyebrow">PILOTAGE</span><h2>Tableau de bord administrateur</h2></div><span class="role-pill role-admin"><i data-lucide="crown"></i> Chef de projet</span></div>
  <div class="admin-quick-grid">
    <a class="quick-action" href="task.php?project_id=<?= $project['id'] ?>"><span class="quick-icon"><i data-lucide="plus-circle"></i></span><span><strong>Créer une tâche</strong><small>Ajouter une mission au tableau</small></span><i data-lucide="arrow-up-right"></i></a>
    <a class="quick-action" href="members.php?project_id=<?= $project['id'] ?>"><span class="quick-icon"><i data-lucide="user-plus"></i></span><span><strong>Gérer l’équipe</strong><small>Inviter ou retirer un membre</small></span><i data-lucide="arrow-up-right"></i></a>
    <a class="quick-action" href="columns.php?project_id=<?= $project['id'] ?>"><span class="quick-icon"><i data-lucide="columns-3"></i></span><span><strong>Organiser le workflow</strong><small>Personnaliser les colonnes</small></span><i data-lucide="arrow-up-right"></i></a>
  </div>
</section>
<?php else: ?>
<section class="role-dashboard member-dashboard">
  <div class="role-dashboard-heading"><div><span class="eyebrow">VOTRE ACTIVITÉ</span><h2>Mon suivi personnel</h2></div><span class="role-pill role-member"><i data-lucide="user-round-check"></i> Membre</span></div>
  <div class="member-summary"><div class="member-summary-number"><strong><?= count($myTasks) ?></strong><span>Tâches assignées</span></div><div class="member-summary-number"><strong><?= $myOpenTasks ?></strong><span>À terminer</span></div><div class="member-summary-number"><strong><?= count($myTasks) - $myOpenTasks ?></strong><span>Terminées</span></div></div>
  <?php if ($myTasks): ?>
    <div class="my-task-list"><h3>Mes prochaines missions</h3>
      <?php $taskCounter = 0; foreach ($myTasks as $mt): if ($taskCounter < 4): ?>
        <a class="my-task-row" href="task.php?id=<?= $mt['id'] ?>">
          <span class="task-status-dot <?php if ($mt['is_done']) { echo 'is-done'; } ?>"></span>
          <span class="my-task-title"><strong><?= $mt['title'] ?></strong><small><?= $mt['column_name'] ?></small></span>
          <span class="priority-chip priority-<?= $mt['priority'] ?>"><?= $priorities[$mt['priority']] ?></span>
          <span class="my-task-deadline"><?= date('d/m/Y', strtotime($mt['deadline'])) ?></span><i data-lucide="chevron-right"></i>
        </a>
      <?php endif; $taskCounter++; endforeach; ?>
    </div>
  <?php else: ?><p class="empty">Aucune tâche ne vous est assignée pour le moment. Consultez le tableau de l’équipe pour suivre le projet.</p><?php endif; ?>
</section>
<?php endif; ?>

<section class="stats" aria-label="Statistiques du projet">
  <div class="stat wide-stat">
    <span class="stat-value"><?= $stats['percent'] ?>%</span>
    <div>
      <div class="progress"><span style="width:<?= $stats['percent'] ?>%"></span></div>
      <span class="meta"><?= $stats['done'] ?> terminée(s) sur <?= $stats['total'] ?> tâche(s)</span>
    </div>
  </div>
  <div class="stat <?= $stats['late'] > 0 ? 'alert' : '' ?>">
    <span class="stat-value"><?= $stats['late'] ?></span><span class="meta">en retard</span>
  </div>
  <?php foreach ($stats['by_priority'] as $bp): ?>
    <div class="stat"><span class="stat-value"><?= $bp['n'] ?></span><span class="meta">priorité <?= strtolower($priorities[$bp['priority']]) ?></span></div>
  <?php endforeach; ?>
</section>

<div class="project-workspace"><div class="board" data-move-url="task_move.php">
  <?php foreach ($columns as $col): $tasks = []; if (isset($byColumn[$col['id']])) { $tasks = $byColumn[$col['id']]; } ?>
  <section class="col" aria-label="<?= $col['name'] ?>">
    <header>
      <h2><?= $col['name'] ?> <span class="count"><?= count($tasks) ?></span></h2>
      <a class="add" href="<?= 'task.php?project_id=' . $project['id'] . '&column_id=' . $col['id'] ?>" title="Ajouter une tâche" aria-label="Ajouter une tâche dans <?= $col['name'] ?>">+</a>
    </header>
    <div class="cards" data-column-id="<?= $col['id'] ?>">
      <?php foreach ($tasks as $t): $late = task_is_late($t); ?>
      <a class="card prio-<?= $t['priority'] ?>" draggable="true" data-task-id="<?= $t['id'] ?>"
         href="task.php?id=<?= $t['id'] ?>">
        <strong><?= $t['title'] ?></strong>
        <span class="meta">
          <span class="tag"><?= $priorities[$t['priority']] ?></span>
          <?php if ($t['deadline']): ?><span class="<?= $late ? 'late' : '' ?>"><?= $late ? 'En retard · ' : '' ?><?= date('d/m/Y', strtotime($t['deadline'])) ?></span><?php endif; ?>
          <?php if ($t['comments_count'] > 0): ?><span><?= $t['comments_count'] ?> commentaire(s)</span><?php endif; ?>
        </span>
        <?php if ($t['assignee_name']): ?><span class="assignee"><?= $t['assignee_name'] ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>
</div>
<aside class="deadline-calendar panel">
  <div class="calendar-heading"><div><span class="eyebrow">PLANNING</span><h2>Calendrier</h2></div><i data-lucide="calendar-days"></i></div>
  <?php
  $monthStart = strtotime(date('Y-m-01'));
  $monthEnd = strtotime(date('Y-m-t'));
  $firstWeekday = date('N', $monthStart);
  $daysInMonth = date('j', $monthEnd);
  $deadlinesByDay = [];
  foreach ($byColumn as $columnTasks) {
      foreach ($columnTasks as $calendarTask) {
          if ($calendarTask['deadline'] !== null && $calendarTask['deadline'] !== '') {
              $dayKey = date('Y-m-d', strtotime($calendarTask['deadline']));
              $deadlinesByDay[$dayKey][] = $calendarTask;
          }
      }
  }
?>
  <div class="calendar-month"><?= date('F Y', $monthStart) ?></div>
  <div class="calendar-grid calendar-weekdays"><span>L</span><span>M</span><span>M</span><span>J</span><span>V</span><span>S</span><span>D</span></div>
  <div class="calendar-grid">
    <?php for ($blank = 1; $blank < $firstWeekday; $blank++): ?><span class="calendar-day empty-day"></span><?php endfor; ?>
    <?php for ($day = 1; $day <= $daysInMonth; $day++): $dayText = $day; if ($day < 10) { $dayText = '0' . $day; } $dateKey = date('Y-m-', $monthStart) . $dayText; $hasTasks = !empty($deadlinesByDay[$dateKey]); ?>
      <span class="calendar-day <?= $dateKey === date('Y-m-d') ? 'today' : '' ?> <?= $hasTasks ? 'has-deadline' : '' ?>" <?= $hasTasks ? 'title="' . count($deadlinesByDay[$dateKey]) . ' tâche(s)"' : '' ?>><?= $day ?><?php if ($hasTasks): ?><i></i><?php endif; ?></span>
    <?php endfor; ?>
  </div>
  <div class="calendar-upcoming"><h3>Prochaines échéances</h3>
    <?php
    $calendarList = [];
    foreach ($deadlinesByDay as $date => $items) {
        foreach ($items as $item) { $calendarList[] = ['date' => $date, 'task' => $item]; }
    }
    // Tri simple des échéances par date avec une boucle.
    for ($i = 0; $i < count($calendarList); $i++) {
        for ($j = 0; $j < count($calendarList) - 1; $j++) {
            if ($calendarList[$j]['date'] > $calendarList[$j + 1]['date']) {
                $temporary = $calendarList[$j];
                $calendarList[$j] = $calendarList[$j + 1];
                $calendarList[$j + 1] = $temporary;
            }
        }
    }
    ?>
    <?php if (!$calendarList): ?><p class="muted">Aucune échéance planifiée.</p><?php else: ?>
      <?php $calendarCounter = 0; foreach ($calendarList as $entry): if ($calendarCounter < 5): ?>
        <a href="task.php?id=<?= $entry['task']['id'] ?>" class="calendar-task"><span class="calendar-task-date"><?= date('d/m', strtotime($entry['date'])) ?></span><span><?= $entry['task']['title'] ?></span></a>
      <?php endif; $calendarCounter++; endforeach; ?>
    <?php endif; ?>
  </div>
</aside></div>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> KanbanFlow</span><span>Organisez. Collaborez. Réussissez.</span></footer>
<!-- Scripts en defer : ils ne bloquent plus l'affichage ni les autres scripts. Version de lucide figée (cache navigateur long, pas de redirection @latest) ; repli sur @latest si le fichier est introuvable. -->
<script src="https://unpkg.com/lucide@0.555.0/dist/umd/lucide.min.js" defer onerror="var s=document.createElement('script');s.src='https://unpkg.com/lucide@latest';s.onload=function(){if(window.lucide){window.lucide.createIcons();}};document.head.appendChild(s);"></script>
<script src="assets/nav.js" defer></script>
<script src="assets/app.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { window.lucide.createIcons(); } });</script>
</body>
</html>


