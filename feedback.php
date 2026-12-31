<?php
require 'config.php';
$errors = []; $success = false;
$name = post('name'); $email = post('email'); $message = post('message');
$rating = (int) post('rating');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($name === '' || strlen($name) > 100) $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email.';
    if ($rating < 1 || $rating > 5) $errors[] = 'Choose a rating.';
    if (strlen($message) < 10 || strlen($message) > 2000) $errors[] = 'Message must be 10-2000 characters.';
    if (!$errors) {
        $st = $conn->prepare("INSERT INTO feedback (name, email, rating, message) VALUES (?,?,?,?)");
        $st->bind_param("ssis", $name, $email, $rating, $message);
        $st->execute();
        $success = true;
        $name = $email = $message = '';
        $rating = 0;
    }
}

$title = 'Customer feedback';
require 'header.php';
if ($success) echo '<p class="success">Thank you! Your feedback has been sent.</p>';
show_errors($errors);
?>
<form method="post">
  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
  <label>Name <input name="name" value="<?= e($name) ?>" required></label>
  <label>Email <input type="email" name="email" value="<?= e($email) ?>" required></label>
  <label>Rating
    <select name="rating" required style="display:block;width:100%;padding:12px 14px;margin-top:6px;border:1.5px solid #e2e8f0;border-radius:10px;font:inherit;background:#f8fafc">
      <option value="">Select a rating</option>
      <?php for ($i = 5; $i >= 1; $i--): ?>
        <option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> / 5</option>
      <?php endfor; ?>
    </select>
  </label>
  <label>Your feedback <textarea name="message" rows="5" required><?= e($message) ?></textarea></label>
  <button>Send feedback</button>
</form>
<?php require 'footer.php';
