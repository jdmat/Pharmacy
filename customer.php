<?php
require 'config.php';
require_role(['customer']);
page_top('Customer Dashboard');
banner('Find your medicine, check the price, or ask our chatbot.', [['chatbot.php','chat','Ask the chatbot'], ['#medicines','pill','Browse medicines']]);
$meds = medicines();
$categories = array_unique(array_filter(array_column($meds, 'category')));
sort($categories);
?>
<div class="panel" id="medicines">
  <h3>Browse Medicines</h3>
  <input id="find" type="search" placeholder="Search by name or generic name..." aria-label="Search medicines">
  <div class="chips" id="cats"><button type="button" class="on" data-cat="">All</button>
    <?php foreach ($categories as $c): ?><button type="button" data-cat="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?>
  </div>
  <div class="products">
    <?php foreach ($meds as $m): ?>
    <article class="product" data-cat="<?= e($m['category']) ?>" data-name="<?= e(mb_strtolower($m['name'].' '.$m['generic_name'])) ?>">
      <div class="art-box h<?= crc32($m['category']) % 5 ?>"><?php if ($m['image']): ?><img src="uploads/<?= e($m['image']) ?>" alt="<?= e($m['name']) ?>"><?php else: echo icon('pill'); endif; ?></div>
      <small><?= e($m['category']) ?></small>
      <h4><?= e($m['name']) ?></h4>
      <p><?= e($m['form']) ?></p>
      <div class="row"><b><?= peso($m['price']) ?></b><?= $m['stock'] > 0 ? '<span class="badge green">Available</span>' : badge('Out of stock') ?></div>
      <?php if ($m['rx_required']): ?><p class="rx">Prescription required</p><?php endif; ?>
      <a class="btn" href="chatbot.php?ask=<?= urlencode('Tell me about '.$m['name']) ?>">Ask about this</a>
    </article>
    <?php endforeach; ?>
  </div>
  <p id="none" class="empty" hidden>No medicine matches your search.</p>
</div>
<a class="fab" href="chatbot.php" aria-label="Open chatbot"><?= icon('chat') ?></a>
<script>
let cat = '';
const find = document.getElementById('find');
function filter() {
    let shown = 0;
    document.querySelectorAll('.product').forEach(p => {
        p.hidden = !(p.dataset.name.includes(find.value.trim().toLowerCase()) && (!cat || p.dataset.cat === cat));
        if (!p.hidden) shown++;
    });
    document.getElementById('none').hidden = shown > 0;
}
find.oninput = filter;
document.querySelectorAll('#cats button').forEach(b => b.onclick = () => {
    document.querySelector('#cats .on').classList.remove('on'); b.classList.add('on'); cat = b.dataset.cat; filter();
});
</script>
<?php page_end();
