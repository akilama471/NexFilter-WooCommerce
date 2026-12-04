(function () {
	'use strict';

	if (typeof nexfilterConfig === 'undefined') {
		return;
	}

	const wrap = document.querySelector('.nexfilter-wrap');
	if (!wrap) {
		return;
	}

	const resetBtn = wrap.querySelector('.nexfilter-reset');
	const chipsBox = wrap.querySelector('.nexfilter-chips');
	const searchInput = wrap.querySelector('#nf-search');
	const minPriceInput = wrap.querySelector('.nf-min-price');
	const maxPriceInput = wrap.querySelector('.nf-max-price');
	const inStockInput = wrap.querySelector('.nf-in-stock');

	let debounceTimer = null;

	function getLoopContainer() {
		return document.querySelector('ul.products, .products');
	}

	function collectFilters() {
		const categories = [];
		const attributes = {};
		const chips = [];

		wrap.querySelectorAll('input[name="nf_cat[]"]:checked').forEach((el) => {
			categories.push(el.value);
			chips.push(el.dataset.label || el.value);
		});

		wrap.querySelectorAll('input[name^="nf_attr["]:checked').forEach((el) => {
			const match = el.name.match(/^nf_attr\[([^\]]+)\]/);
			if (match) {
				const tax = match[1];
				if (!attributes[tax]) {
					attributes[tax] = [];
				}
				attributes[tax].push(el.value);
				chips.push(el.dataset.label || el.value);
			}
		});

		const search = searchInput ? searchInput.value.trim() : '';
		const minPrice = minPriceInput ? minPriceInput.value.trim() : '';
		const maxPrice = maxPriceInput ? maxPriceInput.value.trim() : '';
		const inStock = inStockInput && inStockInput.checked ? '1' : '';

		if (search) chips.push(`"${search}"`);
		if (minPrice || maxPrice) chips.push(`${minPrice || 0} – ${maxPrice || '∞'}`);
		if (inStock) chips.push('In stock');

		return { categories, attributes, search, minPrice, maxPrice, inStock, chips };
	}

	function renderChips(chips) {
		if (!chipsBox || !resetBtn) return;
		chipsBox.innerHTML = '';
		chips.forEach((label) => {
			const span = document.createElement('span');
			span.className = 'nexfilter-chip';
			span.textContent = label;
			chipsBox.appendChild(span);
		});
		resetBtn.hidden = chips.length === 0;
	}

	function runFilter(paged = 1) {
		const container = getLoopContainer();
		if (!container) return;

		const state = collectFilters();
		renderChips(state.chips);

		const formData = new FormData();
		formData.append('action', 'nexfilter_filter');
		formData.append('nonce', nexfilterConfig.nonce);
		formData.append('per_page', nexfilterConfig.perPage);
		formData.append('paged', String(paged));
		formData.append('search', state.search);
		formData.append('min_price', state.minPrice);
		formData.append('max_price', state.maxPrice);
		formData.append('in_stock', state.inStock);

		state.categories.forEach((cat) => formData.append('categories[]', cat));
		Object.entries(state.attributes).forEach(([tax, terms]) => {
			terms.forEach((term) => formData.append(`attributes[${tax}][]`, term));
		});

		container.classList.add('nexfilter-loading');

		fetch(nexfilterConfig.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		})
			.then((res) => res.json())
			.then((res) => {
				if (res.success && res.data && typeof res.data.html === 'string') {
					const temp = document.createElement('div');
					temp.innerHTML = res.data.html;
					const newLoop = temp.querySelector('ul.products, .products');
					if (newLoop) {
						container.innerHTML = newLoop.innerHTML;
					} else {
						container.innerHTML = res.data.html;
					}
				}
			})
			.finally(() => {
				container.classList.remove('nexfilter-loading');
			});
	}

	function scheduleFilter() {
		clearTimeout(debounceTimer);
		debounceTimer = setTimeout(() => runFilter(1), 250);
	}

	wrap.addEventListener('change', (e) => {
		if (e.target.matches('input')) {
			scheduleFilter();
		}
	});

	if (searchInput) {
		searchInput.addEventListener('input', scheduleFilter);
	}

	if (resetBtn) {
		resetBtn.addEventListener('click', () => {
			wrap.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
				cb.checked = false;
			});
			if (searchInput) searchInput.value = '';
			if (minPriceInput) minPriceInput.value = '';
			if (maxPriceInput) maxPriceInput.value = '';
			runFilter(1);
		});
	}
})();
