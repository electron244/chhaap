<?php

namespace Chhaap;

$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
if ( ! has_poster( $post_id ) ) {
	return;
}
?>
<ul <?php echo get_block_wrapper_attributes(); ?>>
	<?php foreach ( config( 'formats' ) as $name => $format ) : ?>
		<li style="--ratio: <?php echo esc_attr( $format['width'] / $format['height'] ); ?>">
			<img
				src="<?php echo esc_url( Store::image( $post_id, $name, 'svg' )['url'] ); ?>"
				alt=""
				width="<?php echo (int) $format['width']; ?>"
				height="<?php echo (int) $format['height']; ?>"
				loading="lazy"
			>
			<div class="chhaap-format">
				<strong><?php echo esc_html( $format['label'] ); ?></strong>
				<span><?php echo esc_html( $format['use'] ); ?></span>
				<span><?php echo esc_html( $format['width'] . ' × ' . $format['height'] ); ?></span>
				<span class="chhaap-format-files">
					<?php foreach ( array( 'png', 'svg' ) as $type ) : ?>
						<a
							href="<?php echo esc_url( poster_url( $post_id, $name, $type, true ) ); ?>"
							aria-label="<?php echo esc_attr( sprintf( __( 'Download %1$s poster as %2$s', 'chhaap-press' ), $format['label'], strtoupper( $type ) ) ); ?>"
							download
						><?php echo esc_html( strtoupper( $type ) ); ?></a>
					<?php endforeach; ?>
				</span>
			</div>
		</li>
	<?php endforeach; ?>
</ul>
