# AGM Components

A WordPress plugin that keeps a church website's shared facts in one place and shows them
consistently. Links, locations, gatherings (service and meeting times), organization contact
details, ministries, people and sermons are stored as structured content in
[Pods](https://pods.io/), and rendered on pages and in widgets as shortcodes. Change a phone
number, address or service time once and it updates everywhere it appears.

## Features

- **Content types:** AGM Links, AGM Locations, AGM Gatherings, AGM Ministries (ministries and
  serving teams), AGM People, AGM Sermons with sermon series, and an AGM Settings page, with their
  fields. The plugin defines them itself, so there is nothing to set up in Pods Admin.
- **Components:** shortcodes for links and buttons, addresses, gathering times, contact details,
  social profile links, groups of these, card grids, ministry and people cards, sermon players,
  and previous / next navigation.
- **Hero band:** `[agm_hero]`, a full-width band with an image or self-hosted video background, a
  heading, an intro and up to two buttons, with a pause control and reduced-motion handling.
- **Pages for records:** every ministry, team, person and sermon has its own page, and every sermon
  series has a page of its own. A page for any other type registered in the type registry
  (see Developer hooks) comes with it, with shared categories, a filter and previous / next links.
  They work with any theme. Cards can show a placeholder (one image, or the initials) for records
  without a photo.
- **Sermon import:** creates sermon records from a YouTube playlist (optional, off until you turn it on).
- **Editor pickers:** components can be added without typing shortcodes:
  - **WPBakery:** Add Element > AGM Components, including **AGM Group** and **AGM Cards** containers,
    **AGM Ministry**, **AGM Person**, **AGM Sermon** and **AGM Previous / Next**.
  - **Classic editor:** an **AGM Component** button beside Add Media builds the shortcode and
    inserts it at the cursor.
  - **Block-based widgets:** an **AGM Components** block category, with one entry per component
    and a live preview.

  The classic editor button and the block offer the link, address, gathering, contact and social
  components and groups. The card, ministry, person, sermon and previous / next components are
  added as shortcodes or with WPBakery.
- **Where Used report:** shows which pages, posts and widgets use each record, and lists problems.
- **Site images:** asset roles on media items (header, card, detail and so on) say what an image is for,
  with the recommended size. Image pickers show only the images that fit, and the editor is warned about
  images that are too small, the wrong shape or too heavy.
- **Image sizes:** the sizes the components request, and an optional switch to stop making
  generated copies that nothing uses.
- **Design tokens:** colors, radii and spacing as CSS custom properties (`--agm-color-action-primary-bg`
  and so on), defined in DTCG JSON files in `tokens/` and generated into a stylesheet and a PHP file,
  read from the Osmosis theme when it is active, and overridable with a filter.
- **One admin menu:** everything is under **AGM Components** in wp-admin.

Record dropdowns list published records only (and, for people, only those set to show on the website). Draft, private or trashed records render nothing.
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

| Item          | What it is                                                              |
|---------------|-------------------------------------------------------------------------|
| Gatherings    | AGM Gatherings records                                                  |
| Links         | AGM Links records                                                       |
| Locations     | AGM Locations records                                                   |
| Ministries    | AGM Ministries records (ministries and serving teams)                   |
| People        | AGM People records                                                      |
| Sermons       | AGM Sermons records                                                     |
| Series        | the sermon series (a taxonomy of sermons)                               |
| Categories    | the shared categories (a taxonomy for ministries, people and other record types) |
| Audiences     | the audiences of ministries (a taxonomy that other record types can use)  |
| Settings      | the AGM Settings page (contact details, back links, sermon import)      |
| Sermon import | check the YouTube playlist, upload a CSV, see the log, restore discards |
| Image sizes   | which generated copies are made for new uploads, and where each size is used |
| Where Used    | the Where Used report                                                   |

Asset roles are managed under **Media > Asset roles** (see Site images).

## Content types

Shortcodes find records by their slug. Slugs use dashes (`giving-online`, not `giving_online`):
underscores become dashes when a published record is saved, and a shortcode key written with
underscores still finds its record. Fields marked * are required.

| Pod              | Fields                                                                                  |
|------------------|-----------------------------------------------------------------------------------------|
| `agm_links`      | Destination\* (web, email, phone or text, see [Link destinations](#link-destinations)), Default Label\*, Social network |
| `agm_locations`  | Street Address\*, Address Line 2, City\*, State\*, Postal Code\*, Country\* (default US), Directions URL, Parking Information, Accessibility Information |
| `agm_gatherings` | Day\*, Start Time\*, End Time, Location (an AGM Location), Online Link (an AGM Link), Summary, Attendance Mode\* (online, hybrid, in person) |
| `agm_ministries` | Type\* (ministry or serving team, default ministry), Subtitle, Summary (160 characters at most), Description, Highlights, Video URL, Gathering (an AGM Gathering), Contact (an email address or phone number), Sign-up link (an AGM Link), Sign-up button label, Leaders (AGM People, several), Show on the website (on by default), Sort order. The featured image is the card and page picture. |
| `agm_people`     | Role, Subtitle, Summary (160 characters at most), Body, Highlights (one per line, plain text), a **Video** box: Video URL (a YouTube or Vimeo address, or a YouTube playlist), Video title (the text on the video card or cover), Video placement (Small card or Opens the story), Video cover (image), Photo gallery (images, in order), Hero image, Hero focus, Group (any of pastor, staff, leader, member), Social links (one profile address per line), Show on the website (off by default), Sort order, and Consent recorded on (administrators only). The featured image is the photo. |
| `agm_sermons`    | Service date, YouTube video ID (11 characters), Sermon start (`h:mm:ss`, `mm:ss` or seconds), Preacher (an AGM Person), Preacher (name), Scripture, Audio URL, Notes, and Thumbnail URL (filled by the import). The featured image is the poster. |
| `agm_series`     | The sermon series, a taxonomy of sermons. Artwork, Start date and End date, plus the standard name and description. |
| `agm_category`   | Categories: the shared taxonomy of the record types (attached to ministries and people; more types can use it). Sort order, Back page (optional), plus the standard name, parent and description. Two levels: a parent and its children. No public pages. |
| `agm_audience`   | Audiences: a shared taxonomy of record types (attached to ministries). Sort order, plus the standard name, slug and description. A flat list. No public pages. |
| `agm_settings`   | Legal Name, Main Phone, Fax, Public Email, Mailing Address Line 1 and 2, Mailing City, Mailing State, Mailing Postal Code, Back links (one page per record type: ministries, serving teams, people, sermons, and any type added to the registry), YouTube playlist ID, Check the playlist automatically, How often to check, Status of imported sermons, Placeholders (one choice and one image per record type that offers it: people) |

Notes on the newer types:

- **Ministries** are sorted by Sort order (lowest first), then by title. Leaders are chosen on the
  ministry. A person's page lists the ministries they lead from that, so there is nothing to keep
  in sync. The Contact field is shown whenever it is filled in. The Sign-up button label replaces
  "Join the Team" (serving teams) or "Learn More" (ministries).
- **People** are private by default. A person appears on the website only when **Show on the
  website** (the `visibility` field; it was `show_on_site`, and Bio is now Body) is on and the
  record is published. Anyone else is left out of every list, card, link,
  previous / next bar, search result, REST response (for people who cannot edit) and sitemap, and
  their page returns "not found" (the preview of a draft still works for editors). Consent
  recorded on is for the office's own records and is never output anywhere.
- **Sermons** show the preacher from the person record when that person is shown on the website,
  and otherwise the Preacher (name) text.
- Description, Body and Notes are rich text and may contain shortcodes.
- The **Back links** in AGM Settings choose the page each previous / next bar returns to. When one
  is empty the plugin looks for the page at `/ministries/`, `/serve/`, `/leadership/` and
  `/sermons/`.

#### Parent categories

One type can hold several lists, for example two collections that each have their own grid page.
Make a top-level category for each list and put the list's categories under it as children.

- `category="<parent slug>"` shows the records in the parent and all its children. A new child shows up
  without editing the page.
- `filter="category"` on such a grid shows only that parent's children, in Sort order.
- A grid with `category="<parent slug>"` lists its cards in the Previous / Next order: the records on the
  parent itself, then each child in Sort order; within each, Sort order then title. A record in several
  children counts under the first. A record filed under two parents is placed by its child within the parent the
  grid names. `limit` counts after this ordering. A grid naming several categories does the same, in the
  categories' Sort order. Grids without `category`, or naming only categories without children, keep Sort
  order then title.
- Previous / Next run through the whole parent: the records filed on the parent itself, then each child
  in Sort order; within each, Sort order then title. Records not shown on the website are skipped.
- Back goes to the **Back page** of the record's first category, else that of its parent, else to the
  Back link in AGM Settings.
- A record in several categories follows its first category: the parent with the lowest Sort order, then
  that parent's child with the lowest Sort order. It has one page, so its Back and Previous / Next follow
  that parent even when it is opened from another grid.
- The **Category** line on a record's page lists the child names, not the parent.
- A child's Sort order decides its place; give a new child a number higher than its siblings to put it last.

Categories with no parent and no children work as they did before. Only two levels are used; a deeper
category counts as part of its top-level ancestor.

#### Audiences

Who a record is for. Editors manage the list under **AGM Components > Audiences** and tick audiences on a
ministry. New audiences are added only on that screen, not from the record.

- **Sort order** is the order of the filter buttons, lowest first; ties are ordered by name. A new audience
  starts at 0, so it comes first. The five that the plugin creates have 10 to 50.
- The **slug** is what `audience="..."` names on pages. Changing it breaks those pages. Renaming is safe.
- The list is flat: a parent is ignored.
- There is no wildcard. A record with no audience shows only when no filter button is chosen; a record for
  several audiences gets each one ticked.
- `audience="all"` means every record, alone or in a list, so do not add an audience whose slug is `all`.
- Audiences do not change categories, Back links, Previous / Next or card order, and nothing is printed on
  the record's page.
- After editing audiences, clear any page cache.

**Upgrading from 0.17.0 or earlier.** On the first request after the update, the plugin creates Women, Men,
Youth, Kids and Families (keeping an existing audience with the same slug), and ticks them on each ministry
from its old `audience` meta. It runs once, continues if it is interrupted, and does not create an audience
again after it has been renamed or deleted. The old meta stays in the database and nothing else reads it.
"All" is not an audience: ministries that had no other one are listed in a notice to Editors and
administrators, until each has an audience or someone clicks **Hide this notice**.

Where the ministries pod is defined in the database, the old Audience field stays on the edit screen, where
it is no longer used. Remove the field in Pods Admin after the update; the stored values stay. **Do not delete
the pod:** that deletes the records.

#### Shared fields

Every record type that opts in uses the same field names for the same meaning:

| Field        | Type                           | Meaning                                                              |
|--------------|--------------------------------|----------------------------------------------------------------------|
| title        | core                           | Name of the record                                                   |
| `subtitle`   | text, 120 characters at most   | One line under the title, on cards and on the page                   |
| `summary`    | text, 160 characters at most   | Card text                                                            |
| `body`       | rich text                      | The text of the record's own page                                    |
| featured image | core                         | The card and page picture                                            |
| `media_url`  | URL                            | A YouTube or Vimeo address, or a YouTube playlist address (shown as a video on the page) |
| `media_title` | text, 80 characters at most | The video's label |
| `media_placement` | `card` or `lead`          | Sidebar pages: a small card, or a video that opens the story; empty = `card` |
| `media_cover` | image                         | Cover of a video that opens the story |
| `highlights` | text, one item per line        | Shown as a list                                                      |
| `visibility` | yes / no                       | "Show on the website". Off: no page (not found), and left out of lists, search, REST and the sitemap |
| `sort_order` | number                         | Manual order; ties by title                                          |

Visibility defaults to **off for people** (consent) and **on for ministries** and other types;
a ministry saved before the field existed counts as shown. Ministries keep `description` as their
body field (the type registry maps it). Types keep their own extra fields (ministries: gathering,
sign-up link, leaders; people: role, group, consent date).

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
[agm_link key="giving-online" emphasis="primary" label="Give Now" open="modal"]
[agm_link page="1383" emphasis="secondary"]
[agm_link href="/history/" label="Our story"]
```

| Option    | Values                                                                                                      |
|-----------|-------------------------------------------------------------------------------------------------------------|
| `key`     | agm_links slug: a link record, for external or reused addresses                                             |
| `page`    | ID of a published page or post, an internal link that survives a change of address (label: the title)       |
| `href`    | an internal path such as `/history/` (one leading slash, no scheme). Anything else renders nothing          |
| `emphasis` | `primary`, `secondary` or `tertiary` (default: a text link). See [Emphasis](#emphasis)                      |
| `size`    | `sm` for a smaller button (buttons only: primary and secondary)                                             |
| `variant` | older names, still work: see [Emphasis](#emphasis). `emphasis` wins when both are given                     |
| `label`   | text override (default: the record's Default Label, then its title)                                         |
| `open`    | `same` (default), `new-tab`, `modal` (Church Center URLs only). Ignored for email, phone and text links     |
| `icon`    | optional icon name, shown inside the link                                                                   |

Give one of `key`, `page` or `href`. If several are given, `key` wins, then `page`, then `href`.
External addresses always go through a link record, so they can be changed in one place.

#### Link destinations

The **Destination** of a link record is a web address, an email address, a phone number to call or a
number to text. To change one kind into another, edit the record: every place that uses it follows.

| Type this | Stored as |
|-----------|-----------|
| `https://example.org`, `example.org` | a web address, saved as before |
| `name@example.org` or `mailto:name@example.org` | `mailto:name@example.org` |
| `name@example.org?subject=Hello there` | `mailto:name@example.org?subject=Hello%20there` |
| `tel:(212) 555-0100`, `tel:+45 12 34 56 78` | `tel:+12125550100`, `tel:+4512345678` |
| `tel:212-555-0100 x123` (also `ext. 123`, `#123`) | `tel:+12125550100,123` (a pause, then the extension) |
| `sms:212-555-0100?body=HELLO` | `sms:+12125550100?body=HELLO` |
| `sms:12345`, `tel:988` | short codes, kept as typed (3, 5 or 6 digits for `sms:`, 3 for `tel:`) |

A number needs 10 digits (US), or `+` and the country code. A phone number without `tel:` or `sms:`
is refused, because it could mean either. So are other schemes (`javascript:`, `data:`,
`whatsapp:` and the like), more than one address or number, any email option other than `subject`,
any text option other than `body`, and values over 255 characters. A refused value is not saved and
the message says why.

Calls and texts often do nothing on a computer, so put the number in the label, where it can be read
and dialed by hand. A prefilled text message is not filled in on every phone. An email address is
obfuscated against address harvesters, in the link and in a label that shows it (a card's subtitle
and text are printed as typed). `[agm_social]` still takes web addresses only.

Where the links pod is defined in the database, its field label and description stay as set in Pods
Admin; saving and output follow the rules above. Pods' own magic tags show Pods' version of the
value; the components do not use them.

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
Its Destination is used (web addresses only), and its Default Label is the visible text. If there is no published
link for a network, the URL in the Osmosis Theme Options is used. A record's own profiles (the Social
links field, for example on a person) are shown on its page and never in `[agm_social]`.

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

### `[agm_cards]` and `[agm_card]`: a grid of cards

```
[agm_cards]
[agm_card title="Faith" image="2369" link="/about/"]Keep Christ central in every aspect of life.[/agm_card]
[agm_card title="…Multiplies" label="Grace Multiplies" image="1285" image_style="photo" subtitle="Read Pastor Lou's Vision" page="1383" button="Envision Tomorrow"]Face the future together.[/agm_card]
[/agm_cards]
```

Equal-height cards in a responsive grid. Only `[agm_card]` shortcodes inside the grid are shown.

| `[agm_cards]` option | Values                                                                                                   |
|----------------------|----------------------------------------------------------------------------------------------------------|
| `style`              | `bordered` (default), or `media`: borderless white cards with the picture edge to edge, for a light band |
| `size`               | `default` (narrow cards), or `wide` (for directory pages)                                                |
| `rounded`            | `yes` (default) or `no`                                                                                  |
| `button_emphasis`    | `primary`, `secondary` (default; `tertiary` in a timeline) or `tertiary`: the emphasis of the buttons of all its cards, including cards from records. See [Emphasis](#emphasis) |
| `card_link`          | `button` (default): a button at the bottom of each card. `card`: no button; the whole card is the link (see [Whole-card link](#whole-card-link)). The grid's value wins over the record type's (people use `card`); any other value counts as not set |
| `layout`             | `grid` (default) or `timeline` (see [Timeline layout](#timeline-layout)). Any other value counts as `grid`, and so does `timeline` with a `source` |
| `class`              | optional extra CSS class                                                                                 |
| `source`             | optional: fill the grid from records instead of `[agm_card]` items (see the next sections)               |

| `[agm_card]` option | Values                                                                                                       |
|---------------------|--------------------------------------------------------------------------------------------------------------|
| `title`             | required; shown as a heading                                                                                 |
| `label`             | optional accessible name for the title, for a shortened or decorated title                                   |
| `image`             | optional media library ID. The picture is decoration and never a link                                        |
| `image_style`       | `icon` (default: small framed picture), `photo` (16:9), `square` (1:1)                                       |
| `subtitle`          | optional line under the title                                                                                |
| `link`              | optional: an internal path starting with `/`, or the key of an AGM link                                      |
| `page`              | optional: ID of a published page or post (wins over `link`)                                                  |
| `button`            | optional button label. Without a button, the title is the link. Not shown with `card_link="card"` on the grid |
| `button_emphasis`   | `primary`, `secondary` or `tertiary`: this card's button. Default: the grid's `button_emphasis`. See [Emphasis](#emphasis) |
| `open`              | `same` (default), `new-tab`, or `modal` (Church Center pop-up, Church Center links only). Also applies to a whole-card link. Ignored for email, phone and text links |
| `icon`              | optional icon above the title: any name in the Icons list below. An unknown name shows no icon               |
| `icon_size`         | `md` (default, 36px) or `sm` (30px, for a 4-across grid)                                                      |
| `marker`            | optional short plain text above the card, such as a number. Shown only in the timeline layout                  |

The text between the tags may run over several lines; line breaks are kept and other markup is
removed. These components may sit in the text and render in place: `[agm_contact]`, `[agm_address]`,
`[agm_gathering]` and `[agm_link]` (filter `agm_card_body_shortcodes`). For example:

```
[agm_card title="By Mail" icon="mail"]Mail checks payable to:
Abounding Grace Ministries
[agm_contact item="mailing-address" format="stacked"][/agm_card]
```

A card whose link cannot be shown is
shown without the link. In WPBakery use **AGM Cards** and put **AGM Card** elements inside it.

#### Timeline layout

`layout="timeline"` puts hand-written cards along a line, in the order they are entered. Nothing is sorted or
read from the marker text.

```
[agm_cards layout="timeline"]
[agm_card marker="Step one" title="First things" image="123" link="/some-page/" button="Continue reading"]Text[/agm_card]
[agm_card marker="Step two" title="What came next" image="124"]More text[/agm_card]
[/agm_cards]
```

Each card shows, from top to bottom, a marker bar (only when the card has a `marker`), the photo (3:2, not
cropped on the server, anchored to the top), the title, the text and the button. Behind it all, the same photo
is shown again, lightened and pinned to the screen while the card scrolls over it. A card without a photo has
a white background.

- From 760px wide, the line runs down the middle and the cards alternate left and right, starting on the left.
  Narrower, there is one column with the line on the left.
- `style`, `size` and the cards' `image_style` are ignored. `layout="timeline"` with a `source` is a normal grid.
- Buttons are `tertiary` unless `button_emphasis` says otherwise, and their accessible name includes the title
  (for example "Continue reading: First things").
- `card_link="card"` works, and the marker bar is part of the click area.
- With reduced motion, the background photo scrolls with its card. In print, it is left out and the cards
  are in one column.
- Use a full-width column. In a narrow column the cards become very thin.

**Animation limit.** Anything that puts a CSS `transform`, `filter`, `perspective`, `will-change` or `contain` on
the row, the column or another wrapper around the timeline stops the photo from being pinned: it is then placed
at the top of that wrapper and scrolls away with the page, so most cards lose their background photo and the
others show it wrongly sized. A WPBakery entrance animation (**CSS Animation**) does this. Osmosis removes that
setting from rows and columns and ignores a saved value, so there it cannot happen; with another theme, leave it
at None.

In the WPBakery front-end editor the cards are shown as a plain grid, so that each one can be edited.

#### Cards from records

`source` fills the grid from records. The sources below use the media style, so put them on a light band.
`ministries` and `people` are built in; a type added to the registry (see Developer hooks) brings its own source name.

```
[agm_cards source="ministries" type="ministry" audience="women,youth" limit="6" filter="audience"]
[agm_cards source="ministries" type="team" limit="3"]
[agm_cards source="people" group="pastor,staff"]
[agm_cards source="people" filter="category" card_link="button" button="Meet them"]
[agm_cards source="sermons" series="series-slug" limit="6" order="desc"]
[agm_cards source="series" limit="4"]
```

People cards show the role under the name, or the Subtitle for someone with no role.

| Source       | Options                                                                                                                  |
|--------------|--------------------------------------------------------------------------------------------------------------------------|
| `ministries` | `type`: `ministry` or `team` (default: both together). `audience`: one or more audience slugs, separated by commas (`all`: every record; see [Audiences](#audiences)). `limit`. `filter="audience"`. Wide cards by default. |
| `people`     | `group`: one or more of `pastor`, `staff`, `leader`, `member`, separated by commas (default: everyone). `limit`. Only people set to show on the website. |
| `sermons`    | `series`: a series slug. `limit` (12 when left out, 100 at most). `order`: `desc` (default, newest first) or `asc`.      |
| `series`     | `limit` (24 when left out, 100 at most). Series that have published sermons, newest first.                               |

`style`, `size`, `rounded`, `card_link`, `button_emphasis` and `class` work with every source and replace the source's defaults.
Cards for ministries, people and other registered types show the image, title, Subtitle and Summary,
and link to their own page. People cards link with the whole card; the other types have a **Learn More**
button.

Every source also takes `skip`, `show_more`, `text_picture` and `text_picture_image`. They are used only with a
`source`; hand-written cards and timelines ignore them.

| Option               | Values                                                                                                             |
|----------------------|--------------------------------------------------------------------------------------------------------------------|
| `skip`               | A number: leaves out the first N cards of the grid's own order (default 0).                                        |
| `show_more`          | A number: N cards at first, and a **Show More** button for N more each time (default: off). See Show More.         |
| `text_picture`       | `yes` or `no` (default): a picture made from text for cards with no featured image. See Text pictures.             |
| `text_picture_image` | Attachment ID of the background of the text pictures (default: plain navy).                                        |

The order of work is: the source's filters (category, audience, series and so on), its sort order, then `skip`,
then `limit`, then Show More. `limit` is the most cards in the grid **after** skipping. With `show_more` and no
`limit`, sermons and series show all of them, up to 100; without `show_more` they keep their defaults of 12 and 24.

To show the newest sermon large and the next ones below it, without repeating it:

```
[agm_sermon latest="1"]
[agm_cards source="sermons" skip="1" show_more="6"]
```

Both use the same order (service date, newest first). With `series` on one, put the same `series` on the other.
`order="asc"` lists the oldest first, so `skip="1"` then drops the **oldest** sermon, not the newest.

These options work for every record source (`ministries`, `people` and added types):

| Option     | Values                                                                                                                       |
|------------|------------------------------------------------------------------------------------------------------------------------------|
| `category` | One or more category slugs, separated by commas. Keeps records in at least one of them (types that use categories). A parent includes all its children. |
| `button`   | The button label on every card (default: Learn More). Not shown when the whole card is the link.                             |
| `filter`   | `category` (any type with categories), `audience` (types with audiences: ministries) or `group` (people). More facets can be added with the `agm_card_facets` filter. |

`filter` adds a row of buttons (All, then each value in use) above the grid. A button shows only the
records for that value. The buttons for `category` are in the categories' Sort order, for `group` in
the order pastor, staff, leader, member, and for `audience` in the audiences' Sort order. The status line
reads "N ministries shown", "N teams shown" (with `type="team"`), "N people shown", or the type's own
plural. The buttons and the status line appear only when JavaScript runs, so without it every card
stays visible. Records that are not shown on the website are not in the grid or the counts.
When `category` names a parent (see [Parent categories](#parent-categories)), the buttons are that
parent's children.

#### Show More

`show_more="6"` shows six cards and a **Show More** button; each press shows six more, and the button goes away
when all of them are on screen. Every card is in the page, so without JavaScript all of them show and there is no
button, and no further request is made. Pictures of cards that are not shown yet are not loaded.

After a press, keyboard focus moves to the title of the first new card, and a status line reads, for example,
"12 of 20 people shown". With `filter`, a filter button starts again at the first six matches, and the filter's
own status line gives the count. No button appears when the grid has no more cards than the number.

#### Text pictures

`text_picture="yes"` gives a card with no featured image a picture made from text, over `text_picture_image` or
plain navy. The text is real text, not part of an image file.

| Source                         | Text                  |
|--------------------------------|-----------------------|
| `sermons`                      | The scripture         |
| `series`                       | The series name       |
| `ministries`, `people`, others | The Subtitle          |

The picture of a card is the first of these that exists:

1. The record's featured image (for a series, its artwork).
2. The text picture, when it is turned on and the text field is filled.
3. The video thumbnail (sermons).
4. The placeholder for records without a photo.
5. No picture.

The background is drawn at 25% opacity on the brand navy with white text, so the text keeps 6.4:1 or better even
over a pure white picture. It is at least 15px (12px on pictures narrower than 140px); after three lines it
is cut off with an ellipsis, and screen readers still get all of it. The text is not repeated in the card's subtitle line.

#### Whole-card link

With `card_link="card"` (the default for people) a card has no button. Its title is the one link, followed by
a small arrow, and a click or tap anywhere on the card opens it; Command or Ctrl click and middle click open
a new tab. There is one Tab stop per card, and its name is the title (or the card's `label`). Links inside
the card, for example in its text, keep working on their own. Text on such a card is harder to select with
the mouse. A card without a link does not change.

#### Records without a photo

A record without a featured image gets a card with no picture. Under **AGM Components > Settings**,
**People: placeholder for records without a photo** changes that for the whole type:

| Value            | What the card shows                                                                  |
|------------------|--------------------------------------------------------------------------------------|
| `None` (default) | No picture                                                                           |
| `Image`          | The one image chosen in **People: placeholder image** (square, 600 x 600 or larger)  |
| `Initials`       | White letters from the title on the brand navy, built with CSS (no image is loaded)  |

`Image` with no image chosen, or with one that was deleted, is the same as `None`.

The placeholder shows on the type's grid cards, in the grid's own image shape, and on the Previous / Next
cards at the end of a record page. It never shows on the record's own page, in its hero, gallery or video
cover, or in the picture used for sharing, and it is never saved to the record. Adding a featured image
replaces it with no other step; removing the image brings it back. It is decoration: the image has empty
alternative text and screen readers skip the initials, since the card's title carries the name.

The initials are the first letter of the first word and of the last word of the title, uppercase, accents
kept. Leading titles (Pastor, Rev, Reverend, Dr, Mr, Mrs, Ms, Miss, Min, Minister, Elder, Deacon,
Deaconess) and trailing suffixes (Jr, Sr, II, III, IV, and anything after a comma) are skipped, with or
without a period. Two people joined by "and" or "&" give the first letter of each first name. Words
without a letter are ignored. One word gives one letter; no letter gives a plain panel. The lists can be
changed with the `agm_title_initials_words` filter.

| Title pattern         | Initials |
|-----------------------|----------|
| Rev. First M. Last    | FL       |
| Dr. First Last, MD    | FL       |
| First de la Last      | FL       |
| First and Second Last | FS       |
| First Last Jr.        | FL       |

So that a placeholder does not hide a missing photo, the type's admin list has a **No photo** view of the
records without a featured image.

### `[agm_hero]`: a band with an image or video background

```
[agm_hero image="2401" video="2405" video_webm="2406" heading="Welcome home"
          button1_page="3508" button1_label="Plan your visit"
          button2_link="giving-online" button2_label="Give" button2_open="modal"]
Two short sentences of intro. Line breaks are kept.
[/agm_hero]
```

| Option                  | Values                                                                                        |
|-------------------------|-----------------------------------------------------------------------------------------------|
| `image`                 | attachment ID of an image (required): the still background, and the poster when there is a video |
| `video`                 | attachment ID of an MP4 from the media library (optional)                                     |
| `video_webm`            | attachment ID of a WebM (optional second source, offered first; needs `video`)                |
| `heading`               | plain text (required)                                                                         |
| `heading_level`         | `auto` (default), `h1`, `h2`, `h3`                                                            |
| text between the tags   | the intro: plain text, line breaks kept, other markup and shortcodes removed                  |
| `button1_*`, `button2_*` | `_page` (post ID) or `_link` (`/path/` or the key of an AGM link; `_page` wins), `_label`, `_emphasis` (`primary`, `secondary`, `tertiary`; button 1 defaults to primary, button 2 to secondary), `_open` (`same`, `new-tab`, `modal`; ignored for email, phone and text links) |
| `overlay`               | `60`, `70` (default), `80`, `90`: opacity of the dark layer, in percent                       |
| `height`                | `sm`, `md` (default, about 470px at 1366px wide), `lg`                                        |
| `focus`                 | `center` (default), `top`, `bottom`, `left`, `right`, `top-left`, `top-right`, `bottom-left`, `bottom-right`, or `"X% Y%"` (0 to 100) |
| `devices`               | `no` (default) or `yes`: play the video on phones and tablets                                 |
| `class`                 | extra CSS classes                                                                             |
| `kicker`                | plain text: a small line above the heading (optional)                                         |
| `scrim`                 | `no` (default) or `yes`: instead of the flat overlay, the text sits at the bottom of the band on a gradient that darkens only the text area (white text 4.5:1 or better over a white picture) |

Nothing shows when the heading or the image is missing, or the image is not an image file. A video that
is not an MP4 is dropped and the hero shows the image; a bad button is skipped. Editors see an HTML
comment saying why. The buttons use the emphasis scale (see Emphasis below) on the dark overlay, so a
secondary button has white text there.

- **Heading level.** `auto` gives `h1` for the first hero on a page when the theme shows no page title
  (Osmosis: the page's "Disable title" option), otherwise `h2`. Choose a level by the page outline, never
  by size. Filter: `agm_hero_heading_level`.
- **Overlay and contrast.** The overlay is a flat layer of `color-overlay-bg` (indigo). At the default 70%
  white text keeps 5.5:1 even over a pure white frame; 60% gives 4.05:1 and is only for dark media.
  The plugin can't see inside a video, so check the brightest frame.
- **Video.** The page HTML never holds a video address in a `src`: the script adds the sources, and
  nothing downloads until playback is allowed and the band is on screen. With reduced motion, Save-Data or an earlier pause the
  visitor sees the poster and a Play button. The pause is remembered across the site until they press
  Play. On phones and tablets (width at or below `size-breakpoint-device`, 1023px, or a touch-only
  screen) the poster is shown with no button, unless `devices="yes"`. Without JavaScript the poster is
  shown. A hero further down the page starts when it scrolls into view, and pauses while it is off screen. The control is a real button whose name changes between
  "Pause background video" and "Play background video".
- **Media.** Image about 1920 x 720. Video: 10 to 20 seconds, under 5 MB, H.264 MP4 with no audio track and
  `+faststart` (`ffmpeg -i in.mov -an -c:v libx264 -pix_fmt yuv420p -movflags +faststart out.mp4`), and
  optionally a WebM. Videos must be in the media library; they are not embedded from other sites.
- **Placement.** In WPBakery put AGM Hero in a row with **Section Type: Full Width Element** and no
  padding. Existing theme-row video heroes are not replaced; swapping them is a content step.
- **Editors.** AGM Hero is a WPBakery element, with a Choose button for the video files. It is not in the
  editor picker or the block: the hero is a page-layout element.
- **Asset roles.** With the asset roles feature, images with the Hero role come first in the image
  picker, and the `agm-hero` image size is used when the image has it. Filter: `agm_hero_image_size`.

### `[agm_ministry]` and `[agm_person]`: one card

```
[agm_ministry key="youth"]
[agm_person key="jane-doe"]
```

| Option                          | Values                                                                      |
|---------------------------------|-----------------------------------------------------------------------------|
| `key`                           | the record's slug (required)                                                |
| `style`, `size`, `rounded`, `class` | the same as `[agm_cards]` (default: media style; ministries wide)       |
| `card_link`                     | `button` or `card`, as on `[agm_cards]` (default: the type's own; people `card`) |

Nothing shows when the record is not published, or when the person is not set to show on the website.

### `[agm_nav]`: previous / next links

```
[agm_nav]
```

The bar that links to the previous record, back to the list page and to the next record: "Previous:
Youth", "Back to Ministries", "Next: Vessels of Honor". It takes no options and shows the bar of
the page being viewed, so it renders on the page of a ministry, serving team, person or sermon and
nothing anywhere else. Those pages already start with the bar; use the shortcode to place it again,
for example at the end of a long description. For ministries, people and other registered types the
order is: the first category's parent and all its children (see [Parent categories](#parent-categories)),
then Sort order, then title; records that are not shown are skipped. Ministries and teams are separate sequences. Sermons follow their series by service
date (or all sermons when they have no series). There is no wrap-around: at the ends the slot stays
empty and **Back** stays centred. **Back** is a secondary button and Previous / Next are tertiary
links. In WPBakery use **AGM Previous / Next**.

### `[agm_gallery]`: a photo grid

```
[agm_gallery images="12,34,56" label="Photos"]
```

| Option   | Meaning |
|----------|---------|
| `images` | Media Library attachment IDs, in display order (required). Missing files and non-images are skipped. |
| `label`  | Accessible name of the list (default "Photos"). |
| `display` | `grid` (default) or `preview`, a short form of the gallery (below). |

Photos keep their own proportions (no cropping), in rows that fill left to right, then down. Each one links
to the large file; with JavaScript it opens in a dialog with Previous, Next and Close buttons, the arrow
keys move between photos and Escape closes it. Nothing moves by itself. Without JavaScript the link opens
the large file. Images load lazily. Alt text and captions come from the Media Library. A record page shows
the same grid from its **Photo gallery** field, or the preview on a sidebar record page.

**Preview** (`display="preview"`, two photos or more):

- on a wide gallery (560px or more): one large photo and four small ones, cropped square, with a "View all N photos"
  button when there are more than 5; two to four photos make a simple row;
- on a narrow one: three small photos and a "+N" tile (with four photos or fewer, all are shown);
- the editor's order decides which photos are shown. Every control, and every photo, opens the viewer, which shows
  all the photos uncropped and in order;
- without JavaScript, "View all" and "+N" show every photo on the page.

The full grid stays the default of `[agm_gallery]`.

### `[agm_sermon]`: a sermon with its player

```
[agm_sermon latest="1"]
[agm_sermon key="sermon-slug"]
```

| Option   | Values                                                                              |
|----------|-------------------------------------------------------------------------------------|
| `latest` | `1` shows the newest published sermon (by service date)                             |
| `key`    | the slug of a sermon (wins over `latest`)                                           |
| `series` | with `latest`: the slug of a series, for the newest sermon of that series          |
| `class`  | optional extra CSS class                                                            |

Shows a poster with a play button, then the title, date, preacher, series, scripture and a "Watch the
full service" link to YouTube (a tertiary link). The video loads from `youtube-nocookie.com` only after the visitor
presses play, starting at the sermon's start time, so a page makes no request to YouTube or Google
until then. Without JavaScript the poster is a plain link to the video. A sermon with no video but
an audio URL shows an audio player instead. The poster is the featured image, otherwise the local copy
of the YouTube thumbnail made by the import, otherwise text only. Lists of sermons are
`[agm_cards source="sermons"]`.

### Inside Osmosis theme elements

AGM shortcodes also work inside the content of these Osmosis elements, which don't run shortcodes
themselves: Icon Box, Callout, Promo, Quote, Slogan and List. There, `[agm_address format="stacked"]`
and `[agm_contact item="mailing-address" format="stacked"]` render as lines in the element's
paragraph, like typed text. Gathering cards, social links and groups are blocks, so they don't sit
well inside those elements. Add more element tags with the `agm_theme_content_tags` filter.

### Icons

Outline icons from Tabler Icons (MIT, see `icons-LICENSE.txt`): `church`, `map-pin`, `clock`,
`calendar`, `calendar-check`, `mail`, `phone`, `fax`, `heart`, `video`, `arrow-right`, `desktop`,
`mobile`, `chart-line`, `key`, `lifebuoy`. The list is in
`agm_icons()` in `includes/helpers.php`. Icons are decorative only, so the text next to them must
make sense on its own.

## Buttons, colors and dark surfaces

### Emphasis

One prominence scale is shared by every component that shows an action. It says how important the
action is; colour is not part of the name, because the surface behind it (light or dark) decides the
colours (see Dark surfaces).

| `emphasis`  | On a light surface                                                              | On a dark surface                                                  | Use                                |
|-------------|----------------------------------------------------------------------------------|--------------------------------------------------------------------|------------------------------------|
| `primary`   | filled indigo, white text; hover: transparent with indigo text                   | filled gold, indigo text; hover: transparent with gold text        | the one main action in a section   |
| `secondary` | transparent, indigo border and text; hover fills indigo with white text          | transparent, gold border and text; hover fills gold with indigo text | supporting actions               |
| `tertiary`  | a text link in the surrounding text colour, underlined in indigo; `icon="arrow-right"` works | the same, underlined in gold                           | low-key links                      |

- `size="sm"` is separate from emphasis: a smaller button (primary and secondary only).
- Tertiary stays identifiable as a link without colour: it is always underlined.
- Every level has the keyboard focus outline, and every combination reaches 4.5:1 for text and 3:1 for borders.
- A card (`.agm-card`) is always a light surface, so its button keeps the light colours inside a dark band.

Where it applies:

| Component                                    | How                                                                        |
|----------------------------------------------|----------------------------------------------------------------------------|
| `[agm_link]`                                 | `emphasis="primary\|secondary\|tertiary"` (default tertiary)                  |
| `[agm_card]`, `[agm_cards]` (also from records) | `button_emphasis` (default secondary); a card's own value wins over the grid's |
| `[agm_nav]`                                  | fixed: Back is secondary, Previous / Next are tertiary                     |
| `[agm_sermon]`                               | fixed: "Watch the full service" is tertiary                                |
| Hand-written buttons                         | `agm-button agm-button--primary`, `--secondary` or `--tertiary`            |

Older `[agm_link variant="..."]` values keep working and show as the emphasis below. When both `variant`
and `emphasis` are given, `emphasis` wins. **Where Used** lists every link that still has a `variant`
as "to tidy up".

| Old `variant`      | Shows as    |
|--------------------|-------------|
| `inline`           | `tertiary`  |
| `button-primary`   | `primary`   |
| `button-outline`   | `secondary` |
| `button-brand`     | `secondary` |
| `button-accent`    | `primary`   |
| `button-secondary` | `primary`   |

`button-secondary` used to be a button filled in the dark secondary colour. There is no such level any
more, so it shows as a filled primary button; change those by hand (Where Used lists them), to
`emphasis="primary"` or `emphasis="secondary"` (outline). The editor pickers and WPBakery offer only
`emphasis`; an older link keeps its `variant` until someone chooses an emphasis.

### Buttons

One set of button classes is shared by every component, so a button written by hand looks exactly
like a shortcode button:

```html
<a class="agm-button agm-button--secondary" href="/give/">Give</a>
```

| Class                   | Look                                                                         |
|-------------------------|------------------------------------------------------------------------------|
| `agm-button`            | required on every button (shape, padding, font, focus outline)               |
| `agm-button--primary`   | primary emphasis                                                             |
| `agm-button--secondary` | secondary emphasis (an outline; it used to be a filled dark button)          |
| `agm-button--tertiary`  | tertiary emphasis: a plain underlined text link                              |
| `agm-button--sm`        | add to a primary or secondary button for a smaller button                    |

`agm-button--outline` and `agm-button--brand` (= secondary), `agm-button--accent` (= primary) and the
`.agm-link--button-*` classes are kept as aliases for one more minor release; use the classes above.

Buttons have a visible keyboard focus outline and use the `--agm-radius-button` radius (6px).
Use a hand-written button for a link on one page; prefer an AGM Link record
(`[agm_link key="..." emphasis="secondary"]`) for an external address or one used in several places,
because Where Used can then report it.

### Dark surfaces

Put `class="agm-on-dark"` (in WPBakery: Extra class name) on a row or section with a dark
background. Inside it the semantic action tokens are remapped (see Design tokens), so primary
buttons turn gold with indigo text, secondary buttons get a gold border and text, and tertiary
links get a gold underline, with no change to the markup. `color-primary`, `color-primary-hover` and
`color-on-primary` follow, so icons and other parts that read them stay visible. Muted text (dates,
captions, subtitles, status lines) turns light grey and headings turn white. The details of `[agm_sermon]`
are light, with preacher and series links styled like tertiary links, and the card filter's buttons are white
(filled white with navy text when pressed or hovered). `agm-band-dark` is
recognized as an alias for content that already uses that class.
With the Osmosis theme the footer (`#grve-footer`) counts as a dark surface automatically, as long as
the accent color reaches 4.5:1 against the footer color (`color-surface-dark`).

Cards (`.agm-card`) and `.agm-on-light` are light surfaces: they reset the tokens to the light values,
so a white card inside a dark band keeps a readable button.

Filters: `agm_dark_surface_selectors` and `agm_light_surface_selectors` add or remove selectors;
`agm_components_dark_tokens` changes the remapped values.

### Design tokens

Colors, radii and spacing are CSS custom properties named `--agm-<token>` (for example
`--agm-color-action-primary-bg`). They come in three groups, defined in `tokens/` in the
[DTCG](https://tr.designtokens.org/format/) format:

- **Base** (`tokens/base.json`): the palette and raw values, such as `color-indigo-900` (`#262262`),
  `color-gold-400`, `color-navy-950`, `size-radius-md`, `size-breakpoint-device` (1023px, the widest
  screen treated as a phone or tablet) and `space-md`.
- **Semantic** (`tokens/semantic.json`): what components read, as references to base tokens. The action
  tokens are in the table below, plus `color-text`, `color-heading`, `color-border`, `color-muted` and
  `color-surface-dark`, and `color-overlay-bg` and `color-overlay-text` (the hero overlay and its text).
  `tokens/semantic.dark.json` remaps them on dark surfaces.
- **Aliases** (`tokens/aliases.json`): the 0.10 names, `color-primary`, `color-primary-hover`,
  `color-on-primary`, `color-secondary`, `color-on-secondary`, `color-accent`, `color-accent-hover`,
  `color-on-accent`, `color-brand-navy`, `font-family`, `radius`, `radius-button` and `radius-card`.
  Custom CSS that uses them keeps working. A filter on an alias changes only that variable; components
  read the semantic names, so filter those.

The button typography tokens (`button-padding`, `button-font-weight`, `button-letter-spacing`,
`button-text-transform`) are in `tokens/base.json` for now.

| Semantic token                                          | Light surface | Dark surface |
|---------------------------------------------------------|---------------|--------------|
| `color-action-primary-bg`                               | `#262262`     | `#e0b84f`    |
| `color-action-primary-bg-hover`                         | transparent   | same         |
| `color-action-primary-text`                             | `#ffffff`     | `#262262`    |
| `color-action-primary-text-hover`                       | `#262262`     | `#e0b84f`    |
| `color-action-secondary-border`, `-text`                | `#262262`     | `#e0b84f`    |
| `color-action-secondary-bg-hover`                       | `#262262`     | `#e0b84f`    |
| `color-action-secondary-text-hover`                     | `#ffffff`     | `#262262`    |
| `color-action-tertiary-text`, `-text-hover`             | surrounding text color | same |
| `color-action-tertiary-underline`                       | `#262262`     | `#e0b84f`    |
| `color-action-tertiary-underline-hover`                 | `#3a4a9f`     | `#f0cf7a`    |
| `color-heading`                                         | `#1e1e3f`     | `#ffffff`    |
| `color-muted`                                           | `#6b6b6b`     | `#ddddea`    |

Precedence, lowest first:

1. The generated defaults (`includes/tokens-generated.php`, the same values as `assets/agm-tokens.css`).
2. The Osmosis Theme Options, when that theme is active. They replace base tokens, and everything that
   refers to them follows:

   | Theme Options setting       | Token              |
   |-----------------------------|--------------------|
   | Primary 1 color             | `color-indigo-900` |
   | Primary 1 hover color       | `color-indigo-600` |
   | Primary 2 color             | `color-gold-400`   |
   | Bottom bar background color | `color-navy-950`   |
   | Body text color             | `color-text`       |
   | Heading color               | `color-heading`    |
   | Border color                | `color-border`     |
   | Body font                   | `font-family-body` |

   `color-navy-800` (`color-brand-navy`, used by cards and record headers) is fixed and never read from the theme.
3. Contrast checks: a text color that would be under 4.5:1 on its background (primary text on the
   primary fill, secondary hover text, `color-on-secondary`, `color-on-accent`) is replaced by white or
   near-black.
4. The `agm_components_tokens` filter, which wins.

To change one, for example the button radius:

```php
add_filter( 'agm_components_tokens', function ( $tokens ) {
	$tokens['radius-button'] = '999px';
	return $tokens;
} );
```

To change the palette itself, edit the JSON and rebuild (see Development > Design tokens).

## Records, pages and routing

Ministries, serving teams, people and sermons have their own pages: `/ministries/<slug>/`,
`/people/<slug>/` and `/sermons/<slug>/`. Sermon series have `/sermons/series/<slug>/`. The types
have no archive page, so `/ministries/`, `/serve/` and `/sermons/` stay ordinary pages that you
build with the components above. A page under one of those bases (such as `/sermons/toolbox/`)
always wins over a record with the same slug, and a record cannot be given a slug that such a page
has.

The pages are added through the page content, so they work with any theme and show the theme's own
title and layout. A record page has one of two layouts, chosen per type with the registry's `layout` key,
and in both each part is left out when it is empty. Both start with the header. A stacked page then has the previous / back / next
bar; a sidebar page has its own navigation (below). The header (under Osmosis) is the type's own field (a person's role), else the type's name
(Ministries, Serving Teams, People), then the title. A category never takes this place.

**Stacked** (`stacked`, the default: ministries and serving teams):

1. the video from Video URL (YouTube or Vimeo), else the picture
2. the Subtitle, the Highlights list and the Body
3. the photo gallery (Photo gallery field), uncropped, click to enlarge
4. the details

**Sidebar** (`sidebar`: people): the body comes first and everything else stays out of its way. In place of the
previous / back / next bar there is a small link back at the top ("‹ Leadership", the title of the Back page) and,
at the end of the page, a full-width "More from <Back page>" band with the Previous and Next records as cards
(picture and full title) and a button to the whole list. A card is left out when there is no such record, and the
band when there is neither.

Between them, a narrow column (the picture, the Highlights, the video card and the details) sits beside a wide one
(the photo gallery and the Body). The columns appear when the content area is at least 900px wide; narrower, it is
one column in the order picture, highlights, gallery, body, video, details, and:

- **Highlights** are a closed "Highlights" bar that opens on tap (open, with no bar, on wide screens);
- the **photo gallery** is shown as its preview (see `[agm_gallery]`), a slim row of three photos and a "+N" tile;
- **images in the Body** are full width and do not float.

The video from Video URL is a small card with a play button, labelled with **Video title** (else "Watch the video",
or "Watch the playlist"). Nothing is shown when Video URL is empty. It plays in a dialog; without JavaScript the card
links to the video. The featured image is shown when there is no hero and the photo gallery does not hold the
same image (the same Media Library item; a cropped copy uploaded separately counts as a different photo). With
nothing for the narrow column, the wide one takes the full width. The Subtitle is in the header (at the top of the wide column under themes that show their
own title).

**Video placement.** Set on a record, `lead` ("Opens the story") puts a large 16:9 player at the top of the wide
column, followed by the Body and then the photo gallery, with no video card. The Highlights bar stays above it in
one column. The cover is the **Video cover**, else the first gallery photo, else the featured image (not with a
hero), else a plain panel. The Video title (or "Watch the video") is on the cover over a dark band (contrast at least
4.5:1). It plays in place; nothing is requested from YouTube or Vimeo before play; without JavaScript the cover links
to the video. When the cover is the featured image, the narrow column does not repeat it. Empty or any other value
means `card`, and without a usable Video URL the field does nothing. On the edit screen, Video placement and Video
cover appear once Video URL has a value; hiding them keeps their values.

**Video addresses.** YouTube and Vimeo videos, and YouTube playlists (`youtube.com/playlist?list=...` or
`/embed/videoseries?list=...`), unlisted ones too. Video files cannot be uploaded. A `watch?v=...&list=...` address plays that one video. Each record takes one video or
playlist; others can be links in the Body.

The details are the type's own field when the header does not show it (a person's role under other
themes), the category ("Category: ..."), then the type's own details:

- **Ministry or team:** meeting time, leaders (only people shown on the website), contact and sign-up button.
- **Person:** the ministries they lead.

**Record hero.** Setting **Hero image** on a record (people) replaces the compact header with a full-width
photo band: the title as the page heading, the header line above it and the Subtitle below. **Hero focus**
says which part of the photo stays in view when the band crops it. The whole picture is used, not the Hero role's
cropped size: the 2048 px copy, else the largest uncropped copy of about 1920 px or wider, else the original, with
smaller copies in `srcset` (the original is left out of `srcset` when a copy is shown). With a hero, the featured image is not shown on the page (it stays the card picture,
and a video player shows its title panel as poster); changing one never changes the other. Clearing the field, or
deleting the image from the Media Library, brings back the compact header (editors see an HTML comment for
a deleted image). Under themes that show their own title, the hero is not shown.

In a stacked page (and where a type uses the player) the video is a poster with a play button. Nothing is requested from YouTube or Vimeo until a visitor
presses play (YouTube then loads from `youtube-nocookie.com`, Vimeo with `dnt=1`); the poster is the
record's featured image, or its title on a plain panel. Without JavaScript the poster is a link to the video.

**Social links.** A record with a Social links field shows its profiles as icons in the details, after the
category. One address per line; the network comes from the address (Facebook, Instagram, YouTube, X, Flickr).
Other addresses, including email addresses, are skipped. Each link is read out as "Network: record title".

Sermons and the series page have their own layout:

- **Sermon:** the bar, player, details and notes. The bar follows the series by service date; a sermon
  with no series goes through all sermons.
- **Series:** artwork, description and its sermons, oldest first.

The bar's **Back** button goes to the page chosen in AGM Settings (Back link: ministries, serving
teams, people, sermons, and one for each added type), or the Back page of the record's category when
one is set, and for a sermon in a series to the series page.

Under the Osmosis theme these pages use the theme's page template, so they have no post
author, date or comments. Change the list of types with the `agm_osmosis_page_template_types` filter.
The plugin shows its own picture on these pages only under Osmosis, because other themes show the
featured image themselves (filter `agm_record_show_image`).
Under Osmosis the theme's tall title bar is replaced by a compact navy header with a small line above
the title (a person's role, Ministries, Serving Teams, People, or the sermon's series), and the picture is at most
720px wide (16:9). Other themes keep their own title (filter `agm_record_header`).

Rewrite rules are rebuilt automatically once after the plugin is installed or updated.

### Edit links

Signed-in people see a small **Edit** link on the records they may edit; it opens the record's edit screen in a
new tab. The permission is checked for each record (`edit_post`), not by role, so someone who may edit only their
own records sees it only on those. Visitors get nothing: no hidden link, no style, no script.

Where it shows:

- on cards from a record source (ministries and serving teams, people, sermons and added types), in the top corner
  of the picture, or on the card's top edge when it has no picture;
- on a single record placed with a shortcode, such as `[agm_person]` or `[agm_sermon]`;
- on the record's own page, near the title.

Hand-written `[agm_card]` items, series cards, Previous / Next cards and shared settings (service times,
addresses, contact details) have none. On a card that is one big link, the Edit link opens only the edit screen;
the rest of the card opens the record.

**Switch.** On pages with a record you may edit, the toolbar has **Hide edit links** / **Show edit links**. The
choice is kept for your account until you change it. The same setting is on your profile screen ("Show an Edit
link on records when viewing the site"), which is the way to use it on phones and narrow windows (WordPress shows
no plugin items in the toolbar there) and with the toolbar turned off.

**Caching.** Site pages for signed-in visitors are marked do-not-cache (no-cache headers and `DONOTCACHEPAGE`),
so a page with edit links does not reach a shared cache. Signed-out requests are not affected.

The links are left out of feeds, REST responses, excerpts, print, the page builder's front-end editor and the
Customizer.

## Sermon import

**AGM Components > Sermon import** creates sermon records from a YouTube playlist. It reads the
public feed (`https://www.youtube.com/feeds/videos.xml?playlist_id=<ID>`, no API key). The ID is the
**YouTube playlist ID** in AGM Settings; empty means the channel's automatic Live streams playlist.

- **Off by default.** Nothing is read from YouTube until an administrator turns on **Check the
  playlist automatically** in AGM Settings. Then WordPress checks twice a day, or once a day (**How
  often to check**). WP-Cron runs when someone visits the site, so a check can be late on a quiet day.
- **Check now** runs the import at once, and works either way. Only administrators can run it.
- Each new video becomes a sermon with the status set in AGM Settings (**Status of imported
  sermons**, default draft). A video that already has a sermon (in any status, including the trash) is
  never created again, and the import never changes a record's status. Videos that have not started
  yet are picked up later.
- A copy of each video's thumbnail is saved in `wp-content/uploads/agm-sermons/` (not in the Media
  Library), so visitors' browsers never request an image from YouTube. A failed download is logged
  and the poster is text only.
- **Discard** (a row action in the Sermons list) moves a sermon to the trash and remembers its video ID,
  so it is never imported again (for a duplicate stream or a non-service video). **Restore** on the
  Sermon import page takes the video off the list.
- The page shows the settings, the discard list and a log of the last 20 runs (seen, created, updated,
  skipped, errors, and which fields changed). A missing feed or one with no entries is logged as an
  error.

### What to write on YouTube

The video title may be written as `Title | Preacher | Date`, which fills the title, Preacher (name) and
service date. Without a date, the service date is the published time in New York, moved back to the
Sunday when it falls on a Sunday or on a Monday before noon, because streams are often published after
midnight.

The description may hold three labeled lines, anywhere in it. All other text is ignored:

```
Scripture: Romans 5:20
Series: Rooted in Grace
Sermon start: 1:05:20
```

- Labels are not case sensitive. Each starts its own line, and the first line with a value counts.
- **Sermon start** is `h:mm:ss`, `mm:ss` or seconds. Without this line, the first chapter whose name
  starts with "Message" or "Sermon" gives the start (`1:05:20 Message: Grace`; the names can be
  changed with the `agm_sermons_chapter_names` filter).
- **Series** is matched by name, ignoring case, or by slug, so a series renamed in WordPress is still
  found. A series that does not exist is created and noted in the log, so a typo is easy to spot. The
  import never renames or deletes a series.
- A Scripture line over 255 characters, a Series line over 200, a line with a web address in it, or a
  start that is not a time is ignored and noted in the log.

### Later edits on YouTube

Each run also brings existing sermons up to date (title, preacher, service date, scripture, series and
sermon start). The import remembers what it wrote, and:

- A field that someone edited in WordPress is left alone.
- A value removed on YouTube stays on the site.
- A field emptied in WordPress is filled again on the next run. That is also how to hand a field back
  to YouTube.
- The slug follows the title and date while a sermon is a draft that was never published, unless it
  was typed by hand. After that the address never changes. A draft restored from the trash also keeps
  its slug (WordPress gives it a publish date when it is trashed).
- Sermons in the trash and discarded videos are not touched. A sermon that is open in the editor waits
  for the next run.
- The feed holds only the newest 15 videos, so edits to older ones are not picked up.

Sermons that existed before 0.17.0 have nothing remembered. On their first run, a field that equals
what YouTube says now counts as written by the import and follows later edits; a different one stays.
**After updating, click Check now once before changing titles on YouTube**, so that existing sermons
are recognised as the import's own.

### Older videos (CSV)

For videos older than the newest 15, upload a **CSV file** with the columns
`youtube_id,title,date,preacher,scripture,series,sermon_start`. Only `youtube_id` is required. The header
row is optional; with it the columns may be in any order, without it they are read in the order above.
Write the date as `2026-12-14` and the sermon start as `1:05:20`, and save the file as **CSV UTF-8**.

New sermons are drafts. For a video that already has a sermon, an upload only fills empty fields: a
corrected cell does not replace a value (edit the record instead). CSV values count as typed by hand,
except that one which equals what YouTube says follows later edits there.

## Where Used

**AGM Components > Where Used** lists every AGM record and the pages, posts (including drafts and
private ones) and widgets that use it. It also lists problems:

- a reference to a slug that has no record
- a reference to an unpublished record
- a reference to a person who is not set to show on the website
- a `page="..."` link to a page or post that is missing or not published
- an `href="..."` that is not an internal path
- two published links set to the same social network
- `[agm_link variant="..."]` with an old style: it still works; the row says which `emphasis` to use
- an `[agm_hero]` without a heading or image, or with a file of the wrong type in `image`, `video` or `video_webm`

It also lists the pages and posts linked with `page="..."`, the internal paths linked with
`href="..."` (hero buttons count, like card links), the media files used by `[agm_hero]` (background
image and videos, under **Media used by components**), and the other components in use (card grids by source, `[agm_nav]`,
`[agm_sermon latest="1"]`, contact, social and group). Ministries, people and sermons are
tracked by the `key` of `[agm_ministry]`, `[agm_person]` and `[agm_sermon]`.

Each record's edit screen also has a **Where used** box. Check it before renaming a slug.
Slider Revolution slides, theme options and other plugins' settings aren't scanned.

## Site images

Site assets are the images that make up the layouts: headers, card photos, record photos, icons, people.
They are kept apart from other photos with **asset roles**.

**Roles.** **Media > Asset roles** lists them. Six are created once, on the first admin page load after the
plugin is updated, and are ordinary terms from then on (rename, add, remove; a role you delete is not
created again):

| Role   | Recommended size | Ratio | Largest file | Slot           | Image size   |
|--------|------------------|-------|--------------|----------------|--------------|
| header | 1920 x 640       | 3:1   | 250 KB       | `page_header`  | `agm-header` |
| hero   | 1920 x 720       | 8:3   | 400 KB       | `hero`         | `agm-hero`   |
| card   | 1120 x 630       | 16:9  | 150 KB       | `card_photo`   | `agm-card`   |
| detail | 1440 x 810       | 16:9  | 250 KB       | `record_photo` | `agm-detail` |
| icon   | 600 x 600        | 1:1   | 60 KB        | `card_icon`    | (none)       |
| people | 800 x 800        | 1:1   | 120 KB       | `person_photo` | `agm-square` |

What a role does comes from its fields, not its name: recommended width and height, aspect ratio, largest
file size in KB, the **slots** it applies to, and an optional **image size** that components use for images
with this role. The description is shown to editors as guidance. An image can have several roles. Assign
them in the media modal or on the attachment's edit screen.

**Slots** are the places an image is picked: `page_header`, `hero`, `card_photo`, `card_icon`,
`record_photo`, `person_photo` and `gallery_photo`. They come from the `agm_asset_slots` filter, so a new one is code
plus a tick box on a role. A role you add with a slot appears in that slot's pickers at once.

**Pickers.** Each AGM image picker declares its slot and shows only images whose role covers it:
the AGM Card image in WPBakery (`card_photo`, or `card_icon` when the picture style is Icon), and the
featured image of a record (`record_photo`, `person_photo` for people, or the type's `image_slot`).
A **Show all images** box above the list shows every image. An image with no role, or a slot that no role
covers (the term was deleted or renamed), never leaves the picker empty: all images are shown, with a line
saying why. Add Media, other Pods file fields and other pickers are not filtered.

Gallery photos use the **Gallery photo** slot (size `large`, uncropped). No role covers it at first: tick
it on a role (for example a new Gallery role) to filter its picker.

A record's **Video cover** uses the **Record page photo** slot (Detail role, 16:9).

**Guidance.** An image with a role shows the role's recommended size, ratio and file size on its edit screen
and in the media modal, with a notice when the image is smaller than recommended, more than 5% off the
ratio, over the size limit, or lacks the role's generated size. Notices never block saving.

**Names.** `role-subject-size.webp` (for example `card-youth-1120x630.webp`). On upload an image with no role
gets the role whose slug is the part before the first dash, if that role exists. Turn this off on the
Image sizes page.

**Where Used** has a **Site images** section: images used in a slot whose role does not fit, and images
used by components that have no role.

To add a picker for a WPBakery image parameter or a featured image, add a target:

```php
add_filter( 'agm_asset_targets', function ( $targets ) {
	$targets[] = array( 'shortcode' => 'my_banner', 'param' => 'image', 'slot' => 'page_header' );
	// $targets[] = array( 'post_type' => 'my_type', 'featured' => true, 'slot' => 'record_photo' );
	return $targets;
} );
```

To request the right generated size in your own template:
`agm_asset_image_size( $attachment_id, 'card_photo', 'large' )` returns the size name to pass to
`wp_get_attachment_image()`. It uses the image's role, then the slot's own size, then the fallback, and
only a size this image actually has.

## Image sizes

The plugin registers sizes that match the layouts, and components request them (with `srcset`):

| Size          | Pixels      | Crop |
|---------------|-------------|------|
| `agm-header`  | 1920 x 640  | yes  |
| `agm-hero`    | 1920 x 720  | yes  |
| `agm-card`    | 1120 x 630  | yes  |
| `agm-card-sm` | 560 x 315   | yes  |
| `agm-detail`  | 1440 x 810  | yes  |
| `agm-square`  | 800 x 800   | yes  |

**AGM Components > Image sizes** lists every size WordPress knows (core, theme, AGM, other plugins) with a
**Generate for new uploads** box, all ticked by default so uploads behave as before. Unticking a size
skips it for **new uploads only**; existing files are never changed or deleted. `thumbnail` and
`medium` cannot be turned off (the Media Library uses them).

For each size the page shows whether AGM components request it, which pages name it in an element
(`img_size="..."`), and what the front end actually asked for. Themes request sizes in their templates, which
cannot be read from content, so the last part is "Unknown" until you tick **Log which sizes pages request**
and let visitors browse for a while. A size that is turned off but still requested falls back to the
full-size image: slower, not broken, and the page warns about it.

Existing images keep the copies they have. To add missing copies of sizes that are on:
`wp media regenerate --only-missing`. Plain `wp media regenerate` also deletes the copies of sizes that are
off; add `--skip-delete` to keep them.

## Developer hooks

Filters for changing how the plugin behaves. Put the code in a child theme or a small plugin.

| Filter                              | Arguments and return value                                                                                      |
|-------------------------------------|-----------------------------------------------------------------------------------------------------------------|
| `agm_components_tokens`             | `( array $tokens )`: the design tokens by name (without `--agm-`). Runs last, so it overrides computed colors.  |
| `agm_dark_surface_selectors`        | `( array $selectors )`: CSS selectors of dark surfaces (default `.agm-on-dark`, `.agm-band-dark`, and `#grve-footer` under Osmosis). |
| `agm_light_surface_selectors`       | `( array $selectors )`: CSS selectors of light surfaces that reset the dark remap (default `.agm-on-light`, `.agm-card`). |
| `agm_components_dark_tokens`        | `( array $dark, array $tokens )`: the tokens remapped on dark surfaces, name (without `--agm-`) => CSS value. |
| `agm_cards_source`                  | `( null $cards, string $source, array $atts )`: return an array of cards for `source="<name>"`, an empty array for "nothing to show", or leave `null` for an unknown source. `$atts` are the shortcode's own attributes. With `skip`, `limit` already includes it and the first cards are dropped afterwards: do not skip them again. |
| `agm_cards_defaults`                | `( array $defaults, string $source, array $atts )`: return `style`, `size`, `rounded` or `card_link` defaults for a source. They apply only to attributes the shortcode leaves out. |
| `agm_cards_output`                  | `( string $html, array $cards, array $atts )`: the finished grid; wrap or extend it (the card filter does).     |
| `agm_record_types`                  | `( array $types )`: the record type registry, post type => entry (see below).                                    |
| `agm_title_initials_words`          | `( array $lists )`: the words the initials skip, `titles` and `suffixes`, and the `joiners` between two names; case and trailing periods are ignored. |
| `agm_record_details_parts`          | `( array $parts, WP_Post $post, array $type, array $context )`: the parts of a record page's details slot, name => HTML, in order (`field`, `category`, then the type's own `type`). |
| `agm_card_facets`                   | `( array $facets )`: the ways a grid can be filtered, key => facet (see below).                                  |
| `agm_nav_context`                   | `( null $args, WP_Post $post )`: return the arguments of `agm_render_nav()` (`label`, `prev`, `next`, `back`, each a link as `array( 'url' => '/path/', 'title' => 'Name' )`) for a post, or `null`. |
| `agm_osmosis_page_template_types`   | `( array $post_types )`: record types that use the Osmosis page template (default: every registered type). |
| `agm_record_show_image`             | `( bool $show, int $post_id )`: whether a record's page adds its featured image (default: only under Osmosis).  |
| `agm_record_header`                 | `( bool $show, WP_Post $post )`: whether a record's page has the compact header instead of the theme title (default: only under Osmosis). |
| `agm_card_body_shortcodes`          | `( array $tags )`: shortcodes that may render inside `[agm_card]` text.                                          |
| `agm_series_wrapper`                | `( array $wrapper )`: `array( opening HTML, closing HTML )` that the series page sits in.                       |
| `agm_theme_content_tags`            | `( array $tags )`: Osmosis element shortcodes in which AGM shortcodes are rendered.                             |
| `agm_hero_heading_level`            | `( string $level, string $requested )`: the heading tag of an `[agm_hero]` (`h1`, `h2` or `h3`).               |
| `agm_hero_image_size`               | `( string|array $size, int $image_id )`: the image size used for a hero picture.                                |
| `agm_social_links`                  | `( array $links )`: the social links before `[agm_social]` renders them.                                        |
| `agm_social_network_hosts`          | `( array $hosts )`: network => host names that addresses on records are matched against.                        |
| `agm_load_church_center_modal`      | `( bool $load )`: return `false` to leave out the Church Center pop-up script.                                  |
| `agm_asset_slots`                   | `( array $slots )`: the image slots, key => label (see Site images).                                             |
| `agm_sermons_chapter_names`         | `( array $names )`: the chapter names that mark the sermon start in a video description (default `Message`, `Sermon`; see Sermon import). |
| `agm_asset_slot_sizes`              | `( array $sizes )`: the generated size a slot requests when no role names one, slot => size name.                |
| `agm_asset_targets`                 | `( array $targets )`: where an image is picked, so the picker filters by slot and Where Used checks it (see Site images). |
| `agm_asset_uses`                    | `( array $uses )`: the images components use, each `array( 'id', 'slots', 'label', 'url' )`, for the Site images report. |
| `agm_theme_image_sizes`             | `( array $names )`: the image sizes the active theme registers, for the Image sizes page (Osmosis: the `grve-` sizes). |

A card for `agm_cards_source` is an array with `title`, `label`, `image_id` (or `image_url` and
`image_alt`), `image_style` (`icon`, `photo` or `square`), `subtitle`, `text` (plain text), `meta`
(HTML strings, such as a `<time>`), `url` (relative), `button` (label), `classes`, `data`
(`data-*` attributes) and `placeholder` (`array( 'image_id' => ID )` or `array( 'initials' => 'AB' )`,
shown when the card has no picture). `image_uncropped` (true) makes a `photo` picture use an uncropped image
size. `picture_text` (plain text) is what the text picture shows when the grid turns it on. `record_id` (the
post ID of a record of a registered type) gives people who may edit it an [Edit link](#edit-links). Set
`image_style` explicitly. For example:

```php
add_filter( 'agm_cards_source', function ( $cards, $source, $atts ) {
	if ( 'events' !== $source ) {
		return $cards;
	}
	return array(
		array( 'title' => 'Easter Sunday', 'url' => '/easter/', 'button' => 'Learn More' ),
	);
}, 10, 3 );
```

#### Record types: `agm_record_types`

One entry per content type that gets cards, a filter, a page and previous / next links. A new kind of
content is a Pods type plus one entry here; nothing else is needed. Add it before `init`
(a plugin or a theme's `functions.php`). Keys that are left out take the defaults.

| Key                  | Meaning (default)                                                                                           |
|----------------------|-------------------------------------------------------------------------------------------------------------|
| `source`             | The `[agm_cards source="..."]` name (the post type without a leading `agm_`)                                |
| `label`              | Plural name: page kicker fallback, nav label, Back link setting (the post type's name)                     |
| `singular`, `plural` | Lowercase, for the filter's "3 people shown" (`item`, `items`)                                              |
| `category`           | `true` to use the shared categories (`false`)                                                               |
| `audience`           | `true` to use the audiences: tick boxes on the record, `filter="audience"` and `audience="..."` (`false`)     |
| `kicker_field`       | Meta key shown on the page's header line; the type's label when it is empty (none)                          |
| `fields`             | Vocabulary name => meta key, where they differ (for example `array( 'body' => 'description' )`; `post_content` allowed for the body) |
| `visibility_default` | `true` shown unless switched off, `false` hidden until switched on, `null` no visibility rule (`true`)      |
| `card`               | `style` (`media`), `size` (`default`), `image_style` (`photo`), `subtitle` (meta keys tried in order), `button` (`Learn More`), `link` (`button`; people use `card`), `picture_text` (the field of the text picture: a vocabulary name or `title`; `''` for none; `subtitle`) |
| `image_shape`        | `wide` or `square`, the picture on the page (`wide`)                                                        |
| `layout`             | `stacked` or `sidebar`, the page layout (`stacked`)                                                         |
| `gallery_display`    | `grid` or `preview`; used by the sidebar layout (`grid` for stacked, `preview` for sidebar)                 |
| `highlights_display` | `list` or `collapsible`; used by the sidebar layout (`list` / `collapsible`)                                |
| `video_display`      | `player` or `card`; used by the sidebar layout (`player` / `card`)                                          |
| `nav_style`          | `bar` or `band`; used by the sidebar layout (`bar` / `band`)                                                |
| `details`            | A callable `( WP_Post $post, array $type, array $context )` returning the HTML of the page's details part (none) |
| `subtypes`           | Optional: a meta field that splits the type into sequences with their own labels and Back link (ministries and serving teams) |
| `back_setting`, `back_fallback` | The AGM Settings field `nav_back_<name>` and the page path used when it is empty                    |
| `generic`            | `false` for a type that has its own cards, page and navigation (sermons) (`true`)                           |
| `image_slot`         | The asset slot of the featured image picker (`record_photo`; people use `person_photo`)                     |
| `placeholder`        | `true` to offer a placeholder setting for the type, for records without a photo (`false`; people use `true`) |

```php
add_filter( 'agm_record_types', function ( $types ) {
	$types['agm_events'] = array(
		'source'   => 'events',
		'label'    => 'Events',
		'singular' => 'event',
		'plural'   => 'events',
		'category' => true,
	);
	return $types;
} );
```

`[agm_cards source="events" filter="category"]`, the page at the type's own address and the previous /
next links then work. The type's Pods fields use the shared names above.

#### Filter facets: `agm_card_facets`

A facet is one way to sort records into filter buttons. Each entry is `key => array(...)` with
`label` (lowercase noun for "Filter by ..."), `applies` (a callable `( array $type ): bool`), `values`
(a callable `( int $post_id, array $type ): array` giving the record's values as slugs), `choices`
(a callable `( array $type ): array` giving every value => label, in button order) and `wildcard`
(a value that matches every button, or an empty string). `category`, `audience` and `group` are built in.
Two optional keys: `order => 'appearance'` puts the buttons in the order the values first appear on the
cards instead of the order of `choices`, and `keep_empty => true` writes an empty `data-<key>` attribute
on cards that have no value; the audience facet uses `keep_empty`. `any` is a shortcode value that means
"do not narrow" (audiences: `audience="all"`).
Two more: `expand` (a callable `( array $slugs, array $type ): array`) widens the values the shortcode's
attribute keeps, and `scope` (a callable `( array $choices, array $atts, array $type ): array`) returns the
choices the buttons of this grid may use. The category facet uses both for parent categories.
And `rank` (a callable `( array $named, array $type ): array` giving value => group rank) orders a grid's cards
by group, with `limit` after ordering; the category facet uses it for parent categories.

```php
add_filter( 'agm_card_facets', function ( $facets ) {
	$facets['venue'] = array(
		'label'    => 'venue',
		'applies'  => function ( $type ) { return 'agm_events' === $type['post_type']; },
		'values'   => function ( $id, $type ) { return array( sanitize_key( get_post_meta( $id, 'venue', true ) ) ); },
		'choices'  => function ( $type ) { return array( 'main' => 'Main hall', 'annex' => 'Annex' ); },
		'wildcard' => '',
	);
	return $facets;
} );
```

`agm_render_card()`, `agm_render_cards_grid()`, `agm_render_nav()`, `agm_link_target()` and
`agm_button_classes()` are the building blocks the components use. The `url` from `agm_link_target()`
may be a `mailto:` address already obfuscated with `antispambot()`; still escape it with `esc_url()`.

## Development

Plain PHP, CSS and vanilla JS. No Composer and no npm build step.

```
agm-components.php     plugin header and constants; loads includes/
includes/              one file per component, plus the content types, helpers, design tokens,
                       single pages, sermon import, WPBakery, pickers, Where Used and the admin menu
templates/             the series page template
assets/                front-end CSS and JS (cards filter, sermon player, hero band and its video control),
                       the generated token stylesheet and the editor picker JS and CSS
tokens/                design token sources in DTCG JSON (not included in the zip)
bin/build-tokens.php   generates assets/agm-tokens.css and includes/tokens-generated.php (not included in the zip)
bin/build.sh           release build (not included in the zip)
bin/release.sh         tag, push and publish a GitHub release (not included in the zip)
```

### Build

```
bin/build.sh
```

The script:

- stops if there are uncommitted changes
- runs `php -l` on every PHP file
- runs `node --check` on every JS file (skipped with a notice if node isn't installed)
- stops if the generated token files are out of date (`php bin/build-tokens.php --check`)
- checks that the plugin header version matches `AGM_COMPONENTS_VERSION`
- writes `dist/agm-components-<version>.zip` from the committed HEAD with `git archive`

Files marked `export-ignore` in `.gitattributes` (README, CHANGELOG, `bin/`, `tokens/` and dot files) are
left out of the zip. The generated token files are part of it, so WordPress never needs to run the build.

### Design tokens

The tokens live in `tokens/*.json` (base, semantic, aliases, and the dark-surface remap), in the DTCG
format, so a design tool can write them later. To change a color, radius or spacing value:

1. Edit the JSON (semantic and alias files hold references like `{color.indigo.900}` only).
2. Run `php bin/build-tokens.php`. It rewrites `assets/agm-tokens.css` and `includes/tokens-generated.php`,
   and stops with a message on a bad name, an unknown reference or a cycle.
3. Commit the JSON and both generated files.

`php bin/build-tokens.php --check` exits with 1 and names the file when a generated file differs from
the JSON; `bin/build.sh` runs it and refuses to build a zip with stale files. Plain PHP, no Node.

### Release

1. Bump the version in **both** places in `agm-components.php`: the `Version:` header line and
   the `AGM_COMPONENTS_VERSION` define.
2. Add the release to `CHANGELOG.md`.
3. Commit on `main`.
4. Run `bin/release.sh` (add `-y` to skip the question). It checks that the CHANGELOG has a
   section for the version and that the tag is new, builds the zip, tags `vX.Y.Z`, pushes `main`
   and the tag, creates the GitHub release with that CHANGELOG section as notes and the zip
   attached, and copies the zip to `~/Downloads`.

The zip's top-level folder must stay `agm-components/`. WordPress uses it to recognize the
installed plugin and offer the replacement.

## License

MIT, see `LICENSE`. Use it, change it and share it freely; keep the copyright notice.
The bundled Tabler Icons are also MIT (`icons-LICENSE.txt`).
