# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Repository: public

Follows the **headwall-wp-plugin** skill, which holds the shared conventions: PHP style,
templates, logging, comments, public-contract rules, testing, release and the GitHub updater.
Load it before working on this plugin. This file holds only what is specific to Easy G Maps.

## Project Overview

Easy G Maps adds Google Maps to content via a **shortcode** (`[egm_map]`) or a **block**
(`easy-g-maps/map`). It is page-builder agnostic: the block editor, the classic editor,
Elementor and GeneratePress all work. One settings page holds one Google Maps API key, which is
expected to be HTTP-referrer-restricted in Google Cloud Console, and a button to test it.

- **Namespace:** `Easy_G_Maps` · **Text domain:** `easy-g-maps` · **Prefixes:** `egm_` (options,
  global functions), `easy_g_maps_` (filters), `EGM_` (global constants)
- **PHP / WordPress floor:** 8.2 / 6.9 (the skill default)
- **No build system** for PHP, CSS or the front-end JS. The block is a dynamic block: `save()`
  returns `null`, PHP renders it through `render_callback`, the editor previews it with
  `ServerSideRender`

## Architecture

### Classes (`includes/`)

- **`Plugin`**: singleton; wires every hook in `run()`; lazy getters for the rest
  (`get_settings()`, `get_renderer()`, `get_frontend()`, `get_admin_hooks()`, `get_shortcode()`,
  `get_block()`, `get_map_markup()`, `get_abilities()`); `check_first_run()` writes defaults for
  must-use installs
- **`Settings`**: rules table, typed reads, settings page (`views/settings-page.php`), saved
  through the Settings API under `SETTINGS_GROUP`
- **`Admin_Hooks`**: settings-page and block-editor assets
- **`Renderer`**: the one map renderer (below)
- **`Frontend`**: registers the public assets; enqueues them and the Google loader on demand
- **`Shortcode`**, **`Block`**: map their attributes onto `Renderer::render()`
- **`Map_Markup`**: finds maps (blocks and shortcodes) in post content with their byte offsets,
  builds block and shortcode markup, and checks attributes against a format
- **`Abilities`**: the Abilities API (below)
- **`Github_Updater`**: the shared updater, loaded from the main file on admin, cron and WP-CLI

### One renderer, two entry points

The shortcode and the block's `render_callback` both call **`Renderer::render( array $atts )`**.
Never render a map anywhere else: one renderer guarantees identical markup. It normalises the
attributes, builds a one-element markers array, passes it through `easy_g_maps_markers`
(keyed by `map_name`, auto-named `egm-map-N`), passes the whole config through
`easy_g_maps_map_args`, enqueues the assets, then loads `views/map.php` (theme override:
`easy-g-maps/map.php`), which emits:

```html
<div class="egm-map" data-egm-map='{"mapName":…,"options":{…},"markers":[…],"size":{…}}'></div>
```

`assets/public/maps.js` sizes each container from `size` (no `style` attribute, so it works
under a strict CSP), resolves marker positions (`lat`/`lng`, else `placeId` via Places, else
`address` via the Geocoder) and builds the map. A `MutationObserver` initialises maps added later
(AJAX, the editor preview).

### Lazy asset loading

`Frontend::enqueue_map_assets()` runs once per request, called from `Renderer::render()`. The
Google loader (`…/maps/api/js?key=…&libraries=places&callback=egmInitMaps`) is enqueued only when
a map renders and a key is saved, so pages without a map load nothing from Google.

### The API key test is client-side

A referrer-restricted key can't be validated from PHP: `wp_remote_get()` sends no whitelisted
referrer, so Google answers `REQUEST_DENIED`. `assets/admin/admin.js` therefore loads the Maps
JS API in the browser (catching `gm_authFailure`), then probes Geocoding and Places. Don't turn
this into a server-side AJAX call.

### Abilities API

Seven `easy-g-maps/*` abilities (`docs/developers/abilities.md`), registered on
`wp_abilities_api_init`, always on (no setting), shown in REST and marked public for the MCP
Adapter. Attributes use the shortcode's snake_case names whatever the format. Maps
are addressed by index in document order. Writes splice only the map's own markup (or its
wrapping `core/shortcode` block) and save through `wp_update_post()`, so revisions and save
filters apply and the rest of the content is untouched. Never re-serialise the whole post with
`parse_blocks()`/`serialize_blocks()`: that rewrites other blocks' markup.

