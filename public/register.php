<?php
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
$loggedUser = null;
if (isset($_SESSION['user_id'])) {
    $loggedUser = user_find($_SESSION['user_id']);
}
if ($loggedUser !== null) { header('Location: projects.php'); exit; }
if (isset($_SESSION['user_id']) && $loggedUser === null) { unset($_SESSION['user_id']); }

$errors = [];
$old = ['name' => '', 'email' => ''];
if (($_SERVER['REQUEST_METHOD'] === 'POST')) {
    
    $name  = $_POST['name'];
    $email = strtolower($_POST['email']);
    $pw    = $_POST['password'];
    $pw2   = $_POST['password2'];
    $old = ['name' => $name, 'email' => $email];

    if ($name === '' || strlen($name) > 100) { $errors[] = 'Le nom est obligatoire (100 caractères max).'; }
    if (strpos($email, '@') === false || strpos($email, '.') === false) { $errors[] = 'Adresse e-mail invalide.'; }
    elseif (user_find_by_email($email)) { $errors[] = 'Un compte existe déjà avec cet e-mail.'; }
    if (strlen($pw) < 8) { $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.'; }
    if ($pw !== $pw2) { $errors[] = 'Les mots de passe ne correspondent pas.'; }

    if (!$errors) {
        $id = user_create($name, $email, $pw);
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Compte créé. Bienvenue !'];
        header('Location: projects.php'); exit;
    }
}
$title = 'Créer un compte';
?>
<?php $activeSlide = 'register'; 
/**
 * Diaporama public : Accueil · Connexion · Inscription.
 * Variables attendues : $activeSlide ('home'|'login'|'register'), et selon la page $email / $old / $errors.
 */
$slides = ['home' => 'index.php', 'login' => 'login.php', 'register' => 'register.php'];
$order = ['home', 'login', 'register'];
if (!isset($activeSlide)) {
    $activeSlide = 'home';
}
$start = 0;
foreach ($order as $index => $slideName) {
    if ($slideName === $activeSlide) {
        $start = $index;
    }
}
if (!isset($email)) {
    $email = '';
}
if (!isset($old)) {
    $old = ['name' => '', 'email' => ''];
}
$slideErrors = [];
if (isset($errors)) {
    $slideErrors = $errors;
}
$errors = [];                                   // évite que l'en-tête les affiche une 2e fois : on les montre dans la bonne diapo
$mainClass = 'slider-page';

$renderErrors = function ($slide) use ($slideErrors, $order, $start) {
    if (!$slideErrors || $order[$start] !== $slide) { return ''; }
    $li = '';
    foreach ($slideErrors as $er) { $li .= '<li>' . $er . '</li>'; }
    return '<div class="sl-errors" role="alert"><ul>' . $li . '</ul></div>';
};
$arrow = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="%s"/></svg>';
?>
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

<?php
?>
<section class="slider" data-slider data-start="<?= $start ?>" aria-roledescription="carrousel" aria-label="Accueil, connexion et inscription">
  <div class="slider-track" data-track style="transform:translateX(-<?= $start * 100 ?>%)">

    <!-- ============ DIAPO 1 · ACCUEIL (crème) ============ -->
    <article class="slide slide-home <?= $start === 0 ? 'is-active' : '' ?>" data-slide="home" data-url="<?= $slides['home'] ?>" aria-label="Accueil">
      <div class="sl-inner">
        <div class="sl-copy">
          <span class="sl-pill" data-anim style="--i:0"><b>Nouveau</b> Tableau Kanban avec glisser-déposer</span>
          <h1 data-anim style="--i:1">Organisez vos projets avant que la <em>deadline</em> n’arrive.</h1>
          <p class="sl-lead" data-anim style="--i:2">KanbanFlow réunit votre équipe autour d’un même tableau : tâches, échéances, rôles et commentaires, au même endroit.</p>
          <div class="sl-cta" data-anim style="--i:3">
            <a class="btn primary lg" href="register.php" data-go="register">Créer mon espace</a>
            <a class="btn outline lg" href="login.php" data-go="login">Se connecter</a>
          </div>
          <ul class="sl-feats" data-anim style="--i:4">
            <li><span>01</span> Colonnes personnalisables</li>
            <li><span>02</span> Chef de projet et membres</li>
            <li><span>03</span> Suivi des retards</li>
          </ul>
        </div>
        <div class="sl-visual sl-collage">
          <figure class="sl-photo-a"><img src="assets/img/team.jpg" alt="Une équipe travaillant ensemble autour d’une grande table"></figure>
          <figure class="sl-photo-b"><img src="assets/img/notes.jpg" alt="Des mains qui organisent des post-it sur un mur"></figure>
          <div class="sl-float-card"><strong>Maquettes des écrans</strong><span><i></i> Priorité haute · Terminé</span></div>
          <div class="sl-float-badge">Tâche<br>terminée !</div>
        </div>
      </div>
    </article>

    <!-- ============ DIAPO 2 · CONNEXION (navy) ============ -->
    <article class="slide slide-login <?= $start === 1 ? 'is-active' : '' ?>" data-slide="login" data-url="<?= $slides['login'] ?>" aria-label="Connexion">
      <div class="sl-inner">
        <div class="sl-copy">
          <span class="sl-kicker" data-anim style="--i:0">Votre espace de travail</span>
          <h1 data-anim style="--i:1">Bon retour <em>parmi nous</em></h1>
          <p class="sl-lead" data-anim style="--i:2">Connectez-vous pour retrouver vos projets, vos tâches et votre équipe.</p>
          <div class="sl-card" data-anim style="--i:3">
            <?= $renderErrors('login') ?>
            <form method="post" action="login.php" class="stack">
              
              <label>Adresse e-mail <input type="email" name="email" value="<?= $email ?>" required autocomplete="email" placeholder="nom@exemple.com"></label>
              <label>Mot de passe <input type="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe"></label>
              <button class="btn primary" type="submit">Se connecter</button>
            </form>
            <p class="sl-switch">Pas encore de compte ? <a href="register.php" data-go="register">Créer un compte</a></p>
          </div>
        </div>
        <figure class="sl-visual sl-photo">
          <img src="assets/img/meeting.jpg" alt="Une équipe réunie autour d’une grande table pendant une présentation">
          <figcaption>
            <span class="sl-kicker">KanbanFlow · Collaboration</span>
            <strong>Les bonnes idées avancent mieux ensemble.</strong>
            <span class="sl-chips"><span>Vue Kanban</span><span>Travail d’équipe</span><span>Suivi simple</span></span>
          </figcaption>
        </figure>
      </div>
    </article>

    <!-- ============ DIAPO 3 · INSCRIPTION (corail) ============ -->
    <article class="slide slide-register <?= $start === 2 ? 'is-active' : '' ?>" data-slide="register" data-url="<?= $slides['register'] ?>" aria-label="Inscription">
      <div class="sl-inner">
        <div class="sl-copy">
          <span class="sl-kicker" data-anim style="--i:0">Rejoindre KanbanFlow</span>
          <h1 data-anim style="--i:1">Créez <em>votre espace</em></h1>
          <p class="sl-lead" data-anim style="--i:2">Quelques informations suffisent pour commencer à organiser vos projets.</p>
          <div class="sl-card" data-anim style="--i:3">
            <?= $renderErrors('register') ?>
            <form method="post" action="register.php" class="stack">
              
              <label>Nom complet <input name="name" value="<?= $old['name'] ?>" required maxlength="100" autocomplete="name" placeholder="Votre nom complet"></label>
              <label>Adresse e-mail <input type="email" name="email" value="<?= $old['email'] ?>" required autocomplete="email" placeholder="nom@exemple.com"></label>
              <div class="row">
                <label>Mot de passe <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="8 caractères min."></label>
                <label>Confirmation <input type="password" name="password2" required minlength="8" autocomplete="new-password" placeholder="Répétez-le"></label>
              </div>
              <button class="btn primary" type="submit">Créer mon compte</button>
            </form>
            <p class="sl-switch">Déjà inscrit ? <a href="login.php" data-go="login">Se connecter</a></p>
          </div>
        </div>
        <figure class="sl-visual sl-photo">
          <img src="assets/img/campaign.jpg" alt="Un bureau avec tableau de suivi, carnet de notes et ordinateur">
          <figcaption>
            <span class="sl-kicker">Un espace · Une équipe · Un objectif</span>
            <strong>Transformez vos projets en résultats.</strong>
            <span class="sl-chips"><span>Tâches organisées</span><span>Échanges centralisés</span><span>Progression visible</span></span>
          </figcaption>
        </figure>
      </div>
    </article>
  </div>

  <button class="sl-arrow sl-prev" type="button" data-prev aria-label="Page précédente"><?= sprintf($arrow, '15 18 9 12 15 6') ?></button>
  <button class="sl-arrow sl-next" type="button" data-next aria-label="Page suivante"><?= sprintf($arrow, '9 18 15 12 9 6') ?></button>
  <nav class="sl-tabs" role="tablist" aria-label="Pages">
    <button type="button" role="tab" data-go="home"     aria-selected="<?= $start === 0 ? 'true' : 'false' ?>">Accueil</button>
    <button type="button" role="tab" data-go="login"    aria-selected="<?= $start === 1 ? 'true' : 'false' ?>">Connexion</button>
    <button type="button" role="tab" data-go="register" aria-selected="<?= $start === 2 ? 'true' : 'false' ?>">Inscription</button>
  </nav>
</section>
<script src="assets/slides.js" defer></script>
</main>
<footer class="site-footer"><span>© <?= date('Y') ?> KanbanFlow</span><span>Organisez. Collaborez. Réussissez.</span></footer>
<!-- Scripts en defer : ils ne bloquent plus l'affichage ni les autres scripts. Version de lucide figée (cache navigateur long, pas de redirection @latest) ; repli sur @latest si le fichier est introuvable. -->
<script src="https://unpkg.com/lucide@0.555.0/dist/umd/lucide.min.js" defer onerror="var s=document.createElement('script');s.src='https://unpkg.com/lucide@latest';s.onload=function(){if(window.lucide){window.lucide.createIcons();}};document.head.appendChild(s);"></script>
<script src="assets/nav.js" defer></script>
<script src="assets/app.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.lucide) { window.lucide.createIcons(); } });</script>
</body>
</html>



