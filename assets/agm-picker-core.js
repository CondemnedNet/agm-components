/*
 * AGM Components picker: option lists and shortcode builder, shared by the classic editor
 * button and the widgets block. Keep these lists in step with the shortcodes' PHP.
 * Record lists and icon names come from PHP in window.AGM_PICKER_DATA.
 */
(function () {
	'use strict';

	var D = window.AGM_PICKER_DATA || { records: {}, icons: [] };

	function choices(pairs) {
		return pairs.map(function (p) { return { value: p[0], label: p[1] }; });
	}

	var ICON = {
		name: 'icon', label: 'Icon', type: 'select',
		options: [{ value: '', label: 'None' }].concat((D.icons || []).map(function (i) { return { value: i, label: i }; }))
	};

	var SCHEMA = {
		link: {
			label: 'Link', tag: 'agm_link',
			fields: [
				{ name: 'key', label: 'Link', type: 'record', kind: 'link', required: true },
				{ name: 'variant', label: 'Style', type: 'select', 'default': 'inline', options: choices([
					['inline', 'Inline link'], ['button-primary', 'Button: primary'],
					['button-secondary', 'Button: secondary'], ['button-outline', 'Button: outline']]) },
				{ name: 'label', label: 'Label override', type: 'text', placeholder: 'Leave empty for the record\'s label' },
				{ name: 'open', label: 'Opens in', type: 'select', 'default': 'same', options: choices([
					['same', 'Same tab'], ['new-tab', 'New tab'], ['modal', 'Church Center pop-up']]) },
				ICON
			]
		},
		address: {
			label: 'Address', tag: 'agm_address',
			fields: [
				{ name: 'location', label: 'Location', type: 'record', kind: 'location', required: true },
				{ name: 'format', label: 'Format', type: 'select', 'default': 'inline', options: choices([
					['inline', 'Inline (one line)'], ['short', 'Short (street | city, state zip)'],
					['stacked', 'Stacked'], ['full', 'Full (directions and details)']]) },
				{ name: 'directions', label: 'Directions link', type: 'select', 'default': 'no',
					options: choices([['no', 'No'], ['yes', 'Yes']]),
					show: function (v) { return (v.format || 'inline') !== 'full'; } },
				{ name: 'separator', label: 'Separator', type: 'text', 'default': '|', placeholder: '|',
					show: function (v) { return v.format === 'short'; } },
				ICON
			]
		},
		gathering: {
			label: 'Gathering', tag: 'agm_gathering',
			fields: [
				{ name: 'key', label: 'Gathering', type: 'record', kind: 'gathering', required: true },
				{ name: 'format', label: 'Format', type: 'select', 'default': 'compact', options: choices([
					['compact', 'Compact (name and time)'], ['card', 'Card (location and link)'],
					['short', 'Short (day and time only)']]) },
				ICON
			]
		},
		contact: {
			label: 'Contact', tag: 'agm_contact',
			fields: [
				{ name: 'item', label: 'Item', type: 'select', required: true, options: choices([
					['', '(choose one)'], ['phone', 'Main phone'], ['email', 'Public email'],
					['mailing-address', 'Mailing address'], ['fax', 'Fax'], ['legal-name', 'Legal name']]) },
				{ name: 'format', label: 'Format', type: 'select', 'default': 'inline',
					options: choices([['inline', 'Inline (one line)'], ['stacked', 'Stacked']]),
					show: function (v) { return v.item === 'mailing-address'; } },
				{ name: 'label', label: 'Label before value', type: 'text', placeholder: 'e.g. Email: ' },
				ICON
			]
		},
		social: {
			label: 'Social', tag: 'agm_social',
			fields: [
				{ name: 'networks', label: 'Networks (optional, sets order)', type: 'text', placeholder: 'facebook,instagram,youtube' },
				{ name: 'display', label: 'Display', type: 'select', 'default': 'icons', options: choices([
					['icons', 'Icons'], ['text', 'Text'], ['both', 'Icons and text']]) },
				{ name: 'open', label: 'Opens in', type: 'select', 'default': 'same', options: choices([
					['same', 'Same tab'], ['new-tab', 'New tab']]) }
			]
		}
	};

	function visible(field, values) {
		return !field.show || field.show(values || {});
	}

	function optionsFor(field) {
		if (field.type === 'record') {
			return [{ value: '', label: '(choose one)' }].concat((D.records && D.records[field.kind]) || []);
		}
		return field.options || [];
	}

	/**
	 * Build the shortcode, or '' while a required choice is missing.
	 * Values equal to the default are left out, so shortcodes stay short.
	 */
	function build(component, values) {
		var schema = SCHEMA[component];
		values = values || {};
		if (!schema) {
			return '';
		}
		var parts = [schema.tag];
		for (var i = 0; i < schema.fields.length; i++) {
			var f = schema.fields[i];
			if (!visible(f, values)) {
				continue;
			}
			var raw = values[f.name];
			var val = (raw === undefined || raw === null) ? '' : String(raw);
			val = f.type === 'text' ? val.replace(/["\[\]]/g, '') : val.trim().replace(/["\[\]]/g, '');
			if (f.required && val.trim() === '') {
				return '';
			}
			if (val.trim() === '' || val === (f['default'] || '')) {
				continue;
			}
			parts.push(f.name + '="' + val + '"');
		}
		return '[' + parts.join(' ') + ']';
	}

	window.AGMPicker = { data: D, schema: SCHEMA, build: build, visible: visible, optionsFor: optionsFor };
})();
