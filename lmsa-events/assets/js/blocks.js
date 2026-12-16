/**
 * Editor side of the "LMSA upcoming events" and "LMSA latest results" blocks: a live preview
 * (rendered by the server, as on the site) and a "How many" setting. No build step needed.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var ServerSideRender = wp.serverSideRender;

	var block = function (name, title, description, icon, max) {
		wp.blocks.registerBlockType(name, {
			apiVersion: 3,
			title: title,
			description: description,
			icon: icon,
			category: 'widgets',
			attributes: { limit: { type: 'number', default: max === 4 ? 4 : 5 } },
			edit: function (props) {
				return el('div', useBlockProps(),
					el(InspectorControls, null,
						el(PanelBody, { title: __('Settings', 'lmsa-events') },
							el(RangeControl, {
								label: __('How many', 'lmsa-events'),
								value: props.attributes.limit,
								min: 1,
								max: max,
								onChange: function (value) { props.setAttributes({ limit: value || 1 }); }
							})
						)
					),
					el(ServerSideRender, { block: name, attributes: props.attributes })
				);
			},
			save: function () { return null; }
		});
	};

	block('lmsa-events/upcoming', __('LMSA upcoming events', 'lmsa-events'), __('The next events from the club calendar, kept up to date.', 'lmsa-events'), 'calendar-alt', 12);
	block('lmsa-events/results', __('LMSA latest results', 'lmsa-events'), __('The newest links from the racing results page.', 'lmsa-events'), 'awards', 4);
})(window.wp);
