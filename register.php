<?php
require_once __DIR__ . '/includes/db.php';
start_session_once();
$conn = db_connect();
$errors = [];
$success = '';

if (is_post()) {
    $username = clean_input($_POST['username'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $student_id = clean_input($_POST['student_id'] ?? '');
    $role = clean_input($_POST['role'] ?? 'student');

    if ($role === 'admin') {
        $student_id = 'ADMIN';
    }

    if ($username === '' || $email === '' || $password === '' || $role === '' || ($role !== 'admin' && $student_id === '')) {
        $errors[] = 'All fields are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
    if (!in_array($role, ['admin','student'], true)) {
        $errors[] = 'Invalid role.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->bind_param('ss', $email, $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'User with that email or username already exists.';
        }
        $stmt->close();
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, student_id, role) VALUES (?,?,?,?,?)');
        $stmt->bind_param('sssss', $username, $email, $hash, $student_id, $role);
        if ($stmt->execute()) {
            $success = 'Registration successful. You can now login.';
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
        $stmt->close();
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title mb-3">Create an account</h4>
        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php elseif ($success): ?>
          <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <form method="post" novalidate class="needs-validation">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <div class="mb-3" id="studentIdGroup">
            <label class="form-label">Student ID</label>
            <input type="text" name="student_id" class="form-control" required value="<?php echo htmlspecialchars($_POST['student_id'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="student" <?php echo (($_POST['role'] ?? '')==='student'?'selected':''); ?>>Student</option>
              <option value="admin" <?php echo (($_POST['role'] ?? '')==='admin'?'selected':''); ?>>Admin</option>
            </select>
          </div>
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">Register</button>
            <a href="login.php" class="btn btn-link">Already have an account? Login</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(() => {
  'use strict'
  const forms = document.querySelectorAll('.needs-validation')
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})()
// Toggle Student ID visibility for admin role
const roleSelect = document.querySelector('select[name="role"]');
const studentIdGroup = document.getElementById('studentIdGroup');
const studentIdInput = studentIdGroup.querySelector('input[name="student_id"]');
function toggleStudentId(){
  if (roleSelect.value === 'admin') {
    studentIdGroup.style.display = 'none';
    studentIdInput.removeAttribute('required');
    studentIdInput.value = '';
  } else {
    studentIdGroup.style.display = '';
    studentIdInput.setAttribute('required','required');
  }
}
roleSelect.addEventListener('change', toggleStudentId);
toggleStudentId();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
