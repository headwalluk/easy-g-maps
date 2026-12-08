# AI agents

Easy G Maps can let an AI agent place and edit maps for you, through the WordPress Abilities API, over the REST API or MCP. You can ask for "a map of our Leeds office at the bottom of the Contact page", "zoom every map on the Locations pages in to street level" or "turn the old map shortcodes into blocks", and the agent does it.

It needs **WordPress 6.9 or later**, and is always available: there is nothing to switch on.

## Who an agent can act as

The agent connects as a WordPress user, usually with an [Application Password](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/). It can do only what that user could do in the editor: a user who can edit posts can use the abilities, and only on posts they are allowed to edit. An Author's agent can change maps in the Author's own posts and nobody else's. A developer can change the capability with the [`easy_g_maps_abilities_capability`](developers/hooks-and-filters.md#easy_g_maps_abilities_capability) filter.

For MCP, install the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin. The abilities are marked public, so its default server offers them to any connected agent.

An agent can't set or change the Google Maps API key. If there is no key, it can still place maps, and it can tell you they won't show until an administrator adds one.

## What an agent can do

| Ask | Ability |
|-----|---------|
| Is there an API key? What zoom levels and map types are there? | `get-configuration` |
| Which pages have maps on them? | `find-maps` |
| What maps are on the Contact page, and where do they point? | `list-maps` |
| Give me a shortcode for this map, to paste into Elementor | `build-map-markup` |
| Put a map of our office at the end of the Contact page | `add-map` |
| Zoom that map in, change its pin text, turn this shortcode into a block | `update-map` |
| Take the map off the About page | `remove-map` |

Every name starts with `easy-g-maps/`. Developers: the full reference is [Abilities API](developers/abilities.md).

## Undoing a change

Every change saves the post the same way the editor does, so WordPress keeps a revision of the content before it. To undo one, open the post's **Revisions** and restore the previous version. Each change also tells the agent the revision's ID.

An agent can also ask for a *dry run*, which shows what the change would be without saving anything.

## What an agent can't reach

The abilities work on a post's main content: anything written in the block editor or the classic editor, including pages, posts, reusable blocks (patterns) and GeneratePress Elements. They can't see or change maps placed:

- in Elementor widgets (Elementor stores its layout elsewhere). The agent can still build the shortcode for you to paste in, with `build-map-markup`
- in widget areas, menus or theme template files
- by PHP code through the [`easy_g_maps_markers`](developers/hooks-and-filters.md#easy_g_maps_markers) filter

New maps go at the start or the end of the content. To put one in the middle of a page, ask the agent for the shortcode or block and place it yourself, or move it in the editor afterwards.

## Shortcodes and blocks

In block-editor content the agent adds a block; in classic-editor content it adds a shortcode. It can convert between the two, with two limits:

- The block has no `width` or `marker_color` setting, so a map using either stays a shortcode
- A shortcode in the middle of a paragraph can't become a block. One in its own Shortcode block, or on its own line in classic content, can

## Security

An agent with an Application Password can do anything that user can do through WordPress's own REST API, not only edit maps. Give the agent its own user with the lowest role that does the job (Editor, or Author for their own posts), and revoke the Application Password (**Users → Profile → Application Passwords**) if it may have leaked.

## See also

- [Shortcode reference](shortcode.md)
- [Block guide](block.md)
- [Abilities API](developers/abilities.md) *(for developers)*
