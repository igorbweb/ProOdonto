<?php
/**
 * "Leia também" dentro do texto: um artigo escolhido no post.
 *
 * @var array $args { post_id: int }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_target = (int) ( $args['post_id'] ?? 0 );
if ( ! $proodonto_target ) {
	return;
}
?>
<aside class="read-also">
	<p class="read-also__label"><?php esc_html_e( 'Leia também', 'proodonto' ); ?></p>
	<a class="read-also__link" href="<?php echo esc_url( get_permalink( $proodonto_target ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_target ) ); ?></a>
</aside>
