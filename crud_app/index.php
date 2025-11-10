<?php
// index.php
include 'db.php';

// Ambil parameter pencarian dan halaman
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$limit = 5;
$start = ($page - 1) * $limit;

// Hitung total record (gunakan LIKE untuk search)
$search_param = "%" . $search . "%";
$count_sql = "SELECT COUNT(*) AS total FROM students WHERE name LIKE ? OR npm LIKE ? OR major LIKE ?";
$stmt = mysqli_prepare($conn, $count_sql);
mysqli_stmt_bind_param($stmt, "sss", $search_param, $search_param, $search_param);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $total);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$pages = ($total > 0) ? ceil($total / $limit) : 1;

// Ambil data sesuai halaman
$sql = "SELECT * FROM students WHERE name LIKE ? OR npm LIKE ? OR major LIKE ? ORDER BY created_at DESC LIMIT ?, ?";
$stmt = mysqli_prepare($conn, $sql);
// bind params: s s s i i
mysqli_stmt_bind_param($stmt, "sssii", $search_param, $search_param, $search_param, $start, $limit);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Daftar Mahasiswa</title>
  <style>
    table {border-collapse: collapse; width:100%;}
    th, td {border:1px solid #ccc; padding:8px; text-align:left;}
    img {max-width:80px; max-height:80px;}
    .pagination a {margin:0 4px; text-decoration:none;}
  </style>
</head>
<body>
  <h2>Daftar Mahasiswa</h2>

  <form method="GET" style="margin-bottom:10px;">
    <input type="text" name="search" placeholder="Cari nama / npm / jurusan..." value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit">Cari</button>
    <a href="add.php" style="margin-left:10px;">+ Tambah Mahasiswa</a>
  </form>

  <table>
    <tr>
      <th>ID</th>
      <th>NPM</th>
      <th>Nama</th>
      <th>Jurusan</th>
      <th>Foto</th>
      <th>Aksi</th>
    </tr>

    <?php if (mysqli_num_rows($result) > 0): ?>
      <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
          <td><?php echo $row['id']; ?></td>
          <td><?php echo htmlspecialchars($row['npm']); ?></td>
          <td><?php echo htmlspecialchars($row['name']); ?></td>
          <td><?php echo htmlspecialchars($row['major']); ?></td>
          <td>
            <?php if (!empty($row['photo']) && file_exists('uploads/'.$row['photo'])): ?>
              <img src="uploads/<?php echo rawurlencode($row['photo']); ?>" alt="foto">
            <?php else: ?>
              -
            <?php endif; ?>
          </td>
          <td>
            <a href="edit.php?id=<?php echo $row['id']; ?>">Edit</a> |
            <a href="delete.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Hapus data ini?');">Hapus</a>
          </td>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="6">Data tidak ditemukan.</td></tr>
    <?php endif; ?>
  </table>

  <div class="pagination" style="margin-top:12px;">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <?php if ($i == $page): ?>
        <strong><?php echo $i; ?></strong>
      <?php else: ?>
        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
