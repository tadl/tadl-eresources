(function (wp) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;

	function ResourceLinkPanel() {
		const [meta, setMeta] = wp.coreData.useEntityProp('postType', 'resource', 'meta');
		if (!meta) return null;

		const Panel = wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel;
		return el(Panel, {name: 'resource-link', title: __('Resource link', 'wp-eresources')},
			el(wp.components.TextControl, {
				label: __('Destination URL', 'wp-eresources'),
				help: __('Enter an absolute http:// or https:// destination URL without a username or password, or leave the field blank.', 'wp-eresources'),
				type: 'url',
				placeholder: 'https://',
				value: meta.resource_url || '',
				onChange: (url) => setMeta({...meta, resource_url: url}),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			}),
			el(wp.components.TextControl, {
				label: __('Link text', 'wp-eresources'),
				help: __('Describe the destination, or leave blank to use the resource title in the link.', 'wp-eresources'),
				value: meta.resource_link_text || '',
				onChange: (text) => setMeta({...meta, resource_link_text: text}),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true
			})
		);
	}

	wp.plugins.registerPlugin('wp-eresources', {render: ResourceLinkPanel});
})(window.wp);
