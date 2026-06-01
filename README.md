# Easy G Maps

[![Release](https://img.shields.io/github/v/release/headwalluk/easy-g-maps?sort=semver)](https://github.com/headwalluk/easy-g-maps/releases)
![WordPress](https://img.shields.io/badge/WordPress-6.3%2B-21759B?logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![License](https://img.shields.io/badge/license-GPLv2%20or%20later-blue)

Add Google Maps to WordPress content with a **shortcode** or a **Gutenberg block** — one settings page, one API key. It works the same across Elementor, GeneratePress, the classic editor, and full block themes, loads Google Maps only on pages that actually contain a map, and needs no build step.

Built and maintained by [Headwall Hosting](https://headwall-hosting.com).

## Who it's for

- **Site owners** who want a map on a page without wrestling with Google's API or a heavyweight plugin — paste a key, drop in `[egm_map address="…"]`, done.
- **Developers** who want a single, predictable renderer they can hook: add markers in code, reshape the map config, or override the container template.

```text
[egm_map address="Trafalgar Square, London" zoom="15" marker_title="We are here"]
```

## Documentation

Full guides live in **[`docs/`](docs/README.md)**:

| Topic | |
|-------|---|
| **[Installation](docs/installation.md)** | Requirements, install, update, uninstall |
| **[Google API key](docs/google-api-key.md)** | Create, enable, and **secure** your key (referrer restriction) |
| **[Shortcode reference](docs/shortcode.md)** | `[egm_map]` and every attribute |
| **[Block guide](docs/block.md)** | The Easy G Map block and its sidebar controls |
| **[Hooks & filters](docs/hooks.md)** | Multi-marker filter, map-config filter, template override |
| **[Troubleshooting](docs/troubleshooting.md)** | Blank maps, key-test failures, quota errors |

## Contributing & internals

- **[CLAUDE.md](CLAUDE.md)** — architecture, conventions, and key technical decisions.
- **[dev-notes/](dev-notes/00-project-tracker.md)** — milestones, roadmap, and working notes.
- **[CHANGELOG.md](CHANGELOG.md)** — per-version release notes.

This project has **no Composer or npm** — `phpcs`/`phpcbf` are installed globally on the host. Run `phpcs` before committing (config in `phpcs.xml`).

Pushing a `v*` tag runs `.github/workflows/release.yml`, which builds a clean distribution zip (`easy-g-maps.zip`, honouring `.distignore`) and attaches it to the GitHub Release. Installed copies pick that release up automatically via the built-in GitHub updater (`includes/class-github-updater.php`); set the `easy_g_maps_updater_enabled` filter to `false` to pin a site to its current version.

## License

[GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
