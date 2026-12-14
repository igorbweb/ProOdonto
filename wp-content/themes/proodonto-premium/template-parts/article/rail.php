<?php
/**
 * Coluna direita do post (≥1024px): agendamento por unidade, "Nesta série"
 * (quando o post está numa trilha) e o tratamento relacionado.
 *
 * @var array $args {
 *   @type int        $post_id    Post.
 *   @type int        $servico_id Tratamento relacionado (0 = nenhum).
 *   @type array|null $trail      proodonto_get_post_trail().
 * }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_post_id = (int) ( $args['post_id'] ?? get_the_ID() );
$proodonto_svc     = (int) ( $args['servico_id'] ?? 0 );
$proodonto_trail   = $args['trail'] ?? null;
$proodonto_units   = proodonto_get_units();
$proodonto_cta_t   = (string) proodonto_field( 'post_cta_titulo', $proodonto_post_id );
?>
<div class="article__sticky">
	<?php if ( $proodonto_units ) : ?>
		<div class="side-cta card">
			<p class="side-cta__t display"><?php echo esc_html( $proodonto_cta_t ? $proodonto_cta_t : __( 'Agende sua avaliação', 'proodonto' ) ); ?></p>
			<p class="side-cta__d"><?php echo esc_html( PROODONTO_POST_OFFER ); ?></p>
			<ul class="side-cta__list">
				<?php foreach ( $proodonto_units as $proodonto_u ) : ?>
					<li>
						<a class="side-cta__a tap" href="<?php echo esc_url( proodonto_unit_cta_url( $proodonto_u, $proodonto_svc ) ); ?>"<?php echo proodonto_attrs( proodonto_cta_attrs( $proodonto_u, 'cta-lateral' ) ); // phpcs:ignore ?>>
							<span><strong><?php echo esc_html( $proodonto_u['name'] ); ?></strong><small><?php echo esc_html( $proodonto_u['bairro'] ); ?></small></span>
							<?php echo proodonto_chip( 'chip--solid chip--sm' ); // phpcs:ignore ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( $proodonto_trail ) : ?>
		<nav class="series" aria-label="<?php esc_attr_e( 'Nesta série', 'proodonto' ); ?>">
			<p class="eyebrow"><?php esc_html_e( 'Nesta série', 'proodonto' ); ?></p>
			<ol>
				<?php foreach ( $proodonto_trail['ids'] as $proodonto_tid ) : ?>
					<li>
						<?php if ( $proodonto_tid === $proodonto_post_id ) : ?>
							<strong aria-current="page"><?php echo esc_html( get_the_title( $proodonto_tid ) ); ?></strong>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $proodonto_tid ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_tid ) ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php endif; ?>

	<?php if ( $proodonto_svc ) : ?>
		<?php $proodonto_c = proodonto_servico_card( $proodonto_svc ); ?>
		<a class="related-svc card tap" href="<?php echo esc_url( $proodonto_c['url'] ); ?>">
			<?php echo proodonto_arc( 'card' ); // phpcs:ignore ?>
			<span>
				<span class="eyebrow"><?php esc_html_e( 'Tratamento relacionado', 'proodonto' ); ?></span>
				<span class="related-svc__t display"><?php echo esc_html( $proodonto_c['title'] ); ?></span>
				<?php if ( $proodonto_c['desc'] ) : ?>
					<span class="related-svc__d"><?php echo esc_html( $proodonto_c['desc'] ); ?></span>
				<?php endif; ?>
			</span>
			<?php echo proodonto_chip( 'chip--white' ); // phpcs:ignore ?>
		</a>
	<?php endif; ?>
</div>
