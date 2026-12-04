(function (blocks, element, serverSideRender) {
	const el = element.createElement;
	blocks.registerBlockType('nexfilter/filter', {
		title: 'NexFilter',
		icon: 'filter',
		category: 'widgets',
		edit: function () {
			return el(serverSideRender, {
				block: 'nexfilter/filter',
			});
		},
		save: function () {
			return null;
		},
	});
})(window.wp.blocks, window.wp.element, window.wp.serverSideRender);
