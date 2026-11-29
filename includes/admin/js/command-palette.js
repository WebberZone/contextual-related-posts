( function ( window, wp ) {
	const pending = new Set();

	async function runAction( command, ajaxUrl, returnFocusTo ) {
		if ( pending.has( command.name ) ) {
			return;
		}

		pending.add( command.name );
		try {
			if ( ! window.wzDialogV1?.confirm || ! window.wzDialogV1?.message ) {
				return;
			}

			const confirmed = await window.wzDialogV1.confirm( {
				title: command.confirmTitle,
				message: command.confirmMessage,
				confirmLabel: command.confirmLabel,
				cancelLabel: command.cancelLabel,
				destructive: command.destructive,
				returnFocusTo,
			} );
			if ( ! confirmed ) {
				return;
			}

			let success = false;
			let message;
			try {
				const body = new URLSearchParams( { action: command.action } );
				body.set( command.nonceField, command.nonce );
				const response = await window.fetch( ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body,
				} );
				const data = await response.json();
				message = data?.message || data?.data?.message;
				success =
					response.ok &&
					!! data &&
					( true === data.success || 1 === data.success || '1' === data.success );
			} catch {
				success = false;
			}

			await window.wzDialogV1.message( {
				title: command.label,
				message: typeof message === 'string' && message.trim() ? message : ( success ? command.successMessage : command.errorMessage ),
				closeLabel: command.closeLabel,
				returnFocusTo,
			} );
		} finally {
			pending.delete( command.name );
		}
	}

	window.wzRegisterCommandPaletteV2 = function ( config ) {
		const { registerCommand } = wp.data.dispatch( wp.commands.store );

		config.commands.forEach( ( command ) => {
			registerCommand( {
				name: command.name,
				label: command.label,
				searchLabel: [ command.label, ...command.keywords ].join( ' ' ),
				keywords: command.keywords,
				callback: ( { close } ) => {
					const returnFocusTo = document.querySelector( '#wp-admin-bar-command-palette > a' );
					close();
					if ( command.action ) {
						void runAction( command, config.ajaxUrl, returnFocusTo );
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
