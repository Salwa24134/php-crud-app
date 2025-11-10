<?php
// add.php
include 'db.php';

$errors = [];
if (isset($_POST['submit'])) {
    $npm = trim($_POST['npm']);
    $name = trim($_POST['name']);
    $major = trim($_POST['major']);

    // Validasi sederhana
    if ($npm === '') $errors[] = "NPM harus diisi.";
    if ($name === '') $errors[] = "Nama harus diisi.";
    if ($major === '') $errors[] = "Jurusan harus diisi.";

    // Proses foto (opsional tapi kita wajibkan di contoh)
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['photo'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg','image/png','image/gif'];
            if (!in_array($file['type'], $allowed)) {
                $errors[] = "Tipe file tidak diizinkan. Hanya JPG/PNG/GIF.";
            } elseif ($file['size'] > 2 * 1024 * 1024) { // 2MB limit
                $errors[] = "Ukuran file maksimal 2MB.";
            } else {
                // buat nama file unik
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newFileName = uniqid('photo_', true) . '.' . $ext;
                $target = 'uploads/' . $newFileName;
            }
        } else {
            $errors[] = "Terjadi kesalahan upload file.";
        }
    } else {
        $newFileName = null; // tidak ada file diupload
    }

    if (empty($errors)) {
        // Jika ada file, pindahkan
        if (!empty($newFileName)) {
            if (!move_uploaded_file($file['tmp_name'], $target)) {
                $errors[] = "Gagal menyimpan file.";
            }
        }

        // Insert ke database menggunakan prepared stmt
        $sql = "INSERT INTO students (npm, name, major, photo) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $npm, $name, $major, $newFileName);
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
<head><meta charset="utf-8"><title>Tambah Mahasiswa</title></head>
<body>
  <h2>Tambah Mahasiswa</h2>

  <?php if (!empty($errors)): ?>
    <div style="color:red;">
      <ul>
        <?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    NPM: <input type="text" name="npm" value="<?php echo isset($npm)?htmlspecialchars($npm):''; ?>"><br><br>
    Nama: <input type="text" name="name" value="<?php echo isset($name)?htmlspecialchars($name):''; ?>"><br><br>
    Jurusan: <input type="text" name="major" value="<?php echo isset($major)?htmlspecialchars($major):''; ?>"><br><br>
    Foto (JPG/PNG, max 2MB): <input type="file" name="photo"><br><br>
    <button type="submit" name="submit">Simpan</button>
    <a href="index.php" style="margin-left:10px;">Batal</a>
  </form>
</body>
</html>
