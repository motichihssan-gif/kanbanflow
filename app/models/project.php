<?php
function project_create($d, $ownerId)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $description = null;
        if ($d['description'] !== '') { $description = $d['description']; }
        $startDate = null;
        if ($d['start_date'] !== '') { $startDate = $d['start_date']; }
        $endDate = null;
        if ($d['end_date'] !== '') { $endDate = $d['end_date']; }
        db_exec('INSERT INTO projects (name, description, start_date, end_date, owner_id) VALUES (?, ?, ?, ?, ?)',
            [$d['name'], $description, $startDate, $endDate, $ownerId]);
        $id = $pdo->lastInsertId();
        db_exec("INSERT INTO project_user (project_id, user_id, role) VALUES (?, ?, 'admin')", [$id, $ownerId]);
        // Colonnes par défaut
        foreach ([['À faire', 0], ['En cours', 0], ['En test', 0], ['Terminé', 1]] as $pos => $c) {
            db_exec('INSERT INTO project_columns (project_id, name, position, is_done) VALUES (?, ?, ?, ?)',
                [$id, $c[0], $pos, $c[1]]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Retourne le projet avec le rôle de l'utilisateur, ou null s'il n'en est pas membre. */
function project_find_for_user($projectId, $userId)
{
    return db_one('SELECT p.*, pu.role
                   FROM projects p
                   JOIN project_user pu ON pu.project_id = p.id AND pu.user_id = ?
                   WHERE p.id = ?', [$userId, $projectId]);
}

function projects_for_user($userId)
{
    return db_all('SELECT p.*, pu.role,
                     (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
                     (SELECT COUNT(*) FROM tasks t JOIN project_columns c ON c.id = t.column_id
                       WHERE t.project_id = p.id AND c.is_done = 1) AS done_tasks,
                     (SELECT COUNT(*) FROM project_user x WHERE x.project_id = p.id) AS members_count
                   FROM projects p
                   JOIN project_user pu ON pu.project_id = p.id AND pu.user_id = ?
                   ORDER BY p.created_at DESC', [$userId]);
}

function project_members($projectId)
{
    return db_all('SELECT u.id, u.name, u.email, pu.role
                   FROM project_user pu JOIN users u ON u.id = pu.user_id
                   WHERE pu.project_id = ? ORDER BY pu.role, u.name', [$projectId]);
}
function project_is_member($projectId, $userId)
{
    return db_one('SELECT 1 AS ok FROM project_user WHERE project_id = ? AND user_id = ?', [$projectId, $userId]) !== null;
}
function project_add_member($projectId, $userId)
{
    db_exec("INSERT IGNORE INTO project_user (project_id, user_id, role) VALUES (?, ?, 'member')", [$projectId, $userId]);
}
function project_remove_member($projectId, $userId)
{
    db_exec("DELETE FROM project_user WHERE project_id = ? AND user_id = ? AND role <> 'admin'", [$projectId, $userId]);
    db_exec('UPDATE tasks SET assigned_to = NULL WHERE project_id = ? AND assigned_to = ?', [$projectId, $userId]);
}

/** Indicateurs de suivi : progression, retards, répartition. */
function project_stats($projectId)
{
    $row = db_one('SELECT COUNT(*) AS total,
                     COALESCE(SUM(c.is_done = 1), 0) AS done,
                     COALESCE(SUM(c.is_done = 0 AND t.deadline IS NOT NULL AND t.deadline < CURDATE()), 0) AS late
                   FROM tasks t JOIN project_columns c ON c.id = t.column_id
                   WHERE t.project_id = ?', [$projectId]);
    $total = $row['total'];
    return [
        'total'   => $total,
        'done'    => $row['done'],
        'late'    => $row['late'],
        'percent' => $total > 0 ? round($row['done'] * 100 / $total) : 0,
        'by_priority' => db_all('SELECT priority, COUNT(*) AS n FROM tasks WHERE project_id = ? GROUP BY priority', [$projectId]),
    ];
}
