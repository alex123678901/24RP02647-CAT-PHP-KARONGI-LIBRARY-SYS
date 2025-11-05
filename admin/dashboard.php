<?php
require_once __DIR__ . '/../includes/db.php';
require_login('admin');
$conn = db_connect();
$errors = [];
$success = '';

// Handle create/update submit
if (is_post()) {
    $id = intval($_POST['book_id'] ?? 0);
    $title = clean_input($_POST['title'] ?? '');
    $author = clean_input($_POST['author'] ?? '');
    $category = clean_input($_POST['category'] ?? '');
    $status = clean_input($_POST['status'] ?? 'available');

    if ($title === '' || $author === '' || $category === '' || $status === '') {
        $errors[] = 'All book fields are required.';
    }

    if (!$errors && ($title !== '' || $author !== '' || $category !== '' || $status !== '')) {
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE books SET title=?, author=?, category=?, availability_status=? WHERE book_id=?');
            $stmt->bind_param('ssssi', $title, $author, $category, $status, $id);
            $ok = $stmt->execute();
            $stmt->close();
            if ($ok) { header('Location: /KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php'); exit; }
            $success = 'Update failed.';
        } else {
            $stmt = $conn->prepare('INSERT INTO books (title, author, category, availability_status) VALUES (?,?,?,?)');
            $stmt->bind_param('ssss', $title, $author, $category, $status);
            $ok = $stmt->execute();
            $stmt->close();
            if ($ok) { header('Location: /KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php'); exit; }
            $success = 'Create failed.';
        }
    }
}

// Handle return (Yes) action
if (is_post() && isset($_POST['return_id'], $_POST['book_id']) && ctype_digit((string)$_POST['return_id'])) {
    $rid = intval($_POST['return_id']);
    $bid = intval($_POST['book_id']);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('DELETE FROM borrowed_books WHERE id=?');
        $stmt->bind_param('i', $rid);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('UPDATE books SET availability_status="available" WHERE book_id=?');
        $stmt->bind_param('i', $bid);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
    }
    header('Location: /KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php');
    exit;
}

// Handle delete via GET param (simple)
if (isset($_GET['delete'])) {
    $delId = intval($_GET['delete']);
    $stmt = $conn->prepare('DELETE FROM books WHERE book_id=?');
    $stmt->bind_param('i', $delId);
    $stmt->execute();
    $stmt->close();
    header('Location: /KARONGI%20LIBRARY%2024RP02647/admin/dashboard.php');
    exit;
}

// Fetch for edit
$edit = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $stmt = $conn->prepare('SELECT * FROM books WHERE book_id=?');
    $stmt->bind_param('i', $eid);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Fetch all books
$books = [];
$rs = $conn->query('SELECT * FROM books ORDER BY book_id DESC');
while ($row = $rs->fetch_assoc()) { $books[] = $row; }

// All borrowed
$borrows = [];
$q = 'SELECT b.id, b.book_id, u.username, u.student_id, bk.title, b.borrow_date, b.return_date
      FROM borrowed_books b
      JOIN users u ON u.id = b.user_id
      JOIN books bk ON bk.book_id = b.book_id
      ORDER BY b.id DESC';
$rs2 = $conn->query($q);
while ($row = $rs2->fetch_assoc()) { $borrows[] = $row; }

