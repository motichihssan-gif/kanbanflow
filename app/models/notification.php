<?php
function notification_create($userId, $title, $message, $link = '')
{
    $notificationLink = null;
    if ($link !== '') { $notificationLink = $link; }
    db_exec('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)', [$userId, $title, $message, $notificationLink]);
}
function notifications_for_user($userId, $limit = 8)
{
    return db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(20, $limit)), [$userId]);
}
function notifications_unread_count($userId)
{
    $row = db_one('SELECT COUNT(*) AS n FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    if ($row === null) {
        return 0;
    }
    return $row['n'];
}
function notification_mark_read($notificationId, $userId)
{
    db_exec('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$notificationId, $userId]);
}
function notifications_mark_all_read($userId)
{
    db_exec('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
}
/** En-tête du site : dernières notifications + nombre de non lues en UNE requête (au lieu de deux sur chaque page). */
function notifications_header($userId, $limit = 6)
{
    $rows = db_all('SELECT n.*, (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) AS unread_total
                    FROM notifications n WHERE n.user_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT ' . max(1, min(20, $limit)),
                   [$userId, $userId]);
    return ['items' => $rows, 'unread' => $rows ? $rows[0]['unread_total'] : 0];
}
