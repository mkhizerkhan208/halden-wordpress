/* Editor side of the Halden dynamic blocks: sidebar controls + live server-rendered preview. */
(function (wp) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps, MediaUpload, MediaUploadCheck } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, ToggleControl, RangeControl, Button } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const icon = el('svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
		el('path', { d: 'M12 3c2 3 5 5 5 9a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 1-8z', fill: 'none', stroke: 'currentColor', strokeWidth: 1.6, strokeLinejoin: 'round' }));

	// [attribute, control, label, extra]
	const controls = {
		hero: [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Headline (a full stop starts the italic line)'], ['text', 'area', 'Intro'], ['image1', 'image', 'Image 1'], ['image2', 'image', 'Image 2'], ['image3', 'image', 'Image 3'], ['ctaText', 'text', 'Button label'], ['ctaUrl', 'text', 'Button link']],
		'page-hero': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading (a full stop starts the italic line)'], ['text', 'area', 'Intro'], ['image', 'image', 'Background image']],
		'hearth-scene': [['eyebrow', 'text', 'Eyebrow'], ['heading', 'text', 'Heading'], ['model', 'text', 'GLB model URL (blank = theme model)']],
		signatures: [['heading', 'text', 'Heading'], ['count', 'range', 'Dishes to show', { min: 3, max: 12 }]],
		menu: [['heading', 'text', 'Heading'], ['intro', 'area', 'Intro'], ['showFilters', 'toggle', 'Show dietary filters']],
		tasting: [['heading', 'text', 'Heading'], ['price', 'text', 'Price line'], ['pairing', 'text', 'Pairing line']],
		reservation: [['heading', 'text', 'Heading'], ['text', 'area', 'Intro']],
		chef: [['eyebrow', 'text', 'Eyebrow'], ['name', 'text', 'Name'], ['quote', 'area', 'Quote'], ['text', 'area', 'Story'], ['image', 'image', 'Main photograph'], ['image2', 'image', 'Inset photograph']],
		gallery: [['heading', 'text', 'Heading'], ['ids', 'gallery', 'Images']],
		events: [['heading', 'text', 'Heading'], ['text', 'area', 'Intro']],
		visit: [['heading', 'text', 'Heading'], ['text', 'area', 'Directions text'], ['zoom', 'range', 'Map zoom', { min: 11, max: 18 }]],
		press: [],
		stats: [],
		hours: [['showStatus', 'toggle', 'Show open / closed status']],
	};

	const media = (attributes, setAttributes, key, label, multiple) => el(MediaUploadCheck, { key },
		el(MediaUpload, {
			allowedTypes: ['image'],
			multiple: multiple ? 'add' : false,
			gallery: !!multiple,
			value: multiple ? attributes[key] : undefined,
			onSelect: (m) => setAttributes({ [key]: multiple ? m.map((x) => x.id) : m.url }),
			render: ({ open }) => el('div', { className: 'halden-editor-media', style: { marginBottom: 16 } },
				el('p', { style: { margin: '0 0 6px', fontWeight: 600 } }, label),
				!multiple && attributes[key] ? el('img', { src: attributes[key], alt: '', style: { width: '100%', borderRadius: 6, marginBottom: 8 } }) : null,
				multiple && attributes[key] && attributes[key].length ? el('p', null, attributes[key].length + ' images selected') : null,
				el(Button, { variant: 'secondary', onClick: open }, (multiple ? attributes[key].length : attributes[key]) ? 'Replace' : 'Choose'),
				(multiple ? attributes[key].length : attributes[key]) ? el(Button, { variant: 'link', isDestructive: true, onClick: () => setAttributes({ [key]: multiple ? [] : '' }) }, 'Use demo images') : null),
		}));

	Object.keys(controls).forEach((slug) => {
		const name = 'halden/' + slug;
		registerBlockType(name, {
			icon,
			edit: (props) => {
				const { attributes, setAttributes } = props;
				const blockProps = useBlockProps({ className: 'halden-editor-preview' });
				const fields = controls[slug].map(([key, type, label, extra = {}]) => {
					const onChange = (v) => setAttributes({ [key]: v });
					switch (type) {
						case 'area': return el(TextareaControl, { key, label, value: attributes[key], onChange });
						case 'toggle': return el(ToggleControl, { key, label, checked: !!attributes[key], onChange });
						case 'range': return el(RangeControl, Object.assign({ key, label, value: attributes[key], onChange }, extra));
						case 'image': return media(attributes, setAttributes, key, label, false);
						case 'gallery': return media(attributes, setAttributes, key, label, true);
						default: return el(TextControl, { key, label, value: attributes[key], onChange });
					}
				});
				return el(Fragment, null,
					fields.length ? el(InspectorControls, null, el(PanelBody, { title: 'Settings', initialOpen: true }, fields)) : null,
					el('div', blockProps, el(ServerSideRender, { block: name, attributes })));
			},
			save: () => null,
		});
	});
})(window.wp);
