# Changelog

## 0.18.0

### What to do after updating

- **Open wp-admin once and read the Audiences notice** if there is one: it lists ministries that were tagged only All. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- **Clear the page cache** (cache plugin, host or CDN), and again after editing audiences. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- Where the ministries pod is defined in the database, then **remove the old Audience field** in Pods Admin. Remove only the field; do not delete the pod. `wp eval 'print_r( agm_schema_status() );'` shows where each pod comes from. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))

### What changes on the live site on install

- Ministries tagged **All** no longer show under every filter button. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- `audience="all"` shows every ministry. Before, it showed only those tagged All. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- The audience filter buttons follow each audience's Sort order (Women, Men, Youth, Kids, Families), not the order in which they appear on the cards. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- A link record now refuses a value that is not an address, instead of turning it into `http://...`. An address that was saved wrongly before (such as `http://example.org/` instead of an email address) must be typed again. ([#32](https://github.com/CondemnedNet/agm-components/issues/32))

### New

- **Audiences are a list editors manage** under AGM Components > Audiences, with a Sort order. The former choices are moved over once, with the same slugs, so pages need no edits. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))
- **Link records can hold an email address, a phone number or a text message number**, not only a web address. The field is now called Destination. Email addresses are obfuscated, and these links always open in the same tab. ([#32](https://github.com/CondemnedNet/agm-components/issues/32))
- For developers: the record type key `audience` and the filter facet key `any`. ([#31](https://github.com/CondemnedNet/agm-components/issues/31))

## 0.17.0

### What to do after updating

- **Click Check now on the Sermon import page once, before you change any titles on YouTube.** This lets sermons that were already imported pick up later YouTube edits. ([#27](https://github.com/CondemnedNet/agm-components/issues/27))

### What changes on the live site on install

- The automatic sermon check runs twice a day instead of every three hours. It stays off if it was off. ([#27](https://github.com/CondemnedNet/agm-components/issues/27))
- People who are signed in and may edit a record see an Edit link on it. Visitors get the same HTML as before. ([#29](https://github.com/CondemnedNet/agm-components/issues/29))
- Muted text (sermon labels, record subtitles) is a slightly darker grey, `#6b6b6b` instead of `#808080`, for 5.3:1 contrast on white.
- Cards and `.agm-on-light` boxes keep dark titles and text in Osmosis rows with a light or accent Heading Color or a white Font Color, and in the footer. Before, titles or text could be white on white.
- Sermon details, muted text and the card filter's buttons are readable inside dark bands. ([#28](https://github.com/CondemnedNet/agm-components/issues/28))

### New

- **Sermon import reads the YouTube description:** lines starting with `Scripture:`, `Series:` and `Sermon start:` fill those fields. Without a `Sermon start` line, a chapter whose name starts with "Message" or "Sermon" sets it. ([#27](https://github.com/CondemnedNet/agm-components/issues/27))
  - Later edits on YouTube update the sermon. A field changed by hand in WordPress is left alone, and emptying it hands it back to YouTube.
  - A published sermon keeps its address when its title changes.
  - A series that does not exist yet is created and noted in the log.
  - New setting "How often to check": once or twice a day. The log shows updated sermons and the fields that changed.
  - The CSV upload also accepts preacher, scripture, series and sermon start columns. Uploading a file again only fills empty fields.
  - The feed holds the newest 15 videos, so edits to older ones are not picked up.
- **Grids can skip records and show more:** `skip="1"` leaves out the first records, and `show_more="6"` shows six cards and a Show More button. Both work with every `source` and with the category filter, and are in WPBakery. ([#28](https://github.com/CondemnedNet/agm-components/issues/28))
- **Text pictures:** `text_picture="yes"` shows text over a dimmed image or plain navy on cards without a featured image. It uses the scripture for sermons, the name for series and the subtitle for other records. `text_picture_image` sets the image. ([#28](https://github.com/CondemnedNet/agm-components/issues/28))
- **Edit links** on record cards, single records and the record's own page, for signed-in people who may edit that record. "Hide edit links" in the toolbar, or the setting on the profile page, turns them off per person. ([#29](https://github.com/CondemnedNet/agm-components/issues/29))

## 0.16.0

### What changes on the live site on install

- **People cards lose their button.** The whole card is now the link, with a small arrow after the name. This applies to every grid of people and to `[agm_person]`. To keep the button on one of them, set `card_link="button"`. ([#25](https://github.com/CondemnedNet/agm-components/issues/25))
- Cards of every other type, and hand-written cards, have the same output as in 0.15.0. ([#25](https://github.com/CondemnedNet/agm-components/issues/25), [#26](https://github.com/CondemnedNet/agm-components/issues/26))

### New

- **Whole-card link:** `card_link="button|card"` on `[agm_cards]`, and a "Card link" choice in WPBakery. ([#25](https://github.com/CondemnedNet/agm-components/issues/25))
  - The grid's setting wins over the record type's default, which is the `link` key inside the registry's `card` entry.
  - Each card has one link, named after the title (or the card's `label`). Links inside a card keep working on their own.
  - `open` (new tab, or the Church Center pop-up) works on the title link.
  - A `button` label set on the grid is not shown when the whole card is the link.
- **Timeline layout:** `[agm_cards layout="timeline"]`, with an optional `marker` on each `[agm_card]`, for example years. Both are in WPBakery as "Layout" and "Marker". ([#26](https://github.com/CondemnedNet/agm-components/issues/26))
  - From 760px wide, cards alternate left and right of a center line. Narrower screens show one column with the line on the left.
  - Each card's photo is repeated behind its text, lightened, and stays still while the card scrolls. With reduced motion on, it moves with the card.
  - It is for hand-written cards. With `source` set, the cards show as a grid.
  - It needs a full-width column. Outside Osmosis, an entrance animation on the row or column can stop the background from staying still.
  - It prints as one column, without the background photos.

## 0.15.0

### What changes on the live site on install

- Nothing on the site changes until an editor picks a placeholder in the settings. ([#24](https://github.com/CondemnedNet/agm-components/issues/24))
- wp-admin: the People list has a "No photo" view with a count. ([#24](https://github.com/CondemnedNet/agm-components/issues/24))

### New

- **Placeholder for records without a photo:** a new setting for people, with the choices None (default), Image and Initials. ([#24](https://github.com/CondemnedNet/agm-components/issues/24))
  - It shows on grid cards, in the grid's own image shape, and on the Previous / Next cards.
  - It never shows on the record's own page, and it is never saved to the record. A real photo always replaces it.
  - Image uses one picture from the Media Library. With no image chosen, or a deleted one, no placeholder shows.
  - Initials are white letters on the brand navy, taken from the title. Leading titles ("Rev.", "Dr."), suffixes ("Jr.") and anything after a comma are skipped. Two people joined by "and" or "&" get the first letter of each first name.
  - Both are decoration and are hidden from screen readers.
- **For developers:** the `placeholder` key turns the setting on for another record type, and the `agm_title_initials_words` filter changes the lists of skipped words. ([#24](https://github.com/CondemnedNet/agm-components/issues/24))

## 0.14.0

### What changes on the live site on install

- A grid that names a parent category (`category="<parent>"`) orders its cards the way Previous / Next walks them. Records on the parent itself come first, then each child in sort order, then by sort order and title within each child. A record filed under two parents is placed by its child within the parent the grid names. `limit` applies after ordering. Grids without a parent category keep their order. ([#22](https://github.com/CondemnedNet/agm-components/issues/22))
- People pages (`sidebar` layout): the featured image is no longer shown in the side column when the same image is in the record's gallery. ([#22](https://github.com/CondemnedNet/agm-components/issues/22))
- No record's video changes until an editor sets its placement to "Opens the story". ([#23](https://github.com/CondemnedNet/agm-components/issues/23))

### New

- **Video placement:** a new field with two choices.
  - "Small card": the default, as in 0.13.0.
  - "Opens the story": a large 16:9 player at the top of the main column, above the body. The order becomes video, body, gallery, and the small card is not shown.
  - The player plays in place, including YouTube playlists, and nothing is requested from YouTube or Vimeo before play.
  - Its title stays readable over any cover, and its focus ring shows on any cover. ([#23](https://github.com/CondemnedNet/agm-components/issues/23))
- **Video cover:** an optional image for the large player.
  - When it is empty, the player uses the first gallery photo, else the featured image, else a plain panel.
  - When the cover is the featured image, the side column does not repeat it. ([#23](https://github.com/CondemnedNet/agm-components/issues/23))
- **Edit screen:** on people, Video URL, Video title, Video placement and Video cover sit together in a Video box.
  - Placement and cover appear once a Video URL is entered.
  - Hiding them never clears saved values.
  - Existing field names and values are unchanged. ([#23](https://github.com/CondemnedNet/agm-components/issues/23))

## 0.13.0

### What changes on the live site on install

- People pages (the `sidebar` layout) put the body first. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))
  - The gallery shows a preview (one large photo and four small, or three and a "+N" tile on phones) that opens the full viewer.
  - On phones, Highlights is a closed bar that opens on tap.
  - The video is a small card that plays in a dialog.
  - Previous / Next moves to a "More from …" band at the end of the page, with cards and full titles. A small back link sits at the top.
  - Ministries, serving teams, sermons and existing `[agm_gallery]` shortcodes are unchanged.
- Sites with only top-level categories have the same grids, filters and Previous / Next as in 0.12.0. ([#20](https://github.com/CondemnedNet/agm-components/issues/20))

### New

- **Parent categories as collections:**
  - `category="<parent>"` shows the parent's records and all its children's, including children added later.
  - The filter then offers only that parent's children.
  - Previous / Next runs through the whole collection.
  - A category can have its own Back page. A child category's Back page wins over its parent's, and that wins over the type's.
  - A record in two collections follows the parent sorted first.
  - Two levels are supported: deeper categories count as their top-level ancestor. ([#20](https://github.com/CondemnedNet/agm-components/issues/20))
- **Record type registry:** new `gallery_display`, `highlights_display`, `video_display` and `nav_style` keys. Their defaults follow `layout`. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))
- **`[agm_gallery display="preview"]`:** the preview mosaic, for pages. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))
- **Video URL accepts YouTube playlists** (`/playlist?list=`, `/embed/videoseries?list=`). There is a new optional Video title field. Nothing is requested from YouTube or Vimeo before play. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))

### Fixed

- An editor previewing a draft or hidden record with a hero saw a 70px gap above it. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))
- When an image had no 2048px copy, the record hero loaded the original file. It now uses the widest generated uncropped copy, and leaves the original out of `srcset` when such a copy exists. ([#21](https://github.com/CondemnedNet/agm-components/issues/21))

## 0.12.0

### What changes on the live site on install

- Record pages: the line above the title is the record's own header field (people: role), else the type label ("People", "Ministries", "Serving Teams"). It never shows a category. A ministry or team that has a category now shows the type label there, and the category moves to its own "Category:" line in Details. ([#18](https://github.com/CondemnedNet/agm-components/issues/18))
- People cards show the role under the name, and the subtitle only for people with no role. ([#18](https://github.com/CondemnedNet/agm-components/issues/18))
- People pages use the new two-column layout (highlights and details on the left; gallery, video and story on the right; one column on phones). Ministries, serving teams and other types are unchanged. Every record keeps the compact header until an editor sets a hero image. ([#19](https://github.com/CondemnedNet/agm-components/issues/19))
- `[agm_social]` output is unchanged.

### New

- **Social links on records:** a Social links field (one address per line) on people, shown as labelled icon links in Details. The network is detected from the address; unknown sites, `mailto:` and malformed lines are skipped, with an editors-only note. ([#16](https://github.com/CondemnedNet/agm-components/issues/16))
- **Photo gallery:** a Photo gallery field on people (up to 30 photos) and `[agm_gallery images="…"]` for pages. Photos keep their proportions in justified rows that read left to right, with no JavaScript needed; click to enlarge in a keyboard-friendly dialog. A new `gallery_photo` asset slot. ([#17](https://github.com/CondemnedNet/agm-components/issues/17))
- **Record layout and hero:** a `layout` key in the type registry (`stacked` or `sidebar`), and Hero image and Hero focus fields. Setting a hero image shows a full-width hero (under Osmosis) with the title, header line and subtitle on a bottom scrim that keeps white text readable over any photo; the featured image is then used only on cards. `[agm_hero]` gains `kicker` and `scrim` options; existing heroes are unchanged. ([#19](https://github.com/CondemnedNet/agm-components/issues/19))
- Details on record pages are built from named parts, which can be extended with the `agm_record_details_parts` filter. ([#18](https://github.com/CondemnedNet/agm-components/issues/18))

### Fixed

- A JavaScript error when opening a Pods file or image picker in the editor. ([#17](https://github.com/CondemnedNet/agm-components/issues/17))

## 0.11.1

- Security: a published record with "Show on the website" off (people, ministries and any type with a visibility rule) could be opened by anyone by adding `?preview=true` to its address. The preview exception now applies only to people who can edit that record; everyone else gets a 404. ([#15](https://github.com/CondemnedNet/agm-components/issues/15))

## 0.11.0

### What changes on the live site on install

- **Button colours follow Theme Options.** Primary (filled) buttons and card buttons use Osmosis Primary Color 1. With the current coral Primary 1 they turn coral, so update the Theme Options palette before or with this release. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- `[agm_link variant="button-secondary"]` (9 uses on live) now renders as a filled primary button. `variant="button-accent"` on a light background renders indigo instead of gold; on dark it is unchanged. Other `variant` values render as before. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- Card buttons use the secondary (outline) emphasis instead of the navy brand button; the record-page Back link is secondary; Previous / Next and the sermon "Watch the full service" link are plain underlined links. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- `variant="button-brand"` on a dark surface is a gold outline; it was navy on navy. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- **Media:** six AGM image sizes are generated for every new upload (`agm-header`, `agm-hero`, `agm-card`, `agm-card-sm`, `agm-detail`, `agm-square`). Existing files are not touched; theme and core sizes are unchanged. The six asset roles are created on the first wp-admin page load. ([#13](https://github.com/CondemnedNet/agm-components/issues/13))
- Ministries get a "Show on the website" switch, on for every existing ministry. ([#12](https://github.com/CondemnedNet/agm-components/issues/12))

### New

- **Emphasis scale:** `[agm_link emphasis="primary|secondary|tertiary"]` replaces `variant` in the pickers and WPBakery; `[agm_cards]` / `[agm_card]` take `button_emphasis`. Old `variant` shortcodes keep working, and Where Used lists them under "to tidy up" with the suggested replacement. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- **Design tokens from JSON:** palette, semantic and alias tokens live in `tokens/*.json` (DTCG) and `bin/build-tokens.php` (plain PHP) generates `assets/agm-tokens.css` and `includes/tokens-generated.php`. `bin/build.sh` fails if they are stale. New `agm_components_dark_tokens` filter. ([#11](https://github.com/CondemnedNet/agm-components/issues/11))
- **Generic records:** ministries, people and sermons are entries in one content-type registry; a new Pods type gets cards, filtering, a detail page and Previous / Back / Next from one entry. Shared fields (visibility, subtitle, summary, body, video) and a shared Categories taxonomy (`agm_category`) usable as a card filter; the audience filter is unchanged. Video links may be YouTube or Vimeo, loaded only after the visitor presses play. ([#12](https://github.com/CondemnedNet/agm-components/issues/12))
- **Asset roles and image sizes:** Media > Asset roles (header, hero, card, detail, icon, people) with recommended size, ratio and file-size limit. Image pickers for AGM cards, featured images and the hero show only fitting images, with a "Show all images" toggle. Upload guidance warns about small, mis-shaped or heavy images; an optional file-name prefix assigns the role. AGM Components > Image sizes lets you stop generating unused sizes for new uploads, with an optional request log. Where Used gains a Site images section. ([#13](https://github.com/CondemnedNet/agm-components/issues/13))
- **Hero band:** `[agm_hero]` (and the AGM Hero WPBakery element): a full-width band with a poster image, optional MP4 / WebM background video, heading, intro and up to two buttons, with overlay, height and focal-point options. The video is only fetched when the band is in view and motion is allowed (not under reduce-motion, Save-Data, a remembered pause, or on phones unless enabled); a keyboard pause / play button is always available. Without JavaScript the poster shows. ([#14](https://github.com/CondemnedNet/agm-components/issues/14))

### Fixed

- A hidden ministry no longer appears in site search. ([#12](https://github.com/CondemnedNet/agm-components/issues/12))

## 0.10.1

- Outline buttons (`[agm_link variant="button-outline"]`, `.agm-button--outline`) have text in the primary colour, matching their border; it was the theme's body text grey. This affects the outline buttons already on the live site. ([#9](https://github.com/CondemnedNet/agm-components/issues/9))
- `[agm_card]`: new `icon` and `icon_size` options show an icon above the title, with six new icons (`desktop`, `mobile`, `chart-line`, `calendar-check`, `key`, `lifebuoy`). ([#7](https://github.com/CondemnedNet/agm-components/issues/7))
- `[agm_card]`: the text keeps its line breaks and may hold `[agm_contact]`, `[agm_address]`, `[agm_gathering]` and `[agm_link]`, rendered in place. New `open` option (`new-tab`, or `modal` for the Church Center pop-up) for the card button. ([#8](https://github.com/CondemnedNet/agm-components/issues/8))
- Ministry, team, person and sermon pages under Osmosis: a compact navy header (130px, 115px on phones) replaces the theme's 350px title bar, and the picture is at most 720px wide. Youth at 1366px went from 1,837px to 1,349px tall. Other themes are unchanged. ([#10](https://github.com/CondemnedNet/agm-components/issues/10))

## 0.10.0

### What changes on the live site on install

- `[agm_link]` buttons (`variant="button-primary|secondary|outline"`, about 40 on the live site) get 6px rounded corners, matching the Osmosis round buttons, and slightly smaller responsive padding and type. Outline and primary buttons now show their border; a CSS specificity problem used to make every border transparent. ([#3](https://github.com/CondemnedNet/agm-components/issues/3))
- Button text colour is computed from the button colour so it reaches 4.5:1. With the live palette (coral primary, dark secondary) the text stays as it is: dark on primary, white on secondary. ([#4](https://github.com/CondemnedNet/agm-components/issues/4))
- The old `.agm-link--button-*` classes are still output next to the new `.agm-button` classes. They will be removed in a later release.
- wp-admin: the AGM Components menu gains Ministries, People, Sermons, Series and Sermon import, and AGM Settings gains a Pages and sermons section. Nothing shows on the site until records are published and placed on pages.
- The sermon import is **off** until "Check the playlist automatically" is turned on in AGM Settings. The plugin makes no YouTube requests on install.
- Rewrite rules are flushed once after the update, for the new record addresses (`/ministries/…`, `/people/…`, `/sermons/…`, `/sermons/series/…`). Existing pages keep their addresses: a child page such as `/sermons/toolbox/` always wins over a record with the same slug.

### New

- **Design tokens:** `radius-button`, `radius-card`, `color-brand-navy` (#262262), `color-accent` (Osmosis Primary Color 2), `color-accent-hover`, `color-on-accent` and `color-surface-dark`.
- **Buttons:** `.agm-button` with the variants primary, secondary, outline, brand and accent, plus a small size (`agm-button--sm`). `[agm_link]` takes `size="sm"`, `page` (a page or post ID, so the link follows renames; the label defaults to its title) and `href` (an internal path only). The editor pickers list published pages and posts after the link records. ([#3](https://github.com/CondemnedNet/agm-components/issues/3))
- **Dark surfaces:** inside `.agm-on-dark` (also `.agm-band-dark`) the accent replaces the primary colour, so icons, underlines and primary buttons stay readable. Under Osmosis the footer counts as a dark surface when the accent reaches 4.5:1 on the footer colour, so the current live palette leaves the footer unchanged. Selectors can be changed with the `agm_dark_surface_selectors` filter. ([#4](https://github.com/CondemnedNet/agm-components/issues/4))
- **Cards:** `[agm_cards]` / `[agm_card]` show a responsive card grid, written by hand or filled from ministries, teams, people, sermons or series (`source=`). Styles bordered and media, sizes default and wide, optional square corners. A title that starts or ends with "…" never breaks after the ellipsis. ([#2](https://github.com/CondemnedNet/agm-components/issues/2))
- **Ministries and serving teams** (AGM Ministries): leaders, gathering, location, contact, sign-up link, highlights, audience. `[agm_ministry key="…"]` shows one; `[agm_cards source="ministries"]` lists them, with an optional audience filter that degrades to the full list without JavaScript. ([#5](https://github.com/CondemnedNet/agm-components/issues/5))
- **People** (AGM People): role, bio, photo, a "show on the website" switch and a consent date only administrators can see. A hidden person has no page (404) and is left out of lists, site search, the REST API and the sitemap. `[agm_person key="…"]` shows one person. ([#5](https://github.com/CondemnedNet/agm-components/issues/5))
- **Record pages:** each published ministry, team, person and sermon has its own page, with Previous / Back / Next navigation (also `[agm_nav]`). The Back targets are set in AGM Settings. Works with Osmosis, classic themes and block themes. ([#5](https://github.com/CondemnedNet/agm-components/issues/5))
- **Sermons and series** (AGM Sermons, Series): `[agm_sermon latest="yes"]` or `key="…"` shows a click-to-play player. Nothing loads from YouTube until the visitor presses play; it then uses youtube-nocookie and starts at the sermon's start time. Without JavaScript the poster is a plain link to the video. Each series has a page at `/sermons/series/<slug>/`. ([#6](https://github.com/CondemnedNet/agm-components/issues/6))
- **Sermon import:** an optional three-hourly check of a YouTube playlist (default: the channel's Live streams playlist) creates sermons (drafts by default) with a local copy of the thumbnail. The Sermon import page has Check now, a CSV backfill, a Discard list and a short log. ([#6](https://github.com/CondemnedNet/agm-components/issues/6))
- **WPBakery:** new elements AGM Cards (container), AGM Card, AGM Ministry, AGM Person, AGM Sermon and AGM Previous / Next. AGM Link gains Size and a page/post choice. Elements are lean-mapped, so their record lists are only queried when the editor opens.
- **Where Used** covers page links, internal paths, cards, ministries, people and sermons, and flags hidden people and unpublished pages.
- README: a list of developer hooks.

### Fixed

- `[agm_link]` outline and primary button borders were transparent (see above).

## 0.9.4

- Record slugs (AGM Links, Locations and Gatherings) always use dashes: underscores become dashes when a published record is saved. Shortcode keys work in either form, so `key="giving_online"` keeps finding the record after it becomes `giving-online`.
- Where Used lists record slugs that still have underscores and shortcode keys written with underscores, as things to tidy up (they still render).
- Osmosis theme elements: AGM shortcodes inside an Icon Box, Callout, Promo, Quote, Slogan or List now render instead of showing as raw text (those elements don't run shortcodes in their content). Inside them, a stacked address or mailing address renders as lines in the element's own paragraph, so it looks like typed text. Other shortcodes in those elements are left as before. ([#1](https://github.com/CondemnedNet/agm-components/issues/1))

## 0.9.3

- wp-admin: one **AGM Components** menu holds Gatherings, Links, Locations, Settings and Where Used (they were three top-level menus plus items under Settings and Tools). The old Settings > AGM Settings address redirects.
- Block inserter: the AGM Component block has its own **AGM Components** category, first in Browse all (Appearance > Widgets and Customize > Widgets).
- Block inserter: one entry per component (AGM Link, Address, Gathering, Contact, Social, Group), each opening the block with that component chosen. Same block and shortcodes underneath; the general "AGM Component" entry stays.
- Social links: AGM Links have a new optional **Social network** field. `[agm_social]` uses a published link set to a network, with its Default Label as the text, and falls back to the Theme Options URL for networks without one. Nothing changes until a link has the field set.
- The plugin now defines the AGM content types and their fields (AGM Links, Locations, Gatherings and Settings), matching the ones made in Pods Admin. On a fresh site it creates them; where they already exist in the database (as on the live site) those stay in charge and nothing changes.
- AGM Settings: saving with Phone or Fax empty no longer stores "() -" (a Pods bug on PHP 8.2+), and `[agm_contact]` shows nothing for a phone or fax without digits.
- New **Where Used** report and a **Where used** box on each AGM record: which pages, posts and widgets use each record, and references that render nothing (unknown slug, unpublished record, duplicate social network).

## 0.9.2

- Editor pickers (classic editor button and widgets block): new **Group** choice builds `[agm_group]` around several components, each added and set up in the picker.
- WPBakery: new **AGM Group** element, a container that takes only the AGM elements and saves as `[agm_group]`. Works in the backend and front-end editors; in the front-end editor each component inside stays editable.
- Classic editor picker: keyboard focus stays in place when the dialog redraws after a change.

## 0.9.1

- Removed the unused footer component (`[agm_footer]`, `includes/component-footer.php` and its `.agm-footer` styles).

## 0.9.0

- Shortcodes rendering Pods records and settings: `[agm_link]`, `[agm_address]`, `[agm_gathering]`, `[agm_contact]`, `[agm_social]` and `[agm_group]`, with optional Tabler icons, design tokens read from the Osmosis theme, WPBakery elements, a classic editor "AGM Component" button and an "AGM Component" widgets block.
