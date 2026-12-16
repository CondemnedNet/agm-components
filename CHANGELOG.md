# Changelog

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
