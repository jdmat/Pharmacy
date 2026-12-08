<?php require 'head.php'; ?>
<header class="app-bar<?= $view === 'home' ? ' big' : '' ?>">
  <div class="row">
    <?php if ($view === 'order'): ?><a class="round" href="?view=orders" aria-label="Back">‹</a><?php else: ?><span class="round">✚</span><?php endif; ?>
    <b><?= e($titles[$view]) ?></b>
    <span class="tools"><button type="button" class="round theme-toggle"><?= icon('moon') ?></button>
    <a class="round" href="../logout.php" aria-label="Logout"><?= icon('logout') ?></a></span>
  </div>
  <?php if ($view === 'home'): ?><p>Welcome back,</p><h2><?= e($me['full_name']) ?></h2><?php endif; ?>
</header>
<div id="notice" hidden><a href="index.php?view=orders">🔔 New order received. Tap to view.</a></div>
<div class="app v-<?= e($view) ?>">
<?php if (!empty($_SESSION['flash'])): [$m, $ok] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="alert<?= $ok ? '' : ' error' ?>"><?= e($m) ?></div>
<?php endif; ?>
