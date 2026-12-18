/*
 * AGM Components picker for the classic editor: "AGM Component" button beside Add Media.
 */
(function () {
	'use strict';

	var P = window.AGMPicker;
	if (!P) {
		return;
	}

	// items: the components inside a group, as { component, values }.
	var state = { component: 'link', values: {}, items: [], editor: 'content' };
	var overlay = null;
	var refreshPreview = function () {};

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

	function optionNode(o, value) {
		var opt = el('option', { value: o.value, text: o.label });
		if (String(o.value) === String(value)) {
			opt.selected = true;
		}
		return opt;
	}

	// groups: optional [ { label, options } ]; a group without a label is not wrapped in an <optgroup>.
	function selectField(id, label, options, value, onChange, groups) {
		var children = groups
			? groups.map(function (g) {
				var opts = g.options.map(function (o) { return optionNode(o, value); });
				return g.label ? el('optgroup', { label: g.label }, opts) : opts;
			}).reduce(function (all, n) { return all.concat(n); }, [])
			: options.map(function (o) { return optionNode(o, value); });
		var select = el('select', { id: id, onchange: function () { onChange(select.value); } }, children);
		return el('p', { 'class': 'agm-picker__field' }, [el('label', { 'for': id, text: label }), select]);
	}

	function textField(id, label, value, placeholder, onChange) {
		var input = el('input', { id: id, type: 'text', placeholder: placeholder || '', oninput: function () { onChange(input.value); } });
		input.value = value;
		return el('p', { 'class': 'agm-picker__field' }, [el('label', { 'for': id, text: label }), input]);
	}

	/**
	 * Inputs for one component's options. Typing in a text field only refreshes the preview,
	 * so focus stays put; other changes redraw the form, since they can show or hide fields.
	 */
	function fieldNodes(component, values, idPrefix) {
		var nodes = [];
		P.schema[component].fields.forEach(function (f) {
			if (!P.visible(f, values)) {
				return;
			}
			var id = idPrefix + f.name;
			var value = values[f.name] !== undefined ? values[f.name] : (f['default'] || '');
			var onChange = function (v) {
				values[f.name] = v;
				if (f.type === 'text') {
					refreshPreview();
				} else {
					render();
				}
			};
			nodes.push(f.type === 'text'
				? textField(id, f.label, value, f.placeholder, onChange)
				: selectField(id, f.label, P.optionsFor(f), value, onChange, P.optionGroupsFor(f)));
		});
		return nodes;
	}

	/**
	 * Group: one fieldset per component, with Remove (when there is more than one) and Add.
	 */
	function groupNodes() {
		var itemOptions = P.group.components.map(function (k) { return { value: k, label: P.schema[k].label }; });
		var nodes = state.items.map(function (item, i) {
			var n = i + 1;
			var prefix = 'agm-picker-item' + i + '-';
			var children = [
				el('legend', { text: 'Component ' + n }),
				selectField(prefix + 'component', 'Component', itemOptions, item.component, function (v) {
					item.component = v;
					item.values = {};
					render();
				})
			].concat(fieldNodes(item.component, item.values, prefix));
			if (state.items.length > 1) {
				children.push(el('p', { 'class': 'agm-picker__item-actions' }, [
					el('button', {
						type: 'button', id: prefix + 'remove', 'class': 'button-link button-link-delete',
						text: 'Remove component ' + n,
						onclick: function () {
							state.items.splice(i, 1);
							render('agm-picker-add');
						}
					})
				]));
			}
			return el('fieldset', { 'class': 'agm-picker__item' }, children);
		});
		nodes.push(el('p', { 'class': 'agm-picker__field' }, [
			el('button', {
				type: 'button', id: 'agm-picker-add', 'class': 'button', text: 'Add component',
				onclick: function () {
					state.items.push(P.newGroupItem());
					render('agm-picker-item' + (state.items.length - 1) + '-component');
				}
			})
		]));
		return nodes;
	}

	function currentShortcode() {
		return P.buildAny(state.component, state.component === 'group' ? { items: state.items } : state.values);
	}

	/**
	 * Draw the dialog. Redrawing replaces every input, so focus returns to the element that had it,
	 * or to focusId when given.
	 */
	function render(focusId) {
		var dialog = overlay.querySelector('.agm-picker__dialog');
		var active = document.activeElement;
		var restoreId = focusId || (active && dialog.contains(active) ? active.id : '');
		dialog.innerHTML = '';

		if (state.component === 'group' && !state.items.length) {
			state.items = [P.newGroupItem()];
		}

		var form = el('div', { 'class': 'agm-picker__form' }, [
			selectField('agm-picker-component', 'Component', P.componentChoices(), state.component, function (v) {
				state.component = v;
				state.values = {};
				state.items = v === 'group' ? [P.newGroupItem()] : [];
				render();
			})
		]);
		(state.component === 'group' ? groupNodes() : fieldNodes(state.component, state.values, 'agm-picker-'))
			.forEach(function (node) {
				form.appendChild(node);
			});

		var code = el('code', { 'class': 'agm-picker__code' });
		var insertBtn = el('button', { type: 'button', 'class': 'button button-primary', text: 'Insert', onclick: function () {
			var sc = currentShortcode();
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

		refreshPreview = function () {
			var sc = currentShortcode();
			code.textContent = sc || 'Choose the required options above.';
			insertBtn.disabled = !sc;
		};
		refreshPreview();

		if (restoreId) {
			var target = document.getElementById(restoreId);
			if (target) {
				target.focus();
			}
		}
	}

	function escapeHtml(text) {
		return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	function insert(sc) {
		var id = state.editor;
		if (window.tinymce) {
			var ed = window.tinymce.get(id);
			if (ed && !ed.isHidden()) {
				ed.focus();
				// A group spans several lines: one paragraph each, so the Visual tab shows them stacked.
				var html = sc.indexOf('\n') === -1 ? sc : sc.split('\n').map(function (line) {
					return '<p>' + escapeHtml(line) + '</p>';
				}).join('');
				ed.execCommand('mceInsertContent', false, html);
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
