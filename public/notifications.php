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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: projects.php');
    exit;
}

$action = $_POST['action'];
if ($action === 'read_all') { notifications_mark_all_read($user['id']); }
elseif ($action === 'read' || $action === 'open') {
    $notice = db_one('SELECT link FROM notifications WHERE id = ? AND user_id = ?', [$_POST['id'], $user['id']]);
    notification_mark_read($_POST['id'], $user['id']);
    if ($action === 'open' && $notice && !empty($notice['link'])) {
        header('Location: ' . $notice['link']);
        exit;
    }
}
header('Location: projects.php');
exit;
