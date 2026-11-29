( function ( window, wp ) {
	const pending = new Set();

	function showFeedback( message, success ) {
		const notice = document.createElement( 'div' );
		const text = document.createElement( 'p' );
		notice.style.cssText =
			'position:fixed;bottom:1rem;right:1rem;z-index:1000000;max-width:min(28rem,90vw)';
		notice.className = success ? 'notice notice-success' : 'notice notice-error';
		text.textContent = message;
		notice.appendChild( text );
		document.body.appendChild( notice );
		wp.a11y.speak( message, success ? 'polite' : 'assertive' );
		window.setTimeout( () => notice.remove(), 8000 );
	}

	async function runAction( command, ajaxUrl ) {
		if ( pending.has( command.name ) || ! window.confirm( command.confirmMessage ) ) {
			return;
		}

		pending.add( command.name );
		let success = false;
		try {
			const body = new URLSearchParams( { action: command.action } );
			body.set( command.nonceField, command.nonce );
			const response = await window.fetch( ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} );
			const data = await response.json();
			success =
				response.ok &&
				!! data &&
				( true === data.success || 1 === data.success || '1' === data.success );
		} catch {
			success = false;
		} finally {
			pending.delete( command.name );
		}

		showFeedback( success ? command.successMessage : command.errorMessage, success );
	}

	window.wzRegisterCommandPaletteV1 = function ( config ) {
		const { registerCommand } = wp.data.dispatch( wp.commands.store );

		config.commands.forEach( ( command ) => {
			registerCommand( {
				name: command.name,
				label: command.label,
				searchLabel: [ command.label, ...command.keywords ].join( ' ' ),
				keywords: command.keywords,
				callback: ( { close } ) => {
					close();
					if ( command.action ) {
						void runAction( command, config.ajaxUrl );
					} else if ( command.openInNewTab ) {
						window.open( command.url, '_blank', 'noopener,noreferrer' );
					} else {
						window.location.assign( command.url );
					}
				},
			} );
		} );
	};
} )( window, window.wp );
