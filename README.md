# AGM Components

A small WordPress plugin for the church website. It renders shared content stored in
[Pods](https://pods.io/) (links, locations, gatherings and the AGM Settings page) as
shortcodes, so a phone number, address or service time is entered once and shown the same
way everywhere.

Editors don't need to type shortcodes:

- **WPBakery:** Add Element > AGM Components (link, address, gathering, contact, social, and
  AGM Group, a container for the others).
- **Classic editor:** an "AGM Component" button beside Add Media builds the shortcode and
  inserts it at the cursor.
- **Block-based widgets:** an "AGM Component" block with the same choices and a live preview.

Record dropdowns list published records only. Draft, private or trashed records render nothing.
When a component can't render, visitors see nothing and logged-in editors get an HTML comment
explaining why (view the page source).

The design spec lives outside this repo, in the church's technology project.

## Requirements

- WordPress 6.0+, PHP 7.4+
- **Pods** (required): pods `agm_links`, `agm_locations`, `agm_gatherings` and the settings pod
  `agm_settings`. An admin notice appears if Pods is not active. The plugin defines these pods and
  their fields itself (`includes/schema.php`), so a fresh site needs nothing set up in Pods Admin.
  Where a pod already exists in the database (made in Pods Admin, as on the live site), that one is
  used and the plugin only adds fields it has introduced since (the Social network field).
  `wp eval 'print_r( agm_schema_status() );'` shows which source each pod comes from.
- **WPBakery** (optional): only needed for the AGM Components elements.
- Built for the **Osmosis** theme: colors and font are read from its Theme Options, and so are social
  URLs for any network without an AGM Link (see `[agm_social]`).
  With another theme the built-in defaults apply.

## Shortcodes

The full option lists are in the docblocks at the top of each file in `includes/`.

### `[agm_link]` — links from AGM Links

```
[agm_link key="giving-online" variant="button-primary" label="Give Now" open="modal"]
```

| Option    | Values                                                                 |
|-----------|------------------------------------------------------------------------|
| `key`     | agm_links slug (required)                                              |
| `variant` | `inline` (default), `button-primary`, `button-secondary`, `button-outline` |
| `label`   | text override (default: the record's Default Label, then its title)    |
| `open`    | `same` (default), `new-tab`, `modal` (Church Center URLs only)         |
| `icon`    | optional icon name, shown inside the link                              |

### `[agm_address]` — addresses from AGM Locations

```
[agm_address location="eldridge-st" format="stacked" directions="yes"]
```

| Option       | Values                                                              |
|--------------|---------------------------------------------------------------------|
| `location`   | agm_locations slug (required)                                       |
| `format`     | `inline` (default), `short`, `stacked`, `full`                      |
| `directions` | `yes` / `no` (default `no`; always shown with `full`)               |
| `separator`  | `short` format only: text between fields (default `\|`)             |
| `icon`       | optional icon name, e.g. `church` or `map-pin`                      |

### `[agm_gathering]` — service and meeting times from AGM Gatherings

```
[agm_gathering key="sunday-worship" format="card"]
```

| Option   | Values                                                                        |
|----------|-------------------------------------------------------------------------------|
| `key`    | agm_gatherings slug (required)                                                |
| `format` | `compact` (default: name and when), `card` (adds where, online link, summary), `short` (when only, inline) |
| `icon`   | optional icon name, e.g. `clock` or `church`                                  |

### `[agm_contact]` — contact details from the AGM Settings page

```
[agm_contact item="phone" label="Call us: "]
```

| Option   | Values                                                              |
|----------|---------------------------------------------------------------------|
| `item`   | `phone`, `fax`, `email`, `mailing-address`, `legal-name` (required) |
| `format` | `inline` (default) or `stacked`; `mailing-address` only             |
| `label`  | optional text shown before the value                                |
| `icon`   | optional icon name, e.g. `mail` or `phone`                          |

### `[agm_social]` — social profile links

```
[agm_social networks="facebook,instagram,youtube" display="icons"]
```

| Option     | Values                                                                 |
|------------|------------------------------------------------------------------------|
| `networks` | optional comma-separated list, also sets the order (default: every supported network with a URL) |
| `display`  | `icons` (default), `text`, `both`                                      |
| `open`     | `same` (default), `new-tab`                                            |

Supported networks: facebook, instagram, youtube, twitter (X), flickr.

Where the URLs come from: an AGM Link with **Social network** set (in its "Social profile" box) is
the church's profile on that network; its Destination URL is used, and its Default Label becomes the
visible text. A network with no such published link falls back to the URL in the Osmosis Theme
Options. The Social network field is registered by the plugin, so there is nothing to add in Pods Admin.

## Moving the pod definitions into the plugin

Stage 1 (this version): the plugin defines the pods, but a pod that exists in the database wins.
Stage 2 removes the database copies so the plugin's definitions are the only ones. Records, field
values and AGM Settings are untouched: they are stored under the same names either way. Rehearsed on
the local copy of the live site; every record, setting, rendered component and page came out identical.

Steps on a site running this version:

1. Take a full database backup.
2. Delete the four pod definitions **with this plugin switched off for the command**, and without
   deleting content. With the plugin on, Pods tries to delete the plugin's Social network field too,
   fails partway with "Field not found", and leaves AGM Links without its database fields:

   ```
   wp --skip-plugins=agm-components eval 'foreach ( array( "agm_links", "agm_locations", "agm_gatherings", "agm_settings" ) as $n ) { var_dump( pods_api()->delete_pod( array( "name" => $n ), false, false ) ); }'
   ```

   Without WP-CLI (not rehearsed): switch the plugin off, delete each pod in Pods Admin without
   deleting its content, then switch the plugin back on. Pages show nothing for the AGM components
   while it is off, so do it quickly or out of hours.
3. Clear the Pods cache (Pods Admin > Settings > Clear Pods Cache), or settings such as Quick Edit
   keep their old values.
4. Check: `wp eval 'print_r( agm_schema_status() );'` shows `plugin` for all four, and Pods Admin
   lists them as "Code". Open a gathering (Location and Online Link still selected) and AGM Settings.

After stage 2, change the pods in `includes/schema.php`, not in Pods Admin (Pods Admin lists them as
"Code"). Pods' dotted lookups through a relationship (`location.city`, magic tags
like `{@location.city}`) do not work on code-defined fields; nothing on the site uses them.

## Where used

**AGM Components > Where Used** lists every AGM record and the pages, posts (drafts and private ones
included) and widgets that use it, plus problems: references to a slug with no record, references to
unpublished records, and two published links set to the same social network. Each AGM record's edit
screen also has a **Where used** box. Shortcodes find records by slug, so check here before renaming one.
Not scanned: Slider Revolution slides, theme options and other plugins' settings.

### `[agm_group]` — several components as one unit

```
[agm_group]
[agm_gathering key="sunday-worship" format="short"]
[agm_address location="eldridge-st" format="stacked"]
[/agm_group]
```

Each shortcode inside goes on its own line; any other text inside is ignored.
The classic editor button and the widgets block build groups too: choose **Group (several
components)**, then add and set up each component. In WPBakery, add an **AGM Group** element
and put AGM elements inside it. A group typed inside a Text Block stays text and still renders.

### Icons

Outline icons from Tabler Icons (MIT, see `icons-LICENSE.txt`): `church`, `map-pin`, `clock`,
`calendar`, `mail`, `phone`, `fax`, `heart`, `video`, `arrow-right`. The list is in
`agm_icons()` in `includes/helpers.php`. Icons are decorative only; the text next to them must
make sense on its own.

## Development

Plain PHP, CSS and vanilla JS. No Composer, npm build or local dev environment.

```
agm-components.php     plugin header, constants, loads includes/
includes/              one file per component, plus helpers, tokens, WPBakery and pickers
assets/                front-end CSS and the editor picker JS/CSS
bin/build.sh           release build (dev only, not in the zip)
```

### Build

```
bin/build.sh
```

The script stops if there are uncommitted changes, runs `php -l` on every PHP file and
`node --check` on every JS file (skipped with a notice if node isn't installed), checks that the
plugin header version matches `AGM_COMPONENTS_VERSION`, then writes
`dist/agm-components-<version>.zip` from the committed HEAD with `git archive`. Files marked
`export-ignore` in `.gitattributes` (README, CHANGELOG, `bin/`, dot files) are left out.

### Release

1. Bump the version in **both** places in `agm-components.php`: the `Version:` header line and
   the `AGM_COMPONENTS_VERSION` define.
2. Add the release to `CHANGELOG.md`.
3. Commit, then tag: `git tag vX.Y.Z`.
4. Run `bin/build.sh`.
5. In WordPress, go to Plugins > Add New > Upload Plugin, upload
   `dist/agm-components-X.Y.Z.zip`, and choose **Replace current with uploaded**.

The zip's top-level folder must stay `agm-components/`: WordPress uses it to recognize the
installed plugin and offer the replacement.
