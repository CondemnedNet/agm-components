# AGM Components

A WordPress plugin that keeps a church website's shared facts in one place and shows them
consistently. Links, locations, gatherings (service and meeting times) and organization contact
details are stored as structured content in [Pods](https://pods.io/), and rendered on pages and
in widgets as shortcodes. Change a phone number, address or service time once and it updates
everywhere it appears.

## Features

- **Content types:** AGM Links, AGM Locations, AGM Gatherings and an AGM Settings page, with their
  fields. The plugin defines them itself, so there is nothing to set up in Pods Admin.
- **Components:** shortcodes for links and buttons, addresses, gathering times, contact details,
  social profile links, and groups of these.
- **Editor pickers:** components can be added without typing shortcodes:
  - **WPBakery:** Add Element > AGM Components, including an **AGM Group** container.
  - **Classic editor:** an **AGM Component** button beside Add Media builds the shortcode and
    inserts it at the cursor.
  - **Block-based widgets:** an **AGM Components** block category, with one entry per component
    and a live preview.
- **Where Used report:** shows which pages, posts and widgets use each record, and lists problems.
- **One admin menu:** everything is under **AGM Components** in wp-admin.

Record dropdowns list published records only. Draft, private or trashed records render nothing.
When a component can't render, visitors see nothing. Logged-in editors get an HTML comment that
explains why (view the page source).

## Requirements

- WordPress 6.0+ and PHP 7.4+
- [Pods](https://wordpress.org/plugins/pods/) (required). An admin notice appears if it isn't active.
- WPBakery Page Builder (optional): only needed for the WPBakery elements.
- The Osmosis theme (optional). Colors, font and fallback social URLs are read from its Theme
  Options. With another theme, built-in defaults apply.

## Installation

1. Install and activate Pods.
2. Upload `agm-components-X.Y.Z.zip` in Plugins > Add New Plugin > Upload Plugin, then activate it.
3. Fill in **AGM Components > Settings**, and add links, locations and gatherings.

To update, upload the new zip the same way and choose **Replace current with uploaded**.

## Admin menu

| Item        | What it is                              |
|-------------|-----------------------------------------|
| Gatherings  | AGM Gatherings records                  |
| Links       | AGM Links records                       |
| Locations   | AGM Locations records                   |
| Settings    | the AGM Settings page (contact details) |
| Where Used  | the Where Used report                   |

## Content types

Shortcodes find records by their slug. Slugs use dashes (`giving-online`, not `giving_online`):
underscores become dashes when a published record is saved, and a shortcode key written with
underscores still finds its record. Fields marked * are required.

| Pod              | Fields                                                                                  |
|------------------|-----------------------------------------------------------------------------------------|
| `agm_links`      | Destination URL\*, Default Label\*, Social network                                      |
| `agm_locations`  | Street Address\*, Address Line 2, City\*, State\*, Postal Code\*, Country\* (default US), Directions URL, Parking Information, Accessibility Information |
| `agm_gatherings` | Day\*, Start Time\*, End Time, Location (an AGM Location), Online Link (an AGM Link), Summary, Attendance Mode\* (online, hybrid, in person) |
| `agm_settings`   | Legal Name, Main Phone, Fax, Public Email, Mailing Address Line 1 and 2, Mailing City, Mailing State, Mailing Postal Code |

The definitions are in `includes/schema.php`. To change a content type or its fields, edit that
file and release a new version.

If a pod with one of these names already exists in the database (one made in Pods Admin), Pods
uses that definition, and the plugin adds only the field groups the database copy lacks.
`wp eval 'print_r( agm_schema_status() );'` shows whether each pod comes from the database or
from the plugin.

Pods' dotted lookups through a relationship (`location.city`, or magic tags such as
`{@location.city}`) don't work on fields defined in code. The components don't use them.

## Shortcodes

The full option lists are in the docblock at the top of each file in `includes/`.

### `[agm_link]`: a link from AGM Links

```
[agm_link key="giving-online" variant="button-primary" label="Give Now" open="modal"]
```

| Option    | Values                                                                     |
|-----------|----------------------------------------------------------------------------|
| `key`     | agm_links slug (required)                                                  |
| `variant` | `inline` (default), `button-primary`, `button-secondary`, `button-outline` |
| `label`   | text override (default: the record's Default Label, then its title)        |
| `open`    | `same` (default), `new-tab`, `modal` (Church Center URLs only)             |
| `icon`    | optional icon name, shown inside the link                                  |

### `[agm_address]`: an address from AGM Locations

```
[agm_address location="eldridge-st" format="stacked" directions="yes"]
```

| Option       | Values                                                  |
|--------------|---------------------------------------------------------|
| `location`   | agm_locations slug (required)                           |
| `format`     | `inline` (default), `short`, `stacked`, `full`          |
| `directions` | `yes` or `no` (default `no`; always shown with `full`)  |
| `separator`  | `short` format only: text between fields (default `\|`) |
| `icon`       | optional icon name, e.g. `church` or `map-pin`          |

### `[agm_gathering]`: a service or meeting time from AGM Gatherings

```
[agm_gathering key="sunday-worship" format="card"]
```

| Option   | Values                                                                                                        |
|----------|---------------------------------------------------------------------------------------------------------------|
| `key`    | agm_gatherings slug (required)                                                                                |
| `format` | `compact` (default: name and when), `card` (adds where, online link and summary), `short` (when only, inline) |
| `icon`   | optional icon name, e.g. `clock` or `church`                                                                  |

### `[agm_contact]`: contact details from AGM Settings

```
[agm_contact item="phone" label="Call us: "]
```

| Option   | Values                                                              |
|----------|---------------------------------------------------------------------|
| `item`   | `phone`, `fax`, `email`, `mailing-address`, `legal-name` (required) |
| `format` | `inline` (default) or `stacked`; `mailing-address` only             |
| `label`  | optional text shown before the value                                |
| `icon`   | optional icon name, e.g. `mail` or `phone`                          |

### `[agm_social]`: social profile links

```
[agm_social networks="facebook,instagram,youtube" display="icons"]
```

| Option     | Values                                                                                                 |
|------------|--------------------------------------------------------------------------------------------------------|
| `networks` | optional comma-separated list, which also sets the order (default: every supported network with a URL) |
| `display`  | `icons` (default), `text`, `both`                                                                      |
| `open`     | `same` (default), `new-tab`                                                                            |

Supported networks: facebook, instagram, youtube, twitter (X), flickr.

To set a network's URL, create an AGM Link and set **Social network** in its Social profile box.
Its Destination URL is used, and its Default Label is the visible text. If there is no published
link for a network, the URL in the Osmosis Theme Options is used.

### `[agm_group]`: several components as one unit

```
[agm_group]
[agm_gathering key="sunday-worship" format="short"]
[agm_address location="eldridge-st" format="stacked"]
[/agm_group]
```

Put each shortcode inside on its own line. Any other text inside the group is ignored.
In the classic editor button and the block, choose **Group (several components)**, then add and
set up each component. In WPBakery, add an **AGM Group** element and put AGM elements inside it.
A group typed inside a Text Block also renders.

### Inside Osmosis theme elements

AGM shortcodes also work inside the content of these Osmosis elements, which don't run shortcodes
themselves: Icon Box, Callout, Promo, Quote, Slogan and List. There, `[agm_address format="stacked"]`
and `[agm_contact item="mailing-address" format="stacked"]` render as lines in the element's
paragraph, like typed text. Gathering cards, social links and groups are blocks, so they don't sit
well inside those elements. Add more element tags with the `agm_theme_content_tags` filter.

### Icons

Outline icons from Tabler Icons (MIT, see `icons-LICENSE.txt`): `church`, `map-pin`, `clock`,
`calendar`, `mail`, `phone`, `fax`, `heart`, `video`, `arrow-right`. The list is in
`agm_icons()` in `includes/helpers.php`. Icons are decorative only, so the text next to them must
make sense on its own.

## Where Used

**AGM Components > Where Used** lists every AGM record and the pages, posts (including drafts and
private ones) and widgets that use it. It also lists problems:

- a reference to a slug that has no record
- a reference to an unpublished record
- two published links set to the same social network

Each record's edit screen also has a **Where used** box. Check it before renaming a slug.
Slider Revolution slides, theme options and other plugins' settings aren't scanned.

## Development

Plain PHP, CSS and vanilla JS. No Composer and no npm build step.

```
agm-components.php     plugin header and constants; loads includes/
includes/              one file per component, plus the content types, helpers, design tokens,
                       WPBakery, pickers, Where Used and the admin menu
assets/                front-end CSS and the editor picker JS and CSS
bin/build.sh           release build (not included in the zip)
```

### Build

```
bin/build.sh
```

The script:

- stops if there are uncommitted changes
- runs `php -l` on every PHP file
- runs `node --check` on every JS file (skipped with a notice if node isn't installed)
- checks that the plugin header version matches `AGM_COMPONENTS_VERSION`
- writes `dist/agm-components-<version>.zip` from the committed HEAD with `git archive`

Files marked `export-ignore` in `.gitattributes` (README, CHANGELOG, `bin/` and dot files) are
left out of the zip.

### Release

1. Bump the version in **both** places in `agm-components.php`: the `Version:` header line and
   the `AGM_COMPONENTS_VERSION` define.
2. Add the release to `CHANGELOG.md`.
3. Commit, then tag it: `git tag -a vX.Y.Z`.
4. Run `bin/build.sh`.

The zip's top-level folder must stay `agm-components/`. WordPress uses it to recognize the
installed plugin and offer the replacement.

## License

MIT, see `LICENSE`. Use it, change it and share it freely; keep the copyright notice.
The bundled Tabler Icons are also MIT (`icons-LICENSE.txt`).