include __DIR__ . '/../includes/header.php';
?>
<!-- Book Modal -->
<div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bookModalLabel"><?php echo $edit? 'Edit Book' : 'Add Book'; ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if ($errors): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars',$errors)); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <form method="post" id="bookForm">
          <input type="hidden" name="book_id" value="<?php echo htmlspecialchars($edit['book_id'] ?? 0); ?>">
          <div class="mb-2">
            <label class="form-label">Title</label>
            <input class="form-control" name="title" required value="<?php echo htmlspecialchars($edit['title'] ?? ''); ?>">
          </div>
          <div class="mb-2">
            <label class="form-label">Author</label>
            <input class="form-control" name="author" required value="<?php echo htmlspecialchars($edit['author'] ?? ''); ?>">
          </div>
          <div class="mb-2">
            <label class="form-label">Category</label>
            <input class="form-control" name="category" required value="<?php echo htmlspecialchars($edit['category'] ?? ''); ?>">
          </div>
          <div class="mb-2">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="available" <?php echo (($edit['availability_status'] ?? '')==='available'?'selected':''); ?>>Available</option>
              <option value="unavailable" <?php echo (($edit['availability_status'] ?? '')==='unavailable'?'selected':''); ?>>Unavailable</option>
            </select>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="submit" form="bookForm" class="btn btn-primary"><?php echo $edit? 'Update' : 'Add'; ?></button>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12">
    <div class="card mb-4">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">Books</h5>
          <button id="addBookBtn" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal" onclick="clearForm()">Add Book</button>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead><tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($books as $b): ?>
                <tr>
                  <td><?php echo (int)$b['book_id']; ?></td>
                  <td><?php echo htmlspecialchars($b['title']); ?></td>
                  <td><?php echo htmlspecialchars($b['author']); ?></td>
                  <td><?php echo htmlspecialchars($b['category']); ?></td>
                  <td><span class="badge bg-<?php echo $b['availability_status']==='available'?'success':'secondary'; ?>"><?php echo htmlspecialchars($b['availability_status']); ?></span></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="?edit=<?php echo (int)$b['book_id']; ?>" >Edit</a>
                    <a class="btn btn-sm btn-outline-danger" href="?delete=<?php echo (int)$b['book_id']; ?>" onclick="return confirm('Delete this book?')">Delete</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-body">
        <h5 class="card-title">Borrowed Books (All)</h5>
        <div class="table-responsive">
          <table class="table table-bordered table-hover">
            <thead><tr><th>#</th><th>Student</th><th>Student ID</th><th>Title</th><th>Borrowed</th><th>Is this book returned?</th></tr></thead>
            <tbody>
              <?php foreach ($borrows as $i => $r): ?>
                <tr>
                  <td><?php echo $i+1; ?></td>
                  <td><?php echo htmlspecialchars($r['username']); ?></td>
                  <td><?php echo htmlspecialchars($r['student_id']); ?></td>
                  <td><?php echo htmlspecialchars($r['title']); ?></td>
                  <td><?php echo htmlspecialchars($r['borrow_date']); ?></td>
                  <td>
                    <form method="post" class="d-inline" onsubmit="return confirm('Mark as returned?')">
                      <input type="hidden" name="return_id" value="<?php echo (int)$r['id']; ?>">
                      <input type="hidden" name="book_id" value="<?php echo (int)$r['book_id']; ?>">
                      <button type="submit" class="btn btn-sm btn-warning">Yes this is now returned</button>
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
</div>
<script>
function clearForm(){
  const form = document.getElementById('bookForm');
  // Do not rely on reset, because default values may be from last edit render
  form.book_id.value = 0;
  const title = form.querySelector('input[name="title"]');
  const author = form.querySelector('input[name="author"]');
  const category = form.querySelector('input[name="category"]');
  const status = form.querySelector('select[name="status"]');
  if (title) title.value = '';
  if (author) author.value = '';
  if (category) category.value = '';
  if (status) status.value = 'available';
  document.getElementById('bookModalLabel').innerText = 'Add Book';
}
// Auto-open modal when editing (after Bootstrap is loaded)
<?php if ($edit): ?>
window.addEventListener('load', function(){
  var el = document.getElementById('bookModal');
  if (!el || !(window.bootstrap && bootstrap.Modal)) return;
  document.getElementById('bookModalLabel').innerText = 'Edit Book';
  var m = bootstrap.Modal.getOrCreateInstance(el);
  m.show();
});
<?php endif; ?>
// If Add Book button triggers the modal, ensure fields are cleared
document.getElementById('bookModal').addEventListener('show.bs.modal', function (event) {
  if (event.relatedTarget && event.relatedTarget.id === 'addBookBtn') {
    clearForm();
  }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
