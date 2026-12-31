<?php $data = $result['data']; ?>
<?php if ($result['success']): ?>
<p class="success">Registration successful. You are now logged in. <a href="index.php">Go to home</a></p>
<?php else: show_errors($result['errors']); ?>
<div class="auth">
  <div class="auth-side">
    <h2>Join Car Management</h2>
    <p>Create a free account in less than a minute.</p>
    <ul>
      <li>Browse and compare cars</li>
      <li>Check availability instantly</li>
      <li>Order online with ease</li>
    </ul>
  </div>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label>Full name <input name="full_name" value="<?= e($data['full_name']) ?>" required></label>
    <label>Username <input name="username" value="<?= e($data['username']) ?>" required pattern="[A-Za-z0-9_]{4,30}"></label>
    <label>Email <input type="email" name="email" value="<?= e($data['email']) ?>" required></label>
    <label>Mobile <input type="tel" name="phone" value="<?= e($data['phone']) ?>" required pattern="01[3-9][0-9]{8}"></label>
    <label>Password <input type="password" name="password" required minlength="8"></label>
    <label>Confirm password <input type="password" name="confirm" required></label>
    <button>Create account</button>
  </form>
</div>
<script src="js/register.js"></script>
<?php endif; ?>
