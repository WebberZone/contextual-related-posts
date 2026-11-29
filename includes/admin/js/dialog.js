( function ( window, document ) {
	'use strict';

	const strings = window.wzDialogV1Strings || {};
	const approvedForms = new WeakSet();
	const pendingForms = new WeakSet();
	let lastSubmitter = null;
	let queued = Promise.resolve();
	let dialog;
	let title;
	let message;
	let confirmButton;
	let cancelButton;
	let finishCurrent;

	function createElement( tag, className, text ) {
		const element = document.createElement( tag );
		if ( className ) {
			element.className = className;
		}
		if ( typeof text === 'string' ) {
			element.textContent = text;
		}
		return element;
	}

	function getDialog() {
		if ( dialog ) {
			return dialog;
		}

		dialog = createElement( 'dialog', 'wz-dialog-v1' );
		dialog.setAttribute( 'aria-labelledby', 'wz-dialog-v1-title' );
		dialog.setAttribute( 'aria-describedby', 'wz-dialog-v1-message' );
		dialog.setAttribute( 'aria-modal', 'true' );
		title = createElement( 'h2', 'wz-dialog-v1__title' );
		title.id = 'wz-dialog-v1-title';
		message = createElement( 'p', 'wz-dialog-v1__message' );
		message.id = 'wz-dialog-v1-message';
		const actions = createElement( 'div', 'wz-dialog-v1__actions' );
		cancelButton = createElement( 'button', 'button button-secondary wz-dialog-v1__cancel' );
		cancelButton.type = 'button';
		confirmButton = createElement( 'button', 'button button-primary wz-dialog-v1__confirm' );
		confirmButton.type = 'button';
		actions.append( cancelButton, confirmButton );
		dialog.append( title, message, actions );
		document.body.appendChild( dialog );

		cancelButton.addEventListener( 'click', function () {
			if ( finishCurrent ) {
				finishCurrent( false );
			}
		} );
		confirmButton.addEventListener( 'click', function () {
			if ( finishCurrent ) {
				finishCurrent( true );
			}
		} );
		dialog.addEventListener( 'cancel', function ( event ) {
			event.preventDefault();
			if ( finishCurrent ) {
				finishCurrent( false );
			}
		} );
		dialog.addEventListener( 'close', function () {
			if ( finishCurrent && ! dialog.open ) {
				finishCurrent( false );
			}
		} );

		return dialog;
	}

	function focusElement( element ) {
		if (
			element instanceof window.HTMLElement &&
			element.isConnected &&
			! element.matches( ':disabled' ) &&
			! element.closest( '[hidden], [inert]' )
		) {
			try {
				element.focus( { preventScroll: true } );
			} catch ( error ) {
				element.focus();
			}
		}
	}

	function fallback( options ) {
		const notice = createElement( 'div', 'wz-dialog-v1__fallback' );
		notice.setAttribute( 'role', 'alert' );
		const fallbackTitle = createElement( 'h2', 'wz-dialog-v1__fallback-title', options.title );
		const fallbackMessage = createElement(
			'p',
			'',
			'message' === options.type
				? options.message
				: options.message + ' ' + ( strings.unavailable || 'Something went wrong.' )
		);
		const dismiss = createElement( 'button', 'button button-secondary', options.closeLabel || strings.close || 'Close' );
		dismiss.type = 'button';
		notice.append( fallbackTitle, fallbackMessage, dismiss );
		document.body.appendChild( notice );
		dismiss.addEventListener( 'click', function () {
			notice.remove();
			focusElement( options.returnFocusTo );
		} );
		focusElement( dismiss );
		return false;
	}

	function show( options ) {
		if ( ! window.HTMLDialogElement || typeof window.HTMLDialogElement.prototype.showModal !== 'function' ) {
			return Promise.resolve( fallback( options ) );
		}

		return new Promise( function ( resolve ) {
			const element = getDialog();
			const opener = options.returnFocusTo || document.activeElement;
			title.textContent = options.title;
			message.textContent = options.message;
			cancelButton.hidden = 'message' === options.type;
			cancelButton.textContent = options.cancelLabel || strings.cancel || 'Cancel';
			confirmButton.textContent = 'message' === options.type ? options.closeLabel : options.confirmLabel;
			confirmButton.classList.toggle( 'wz-dialog-v1__confirm--destructive', !! options.destructive );

			let settled = false;
			finishCurrent = function ( confirmed ) {
				if ( settled ) {
					return;
				}
				settled = true;
				finishCurrent = null;
				element.close( confirmed ? 'confirm' : 'cancel' );
				focusElement( opener );
				resolve( confirmed );
			};

			try {
				element.showModal();
				focusElement( cancelButton.hidden ? confirmButton : cancelButton );
			} catch ( error ) {
				finishCurrent = null;
				if ( element.open ) {
					element.close();
				}
				focusElement( opener );
				resolve( fallback( options ) );
			}
		} );
	}

	function enqueue( options ) {
		const result = queued.then( function () {
			return show( options );
		} );
		queued = result.catch( function () {
			return false;
		} );
		return result;
	}

	function confirm( options ) {
		if (
			! options ||
			typeof options.title !== 'string' ||
			! options.title.trim() ||
			typeof options.message !== 'string' ||
			! options.message.trim()
		) {
			return Promise.reject( new TypeError( 'A dialog title and message are required.' ) );
		}

		const normalized = {
			type: 'confirm',
			title: options.title,
			message: options.message,
			confirmLabel: typeof options.confirmLabel === 'string' && options.confirmLabel.trim() ? options.confirmLabel : ( strings.continue || 'Continue' ),
			cancelLabel: typeof options.cancelLabel === 'string' && options.cancelLabel.trim() ? options.cancelLabel : ( strings.cancel || 'Cancel' ),
			destructive: !! options.destructive,
			returnFocusTo: options.returnFocusTo || null,
		};

		return enqueue( normalized );
	}

	function messageDialog( options ) {
		if (
			! options ||
			typeof options.title !== 'string' ||
			! options.title.trim() ||
			typeof options.message !== 'string' ||
			! options.message.trim()
		) {
			return Promise.reject( new TypeError( 'A dialog title and message are required.' ) );
		}

		return enqueue( {
			type: 'message',
			title: options.title,
			message: options.message,
			closeLabel: typeof options.closeLabel === 'string' && options.closeLabel.trim() ? options.closeLabel : ( strings.close || 'Close' ),
			cancelLabel: '',
			confirmLabel: '',
			destructive: false,
			returnFocusTo: options.returnFocusTo || null,
		} );
	}

	function getSubmitterOptions( submitter ) {
		return {
			title: submitter.getAttribute( 'data-wz-confirm-title' ) || submitter.value || submitter.textContent.trim(),
			message: submitter.getAttribute( 'data-wz-confirm' ) || '',
			confirmLabel: submitter.getAttribute( 'data-wz-confirm-label' ) || submitter.value || submitter.textContent.trim(),
			cancelLabel: submitter.getAttribute( 'data-wz-cancel-label' ) || strings.cancel || 'Cancel',
			destructive: 'true' === submitter.getAttribute( 'data-wz-confirm-destructive' ),
			returnFocusTo: submitter,
		};
	}

	function keepTabFocusInDialog( event ) {
		if ( ! dialog || ! dialog.open || 'Tab' !== event.key ) {
			return;
		}

		if ( cancelButton.hidden ) {
			event.preventDefault();
			focusElement( confirmButton );
			return;
		}

		if ( event.shiftKey && cancelButton === document.activeElement ) {
			event.preventDefault();
			focusElement( confirmButton );
		} else if ( ! event.shiftKey && confirmButton === document.activeElement ) {
			event.preventDefault();
			focusElement( cancelButton );
		}
	}

	document.addEventListener( 'keydown', keepTabFocusInDialog, true );

	document.addEventListener(
		'click',
		function ( event ) {
			const target = event.target;
			const submitter = target instanceof window.Element ? target.closest( 'button[data-wz-confirm], input[type="submit"][data-wz-confirm], input[type="image"][data-wz-confirm]' ) : null;
			if ( ! submitter || ! submitter.form || ( 'BUTTON' === submitter.tagName && 'submit' !== submitter.type ) ) {
				return;
			}
			lastSubmitter = submitter;
			window.setTimeout( function () {
				if ( lastSubmitter === submitter ) {
					lastSubmitter = null;
				}
			}, 0 );
		},
		true
	);

	document.addEventListener(
		'submit',
		function ( event ) {
			const form = event.target;
			const submitter = event.submitter || ( lastSubmitter && lastSubmitter.form === form ? lastSubmitter : null );
			lastSubmitter = null;
			if ( ! submitter || ! submitter.hasAttribute( 'data-wz-confirm' ) ) {
				return;
			}
			if ( approvedForms.has( form ) ) {
				approvedForms.delete( form );
				return;
			}

			event.preventDefault();
			if ( pendingForms.has( form ) ) {
				return;
			}
			pendingForms.add( form );
			confirm( getSubmitterOptions( submitter ) ).then( function ( confirmed ) {
				pendingForms.delete( form );
				if ( ! confirmed || ! form.isConnected || ! submitter.isConnected ) {
					return;
				}
				if ( 'function' === typeof form.requestSubmit ) {
					approvedForms.add( form );
					try {
						form.requestSubmit( submitter );
					} finally {
						approvedForms.delete( form );
					}
					return;
				}

				if ( submitter.name ) {
					const hiddenSubmitter = document.createElement( 'input' );
					hiddenSubmitter.type = 'hidden';
					hiddenSubmitter.name = submitter.name;
					hiddenSubmitter.value = submitter.value || submitter.textContent.trim();
					form.appendChild( hiddenSubmitter );
				}
				window.HTMLFormElement.prototype.submit.call( form );
			} ).catch( function () {
				pendingForms.delete( form );
			} );
		},
		true
	);

	window.wzDialogV1 = Object.freeze( { confirm: confirm, message: messageDialog } );
} )( window, document );
