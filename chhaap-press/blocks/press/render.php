<?php

namespace Chhaap;

$design  = resolve( array( 'title' => $attributes['title'] ) );
$context = array(
	'title'    => $design['title'],
	'motif'    => '',
	'paper'    => $design['paper'],
	'layout'   => $design['layout'],
	'format'   => 'portrait',
	'seed'     => $design['seed'] % 100000,
	'printing' => false,
	'message'  => '',
);

$context['src'] = add_query_arg(
	array_map( 'rawurlencode', array_intersect_key( $context, array_flip( array( 'title', 'motif', 'paper', 'layout', 'format', 'seed' ) ) ) ),
	rest_url( 'chhaap/v1/preview' )
);

wp_interactivity_state(
	'chhaap/press',
	array(
		'endpoint' => rest_url( 'chhaap/v1/preview' ),
		'sizes'    => array_map(
			function ( $format ) {
				return array( $format['width'], $format['height'] );
			},
			config( 'formats' )
		),
		'failed'   => __( 'The poster did not load. Check your connection and shuffle again.', 'chhaap-press' ),
	)
);

$group   = wp_unique_id( 'chhaap-' );
$choices = array(
	'motif'  => array( __( 'Artwork', 'chhaap-press' ), array( '' => __( 'Match my words', 'chhaap-press' ) ) + array_map( __NAMESPACE__ . '\label_of', config( 'motifs' ) ) ),
	'format' => array( __( 'Size', 'chhaap-press' ), array_map( __NAMESPACE__ . '\label_of', config( 'formats' ) ) ),
);
?>
<section
	<?php echo get_block_wrapper_attributes(); ?>
	data-wp-interactive="chhaap/press"
	<?php echo wp_interactivity_data_wp_context( $context ); ?>
>
	<div class="chhaap-press-desk">
		<h1><?php echo esc_html( $attributes['heading'] ); ?></h1>

		<label class="chhaap-press-line">
			<span><?php esc_html_e( 'Your headline', 'chhaap-press' ); ?></span>
			<input
				type="text"
				maxlength="70"
				autocomplete="off"
				spellcheck="false"
				value="<?php echo esc_attr( $context['title'] ); ?>"
				data-wp-on--input="actions.write"
			>
		</label>

		<fieldset>
			<legend><?php esc_html_e( 'Paper', 'chhaap-press' ); ?></legend>
			<div class="chhaap-press-papers">
				<?php foreach ( config( 'papers' ) as $name => $stock ) : ?>
					<label title="<?php echo esc_attr( $stock['label'] ); ?>">
						<input
							type="radio"
							name="<?php echo esc_attr( $group ); ?>-paper"
							value="<?php echo esc_attr( $name ); ?>"
							data-field="paper"
							data-wp-on--change="actions.choose"
							<?php checked( $name, $context['paper'] ); ?>
						>
						<span style="--paper: <?php echo esc_attr( $stock['paper'] ); ?>; --key: <?php echo esc_attr( $stock['key'] ); ?>; --spot: <?php echo esc_attr( $stock['spot'] ); ?>"></span>
						<span class="screen-reader-text"><?php echo esc_html( $stock['label'] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<?php foreach ( $choices as $field => list( $legend, $options ) ) : ?>
			<fieldset>
				<legend><?php echo esc_html( $legend ); ?></legend>
				<div class="chhaap-press-options">
					<?php foreach ( $options as $value => $label ) : ?>
						<label>
							<input
								type="radio"
								name="<?php echo esc_attr( "{$group}-{$field}" ); ?>"
								value="<?php echo esc_attr( $value ); ?>"
								data-field="<?php echo esc_attr( $field ); ?>"
								data-wp-on--change="actions.choose"
								<?php checked( $value, $context[ $field ] ); ?>
							>
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>

		<div class="chhaap-press-actions">
			<button type="button" class="is-main" data-wp-on--click="actions.shuffle"><?php esc_html_e( 'Shuffle', 'chhaap-press' ); ?></button>
			<button type="button" data-wp-on--click="actions.downloadPng"><?php esc_html_e( 'Download PNG', 'chhaap-press' ); ?></button>
			<button type="button" data-wp-on--click="actions.downloadSvg"><?php esc_html_e( 'Download SVG', 'chhaap-press' ); ?></button>
		</div>
		<p class="chhaap-press-message" role="status" data-wp-text="context.message"></p>
	</div>

	<div class="chhaap-press-bed" data-wp-class--is-printing="context.printing">
		<img
			src="<?php echo esc_url( $context['src'] ); ?>"
			alt="<?php echo esc_attr( sprintf( __( 'Poster reading: %s', 'chhaap-press' ), $context['title'] ) ); ?>"
			data-wp-bind--src="context.src"
			data-wp-bind--alt="state.alt"
			data-wp-watch="callbacks.roll"
		>
	</div>
</section>
