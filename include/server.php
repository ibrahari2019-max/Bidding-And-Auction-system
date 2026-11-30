<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_connection.php';

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_money($val)
{
    return number_format((float)$val, 2, '.', ',');
}

function format_whole($val)
{
    return number_format((float)$val, 0, '.', ',');
}

function format_month_year($datetime_str)
{
    if (empty($datetime_str)) {
        return '';
    }
    $ts = strtotime($datetime_str);
    return $ts ? date('F Y', $ts) : '';
}

function get_current_user_row($conn)
{
    if (empty($_SESSION['user_email'])) {
        return null;
    }
    $stmt = mysqli_prepare($conn, 'SELECT id, fullname, email, phone, username FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $_SESSION['user_email']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function get_current_admin_row($conn)
{
    if (empty($_SESSION['admin_email'])) {
        return null;
    }
    $stmt = mysqli_prepare($conn, 'SELECT id, username, email, password, ppic FROM admin WHERE LOWER(email) = LOWER(?) LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $_SESSION['admin_email']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $admin = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $admin ?: null;
}

function require_admin_session($conn)
{
    $admin = get_current_admin_row($conn);
    if (!$admin) {
        unset($_SESSION['admin_email']);
        header('Location: login.php');
        exit;
    }
    return $admin;
}

function get_highest_bid_for_product($conn, $product_id)
{
    $stmt = mysqli_prepare($conn, 'SELECT * FROM bids WHERE product_id = ? ORDER BY bid_price DESC, id DESC LIMIT 1');
    if (!$stmt) {
        return null;
    }
    $pid = (int)$product_id;
    mysqli_stmt_bind_param($stmt, 'i', $pid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ?: null;
}
