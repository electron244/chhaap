const calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

const spring = ( { stiffness = 170, damping = 17, mass = 1 } = {} ) => {
	const natural = Math.sqrt( stiffness / mass );
	const ratio = damping / ( 2 * Math.sqrt( stiffness * mass ) );
	const damped = natural * Math.sqrt( 1 - ratio * ratio );
	const seconds = Math.log( 200 ) / ( ratio * natural );
	const stops = [];

	for ( let i = 0; i <= 40; i++ ) {
		const t = ( seconds * i ) / 40;
		const decay = Math.exp( -ratio * natural * t );
		const wave = Math.cos( damped * t ) + ( ( ratio * natural ) / damped ) * Math.sin( damped * t );
		stops.push( ( 1 - decay * wave ).toFixed( 4 ) );
	}
	stops[ 40 ] = 1;

	return { duration: seconds * 1000, easing: `linear(${ stops.join( ',' ) })` };
};

const paste = ( sheet, order ) => {
	const lean = order % 2 ? 5 : -5;
	sheet.style.opacity = '';
	sheet.animate(
		[
			{ opacity: 0, transform: `translateY(48px) rotate(${ lean }deg) scale(0.96)` },
			{ opacity: 1, offset: 0.35 },
			{ opacity: 1, transform: 'none' },
		],
		{ ...spring(), delay: order * 70, fill: 'backwards' }
	);
};

const watchWall = () => {
	const sheets = [ ...document.querySelectorAll( '.wall > li' ) ].filter(
		( sheet ) => sheet.getBoundingClientRect().top > window.innerHeight
	);

	sheets.forEach( ( sheet ) => {
		sheet.style.opacity = 0;
	} );

	const observer = new IntersectionObserver(
		( entries ) => {
			entries
				.filter( ( entry ) => entry.isIntersecting )
				.forEach( ( entry, order ) => {
					observer.unobserve( entry.target );
					paste( entry.target, order );
				} );
		},
		{ rootMargin: '0px 0px -8% 0px' }
	);

	sheets.forEach( ( sheet ) => observer.observe( sheet ) );
};

if ( ! calm && 'IntersectionObserver' in window ) {
	watchWall();
}
