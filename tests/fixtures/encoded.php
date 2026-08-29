<?php
// Fixture: every output is encoded. The lint must report nothing here.
use Italix\Encode\Html as H;

$decoy = 'a string containing <?= $evil ?> — a regex would flag this, tokens do not';
?>
<h1><?= H::e($title) ?></h1>
<div <?= H::attribs(['id' => $id, 'data-geo' => $geo]) ?>></div>
<a href="<?= H::url("/{$lang}/admin/index.html", ['q' => $search]) ?>">←</a>
<span><?= H::raw($icon) ?></span>
<p><?= H::e($first) . ' — ' . H::e($last) ?></p>
<p><?= $flag ? 'sì' : 'no' ?></p>
<p><?= $flag ? H::e($a) : H::e($b) ?></p>
<p><?= (int) $count ?></p>
<p><?= 'un letterale' ?></p>
<p><?= H::e($note ?? '') ?></p>
<p><?= H::e($a), H::e($b) ?></p>
<?php echo H::e($closing); ?>
<script>const t = <?= H::j($labels) ?>;</script>
