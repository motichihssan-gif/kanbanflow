<?php
function tasks_for_project($projectId)
{
    // La description n'est pas affichée sur le tableau : inutile de la transférer pour chaque carte.
    return db_all('SELECT t.id, t.project_id, t.column_id, t.title, t.deadline, t.priority, t.assigned_to, t.created_by, t.position,
                     u.name AS assignee_name, c.is_done,
                     (SELECT COUNT(*) FROM comments cm WHERE cm.task_id = t.id) AS comments_count
                   FROM tasks t
                   JOIN project_columns c ON c.id = t.column_id
                   LEFT JOIN users u ON u.id = t.assigned_to
                   WHERE t.project_id = ?
                   ORDER BY t.position, t.id', [$projectId]);
}
function task_find($taskId)
{
    return db_one('SELECT t.*, u.name AS assignee_name, c.name AS column_name, c.is_done
                   FROM tasks t
                   JOIN project_columns c ON c.id = t.column_id
                   LEFT JOIN users u ON u.id = t.assigned_to
                   WHERE t.id = ?', [$taskId]);
}
function task_create($d, $creatorId)
{
    $position = db_one('SELECT COALESCE(MAX(position), -1) + 1 AS p FROM tasks WHERE column_id = ?', [$d['column_id']]);
    $description = null;
    if ($d['description'] !== '') { $description = $d['description']; }
    $deadline = null;
    if ($d['deadline'] !== '') { $deadline = $d['deadline']; }
    $assignedTo = null;
    if ($d['assigned_to'] !== '') { $assignedTo = $d['assigned_to']; }
    db_exec('INSERT INTO tasks (project_id, column_id, title, description, deadline, priority, assigned_to, created_by, position)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$d['project_id'], $d['column_id'], $d['title'], $description, $deadline,
         $d['priority'], $assignedTo, $creatorId, $position['p']]);
    return db()->lastInsertId();
}
function task_update($taskId, $d)
{
    $description = null;
    if ($d['description'] !== '') { $description = $d['description']; }
    $deadline = null;
    if ($d['deadline'] !== '') { $deadline = $d['deadline']; }
    $assignedTo = null;
    if ($d['assigned_to'] !== '') { $assignedTo = $d['assigned_to']; }
    db_exec('UPDATE tasks SET title = ?, description = ?, deadline = ?, priority = ?, assigned_to = ?, column_id = ? WHERE id = ?',
        [$d['title'], $description, $deadline, $d['priority'], $assignedTo, $d['column_id'], $taskId]);
}
/** Déplace une tâche à la fin d'une autre colonne du même projet. */
function task_move($taskId, $columnId)
{
    $pos = (db_one('SELECT COALESCE(MAX(position), -1) + 1 AS p FROM tasks WHERE column_id = ?', [$columnId])['p']);
    db_exec('UPDATE tasks SET column_id = ?, position = ? WHERE id = ?', [$columnId, $pos, $taskId]);
}
function task_delete($taskId)
{
    db_exec('DELETE FROM tasks WHERE id = ?', [$taskId]);
}
function task_is_late($t)
{
    return !empty($t['deadline']) && !$t['is_done'] && $t['deadline'] < date('Y-m-d');
}


/** Tâches personnelles d'un membre dans un projet, avec le nom de la colonne. */
function tasks_assigned_to_member($projectId, $userId)
{
    return db_all('SELECT t.id, t.title, t.deadline, t.priority, c.name AS column_name, c.is_done
                   FROM tasks t
                   JOIN project_columns c ON c.id = t.column_id
                   WHERE t.project_id = ? AND t.assigned_to = ?
                   ORDER BY c.is_done ASC, (t.deadline IS NULL) ASC, t.deadline ASC, t.id DESC',
                  [$projectId, $userId]);
}
