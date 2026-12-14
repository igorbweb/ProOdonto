<?php
/**
 * CTA dentro do texto: título + oferta + um botão por unidade (UpView).
 *
 * @var array $args { place: string, title: string }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_links = proodonto_article_unit_links( $args['place'] ?? 'cta-resposta' );
if ( ! $proodonto_links ) {
	return;
}
?>
<aside class="cta-units" aria-label="<?php esc_attr_e( 'Agendar avaliação', 'proodonto' ); ?>">
	<p class="cta-units__title"><?php echo esc_html( $args['title'] ?? '' ); ?></p>
	<p class="cta-units__text"><?php echo esc_html( PROODONTO_ARTICLE_OFFER ); ?></p>
	<p class="cta-units__lead"><?php esc_html_e( 'Agende na unidade mais perto de você:', 'proodonto' ); ?></p>
	<ul class="cta-units__list">
		<?php foreach ( $proodonto_links as $proodonto_link ) : ?>
			<li><a class="btn-article btn-article--outline" href="<?php echo esc_url( $proodonto_link['url'] ); ?>" data-cta="<?php echo esc_attr( $proodonto_link['place'] ); ?>"><?php echo esc_html( $proodonto_link['name'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</aside>
