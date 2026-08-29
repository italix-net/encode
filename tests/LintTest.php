<?php
/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
/**
 * Italix Encode - lint test suite
 *
 * A lint is trusted in proportion to its false-positive rate: one that cries
 * wolf gets an allow pattern bolted on until it stops meaning anything. So the
 * encoded fixture matters more than the unencoded one — it asserts that
 * concatenation, comma lists, ternary branches, ?? defaults, casts, literals
 * and all five encoders pass without needing a single exception.
 *
 * Run: php src/Libs/Italix/Encode/tests/LintTest.php
 */

// The autoloader, wherever this library happens to sit: vendored inside a
// project, or installed as a package under vendor/italix/*. Hardcoding one
// depth makes the suite runnable in exactly one arrangement.
(static function (): void {
    foreach ([
        __DIR__ . '/../vendor/autoload.php',               // checked out on its own
        __DIR__ . '/../../../../../vendor/autoload.php',   // vendored in a project
        __DIR__ . '/../../../../vendor/autoload.php',      // installed as a package
        __DIR__ . '/../../../autoload.php',                // sibling autoloader
    ] as $autoload) {
        if (is_file($autoload)) {
            require_once $autoload;

            return;
        }
    }

    fwrite(STDERR, "Could not find an autoloader. Run composer install.\n");
    exit(2);
})();

use function Italix\Testing\{suite, section, test, summary};

use Italix\Encode\Lint;



/** @return string[] */
function expressions(array $findings): array
{
    return array_column($findings, 'expression');
}

$fixtures = __DIR__ . '/fixtures';

suite('Italix Encode — Lint');

// ------------------------------------------------------- nessun falso positivo ----
echo "-- il file già codificato non produce segnalazioni --\n";

$clean = (new Lint())->check_file($fixtures . '/encoded.php');
test('zero segnalazioni su output interamente codificato',
    $clean === [],
    implode(' | ', expressions($clean)));

// ---------------------------------------------------------- veri positivi ----
echo "\n-- il file con i buchi li trova tutti --\n";

$holes = (new Lint())->check_file($fixtures . '/unencoded.php');
$found = expressions($holes);

test('sei segnalazioni', count($holes) === 6, implode(' | ', $found));
test('variabile nuda',                    in_array('$title', $found, true));
test('operando non codificato in una concatenazione', in_array('$last', $found, true));
test('chiamata che avvolge l\'encoder',   in_array('strtoupper(H::e($x))', $found, true));
test('accessore non in allow list',       in_array("\$view->get('main')", $found, true));
test('lato destro di un elvis',           in_array('$fallback', $found, true));
test('ramo non codificato di un ternario', in_array('$b', $found, true));

test('la riga è riportata',
    $holes[0]['line'] === 5, 'riga riportata: ' . $holes[0]['line']);

// ------------------------------------------------------------- allow list ----
echo "\n-- allow list --\n";

$allowed = (new Lint(['/^\$view->get\(/']))->check_file($fixtures . '/unencoded.php');
test('un pattern consentito toglie solo la sua segnalazione',
    count($allowed) === 5 && !in_array("\$view->get('main')", expressions($allowed), true),
    implode(' | ', expressions($allowed)));

// ------------------------------------------------------ risoluzione alias ----
echo "\n-- l'alias è risolto dal file, non dato per scontato --\n";

$unimported = (new Lint())->check_file($fixtures . '/unimported.php');
test('H:: senza import non è l\'encoder',
    count($unimported) === 1 && expressions($unimported) === ['H::e($title)'],
    implode(' | ', expressions($unimported)));

$tmp = sys_get_temp_dir() . '/encode_lint_alias_' . getmypid() . '.php';

file_put_contents($tmp, "<?php use Italix\\Encode\\Html as Enc; ?>\n<p><?= Enc::e(\$x) ?></p>\n");
test('un alias diverso da H è accettato',
    (new Lint())->check_file($tmp) === []);

file_put_contents($tmp, "<?php use Italix\\Encode\\{Html}; ?>\n<p><?= Html::e(\$x) ?></p>\n");
test('la sintassi di gruppo è espansa',
    (new Lint())->check_file($tmp) === []);

file_put_contents($tmp, "<p><?= \\Italix\\Encode\\Html::e(\$x) ?></p>\n");
test('il nome pienamente qualificato non ha bisogno di import',
    (new Lint())->check_file($tmp) === []);

file_put_contents($tmp, "<?php use Italix\\Encode\\Html as H; ?>\n<p><?= H::escape(\$x) ?></p>\n");
test('un metodo che non è un encoder è segnalato',
    count((new Lint())->check_file($tmp)) === 1);

file_put_contents($tmp, "<?php use App\\Other\\Html as H; ?>\n<p><?= H::e(\$x) ?></p>\n");
test('un H:: che è un\'altra classe è segnalato',
    count((new Lint())->check_file($tmp)) === 1);

unlink($tmp);

// ------------------------------------------------------------- ricorsione ----
echo "\n-- scansione di una directory --\n";

$all = (new Lint())->check_paths([$fixtures]);
test('la directory è percorsa e i risultati sommati',
    count($all) === 7, (string) count($all));
test('i file sono in ordine e nominati',
    count(array_unique(array_column($all, 'file'))) === 2,
    implode(' | ', array_unique(array_column($all, 'file'))));

test('un percorso inesistente è un errore', (function (): bool {
    try {
        (new Lint())->check_paths(['/nessun/percorso/qui']);
        return false;
    } catch (\RuntimeException $e) {
        return true;
    }
})());

echo "\n===========================================\n";
echo "  Passati: {$passed}   Falliti: {$failed}\n";
exit(summary());
