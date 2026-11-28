<?php
function comments_for_task($taskId)
{
    return db_all('SELECT c.*, u.name AS author FROM comments c JOIN users u ON u.id = c.user_id
                   WHERE c.task_id = ? ORDER BY c.created_at, c.id', [$taskId]);
}
function comment_add($taskId, $userId, $content)
{
    db_exec('INSERT INTO comments (task_id, user_id, content) VALUES (?, ?, ?)', [$taskId, $userId, $content]);
}
