<?php
/**
 * Trilha de leitura no fim do post: etapa atual e o próximo artigo.
 * Só entra quando o post está numa trilha (single.php decide).
 *
 * @var array $args {
 *   @type int   $post_id Post.
 *   @type array $trail   proodonto_get_post_trail().
 * }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_post_id = (int) ( $args['post_id'] ?? get_the_ID() );
$proodonto_trail   = $args['trail'] ?? null;
if ( ! $proodonto_trail ) {
	return;
}
$proodonto_next = $proodonto_trail['next'];
?>
<section class="section trail" aria-labelledby="h-trail">
	<div class="wrap">
		<h2 class="h2" id="h-trail"><?php echo esc_html( $proodonto_trail['title'] ? $proodonto_trail['title'] : __( 'Continue a leitura', 'proodonto' ) ); ?></h2>
		<p class="trail__step">
			<?php
			/* translators: 1: etapa atual, 2: total */
			echo esc_html( sprintf( __( 'Você leu a parte %1$d de %2$d', 'proodonto' ), $proodonto_trail['index'] + 1, $proodonto_trail['total'] ) );
			?>
		</p>
		<ol class="trail__steps">
			<?php foreach ( $proodonto_trail['ids'] as $proodonto_tid ) : ?>
				<li<?php echo $proodonto_tid === $proodonto_post_id ? ' aria-current="step"' : ''; ?>>
					<a href="<?php echo esc_url( get_permalink( $proodonto_tid ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_tid ) ); ?></a>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( $proodonto_next ) : ?>
			<a class="trail-next card tap" href="<?php echo esc_url( get_permalink( $proodonto_next ) ); ?>">
				<?php if ( has_post_thumbnail( $proodonto_next ) ) : ?>
					<?php echo get_the_post_thumbnail( $proodonto_next, 'proodonto-card', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' ) ); ?>
				<?php endif; ?>
				<span class="trail-next__b">
					<span class="eyebrow"><?php esc_html_e( 'Próximo da trilha', 'proodonto' ); ?></span>
					<span class="trail-next__t"><?php echo esc_html( get_the_title( $proodonto_next ) ); ?></span>
				</span>
				<?php echo proodonto_chip( 'chip--solid' ); // phpcs:ignore ?>
			</a>
		<?php endif; ?>
	</div>
</section>
