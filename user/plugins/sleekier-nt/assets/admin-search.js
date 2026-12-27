// Sidebar search for installed plugins, including inactive ones that have no menu page.
(function () {
	const data = window.sleekierNtPluginSearch;
	const menu = document.querySelector('#admin_menu');
	if (!data || !menu || menu.querySelector('.sk-nt-search')) return;

	const wrap = document.createElement('li');
	wrap.className = 'sk-nt-search';

	const label = document.createElement('label');
	label.className = 'sk-nt-search-label';
	const caption = document.createElement('span');
	caption.textContent = data.texts.placeholder;
	const input = document.createElement('input');
	input.type = 'search';
	input.placeholder = data.texts.placeholder;
	input.setAttribute('aria-label', data.texts.placeholder);
	input.autocomplete = 'off';
	label.append(caption, input);

	const results = document.createElement('ul');
	results.className = 'sk-nt-search-results';
	results.hidden = true;
	results.setAttribute('role', 'listbox');

	wrap.append(label, results);
	menu.prepend(wrap);

	const wordsOf = (value) => value.toLowerCase().split(/\s+/).filter(Boolean);

	const matches = (plugin, words) => {
		const hay = [
			plugin.name,
			plugin.folder,
			plugin.description,
			plugin.active ? data.texts.active : data.texts.inactive,
			...plugin.pages.map((page) => page.title),
		].join(' ').toLowerCase();
		return words.every((word) => hay.includes(word));
	};

	const hideSidebar = (words) => {
		for (const item of menu.querySelectorAll('li.admin_menu_sublevel, li.plugin_page')) {
			if (!words.length) {
				item.hidden = false;
				continue;
			}
			item.hidden = !words.every((word) => item.textContent.toLowerCase().includes(word));
		}
	};

	const render = () => {
		const words = wordsOf(input.value);
		hideSidebar(words);
		results.replaceChildren();
		if (!words.length) {
			results.hidden = true;
			return;
		}

		const found = data.plugins.filter((plugin) => matches(plugin, words));
		if (!found.length) {
			const empty = document.createElement('li');
			empty.className = 'sk-nt-search-empty';
			empty.textContent = data.texts.nothing;
			results.append(empty);
			results.hidden = false;
			return;
		}

		for (const plugin of found) {
			const page = plugin.pages[0];
			const item = document.createElement('li');
			const link = document.createElement('a');
			link.href = page.url;
			link.textContent = plugin.name;
			const state = document.createElement('span');
			state.className = plugin.active ? 'sk-nt-active' : 'sk-nt-inactive';
			state.textContent = plugin.active ? data.texts.active : data.texts.inactive;
			item.append(link, state);
			if (!plugin.active) {
				link.title = data.texts.manage;
			} else if (plugin.pages.length > 1) {
				link.title = plugin.pages.map((entry) => entry.title).join(', ');
			}
			results.append(item);

			if (plugin.active && plugin.pages.length > 1) {
				for (const extra of plugin.pages) {
					const sub = document.createElement('li');
					sub.className = 'sk-nt-search-page';
					const subLink = document.createElement('a');
					subLink.href = extra.url;
					subLink.textContent = extra.title;
					sub.append(subLink);
					results.append(sub);
				}
			}
		}
		results.hidden = false;
	};

	input.addEventListener('input', render);
	input.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') {
			input.value = '';
			render();
			input.blur();
		}
	});
})();
