<?php
/**
 * "Leia também" dentro do texto.
 *
 * @var array $args { @type int $post_id Artigo indicado. }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_target = (int) ( $args['post_id'] ?? 0 );
if ( ! $proodonto_target ) {
	return;
}
?>
<aside class="read-also">
	<p class="eyebrow"><?php esc_html_e( 'Leia também', 'proodonto' ); ?></p>
	<a class="read-also__a" href="<?php echo esc_url( get_permalink( $proodonto_target ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_target ) ); ?></a>
</aside>
