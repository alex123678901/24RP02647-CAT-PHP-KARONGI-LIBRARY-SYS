<?php
start_session_once();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RP Karongi Library</title>
  <link rel="stylesheet" href="/KARONGI%20LIBRARY%2024RP02647/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="/KARONGI%20LIBRARY%2024RP02647/assets/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="/KARONGI%20LIBRARY%2024RP02647/index.php">Karongi Library</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/KARONGI%20LIBRARY%2024RP02647/index.php">Home</a></li>
        <?php if (empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="/KARONGI%20LIBRARY%2024RP02647/register.php">Register</a></li>
          <li class="nav-item"><a class="nav-link" href="/KARONGI%20LIBRARY%2024RP02647/login.php">Login</a></li>
        <?php endif; ?>
        <?php $booksHref = (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'admin')
              ? '/KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php'
              : '/KARONGI%20LIBRARY%2024RP02647/student/dashboard.php'; ?>
        <li class="nav-item"><a class="nav-link" href="<?php echo $booksHref; ?>">Books</a></li>
        <?php if (empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if (!empty($_SESSION['user'])): ?>
          <li class="nav-item"><span class="navbar-text me-2">Hello, <?php echo htmlspecialchars($_SESSION['user']['username']); ?></span></li>
          <?php if ($_SESSION['user']['role'] === 'admin'): ?>
            <li class="nav-item"><a class="btn btn-warning btn-sm me-2" href="/KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php">Admin</a></li>
          <?php else: ?>
            <li class="nav-item"><a class="btn btn-light btn-sm me-2" href="/KARONGI%20LIBRARY%2024RP02647/student/dashboard.php">Dashboard</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="/KARONGI%20LIBRARY%2024RP02647/logout.php">Logout</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container py-4">
