<?php
require_once __DIR__ . '/includes/db.php';
include __DIR__ . '/includes/header.php';
?>
<?php if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'student'): ?>
  <div class="row g-4 align-items-center">
    <div class="col-12">
      <h1 class="display-5 fw-bold">Welcome to RP Karongi Library</h1>
    </div>
  </div>
<?php else: ?>
  <div class="row g-4 align-items-center">
    <div class="col-md-6">
      <h1 class="display-5 fw-bold">Welcome to RP Karongi Library</h1>
      <p class="lead">Register, login, browse books, and borrow seamlessly.</p>
      <a href="register.php" class="btn btn-primary me-2">Get Started</a>
      <a href="login.php" class="btn btn-outline-primary">Login</a>
    </div>
    <div class="col-md-6">
      <div class="card card-hover">
        <div class="card-body">
          <h5 class="card-title">Available Services</h5>
          <ul class="mb-0">
            <li>User Registration & Secure Login</li>
            <li>Book Management (Admin CRUD)</li>
            <li>Borrow Books and Track Returns</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  <section id="contact" class="mt-5">
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Contact Us</h5>
        <p>Email: info@karongilibrary.rp | Phone: 0791841973</p>
      </div>
    </div>
  </section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
