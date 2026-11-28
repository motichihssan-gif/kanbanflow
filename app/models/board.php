<?php
function columns_for_project($projectId)
{
    return db_all('SELECT c.*, (SELECT COUNT(*) FROM tasks t WHERE t.column_id = c.id) AS task_count
                   FROM project_columns c WHERE c.project_id = ? ORDER BY c.position, c.id', [$projectId]);
}
function column_find($columnId, $projectId)
{
    return db_one('SELECT * FROM project_columns WHERE id = ? AND project_id = ?', [$columnId, $projectId]);
}
function column_create($projectId, $name, $isDone)
{
    $pos = (db_one('SELECT COALESCE(MAX(position), -1) + 1 AS p FROM project_columns WHERE project_id = ?', [$projectId])['p']);
    db_exec('INSERT INTO project_columns (project_id, name, position, is_done) VALUES (?, ?, ?, ?)',
        [$projectId, $name, $pos, $isDone]);
}
function column_update($columnId, $projectId, $name, $isDone)
{
    db_exec('UPDATE project_columns SET name = ?, is_done = ? WHERE id = ? AND project_id = ?',
        [$name, $isDone, $columnId, $projectId]);
}
/** Déplace une colonne vers la gauche (-1) ou la droite (+1) en échangeant les positions. */
function column_shift($columnId, $projectId, $dir)
{
    $cols = columns_for_project($projectId);
    $ids = [];
    $position = -1;
    foreach ($cols as $index => $column) {
        $ids[] = $column['id'];
        if ($column['id'] == $columnId) {
            $position = $index;
        }
    }

    $nextPosition = $position + $dir;
    if ($position < 0 || $nextPosition < 0 || $nextPosition >= count($ids)) {
        return;
    }

    $temporaryId = $ids[$position];
    $ids[$position] = $ids[$nextPosition];
    $ids[$nextPosition] = $temporaryId;

    for ($i = 0; $i < count($ids); $i++) {
        db_exec('UPDATE project_columns SET position = ? WHERE id = ?', [$i, $ids[$i]]);
    }
}
