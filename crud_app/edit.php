<?php
// edit.php
include 'db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = (int)$_GET['id'];

// ambil data existing
$sql = "SELECT * FROM students WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$student) {
    echo "Data tidak ditemukan.";
    exit;
}

$errors = [];
if (isset($_POST['submit'])) {
    $npm = trim($_POST['npm']);
    $name = trim($_POST['name']);
    $major = trim($_POST['major']);
    $currentPhoto = $student['photo'];
    $newFileName = $currentPhoto; // default tidak berubah

    // validasi sederhana
    if ($npm === '') $errors[] = "NPM harus diisi.";
    if ($name === '') $errors[] = "Nama harus diisi.";
    if ($major === '') $errors[] = "Jurusan harus diisi.";

    // cek upload baru
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['photo'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg','image/png','image/gif'];
            if (!in_array($file['type'], $allowed)) {
                $errors[] = "Tipe file tidak diizinkan. Hanya JPG/PNG/GIF.";
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = "Ukuran file maksimal 2MB.";
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFileName = uniqid('photo_', true) . '.' . $ext;
                $target = 'uploads/' . $newFileName;
            }
        } else {
            $errors[] = "Terjadi kesalahan upload file.";
        }
    }

    if (empty($errors)) {
        // jika ada file baru, pindahkan dan hapus file lama jika ada
        if (isset($file) && isset($target)) {
            if (!move_uploaded_file($file['tmp_name'], $target)) {
                $errors[] = "Gagal menyimpan file baru.";
            } else {
                if (!empty($currentPhoto) && file_exists('uploads/'.$currentPhoto)) {
                    @unlink('uploads/'.$currentPhoto);
                }
            }
        }

        // update database
        $sql = "UPDATE students SET npm = ?, name = ?, major = ?, photo = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssssi", $npm, $name, $major, $newFileName, $id);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: index.php");
            exit;
        } else {
            $errors[] = "Database error: " . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Edit Mahasiswa</title></head>
<body>
  <h2>Edit Mahasiswa</h2>

  <?php if (!empty($errors)): ?>
    <div style="color:red;">
      <ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    NPM: <input type="text" name="npm" value="<?php echo isset($npm)?htmlspecialchars($npm):htmlspecialchars($student['npm']); ?>"><br><br>
    Nama: <input type="text" name="name" value="<?php echo isset($name)?htmlspecialchars($name):htmlspecialchars($student['name']); ?>"><br><br>
    Jurusan: <input type="text" name="major" value="<?php echo isset($major)?htmlspecialchars($major):htmlspecialchars($student['major']); ?>"><br><br>

    Foto saat ini:
    <?php if (!empty($student['photo']) && file_exists('uploads/'.$student['photo'])): ?>
      <div><img src="uploads/<?php echo rawurlencode($student['photo']); ?>" style="max-width:120px;"></div>
    <?php else: ?>
      <div>-</div>
    <?php endif; ?>
    <br>
    Ganti Foto (opsional): <input type="file" name="photo"><br><br>

    <button type="submit" name="submit">Simpan Perubahan</button>
    <a href="index.php" style="margin-left:10px;">Batal</a>
  </form>
</body>
</html>
