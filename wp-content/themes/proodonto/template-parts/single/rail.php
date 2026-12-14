<?php
/**
 * Coluna direita (≥1024px): card de agendamento com seletor de unidade e,
 * quando o post está numa trilha, a lista "Nesta série".
 *
 * @var array $args { post_id: int }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_post_id = (int) ( $args['post_id'] ?? get_the_ID() );
$proodonto_trail   = proodonto_get_post_trail( $proodonto_post_id );
?>
<div class="rail">
	<div class="rail-card">
		<p class="rail-card__title"><?php esc_html_e( 'Agende sua avaliação', 'proodonto' ); ?></p>
		<p class="rail-card__text"><?php echo esc_html( PROODONTO_ARTICLE_OFFER ); ?></p>
		<?php proodonto_article_unit_picker( 'cta-lateral' ); ?>
	</div>

	<?php if ( $proodonto_trail ) : ?>
		<nav class="rail-series" aria-label="<?php esc_attr_e( 'Nesta série', 'proodonto' ); ?>">
			<p class="rail-series__title"><?php esc_html_e( 'Nesta série', 'proodonto' ); ?></p>
			<ol>
				<?php foreach ( $proodonto_trail['ids'] as $proodonto_id ) : ?>
					<li>
						<?php if ( $proodonto_id === $proodonto_post_id ) : ?>
							<strong aria-current="page"><?php echo esc_html( get_the_title( $proodonto_id ) ); ?></strong>
						<?php else : ?>
							<a href="<?php echo esc_url( get_permalink( $proodonto_id ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_id ) ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	<?php endif; ?>
</div>
