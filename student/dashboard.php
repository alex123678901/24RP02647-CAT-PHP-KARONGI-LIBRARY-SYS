<?php
require_once __DIR__ . '/../includes/db.php';
require_login('student');
$conn = db_connect();
$user = $_SESSION['user'];

// Borrow handler (POST)
if (is_post() && isset($_POST['borrow_book_id'])) {
    $bookId = intval($_POST['borrow_book_id']);
    // Check availability
    $stmt = $conn->prepare('SELECT availability_status FROM books WHERE book_id=?');
    $stmt->bind_param('i', $bookId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res && $res['availability_status'] === 'available') {
        // Begin transaction
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('INSERT INTO borrowed_books (user_id, book_id, borrow_date) VALUES (?,?, NOW())');
            $stmt->bind_param('ii', $user['id'], $bookId);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('UPDATE books SET availability_status="unavailable" WHERE book_id=?');
            $stmt->bind_param('i', $bookId);
            $stmt->execute();
            $stmt->close();
            $conn->commit();
            header('Location: /KARONGI%20LIBRARY%2024RP02647/student/dashboard.php');
            exit;
        } catch (Exception $e) {
            $conn->rollback();
        }
    }
}

$search = clean_input($_GET['q'] ?? '');
$category = clean_input($_GET['cat'] ?? '');

// Available books with search/filter
$sql = 'SELECT * FROM books WHERE availability_status="available"';
$params = [];
$types = '';
if ($search !== '') { $sql .= ' AND (title LIKE ? OR author LIKE ?)'; $like='%'.$search.'%'; $params[]=&$like; $params[]=&$like; $types.='ss'; }
if ($category !== '') { $sql .= ' AND category LIKE ?'; $likec='%'.$category.'%'; $params[]=&$likec; $types.='s'; }
$sql .= ' ORDER BY title ASC';

$available = [];
if ($params) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) { $available[] = $row; }
    $stmt->close();
} else {
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) { $available[] = $row; }
}

// My borrowed books
$mine = [];
$stmt = $conn->prepare('SELECT b.id, bk.title, bk.author, b.borrow_date, b.return_date FROM borrowed_books b JOIN books bk ON bk.book_id=b.book_id WHERE b.user_id=? ORDER BY b.id DESC');
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$r = $stmt->get_result();
while ($row = $r->fetch_assoc()) { $mine[] = $row; }
$stmt->close();

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-body">
        <h5 class="card-title">Search Available Books</h5>
        <form class="row g-2" method="get">
          <div class="col-md-5"><input class="form-control" name="q" placeholder="Search by title or author" value="<?php echo htmlspecialchars($search); ?>"></div>
          <div class="col-md-4"><input class="form-control" name="cat" placeholder="Category" value="<?php echo htmlspecialchars($category); ?>"></div>
          <div class="col-md-3 d-grid"><button class="btn btn-outline-primary" type="submit">Filter</button></div>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Available Books</h5>
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead><tr><th>Title</th><th>Author</th><th>Category</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($available as $b): ?>
                <tr>
                  <td><?php echo htmlspecialchars($b['title']); ?></td>
                  <td><?php echo htmlspecialchars($b['author']); ?></td>
                  <td><?php echo htmlspecialchars($b['category']); ?></td>
                  <td>
                    <form method="post" class="m-0">
                      <input type="hidden" name="borrow_book_id" value="<?php echo (int)$b['book_id']; ?>">
                      <button class="btn btn-sm btn-success" type="submit">Borrow</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body">
        <h5 class="card-title">My Borrowed Books</h5>
        <ul class="list-group list-group-flush">
          <?php foreach ($mine as $m): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-semibold"><?php echo htmlspecialchars($m['title']); ?></div>
                <small class="text-muted">Borrowed: <?php echo htmlspecialchars($m['borrow_date']); ?></small>
              </div>
              <?php if ($m['return_date']): ?>
                <span class="badge bg-secondary">Returned</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
          <?php if (empty($mine)): ?>
            <li class="list-group-item">No borrowed books yet.</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
