import { store, getContext, getElement, withScope } from '@wordpress/interactivity';

const fields = [ 'title', 'motif', 'paper', 'layout', 'format', 'seed' ];
const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' );
let typing;
let latest = 0;

const addressOf = ( context ) => {
	const url = new URL( state.endpoint );
	fields.forEach( ( field ) => url.searchParams.set( field, context[ field ] ) );
	return url.href;
};

const save = ( href, name ) => {
	const link = document.createElement( 'a' );
	link.href = href;
	link.download = name;
	document.body.append( link );
	link.click();
	link.remove();
};

const fileName = ( context, type ) => {
	const slug = context.title.toLowerCase().replace( /[^\p{L}\p{N}]+/gu, '-' ).replace( /^-|-$/g, '' );
	return `${ slug || 'poster' }-${ context.format }.${ type }`;
};

const { state, actions } = store( 'chhaap/press', {
	state: {
		get alt() {
			return `Poster reading: ${ getContext().title }`;
		},
	},
	actions: {
		write( event ) {
			getContext().title = event.target.value;
			clearTimeout( typing );
			typing = setTimeout( withScope( () => actions.print() ), 220 );
		},
		choose( event ) {
			getContext()[ event.target.dataset.field ] = event.target.value;
			actions.print();
		},
		shuffle() {
			const context = getContext();
			context.seed = Math.floor( Math.random() * 99999 ) + 1;
			context.layout = Math.random() < 0.5 ? 'head' : 'foot';
			actions.print();
		},
		*print() {
			const context = getContext();
			const job = ++latest;
			const proof = new Image();
			proof.src = addressOf( context );
			context.printing = true;

			try {
				yield proof.decode();
				if ( job === latest ) {
					context.src = proof.src;
					context.message = '';
				}
			} catch {
				if ( job === latest ) {
					context.message = state.failed;
				}
			} finally {
				if ( job === latest ) {
					context.printing = false;
				}
			}
		},
		*downloadPng() {
			const context = getContext();
			const name = fileName( context, 'png' );
			const [ width, height ] = state.sizes[ context.format ];
			const image = new Image( width, height );
			image.src = addressOf( context );

			try {
				yield image.decode();
			} catch {
				context.message = state.failed;
				return;
			}

			const canvas = document.createElement( 'canvas' );
			canvas.width = width;
			canvas.height = height;
			canvas.getContext( '2d' ).drawImage( image, 0, 0, width, height );
			const blob = yield new Promise( ( done ) => canvas.toBlob( done, 'image/png' ) );
			const href = URL.createObjectURL( blob );
			save( href, name );
			setTimeout( () => URL.revokeObjectURL( href ), 1000 );
		},
		downloadSvg() {
			const context = getContext();
			save( addressOf( context ), fileName( context, 'svg' ) );
		},
	},
	callbacks: {
		roll() {
			const { src } = getContext();
			const { ref } = getElement();
			if ( ! src || calm.matches || ! ref.dataset.shown ) {
				ref.dataset.shown = 'yes';
				return;
			}
			ref.animate(
				[
					{ clipPath: 'inset(0 0 100% 0)', transform: 'translateY(-14px)' },
					{ clipPath: 'inset(0 0 0% 0)', transform: 'translateY(0)' },
				],
				{ duration: 420, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
			);
		},
	},
} );
