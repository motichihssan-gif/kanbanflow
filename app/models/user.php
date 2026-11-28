<?php
function user_find($id)
{
    return db_one('SELECT id, name, email, avatar_path, created_at FROM users WHERE id = ?', [$id]);
}
function user_find_by_email($email)
{
    return db_one('SELECT * FROM users WHERE email = ?', [$email]);
}
function user_create($name, $email, $password)
{
    db_exec('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
        [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    return db()->lastInsertId();
}
function user_update($id, $name, $email)
{
    db_exec('UPDATE users SET name = ?, email = ? WHERE id = ?', [$name, $email, $id]);
}
function user_update_password($id, $password)
{
    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
}
function user_password_ok($id, $password)
{
    $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$id]);
    return $row !== null && password_verify($password, $row['password_hash']);
}
/** Utilisateurs inscrits qui ne participent pas encore au projet (pour la sélection). */
function users_not_in_project($projectId)
{
    return db_all('SELECT id, name, email FROM users
                   WHERE id NOT IN (SELECT user_id FROM project_user WHERE project_id = ?)
                   ORDER BY name', [$projectId]);
}
