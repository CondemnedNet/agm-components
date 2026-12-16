# Changelog

## 0.9.2

- Editor pickers (classic editor button and widgets block): new **Group** choice builds `[agm_group]` around several components, each added and set up in the picker.
- WPBakery: new **AGM Group** element, a container that takes only the AGM elements and saves as `[agm_group]`. Works in the backend and front-end editors; in the front-end editor each component inside stays editable.
- Classic editor picker: keyboard focus stays in place when the dialog redraws after a change.

## 0.9.1

- Removed the unused footer component (`[agm_footer]`, `includes/component-footer.php` and its `.agm-footer` styles).

## 0.9.0

- Shortcodes rendering Pods records and settings: `[agm_link]`, `[agm_address]`, `[agm_gathering]`, `[agm_contact]`, `[agm_social]` and `[agm_group]`, with optional Tabler icons, design tokens read from the Osmosis theme, WPBakery elements, a classic editor "AGM Component" button and an "AGM Component" widgets block.
