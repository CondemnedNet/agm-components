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

	var componentOptions = [{ value: '', label: '(choose one)' }].concat(
		Object.keys(P.schema).map(function (k) { return { value: k, label: P.schema[k].label }; })
	);

	wp.blocks.registerBlockType('agm/component', {
		apiVersion: 2,
		title: 'AGM Component',
		description: 'An address, gathering, link, contact detail or social links from the AGM records.',
		category: 'widgets',
		icon: 'location-alt',
		keywords: ['agm', 'address', 'gathering', 'giving', 'contact', 'social'],
		attributes: {
			component: { type: 'string', 'default': '' },
			values: { type: 'object', 'default': {} },
			shortcode: { type: 'string', 'default': '' }
		},
		supports: { html: false },

		edit: function (props) {
			var a = props.attributes;
			var component = a.component || '';
			var values = a.values || {};
			var blockProps = useBlockProps({ className: 'agm-picker-block' });

			function update(nextComponent, nextValues) {
				props.setAttributes({
					component: nextComponent,
					values: nextValues,
					shortcode: nextComponent ? P.build(nextComponent, nextValues) : ''
				});
			}

			var controls = [
				el(C.SelectControl, {
					key: 'component', label: 'Component', value: component, options: componentOptions,
					onChange: function (c) { update(c, {}); }
				})
			];

			if (component && P.schema[component]) {
				P.schema[component].fields.forEach(function (f) {
					if (!P.visible(f, values)) {
						return;
					}
					var value = values[f.name] !== undefined ? values[f.name] : (f['default'] || '');
					var onChange = function (v) {
						var next = Object.assign({}, values);
						next[f.name] = v;
						update(component, next);
					};
					controls.push(f.type === 'text'
						? el(C.TextControl, { key: f.name, label: f.label, value: value, placeholder: f.placeholder || '', onChange: onChange })
						: el(C.SelectControl, { key: f.name, label: f.label, value: value, options: P.optionsFor(f), onChange: onChange }));
				});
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
