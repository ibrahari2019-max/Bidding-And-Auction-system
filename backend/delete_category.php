<?php
require_once __DIR__ . '/../include/server.php';

require_admin_session($conn);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: categories.php?msg=notfound');
    exit;
}

$del = mysqli_prepare($conn, 'DELETE FROM categories WHERE id = ?');
mysqli_stmt_bind_param($del, 'i', $id);
mysqli_stmt_execute($del);
$affected = mysqli_stmt_affected_rows($del);
mysqli_stmt_close($del);

header('Location: categories.php?msg=' . ($affected > 0 ? 'deleted' : 'notfound'));
exit;
