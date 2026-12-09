import '../css/podcasting-onboarding.scss';

( function ( $ ) {
	$( function () {
		const selectImageBtn = $( '#simple-podcasting__upload-cover-image' );
		const coverImage = $( 'input[name="podcast-cover-image-id"]' );
		const coverImagePreview = $(
			'#simple-podcasting__cover-image-preview'
		);
		let uploaderFrame = null;

		/** Upload image button handler */
		selectImageBtn.on( 'click', function () {
			uploaderFrame = wp
				.media( {
					multiple: false,
					library: {
						type: 'image',
					},
				} )
				.on( 'select', function () {
					const { id, url } = uploaderFrame
						.state()
						.get( 'selection' )
						.first()
						.toJSON();
					coverImagePreview.html( `<img src="${ url }" />` );
					coverImage.val( id );
				} );

			uploaderFrame.open();
		} );
	} );
} )( jQuery );
