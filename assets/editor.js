( function ( wp ) {
	const { CheckboxControl } = wp.components;
	const { useEntityProp } = wp.coreData;
	const { useSelect } = wp.data;
	const { createElement } = wp.element;
	const { __ } = wp.i18n;
	const { registerPlugin } = wp.plugins;
	const PluginDocumentSettingPanel = wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel;
	const metaKey = '_wp_search_exclude';

	function SearchVisibilityPanel() {
		const postType = useSelect( ( select ) => select( 'core/editor' ).getCurrentPostType(), [] );
		const [ meta, setMeta ] = useEntityProp( 'postType', postType, 'meta' );
		if ( typeof meta?.[ metaKey ] !== 'boolean' ) {
			return null;
		}

		return createElement(
			PluginDocumentSettingPanel,
			{ name: 'visibility', title: __( 'Search visibility', 'wp-search-exclude' ) },
			createElement( CheckboxControl, {
				label: __( 'Exclude from site search', 'wp-search-exclude' ),
				checked: meta[ metaKey ],
				onChange: ( checked ) => setMeta( { [ metaKey ]: checked } ),
			} )
		);
	}

	registerPlugin( 'wp-search-exclude', { render: SearchVisibilityPanel } );
} )( window.wp );
