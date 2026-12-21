/*
 * AGM Components picker for the block-based widgets screen: the "AGM Component" block.
 * The block stores the shortcode it builds; PHP renders it (includes/picker.php).
 */
(function (wp) {
	'use strict';

	var P = window.AGMPicker;
	if (!P || !wp || !wp.blocks || !wp.element || !wp.components) {
		return;
	}

	var el = wp.element.createElement;
	var C = wp.components;
	var blockEditor = wp.blockEditor || wp.editor || {};
	var useBlockProps = blockEditor.useBlockProps || function () { return {}; };
	var ServerSideRender = wp.serverSideRender;

	var componentOptions = [{ value: '', label: '(choose one)' }].concat(P.componentChoices());
	var itemOptions = P.group.components.map(function (k) { return { value: k, label: P.schema[k].label }; });

	/**
	 * Controls for one component's options. onValues receives the complete next values.
	 */
	function fieldControls(component, values, keyPrefix, onValues) {
		var controls = [];
		P.schema[component].fields.forEach(function (f) {
			if (!P.visible(f, values)) {
				return;
			}
			var value = values[f.name] !== undefined ? values[f.name] : (f['default'] || '');
			var onChange = function (v) {
				var next = Object.assign({}, values);
				next[f.name] = v;
				onValues(next);
			};
			controls.push(f.type === 'text'
				? el(C.TextControl, { key: keyPrefix + f.name, label: f.label, value: value, placeholder: f.placeholder || '', onChange: onChange })
				: el(C.SelectControl, { key: keyPrefix + f.name, label: f.label, value: value, options: P.optionsFor(f), onChange: onChange }));
		});
		return controls;
	}

	/*
	 * One inserter entry per component (block variations): the same block, opened with that
	 * component already chosen. The general "AGM Component" entry stays as well.
	 */
	var VARIATIONS = [
		{ component: 'link', title: 'AGM Link', icon: 'admin-links', keywords: ['giving', 'button', 'livestream'],
			description: 'A link or button from AGM Links, such as giving or the livestream.' },
		{ component: 'address', title: 'AGM Address', icon: 'location', keywords: ['location', 'directions', 'map'],
			description: 'An address from AGM Locations, with an optional directions link.' },
		{ component: 'gathering', title: 'AGM Gathering', icon: 'clock', keywords: ['service', 'worship', 'time'],
			description: 'A service or meeting time from AGM Gatherings.' },
		{ component: 'contact', title: 'AGM Contact', icon: 'phone', keywords: ['phone', 'email', 'mailing address'],
			description: 'Phone, email, mailing address or another detail from AGM Settings.' },
		{ component: 'social', title: 'AGM Social', icon: 'share', keywords: ['facebook', 'instagram', 'youtube'],
			description: 'Social profile links from AGM Links, or Theme Options.' },
		{ component: 'group', title: 'AGM Group', icon: 'excerpt-view', keywords: ['several', 'together'],
			description: 'Several AGM components kept together, each on its own line.' }
	].map(function (v) {
		var values = v.component === 'group' ? { items: [P.newGroupItem()] } : {};
		return {
			name: v.component,
			title: v.title,
			description: v.description,
			icon: v.icon,
			keywords: ['agm'].concat(v.keywords),
			scope: ['inserter'],
			// Components that need no choices (Social) render as soon as they are added.
			attributes: { component: v.component, values: values, shortcode: P.buildAny(v.component, values) },
			isActive: function (blockAttributes, variationAttributes) {
				return blockAttributes.component === variationAttributes.component;
			}
		};
	});

	// Block attributes must not be changed in place: work on copies.
	function copyItems(items) {
		return (items || []).map(function (it) {
			return { component: it.component, values: Object.assign({}, it.values) };
		});
	}

	wp.blocks.registerBlockType('agm/component', {
		apiVersion: 2,
		title: 'AGM Component',
		description: 'An address, gathering, link, contact detail or social links from the AGM records, or a group of them.',
		category: 'agm', // Registered in includes/picker.php, first in Browse all.
		icon: 'location-alt',
		keywords: ['agm', 'address', 'gathering', 'giving', 'contact', 'social', 'group'],
		attributes: {
			component: { type: 'string', 'default': '' },
			values: { type: 'object', 'default': {} },
			shortcode: { type: 'string', 'default': '' }
		},
		supports: { html: false },
		variations: VARIATIONS,

		edit: function (props) {
			var a = props.attributes;
			var component = a.component || '';
			var values = P.normalize(component, a.values || {});
			var blockProps = useBlockProps({ className: 'agm-picker-block' });

			function update(nextComponent, nextValues) {
				props.setAttributes({
					component: nextComponent,
					values: nextValues,
					shortcode: nextComponent ? P.buildAny(nextComponent, nextValues) : ''
				});
			}

			var controls = [
				el(C.SelectControl, {
					key: 'component', label: 'Component', value: component, options: componentOptions,
					onChange: function (c) { update(c, c === 'group' ? { items: [P.newGroupItem()] } : {}); }
				})
			];

			if (component === 'group') {
				var items = values.items || [];
				items.forEach(function (item, i) {
					var n = i + 1;
					var setItem = function (nextItem) {
						var next = copyItems(items);
						next[i] = nextItem;
						update('group', { items: next });
					};
					var children = [
						el(C.SelectControl, {
							key: 'component', label: 'Component ' + n, value: item.component, options: itemOptions,
							onChange: function (c) { setItem({ component: c, values: {} }); }
						})
					].concat(fieldControls(item.component, P.normalize(item.component, item.values || {}), 'field-', function (v) {
						setItem({ component: item.component, values: v });
					}));
					if (items.length > 1) {
						children.push(el(C.Button, {
							key: 'remove', variant: 'link', isDestructive: true,
							onClick: function () {
								var next = copyItems(items);
								next.splice(i, 1);
								update('group', { items: next });
							}
						}, 'Remove component ' + n));
					}
					controls.push(el('div', { key: 'item' + i, className: 'agm-picker-block__item' }, children));
				});
				controls.push(el(C.Button, {
					key: 'add', variant: 'secondary',
					onClick: function () {
						var next = copyItems(items);
						next.push(P.newGroupItem());
						update('group', { items: next });
					}
				}, 'Add component'));
			} else if (component && P.schema[component]) {
				controls = controls.concat(fieldControls(component, values, '', function (v) { update(component, v); }));
			}

			var preview = a.shortcode && ServerSideRender
				? el('div', { className: 'agm-picker-block__preview' }, el(ServerSideRender, { block: 'agm/component', attributes: a }))
				: el('p', { className: 'agm-picker-block__empty' }, 'Choose a component and its record.');

			var children = [preview];
			if (props.isSelected || !a.shortcode) {
				children.push(el('div', { className: 'agm-picker-block__controls', key: 'controls' }, controls));
				children.push(el('code', { className: 'agm-picker-block__code', key: 'code' }, a.shortcode || 'Choose the required options.'));
			}
			return el('div', blockProps, children);
		},

		// Rendered by PHP from the stored shortcode.
		save: function () {
			return null;
		}
	});
})(window.wp);
