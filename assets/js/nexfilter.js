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
	const rangeMin = wrap.querySelector('.nf-range-min');
	const rangeMax = wrap.querySelector('.nf-range-max');
	const inStockInput = wrap.querySelector('.nf-in-stock');
	const onSaleInput = wrap.querySelector('.nf-on-sale');
	const catSelect = wrap.querySelector('.nf-cat-select');
	const brandSelect = wrap.querySelector('.nf-brand-select');
	const dualRange = wrap.querySelector('.nexfilter-dual-range');
	const orderingSelect = document.querySelector('.woocommerce-ordering select.orderby');
	const mobileTrigger = document.querySelector('.nexfilter-mobile-trigger');
	const drawerClose = wrap.querySelector('.nexfilter-drawer-close');
	const drawerBackdrop = document.querySelector('.nexfilter-drawer-backdrop');

	let debounceTimer = null;

	function getLoopContainer() {
		return document.querySelector('ul.products, .products');
	}

	function collectFilters() {
		const categories = [];
		const brands = [];
		const attributes = {};
		const chips = [];

		wrap.querySelectorAll('input[name="nf_cat[]"]:checked').forEach((el) => {
			categories.push(el.value);
			chips.push({ type: 'cat', value: el.value, label: el.dataset.label || el.value, locked: el.disabled });
		});
		if (catSelect && catSelect.value) {
			categories.push(catSelect.value);
			const opt = catSelect.options[catSelect.selectedIndex];
			chips.push({ type: 'cat_select', value: catSelect.value, label: (opt && opt.dataset.label) || catSelect.value, locked: catSelect.disabled });
		}

		wrap.querySelectorAll('input[name="nf_brand[]"]:checked').forEach((el) => {
			brands.push(el.value);
			chips.push({ type: 'brand', value: el.value, label: el.dataset.label || el.value, locked: el.disabled });
		});
		if (brandSelect && brandSelect.value) {
			brands.push(brandSelect.value);
			const opt = brandSelect.options[brandSelect.selectedIndex];
			chips.push({ type: 'brand_select', value: brandSelect.value, label: (opt && opt.dataset.label) || brandSelect.value, locked: brandSelect.disabled });
		}

		wrap.querySelectorAll('input[name^="nf_attr["]:checked').forEach((el) => {
			const match = el.name.match(/^nf_attr\[([^\]]+)\]/);
			if (match) {
				const tax = match[1];
				if (!attributes[tax]) {
					attributes[tax] = [];
				}
				attributes[tax].push(el.value);
				chips.push({ type: 'attr', key: tax, value: el.value, label: el.dataset.label || el.value, locked: el.disabled });
			}
		});

		const search = searchInput ? searchInput.value.trim() : '';
		const minPrice = minPriceInput ? minPriceInput.value.trim() : '';
		const maxPrice = maxPriceInput ? maxPriceInput.value.trim() : '';
		const inStock = inStockInput && inStockInput.checked ? '1' : '';
		const onSale = onSaleInput && onSaleInput.checked ? '1' : '';
		const ratingEl = wrap.querySelector('input[name="nf_rating"]:checked');
		const minRating = ratingEl ? ratingEl.value : '';
		const orderby = orderingSelect ? orderingSelect.value : 'menu_order';

		if (search) chips.push({ type: 'search', value: search, label: `"${search}"`, locked: false });
		if (minPrice || maxPrice) chips.push({ type: 'price', value: '1', label: `${minPrice || 0} – ${maxPrice || '∞'}`, locked: false });
		if (minRating) chips.push({ type: 'rating', value: minRating, label: `${minRating}★ & up`, locked: false });
		if (inStock) chips.push({ type: 'stock', value: '1', label: 'In stock', locked: false });
		if (onSale) chips.push({ type: 'onsale', value: '1', label: 'On sale', locked: false });

		return { categories, brands, attributes, search, minPrice, maxPrice, inStock, onSale, minRating, orderby, chips };
	}

	function syncUrl(state, paged) {
		if (!window.history || !window.history.replaceState) return;
		const url = new URL(window.location.href);
		['nf_cat', 'nf_brand', 'nf_search', 'nf_min', 'nf_max', 'nf_stock', 'nf_sale', 'nf_rating', 'nf_page'].forEach((k) => url.searchParams.delete(k));
		Array.from(url.searchParams.keys()).forEach((k) => {
			if (k.startsWith('nf_attr_')) url.searchParams.delete(k);
		});

		if (state.categories.length) url.searchParams.set('nf_cat', state.categories.join(','));
		if (state.brands.length) url.searchParams.set('nf_brand', state.brands.join(','));
		Object.entries(state.attributes).forEach(([tax, terms]) => {
			if (terms.length) url.searchParams.set(`nf_attr_${tax}`, terms.join(','));
		});
		if (state.search) url.searchParams.set('nf_search', state.search);
		if (state.minPrice) url.searchParams.set('nf_min', state.minPrice);
		if (state.maxPrice) url.searchParams.set('nf_max', state.maxPrice);
		if (state.inStock) url.searchParams.set('nf_stock', '1');
		if (state.onSale) url.searchParams.set('nf_sale', '1');
		if (state.minRating) url.searchParams.set('nf_rating', state.minRating);
		if (paged > 1) url.searchParams.set('nf_page', String(paged));

		window.history.replaceState({}, '', url.toString());
	}

	function restoreFromUrl() {
		const params = new URLSearchParams(window.location.search);
		let hasAny = false;

		const cats = params.get('nf_cat');
		if (cats) {
			cats.split(',').forEach((slug) => {
				const cb = wrap.querySelector(`input[name="nf_cat[]"][value="${CSS.escape(slug)}"]`);
				if (cb) {
					cb.checked = true;
					hasAny = true;
				}
			});
		}

		const brandsParam = params.get('nf_brand');
		if (brandsParam) {
			brandsParam.split(',').forEach((slug) => {
				const cb = wrap.querySelector(`input[name="nf_brand[]"][value="${CSS.escape(slug)}"]`);
				if (cb) {
					cb.checked = true;
					hasAny = true;
				}
			});
		}

		params.forEach((val, key) => {
			if (key.startsWith('nf_attr_')) {
				const tax = key.replace('nf_attr_', '');
				val.split(',').forEach((slug) => {
					const cb = wrap.querySelector(`input[name="nf_attr[${CSS.escape(tax)}][]"][value="${CSS.escape(slug)}"]`);
					if (cb) {
						cb.checked = true;
						hasAny = true;
					}
				});
			}
		});

		if (params.has('nf_search') && searchInput) {
			searchInput.value = params.get('nf_search') || '';
			hasAny = true;
		}
		if (params.has('nf_min') && minPriceInput) {
			minPriceInput.value = params.get('nf_min') || '';
			if (rangeMin) rangeMin.value = minPriceInput.value;
			hasAny = true;
		}
		if (params.has('nf_max') && maxPriceInput) {
			maxPriceInput.value = params.get('nf_max') || '';
			if (rangeMax) rangeMax.value = maxPriceInput.value;
			hasAny = true;
		}
		if (params.get('nf_stock') === '1' && inStockInput) {
			inStockInput.checked = true;
			hasAny = true;
		}
		if (params.get('nf_sale') === '1' && onSaleInput) {
			onSaleInput.checked = true;
			hasAny = true;
		}
		if (params.has('nf_rating')) {
			const rEl = wrap.querySelector(`input[name="nf_rating"][value="${CSS.escape(params.get('nf_rating') || '')}"]`);
			if (rEl) {
				rEl.checked = true;
				hasAny = true;
			}
		}

		const paged = parseInt(params.get('nf_page') || '1', 10) || 1;
		if (hasAny || paged > 1) {
			runFilter(paged);
		}
	}

	function renderChips(chips) {
		if (!chipsBox || !resetBtn) return;
		chipsBox.innerHTML = '';
		let removableCount = 0;
		chips.forEach((chip) => {
			if (chip.locked) {
				const span = document.createElement('span');
				span.className = 'nexfilter-chip is-locked';
				span.textContent = chip.label;
				chipsBox.appendChild(span);
				return;
			}
			removableCount++;
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'nexfilter-chip';
			btn.dataset.type = chip.type;
			if (chip.key) btn.dataset.key = chip.key;
			btn.dataset.value = chip.value;
			btn.setAttribute('aria-label', `Remove ${chip.label}`);
			btn.innerHTML = '';
			btn.appendChild(document.createTextNode(chip.label + ' '));
			const x = document.createElement('span');
			x.className = 'nf-chip-x';
			x.setAttribute('aria-hidden', 'true');
			x.textContent = '×';
			btn.appendChild(x);
			chipsBox.appendChild(btn);
		});
		resetBtn.hidden = removableCount === 0;
	}

	if (chipsBox) {
		chipsBox.addEventListener('click', (e) => {
			const chipBtn = e.target.closest('button.nexfilter-chip');
			if (!chipBtn) return;
			const { type, key, value } = chipBtn.dataset;
			if (type === 'cat') {
				const el = wrap.querySelector(`input[name="nf_cat[]"][value="${CSS.escape(value)}"]`);
				if (el && !el.disabled) el.checked = false;
			} else if (type === 'cat_select' && catSelect && !catSelect.disabled) {
				catSelect.value = '';
			} else if (type === 'brand') {
				const el = wrap.querySelector(`input[name="nf_brand[]"][value="${CSS.escape(value)}"]`);
				if (el && !el.disabled) el.checked = false;
			} else if (type === 'brand_select' && brandSelect && !brandSelect.disabled) {
				brandSelect.value = '';
			} else if (type === 'attr' && key) {
				const el = wrap.querySelector(`input[name="nf_attr[${CSS.escape(key)}][]"][value="${CSS.escape(value)}"]`);
				if (el && !el.disabled) el.checked = false;
			} else if (type === 'search' && searchInput) {
				searchInput.value = '';
			} else if (type === 'price') {
				if (minPriceInput) minPriceInput.value = '';
				if (maxPriceInput) maxPriceInput.value = '';
				if (rangeMin) rangeMin.value = rangeMin.min;
				if (rangeMax) rangeMax.value = rangeMax.max;
				updateDualRange();
			} else if (type === 'stock' && inStockInput) {
				inStockInput.checked = false;
			} else if (type === 'onsale' && onSaleInput) {
				onSaleInput.checked = false;
			} else if (type === 'rating') {
				wrap.querySelectorAll('input[name="nf_rating"]').forEach((r) => { r.checked = false; });
			}
			runFilter(1);
		});
	}

	function renderPagination(paginationHtml) {
		const container = getLoopContainer();
		if (!container || !container.parentNode) return;

		const existing = container.parentNode.querySelector('.nexfilter-pagination');
		if (existing) existing.remove();

		const defaultPag = container.parentNode.querySelector('.woocommerce-pagination, .shop-control-bar-bottom');
		if (defaultPag) defaultPag.style.display = 'none';

		if (paginationHtml) {
			container.insertAdjacentHTML('afterend', paginationHtml);
		}
	}

	function runFilter(paged = 1) {
		const container = getLoopContainer();
		if (!container) return;

		const state = collectFilters();
		renderChips(state.chips);
		syncUrl(state, paged);

		const formData = new FormData();
		formData.append('action', 'nexfilter_filter');
		formData.append('nonce', nexfilterConfig.nonce);
		formData.append('per_page', nexfilterConfig.perPage);
		formData.append('paged', String(paged));
		formData.append('search', state.search);
		formData.append('min_price', state.minPrice);
		formData.append('max_price', state.maxPrice);
		formData.append('in_stock', state.inStock);
		formData.append('on_sale', state.onSale);
		formData.append('min_rating', state.minRating);
		formData.append('orderby', state.orderby);

		state.categories.forEach((cat) => formData.append('categories[]', cat));
		state.brands.forEach((brand) => formData.append('brands[]', brand));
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
					renderPagination(res.data.pagination || '');
					if (typeof res.data.result_count === 'string') {
						document.querySelectorAll('.woocommerce-result-count').forEach((el) => {
							el.textContent = res.data.result_count;
						});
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

	function updateDualRange() {
		if (!dualRange || !rangeMin || !rangeMax) return;
		const min = parseFloat(rangeMin.min) || 0;
		const max = parseFloat(rangeMax.max) || 100;
		const valMin = Math.min(parseFloat(rangeMin.value) || min, parseFloat(rangeMax.value) || max);
		const valMax = Math.max(parseFloat(rangeMax.value) || max, valMin);
		const span = max - min || 1;
		dualRange.style.setProperty('--min-pct', `${((valMin - min) / span) * 100}%`);
		dualRange.style.setProperty('--max-pct', `${((valMax - min) / span) * 100}%`);
	}

	wrap.addEventListener('change', (e) => {
		if (e.target.matches('input, select')) {
			scheduleFilter();
		}
	});

	if (rangeMin && minPriceInput) {
		rangeMin.addEventListener('input', () => {
			if (rangeMax && parseFloat(rangeMin.value) > parseFloat(rangeMax.value)) {
				rangeMin.value = rangeMax.value;
			}
			minPriceInput.value = rangeMin.value;
			updateDualRange();
			scheduleFilter();
		});
	}

	if (rangeMax && maxPriceInput) {
		rangeMax.addEventListener('input', () => {
			if (rangeMin && parseFloat(rangeMax.value) < parseFloat(rangeMin.value)) {
				rangeMax.value = rangeMin.value;
			}
			maxPriceInput.value = rangeMax.value;
			updateDualRange();
			scheduleFilter();
		});
	}

	if (searchInput) {
		searchInput.addEventListener('input', scheduleFilter);
	}

	if (orderingSelect) {
		orderingSelect.addEventListener('change', (e) => {
			e.preventDefault();
			runFilter(1);
		});
	}

	document.addEventListener('click', (e) => {
		const btn = e.target.closest('.nexfilter-page-btn');
		if (btn) {
			const page = parseInt(btn.dataset.page || '1', 10) || 1;
			runFilter(page);
			const container = getLoopContainer();
			if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
			return;
		}

		const wcPageLink = e.target.closest('.woocommerce-pagination a.page-numbers');
		if (wcPageLink) {
			e.preventDefault();
			const href = wcPageLink.getAttribute('href') || '';
			let page = 1;
			const pagedMatch = href.match(/\/page\/(\d+)/) || href.match(/[?&]paged?=(\d+)/);
			if (pagedMatch) {
				page = parseInt(pagedMatch[1], 10) || 1;
			}
			runFilter(page);
			const container = getLoopContainer();
			if (container) container.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	});

	if (resetBtn) {
		resetBtn.addEventListener('click', () => {
			wrap.querySelectorAll('input[type="checkbox"]:not(:disabled), input[type="radio"]:not(:disabled)').forEach((cb) => {
				cb.checked = false;
			});
			if (catSelect && !catSelect.disabled) catSelect.value = '';
			if (brandSelect && !brandSelect.disabled) brandSelect.value = '';
			if (searchInput) searchInput.value = '';
			if (minPriceInput) minPriceInput.value = '';
			if (maxPriceInput) maxPriceInput.value = '';
			if (rangeMin) rangeMin.value = rangeMin.min;
			if (rangeMax) rangeMax.value = rangeMax.max;
			updateDualRange();
			runFilter(1);
		});
	}

	function setDrawerOpen(open) {
		wrap.classList.toggle('is-open', open);
		if (drawerBackdrop) drawerBackdrop.classList.toggle('is-open', open);
		if (mobileTrigger) mobileTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	if (mobileTrigger) {
		mobileTrigger.addEventListener('click', () => setDrawerOpen(true));
	}
	if (drawerClose) {
		drawerClose.addEventListener('click', () => setDrawerOpen(false));
	}
	if (drawerBackdrop) {
		drawerBackdrop.addEventListener('click', () => setDrawerOpen(false));
	}
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape' && wrap.classList.contains('is-open')) {
			setDrawerOpen(false);
		}
	});

	updateDualRange();
	restoreFromUrl();
})();
