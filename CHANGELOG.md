# Changelog — italix/encode

Format: [Keep a Changelog](https://keepachangelog.com/). Versioning policy: `VERSIONING.md` at the
project root.

## [1.2.0] — 2026-10-06

### Added

- **`attribs()` accepts a leading `@` in an attribute name** (`@click`, Alpine/Vue). The name rule stays
  positive and minimal: first character `[A-Za-z_:@]`, the rest unchanged. `@` cannot end an attribute, so
  nothing that was refused for safety is now allowed.

## [1.1.1] — 2026-08-28

### Changed

No change to this library's own code. `require-dev`'s `italix/testing` widened to `^2.0` (was
`^1.0`), MAJOR-bumped elsewhere in this same round for a function-naming convention change (`_c`
retired on method names — see `src/Libs/Italix/CONVENTIONS.md`).

## [1.1.0] — 2026-08-16

### Added

- **`Lint` takes a third argument: encoders this project built on top of `Html`.**

  ```php
  new Lint($allow, ['php'], [\Italix\I18n\T::class => ['e', 'choice_e']]);
  ```

  A project grows encoders of its own — a translator returning `Html`, a money formatter, a markdown
  renderer that has run a sanitiser. Without a way to say so the lint reports every call to them.
  That is not a small annoyance: adding one such helper to this codebase took the report from 94
  findings to 124, and thirty false positives is how a lint stops being read. **A lint nobody reads
  is worse than no lint, because it looks like coverage.**

  Either a bare class name, which takes the same method list as `Html`, or `name => ['method', …]`
  when the class encodes through methods of its own.

  Registered rather than allow-listed on purpose. An allow-list entry is a regex that would accept
  `T::e(` in a file that never imported `T`; a registered encoder is still resolved through the
  file's own `use` statements, which is the property the whole lint rests on.

## [1.0.1] — 2026-08-13

### Legal

- **Licensed under MPL-2.0**, applied 2026-08-13: the `license` field in `composer.json`, a `LICENSE`
  file, and the Exhibit A notice in every source file — MPL §1.4 defines "Covered Software" per file,
  so the per-file header is what makes the licence apply rather than decoration.

  This is a **first declaration, not a relicensing.** The package carried no licence at all before,
  which in most jurisdictions means all rights reserved: nothing had been granted, so nothing is
  taken away and no consumer's position gets worse. That is why it is recorded here rather than
  treated as a breaking change — unlike `italix/orm`, which went Apache-2.0 → MPL-2.0 and took a
  MAJOR because that direction does narrow what a consumer already had.

## [1.0.0] — 2026-08

First release.

### Added

- **`Html`** — an encoder value object with five entry points, all returning `Html`:

  | Method | Job |
  |---|---|
  | `Html::e($value)` | HTML text; `ENT_QUOTES \| ENT_SUBSTITUTE`, UTF-8; idempotent on `Html` |
  | `Html::raw($html)` | the audit surface — the one greppable door that bypasses encoding |
  | `Html::j($value)` | JSON with `JSON_HEX_TAG\|AMP\|APOS\|QUOT`; throws on `Html` input |
  | `Html::attribs(array)` | attribute list; `true` → bare name, `false`/`null` → omitted, array/object → JSON then attribute-encoded |
  | `Html::url($url, $query)` | `http_build_query`; strips `[\x00-\x20\x7F]` before probing the scheme; an unsafe scheme becomes `about:blank` |

- **`Lint`** and **`bin/encode-lint`** — a token-based template lint that reports `<?= … ?>` output
  which passes through no encoder. Ships with the library rather than with each project (house rule
  10). `--allow=PCRE` and `--allow-file=FILE`; exit 0 clean, 1 findings, 2 usage error.

- `tests/HtmlTest.php` (48 assertions) and `tests/LintTest.php` (19), written as breakout attempts.

### Deliberately not

No global helper functions, and therefore no `autoload.files` entry. Functions declared inside an
included template are global in PHP, so a partial included twice — `partials/admin_flash.php` is
included twice on a real page in this project — is a fatal error. Templates alias the class instead:

```php
use Italix\Encode\Html as H;
```

### Known upcoming major

Making `Forms`, `DataSets` and `Calendars` return `Html` instead of `string` will be a MAJOR for
*those* libraries, not for this one. It is what shrinks `.encode-lint` — `$form_html->`,
`$dataset_script` and `Session::csrf_field(` are allow-list entries only because the type says
`string` while the name says markup. See `VERSIONING.md`, house rule 15, for the deprecation path.
