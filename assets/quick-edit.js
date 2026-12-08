( function ( inlineEditPost ) {
	const edit = inlineEditPost.edit;

	inlineEditPost.edit = function ( item ) {
		const result = edit.apply( this, arguments );
		const id = typeof item === 'object' ? this.getId( item ) : item;
		const value = document.querySelector( `#post-${ id } [data-wp-search-exclude]` )?.dataset.wpSearchExclude;
		const row = document.getElementById( `edit-${ id }` );
		const checkbox = row?.querySelector( '[name="wp_search_exclude_quick"]' );
		const previous = row?.querySelector( '[name="wp_search_exclude_previous"]' );
		if ( checkbox && previous && ( value === '0' || value === '1' ) ) {
			checkbox.checked = value === '1';
			previous.value = value;
		}
		return result;
	};
} )( window.inlineEditPost );
