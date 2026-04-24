<?php
// --- DB Setup ---
$host = 'localhost';
$dbname = 'student_system';
$username = 'root';
$password = '';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create table if not exists
    $db->exec("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL,
        course VARCHAR(255) NOT NULL,
        attendance INT DEFAULT 0
    )");
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// --- CRUD Handlers ---
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$msg = '';

if ($action === 'add') {
    $name   = trim($_POST['name']);
    $email  = trim($_POST['email']);
    $course = trim($_POST['course']);
    if ($name && $email && $course) {
        $stmt = $db->prepare("INSERT INTO students (name, email, course) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $course]);
        $msg = 'Student added.';
    }
}

if ($action === 'delete') {
    $id = (int)$_GET['id'];
    $db->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
    $msg = 'Student deleted.';
}

if ($action === 'edit') {
    $id     = (int)$_POST['id'];
    $name   = trim($_POST['name']);
    $email  = trim($_POST['email']);
    $course = trim($_POST['course']);
    $att    = (int)$_POST['attendance'];
    if ($name && $email && $course) {
        $stmt = $db->prepare("UPDATE students SET name=?, email=?, course=?, attendance=? WHERE id=?");
        $stmt->execute([$name, $email, $course, $att, $id]);
        $msg = 'Student updated.';
    }
}

if ($action === 'mark') {
    $id = (int)$_GET['id'];
    $db->prepare("UPDATE students SET attendance = attendance + 1 WHERE id = ?")->execute([$id]);
    $msg = 'Attendance marked.';
}

// Fetch edit target
$editStudent = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $editStudent = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch all students
$students = $db->query("SELECT * FROM students ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Attendance System</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', sans-serif; background: #f0f4f8; color: #333; }
  header { background: #2563eb; color: #fff; padding: 1rem 2rem; }
  header h1 { font-size: 1.4rem; }
  .container { max-width: 960px; margin: 2rem auto; padding: 0 1rem; }
  .card { background: #fff; border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 1px 4px rgba(0,0,0,.1); }
  .card h2 { margin-bottom: 1rem; font-size: 1.1rem; color: #2563eb; }
  .form-row { display: flex; gap: 1rem; flex-wrap: wrap; }
  .form-row input { flex: 1; min-width: 160px; padding: .5rem .75rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: .95rem; }
  .form-row input:focus { outline: none; border-color: #2563eb; }
  .btn { padding: .5rem 1.1rem; border: none; border-radius: 6px; cursor: pointer; font-size: .9rem; }
  .btn-primary { background: #2563eb; color: #fff; }
  .btn-primary:hover { background: #1d4ed8; }
  .btn-success { background: #16a34a; color: #fff; }
  .btn-success:hover { background: #15803d; }
  .btn-warning { background: #d97706; color: #fff; }
  .btn-warning:hover { background: #b45309; }
  .btn-danger  { background: #dc2626; color: #fff; }
  .btn-danger:hover  { background: #b91c1c; }
  .msg { background: #dcfce7; color: #166534; padding: .6rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: .9rem; }
  table { width: 100%; border-collapse: collapse; font-size: .9rem; }
  th { background: #eff6ff; text-align: left; padding: .6rem .8rem; border-bottom: 2px solid #bfdbfe; }
  td { padding: .6rem .8rem; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
  tr:hover td { background: #f9fafb; }
  .badge { display: inline-block; padding: .2rem .6rem; border-radius: 999px; font-size: .8rem; background: #dbeafe; color: #1e40af; }
  .actions { display: flex; gap: .4rem; }
  @media(max-width:600px){ .form-row { flex-direction: column; } }
</style>
</head>
<body>
<header><h1>Student Registration &amp; Attendance System</h1></header>
<div class="container">

<?php if ($msg): ?>
  <div class="msg"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Add / Edit Form -->
<div class="card">
  <h2><?= $editStudent ? 'Edit Student' : 'Register Student' ?></h2>
  <form method="POST" action="index.php">
    <input type="hidden" name="action" value="<?= $editStudent ? 'edit' : 'add' ?>">
    <?php if ($editStudent): ?>
      <input type="hidden" name="id" value="<?= $editStudent['id'] ?>">
      <input type="hidden" name="attendance" value="<?= $editStudent['attendance'] ?>">
    <?php endif; ?>
    <div class="form-row" style="margin-bottom:.8rem">
      <input type="text"  name="name"   placeholder="Full Name"   required value="<?= htmlspecialchars($editStudent['name']   ?? '') ?>">
      <input type="email" name="email"  placeholder="Email"        required value="<?= htmlspecialchars($editStudent['email']  ?? '') ?>">
      <input type="text"  name="course" placeholder="Course"       required value="<?= htmlspecialchars($editStudent['course'] ?? '') ?>">
    </div>
    <button type="submit" class="btn btn-primary"><?= $editStudent ? 'Update' : 'Add Student' ?></button>
    <?php if ($editStudent): ?>
      <a href="index.php" class="btn btn-warning" style="text-decoration:none;margin-left:.5rem">Cancel</a>
    <?php endif; ?>
  </form>
</div>

<!-- Students Table -->
<div class="card">
  <h2>Students (<?= count($students) ?>)</h2>
  <?php if (empty($students)): ?>
    <p style="color:#6b7280">No students registered yet.</p>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>#</th><th>Name</th><th>Email</th><th>Course</th><th>Attendance</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td><?= $s['id'] ?></td>
        <td><?= htmlspecialchars($s['name']) ?></td>
        <td><?= htmlspecialchars($s['email']) ?></td>
        <td><?= htmlspecialchars($s['course']) ?></td>
        <td><span class="badge"><?= $s['attendance'] ?> sessions</span></td>
        <td>
          <div class="actions">
            <a href="index.php?action=mark&id=<?= $s['id'] ?>"   class="btn btn-success">Mark</a>
            <a href="index.php?edit=<?= $s['id'] ?>"             class="btn btn-warning">Edit</a>
            <a href="index.php?action=delete&id=<?= $s['id'] ?>" class="btn btn-danger"
               onclick="return confirm('Delete this student?')">Delete</a>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

</div>
</body>
</html>
