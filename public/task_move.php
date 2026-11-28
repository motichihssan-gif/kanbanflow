<?php
// Endpoint AJAX appelé par le glisser-déposer du tableau Kanban.
session_start();
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/models/user.php';
require __DIR__ . '/../app/models/project.php';
require __DIR__ . '/../app/models/board.php';
require __DIR__ . '/../app/models/task.php';
require __DIR__ . '/../app/models/comment.php';
require __DIR__ . '/../app/models/notification.php';
header('Content-Type: application/json; charset=utf-8');

function json_out($code, $data) { http_response_code($code); echo json_encode($data); exit; }

if (!($_SERVER['REQUEST_METHOD'] === 'POST')) { json_out(405, ['ok' => false, 'error' => 'POST requis']); }
if (!isset($_SESSION['user_id'])) { json_out(401, ['ok' => false, 'error' => 'Non connecté']); }
$user = user_find($_SESSION['user_id']);
if ($user === null) { json_out(401, ['ok' => false, 'error' => 'Session invalide']); }


$task = task_find($_POST['task_id']);
if ($task === null) { json_out(404, ['ok' => false, 'error' => 'Tâche introuvable']); }
if (project_find_for_user($task['project_id'], $user['id']) === null) {
    json_out(403, ['ok' => false, 'error' => 'Accès refusé']);
}
if (column_find($_POST['column_id'], $task['project_id']) === null) {
    json_out(422, ['ok' => false, 'error' => 'Colonne invalide']);
}
task_move($task['id'], $_POST['column_id']);
json_out(200, ['ok' => true]);
