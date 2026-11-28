<?php
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'success', 'msg' => 'Vous êtes déconnecté.'];
}
header('Location: login.php');
exit;
