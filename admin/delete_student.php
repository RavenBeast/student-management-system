<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: students.php"); exit;
}

$id   = intval($_GET['id']);
$stmt = mysqli_prepare($conn, "SELECT profile_image FROM students WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($data) {
    if (!empty($data['profile_image'])) {
        $file = "../uploads/" . $data['profile_image'];
        if (file_exists($file)) unlink($file);
    }
    $del = mysqli_prepare($conn, "DELETE FROM students WHERE id=?");
    mysqli_stmt_bind_param($del, "i", $id);
    mysqli_stmt_execute($del);
}

header("Location: students.php");
exit;
