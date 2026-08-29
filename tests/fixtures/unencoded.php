<?php
// Fixture: six deliberate holes. Keep the count in LintTest.php in step.
use Italix\Encode\Html as H;
?>
<h1><?= $title ?></h1>
<p><?= H::e($first) . $last ?></p>
<p><?= strtoupper(H::e($x)) ?></p>
<div><?= $view->get('main') ?></div>
<p><?= H::e($a) ?: $fallback ?></p>
<p><?= $flag ? H::e($a) : $b ?></p>
