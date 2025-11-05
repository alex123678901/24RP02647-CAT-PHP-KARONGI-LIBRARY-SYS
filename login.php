<?php
require_once __DIR__ . '/includes/db.php';
start_session_once();
$conn = db_connect();
$errors = [];

if (is_post()) {
    $email = clean_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $selected_role = clean_input($_POST['role'] ?? '');

    if ($email === '' || $password === '' || $selected_role === '') {
        $errors[] = 'All fields are required.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT id, username, email, password_hash, role, student_id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($selected_role !== $user['role']) {
                $errors[] = 'Role mismatch. Please select the correct role.';
            } else {
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'student_id' => $user['student_id']
                ];
                if ($user['role'] === 'admin') {
                    header('Location: /KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php');
                } else {
                    header('Location: /KARONGI%20LIBRARY%2024RP02647/student/dashboard.php');
                }
                exit;
            }
        } else {
            $errors[] = 'Wrong email or password.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card">
      <div class="card-body">
        <h4 class="card-title mb-3">Login</h4>
        <?php if ($errors): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <form method="post" novalidate class="needs-validation">
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="">Select role</option>
              <option value="student" <?php echo (($_POST['role'] ?? '')==='student'?'selected':''); ?>>Student</option>
              <option value="admin" <?php echo (($_POST['role'] ?? '')==='admin'?'selected':''); ?>>Admin</option>
            </select>
          </div>
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">Login</button>
            <a href="register.php" class="btn btn-link">Create account</a>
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
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
