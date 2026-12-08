</div>
<nav class="tabs">
<div class="side-brand">✚ <b>PharmaForecast</b><small>Supplier Portal</small></div>
<?php foreach (['home'=>['Home','home'],'orders'=>['Orders','file'],'delivery'=>['Delivery','truck'],'history'=>['History','box'],'profile'=>['Profile','users']] as $k => [$label, $ic]): ?>
  <a href="?view=<?= $k ?>" class="<?= $view === $k ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $label ?><?php if ($k === 'orders'): ?> <span id="count"></span><?php endif; ?></span></a>
<?php endforeach; ?>
<button type="button" class="side-theme theme-toggle"><?= icon('moon') ?><span>Dark mode</span></button>
<a class="side-out" href="../logout.php"><?= icon('logout') ?><span>Logout</span></a>
</nav>
<script>
// Dark mode (same setting as the rest of the website)
const toggles = document.querySelectorAll('.theme-toggle');
function themeLabel() {
    const text = document.documentElement.classList.contains('dark') ? 'Light mode' : 'Dark mode';
    toggles.forEach(b => { b.setAttribute('aria-label', text); const s = b.querySelector('span'); if (s) s.textContent = text; });
}
toggles.forEach(b => b.onclick = () => {
    const dark = document.documentElement.classList.toggle('dark');
    try { localStorage.setItem('pf_theme', dark ? 'dark' : 'light'); } catch (e) {}
    themeLabel();
});
themeLabel();
// Check for new orders every 10 seconds
let latest = null;
async function poll() {
    try {
        const d = await (await fetch('index.php?poll=1', {cache: 'no-store'})).json();
        document.getElementById('count').textContent = d.pending ? '(' + d.pending + ')' : '';
        if (latest !== null && d.latest > latest) {
            document.getElementById('notice').hidden = false;
            if (navigator.vibrate) navigator.vibrate(300);
        }
        latest = d.latest;
    } catch (e) {}
}
poll(); setInterval(poll, 10000);
</script></body></html>
