<?php
/*
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
/**
 * Italix Encode - HTML encoder test suite
 *
 * An encoder that is merely *usually* right is worthless: the values it gets
 * wrong are exactly the ones an attacker chooses. So the tests are written as
 * breakout attempts — quote out of an attribute, </script> out of a JS literal,
 * javascript: into an href — and each asserts that the escape did not happen,
 * rather than asserting some particular spelling of the output.
 *
 * Run: php src/Libs/Italix/Encode/tests/HtmlTest.php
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

use Italix\Encode\Html as H;



function throws(callable $fn): bool
{
    try {
        $fn();
        return false;
    } catch (\InvalidArgumentException $e) {
        return true;
    }
}

suite('Italix Encode — Html');

// ------------------------------------------------------------------ e() ----
echo "-- e(): testo e attributi --\n";

test('escapa < > &',
    (string) H::e('<b>Rossi & Figli</b>') === '&lt;b&gt;Rossi &amp; Figli&lt;/b&gt;',
    (string) H::e('<b>Rossi & Figli</b>'));

test('escapa apici singoli (ENT_QUOTES)',
    strpos((string) H::e("O'Brien"), "'") === false,
    (string) H::e("O'Brien"));

test('escapa apici doppi',
    strpos((string) H::e('detto "il Rosso"'), '"') === false,
    (string) H::e('detto "il Rosso"'));

test('idempotente: e(e(x)) non raddoppia',
    (string) H::e(H::e('<b>')) === '&lt;b&gt;',
    (string) H::e(H::e('<b>')));

test('UTF-8 valido attraversa intatto',
    (string) H::e('Müller èàù 日本') === 'Müller èàù 日本');

test('UTF-8 invalido è sostituito, non azzerato (ENT_SUBSTITUTE)',
    (string) H::e("Rossi\xC3\x28") !== '',
    'senza ENT_SUBSTITUTE htmlspecialchars restituirebbe stringa vuota');

test('null diventa stringa vuota',    (string) H::e(null) === '');
test('interi passano',                (string) H::e(42) === '42');
test('float passano',                 (string) H::e(3.5) === '3.5');
test('un array è un errore, non "Array"', throws(static fn() => H::e(['a'])));
test('un oggetto senza __toString è un errore',
    throws(static fn() => H::e(new \stdClass())));

// ---------------------------------------------------------------- raw() ----
echo "\n-- raw(): markup fidato --\n";

test('raw() non tocca il markup',
    (string) H::raw('<svg viewBox="0 0 10 10"></svg>') === '<svg viewBox="0 0 10 10"></svg>');

test('e(raw(x)) non ricodifica il markup fidato',
    (string) H::e(H::raw('<b>ciao</b>')) === '<b>ciao</b>');

// ------------------------------------------------------------------ j() ----
echo "\n-- j(): letterale JavaScript --\n";

$breakout = (string) H::j('</script><script>alert(1)</script>');
test('</script> non sopravvive nel letterale',
    stripos($breakout, '</script') === false, $breakout);
test('< e > sono neutralizzati a monte (JSON_HEX_TAG)',
    strpos($breakout, '<') === false && strpos($breakout, '>') === false, $breakout);

$quotes = (string) H::j('a"b\'c');
test('gli apici sono neutralizzati',
    substr_count($quotes, '"') === 2      // solo i due delimitatori del letterale
    && strpos($quotes, "'") === false,
    $quotes);

test('& è neutralizzato (JSON_HEX_AMP)',
    strpos((string) H::j('a&b'), '&') === false,
    (string) H::j('a&b'));

$sep = (string) H::j("riga\u{2028}riga");
test('U+2028 non esce letterale (terminatore di riga in JS)',
    strpos($sep, "\u{2028}") === false && strpos($sep, '\\u2028') !== false, $sep);

test('le strutture sono codificate per intero',
    (string) H::j(['a' => 1, 'b' => [true, null]]) === '{"a":1,"b":[true,null]}',
    (string) H::j(['a' => 1, 'b' => [true, null]]));

test('j() su markup già codificato è un errore',
    throws(static fn() => H::j(H::e('x'))));

test('j() su UTF-8 invalido è un errore, non false',
    throws(static fn() => H::j("\xC3\x28")));

// ------------------------------------------------------------ attribs() ----
echo "\n-- attribs(): lista di attributi --\n";

test('coppie semplici',
    (string) H::attribs(['id' => 'x', 'class' => 'a b']) === 'id="x" class="a b"',
    (string) H::attribs(['id' => 'x', 'class' => 'a b']));

test('true → attributo booleano nudo',
    (string) H::attribs(['disabled' => true]) === 'disabled');
test('false → attributo assente',
    (string) H::attribs(['disabled' => false, 'id' => 'x']) === 'id="x"');
test('null → attributo assente',
    (string) H::attribs(['title' => null, 'id' => 'x']) === 'id="x"');
test('array vuoto → stringa vuota',
    (string) H::attribs([]) === '');

$injection = (string) H::attribs(['title' => '" onload="alert(1)']);
test('un valore non può uscire dall\'attributo',
    substr_count($injection, '"') === 2, $injection);

test('un nome di attributo non valido è rifiutato',
    throws(static fn() => H::attribs(['x onload' => 'y'])));
test('un nome numerico è rifiutato',
    throws(static fn() => H::attribs(['x'])));

test('nome attributo: @click (Alpine/Vue) passa',
    (string) H::attribs(['@click' => 'open = !open']) === '@click="open = !open"',
    (string) H::attribs(['@click' => 'open = !open']));
test('nome attributo: :class e x-on:click.prevent passano',
    (string) H::attribs([':class' => 'a', 'x-on:click.prevent' => 'b']) === ':class="a" x-on:click.prevent="b"');
test('nome attributo: @ non iniziale, spazi e = restano rifiutati',
    throws(static fn() => H::attribs(['a@b' => 'y'])) && throws(static fn() => H::attribs(['@ x' => 'y']))
    && throws(static fn() => H::attribs(['@a=b' => 'y'])) && throws(static fn() => H::attribs(['@' . '"' => 'y'])));

$json_attr = (string) H::attribs(['data-geo' => ['IT' => ['MI', 'RM']]]);
test('array → JSON, poi attributo (due strati)',
    substr_count($json_attr, '"') === 2 && strpos($json_attr, 'data-geo="') === 0,
    $json_attr);
test('il JSON in attributo sopravvive al giro completo',
    json_decode(html_entity_decode(
        substr($json_attr, strlen('data-geo="'), -1),
        ENT_QUOTES,
        'UTF-8'
    ), true) === ['IT' => ['MI', 'RM']], $json_attr);

test('un valore già codificato non viene ricodificato',
    (string) H::attribs(['title' => H::e('<b>')]) === 'title="&lt;b&gt;"',
    (string) H::attribs(['title' => H::e('<b>')]));

// ---------------------------------------------------------------- url() ----
echo "\n-- url(): href e src --\n";

test('un path relativo passa',
    (string) H::url('/it/admin/subjects/index.html') === '/it/admin/subjects/index.html');
test('https passa',  (string) H::url('https://example.org/x') === 'https://example.org/x');
test('mailto passa', (string) H::url('mailto:info@italix.net') === 'mailto:info@italix.net');

test('javascript: è neutralizzato',
    (string) H::url('javascript:alert(1)') === 'about:blank');
test('lo schema è confrontato senza distinzione di maiuscole',
    (string) H::url('JaVaScRiPt:alert(1)') === 'about:blank');
test('i caratteri di controllo non nascondono lo schema',
    (string) H::url("java\tscript:alert(1)") === 'about:blank',
    (string) H::url("java\tscript:alert(1)"));
test('lo schema preceduto da spazi è comunque visto',
    (string) H::url("  javascript:alert(1)") === 'about:blank');
test('data: è neutralizzato',
    (string) H::url('data:text/html,<script>alert(1)</script>') === 'about:blank');
test('vbscript: è neutralizzato',
    (string) H::url('vbscript:msgbox(1)') === 'about:blank');

test('la query è percent-encodata',
    (string) H::url('/it/admin/subjects/index.html', ['q' => 'Rossi & Figli'])
        === '/it/admin/subjects/index.html?q=Rossi+%26+Figli',
    (string) H::url('/it/admin/subjects/index.html', ['q' => 'Rossi & Figli']));

test('la & fra parametri è codificata per l\'attributo',
    (string) H::url('/x', ['a' => 1, 'b' => 2]) === '/x?a=1&amp;b=2',
    (string) H::url('/x', ['a' => 1, 'b' => 2]));

test('una query si accoda a una già presente',
    strpos((string) H::url('/x?p=1', ['q' => 2]), '/x?p=1&amp;q=2') === 0,
    (string) H::url('/x?p=1', ['q' => 2]));

test('un valore di query non può uscire dall\'attributo',
    strpos((string) H::url('/x', ['q' => '" onload="alert(1)']), '"') === false,
    (string) H::url('/x', ['q' => '" onload="alert(1)']));

// ------------------------------------------------- casi reali del progetto ----
echo "\n-- casi reali --\n";

// a form element carrying five data-* attributes, three of them JSON
$geo = ['IT' => ['MI' => 'Milano']];
$row = (string) H::attribs([
    'data-geo'  => $geo,
    'data-lang' => 'it',
    'data-area' => 'editor',
]);
test('the attribute line has no loose quotes',
    substr_count($row, '"') === 6, $row);

// deal.php: nome del proponente, che arriva da un form pubblico
test('un nome ostile dal form pubblico è inerte',
    strpos((string) H::e('<img src=x onerror=alert(1)>'), '<') === false);

// layouts/admin.php: icona SVG definita nel layout
test('l\'icona del menu resta markup',
    strpos((string) H::raw('<svg><path d="M0 0"/></svg>'), '<svg>') === 0);

echo "\n===========================================\n";
echo "  Passati: {$passed}   Falliti: {$failed}\n";
exit(summary());