High-impact: `Abilities::check_permission()` (capability, plus `edit_post` on the input's post)
and `Abilities::save_and_report()`. Harness: `dev-notes/testing/test-abilities.php`.

## Data

- Options: `egm_api_key`, `egm_delete_data_on_uninstall`, `egm_version`. All carry
  `OPTION_PREFIX` (`egm_`)
- Transients: the updater's `easy_g_maps_github_release` / `easy_g_maps_github_failed`
- `uninstall.php` always clears the updater cache; deletes `egm_*` options only when opted in

## Public contracts specific to this plugin

- Shortcode `[egm_map]` and its attributes; block `easy-g-maps/map` and its attributes
- Filters `easy_g_maps_markers`, `easy_g_maps_map_args`, `easy_g_maps_updater_enabled`,
  `easy_g_maps_abilities_capability`
- Ability names and their input and output fields (`docs/developers/abilities.md`)
- Theme template path `easy-g-maps/map.php`, which receives `$args['config']` and `$args['atts']`
- The `data-egm-map` JSON shape, the `.egm-map` class and the global `egmInitMaps` callback
- Handles `easy-g-maps`, `easy-g-maps-admin`, `easy-g-maps-block`, `easy-g-maps-google`

## Known gaps

- The block has no `width` or `marker_color` controls; block maps are always full width
- `marker_color` is passed to the markers filter but not drawn (needs `AdvancedMarkerElement`)
- `assets/admin/block.js` predates the current block editor and is due a rework: its
  `ServerSideRender` preview doesn't draw in the iframed editor. Its strings, defaults and map
  types come from PHP in `egmBlock` (`Admin_Hooks::enqueue_block_editor_assets()`)
- The abilities reach `post_content` only, not Elementor data, widgets or templates

## Docs

`docs/` is for site owners (`getting-started.md`, `google-api-key.md`, `shortcode.md`,
`block.md`, `troubleshooting.md`, `ai-agents.md`) and developers
(`developers/hooks-and-filters.md`, `developers/abilities.md`). Keep them in
step with any change to attributes, filters or setup.

<!-- wp-translate:begin v=1.2.0 hash=cfc193f77cfa24c750230d3f2a35b42e58516526d4ea6980414d667b2d862f91 -->
## Translating this plugin (wp-translate conventions)

This plugin's `.po`/`.mo` files are generated from source by
[wp-translate](https://github.com/headwalluk/wp-translate-tool), which
machine-translates strings with DeepL. Machine translation is only as good as
the strings you give it — follow these conventions when adding or editing
user-facing text.

### 1. Disambiguate short or ambiguous strings with `_x()`

DeepL handles full sentences well but guesses badly on short, context-free
labels. Give it context with `_x()` (or `esc_html_x()`, `_ex()`):

```php
// Ambiguous out of context — DeepL may read "Sent" as "late", "Folder" as "leaflet"
__( 'Sent', 'easy-g-maps' );

// Disambiguated — the context is passed to the translator and to DeepL
_x( 'Sent', 'email delivery status', 'easy-g-maps' );
_x( 'Folder', 'IMAP mailbox', 'easy-g-maps' );
_x( 'Open', 'verb; button label', 'easy-g-maps' );
```

The context (2nd argument) is never shown to users. Use it whenever a string is a
single word, a short label, or has more than one plausible meaning.

### 2. Use placeholders, never concatenation

Build dynamic text with `printf`/`sprintf` so the whole sentence translates as a
unit, and add a `translators:` comment to explain each placeholder:

```php
/* translators: %s is the user's display name */
printf( esc_html__( 'Welcome back, %s', 'easy-g-maps' ), $name );
```

Never split a sentence across multiple translation calls — word order differs
between languages.

### 3. Use `_n()` for anything that can be counted

Never build a count-dependent sentence by hand, and never settle for a single
form that reads correctly only for one number. Languages differ in how many
plural forms they have — English and German have two, French treats 0 as
singular, Polish and Russian have three, Japanese has one, Arabic has six — and
`_n()` is the only way to express that.

```php
// Wrong — "1 reviews", and untranslatable into languages with other forms
printf( esc_html__( '%d reviews', 'easy-g-maps' ), $count );

// Right — wp-translate fills every form the target locale needs
printf(
    esc_html( _n( '%d review', '%d reviews', $count, 'easy-g-maps' ) ),
    $count
);
```

Keep the placeholder in **both** forms, even when the singular reads fine
without it (`'%d review'`, not `'One review'`) — some locales use the singular
slot for other numbers too.

For a short or ambiguous countable noun, use `_nx()` — the plural equivalent of
`_x()` — so the context reaches DeepL:

```php
// "Review" alone is ambiguous: critique? opinion? inspection?
_nx( '%d review', '%d reviews', $count, 'customer feedback on a company', 'easy-g-maps' );
```

**Locales needing more than two forms will have their extra slots left empty for
a human translator.** DeepL supplies a singular and a plural; nobody can invent
Polish's third form from those, and wp-translate deliberately leaves it blank
rather than filling it with a plausible guess. Expect to see empty
`msgstr[2]` entries in `pl_PL` — that is correct behaviour, not a failure.

### 4. Acronyms and technical tokens

wp-translate keeps common acronyms (`TLS`, `API`, `SMTP`, `URL`, `ID`, `UTC`, …)
verbatim automatically. If you introduce an unusual acronym or product name that
must not be translated, keep it as its own standalone string so it is recognised,
or ask the maintainer to add it to the tool's acronym list.

### 5. Don't translate dates — let WordPress localise them

Never add month or day-of-week names (full or abbreviated) as translatable
strings. DeepL frequently mistranslates short forms like `Mon`, `Tue`, `Jan`,
`Feb` even with context hints. WordPress already ships locale-aware names — use
`$wp_locale`:

```php
global $wp_locale;
$wp_locale->get_month( $month_number );        // "January" (1-based)
$wp_locale->get_month_abbrev( $month_name );   // "Jan"
$wp_locale->get_weekday( $weekday_number );     // "Monday" (0 = Sunday)
$wp_locale->get_weekday_abbrev( $weekday_name ); // "Mon"
```

For formatted dates, prefer `wp_date()` / `date_i18n()`, which localise month and
day names automatically.

### 6. English source dialect

Write source strings in standard English. wp-translate handles English targets
locally (no DeepL): `en`/`en_US` use the source as-is, and `en_GB`/`en_AU`/… get
American spellings converted to British automatically (`color` → `colour`).

### Running wp-translate

After changing strings, regenerate translations:

```bash
wp-translate /path/to/this-plugin              # auto-detect locales from languages/
wp-translate /path/to/this-plugin en_GB,fr_FR  # explicit locales
wp-translate /path/to/this-plugin --dry-run    # preview; no API calls, no writes
```

Requires WP-CLI (`wp`) and a DeepL API key at `~/.config/deepl.env`. The tool
regenerates the `.pot` from source, translates new/changed strings for each
locale, and compiles the `.mo` files.
<!-- wp-translate:end -->
