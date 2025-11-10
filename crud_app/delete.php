<?php
// delete.php
include 'db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = (int)$_GET['id'];

// ambil nama file untuk dihapus
$sql = "SELECT photo FROM students WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $photo);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// hapus record
$del = mysqli_prepare($conn, "DELETE FROM students WHERE id = ?");
mysqli_stmt_bind_param($del, "i", $id);
if (mysqli_stmt_execute($del)) {
    // hapus file fisik jika ada
    if (!empty($photo) && file_exists('uploads/'.$photo)) {
        @unlink('uploads/'.$photo);
    }
}
mysqli_stmt_close($del);

header("Location: index.php");
exit;
?>
