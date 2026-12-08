<?php require 'head.php'; ?>
<div class="login">
  <div class="hello"><span class="mark"><?= icon('truck') ?></span><h1>Supplier Portal</h1><p>Manage pharmacy orders and deliveries</p></div>
  <form method="post" action="login_action.php" class="sheet">
    <?php if ($flash): ?><div class="alert<?= $flash[1] ? '' : ' error' ?>"><?= e($flash[0]) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label for="em">Email address</label><input id="em" type="email" name="email" placeholder="Enter your email" required>
    <label for="pw">Password</label><input id="pw" type="password" name="password" placeholder="Enter your password" required>
    <button>Login</button>
    <p class="note">No account? <a href="../index.php">Register on the website</a> as Supplier.</p>
  </form>
</div></body></html>
