# Easy G Maps

[![Version](https://img.shields.io/github/v/release/headwalluk/easy-g-maps?label=version&color=blue)](https://github.com/headwalluk/easy-g-maps/releases/latest)
[![PHP](https://img.shields.io/badge/PHP-8.2+-purple.svg)](https://www.php.net/)
[![WordPress](https://img.shields.io/badge/WordPress-6.9+-21759B.svg)](https://wordpress.org/)
[![License](https://img.shields.io/badge/license-GPL--2.0+-green.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

Easy G Maps adds Google Maps to WordPress content with a shortcode or a block. There is one settings page holding one API key, with a button that tests the key from your browser. It works the same in the block editor, the classic editor, Elementor and GeneratePress, and it only loads Google Maps on pages that have a map on them.

It is for site owners who want a map on a page without a heavyweight maps plugin, and for developers who want one predictable renderer they can hook into: add markers in code, change the map config, or override the container markup.

```text
[egm_map address="Trafalgar Square, London" zoom="15" marker_title="We are here"]
```

## Documentation

### Site owners

- [Getting started](docs/getting-started.md): requirements, installing, updating and uninstalling
- [Google API key](docs/google-api-key.md): creating the key, enabling the APIs and restricting it by referrer
- [Shortcode reference](docs/shortcode.md): `[egm_map]` and every attribute
- [Block guide](docs/block.md): the Easy G Map block and its sidebar controls
- [Troubleshooting](docs/troubleshooting.md): blank maps, key-test failures and quota errors
- [AI agents](docs/ai-agents.md): letting an AI agent find, add, change and remove maps over REST or MCP

### Developers

- [Hooks and filters](docs/developers/hooks-and-filters.md): adding markers in code, the map-config filter, switching off updates and the template override
- [Abilities API](docs/developers/abilities.md): every ability, with its input and output fields
- [Changelog](CHANGELOG.md): every release, with breaking changes stated at the top of their entry

## Licence

GPL v2 or later.
