/*
 * AGM Components picker for the classic editor: "AGM Component" button beside Add Media.
 */
(function () {
	'use strict';

	var P = window.AGMPicker;
	if (!P) {
		return;
	}

	var state = { component: 'link', values: {}, editor: 'content' };
	var overlay = null;

	function el(tag, attrs, children) {
		var node = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'text') {
				node.textContent = attrs[k];
			} else if (k.indexOf('on') === 0) {
				node.addEventListener(k.slice(2), attrs[k]);
			} else {
				node.setAttribute(k, attrs[k]);
			}
		});
		(children || []).forEach(function (c) {
			if (c) {
				node.appendChild(c);
			}
		});
		return node;
	}

	function selectField(id, label, options, value, onChange) {
		var select = el('select', { id: id, onchange: function () { onChange(select.value); } },
			options.map(function (o) {
				var opt = el('option', { value: o.value, text: o.label });
				if (String(o.value) === String(value)) {
					opt.selected = true;
				}
				return opt;
			}));
		return el('p', { 'class': 'agm-picker__field' }, [el('label', { 'for': id, text: label }), select]);
	}

	function textField(id, label, value, placeholder, onChange) {
		var input = el('input', { id: id, type: 'text', placeholder: placeholder || '', oninput: function () { onChange(input.value); } });
		input.value = value;
		return el('p', { 'class': 'agm-picker__field' }, [el('label', { 'for': id, text: label }), input]);
	}

	function render() {
		var dialog = overlay.querySelector('.agm-picker__dialog');
		dialog.innerHTML = '';

		var compOptions = Object.keys(P.schema).map(function (k) { return { value: k, label: P.schema[k].label }; });
		var form = el('div', { 'class': 'agm-picker__form' }, [
			selectField('agm-picker-component', 'Component', compOptions, state.component, function (v) {
				state.component = v;
				state.values = {};
				render();
			})
		]);

		P.schema[state.component].fields.forEach(function (f) {
			if (!P.visible(f, state.values)) {
				return;
			}
			var id = 'agm-picker-' + f.name;
			var value = state.values[f.name] !== undefined ? state.values[f.name] : (f['default'] || '');
			var onChange = function (v) {
				state.values[f.name] = v;
				var keepFocus = f.type === 'text';
				if (keepFocus) {
					updatePreview();
				} else {
					render();
				}
			};
			form.appendChild(f.type === 'text'
				? textField(id, f.label, value, f.placeholder, onChange)
				: selectField(id, f.label, P.optionsFor(f), value, onChange));
		});

		var code = el('code', { 'class': 'agm-picker__code' });
		var insertBtn = el('button', { type: 'button', 'class': 'button button-primary', text: 'Insert', onclick: function () {
			var sc = P.build(state.component, state.values);
			if (sc) {
				insert(sc);
				close();
			}
		} });

		dialog.appendChild(el('h2', { 'class': 'agm-picker__title', text: 'Insert AGM Component' }));
		dialog.appendChild(form);
		dialog.appendChild(el('p', { 'class': 'agm-picker__preview' }, [code]));
		dialog.appendChild(el('p', { 'class': 'agm-picker__hint', text: 'Tip: put each component on its own line, with a blank line before and after.' }));
		dialog.appendChild(el('p', { 'class': 'agm-picker__actions' }, [
			el('button', { type: 'button', 'class': 'button', text: 'Cancel', onclick: close }),
			insertBtn
		]));

		function updatePreview() {
			var sc = P.build(state.component, state.values);
			code.textContent = sc || 'Choose the required options above.';
			insertBtn.disabled = !sc;
		}
		updatePreview();
	}

	function insert(sc) {
		var id = state.editor;
		if (window.tinymce) {
			var ed = window.tinymce.get(id);
			if (ed && !ed.isHidden()) {
				ed.focus();
				ed.execCommand('mceInsertContent', false, sc);
				return;
			}
		}
		var ta = document.getElementById(id);
		if (!ta) {
			return;
		}
		var start = ta.selectionStart || 0;
		var end = ta.selectionEnd || 0;
		ta.value = ta.value.slice(0, start) + sc + ta.value.slice(end);
		ta.selectionStart = ta.selectionEnd = start + sc.length;
		ta.focus();
		ta.dispatchEvent(new Event('input', { bubbles: true }));
	}

	function open() {
		if (!overlay) {
			overlay = el('div', { 'class': 'agm-picker', role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Insert AGM Component',
				onclick: function (e) { if (e.target === overlay) { close(); } } },
				[el('div', { 'class': 'agm-picker__dialog' })]);
			document.body.appendChild(overlay);
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
					close();
				}
			});
		}
		render();
		overlay.classList.add('is-open');
		var first = overlay.querySelector('select, input');
		if (first) {
			first.focus();
		}
	}

	function close() {
		if (overlay) {
			overlay.classList.remove('is-open');
		}
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.agm-picker-open') : null;
		if (!btn) {
			return;
		}
		e.preventDefault();
		state.editor = btn.getAttribute('data-editor') || 'content';
		open();
	});
})();
