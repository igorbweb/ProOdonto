<?php
/**
 * CTA 2: faixa marinha no meio do texto, com um botão por unidade.
 *
 * @var array $args { place: string, title: string, text: string }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_links = proodonto_article_unit_links( $args['place'] ?? 'cta-meio' );
if ( ! $proodonto_links ) {
	return;
}
?>
<aside class="cta-band" aria-label="<?php esc_attr_e( 'Agendar avaliação', 'proodonto' ); ?>">
	<p class="cta-band__title"><?php echo esc_html( $args['title'] ?? '' ); ?></p>
	<p class="cta-band__text"><?php echo esc_html( $args['text'] ?? '' ); ?></p>
	<ul class="cta-band__list">
		<?php foreach ( $proodonto_links as $proodonto_link ) : ?>
			<li><a class="btn-article btn-article--light" href="<?php echo esc_url( $proodonto_link['url'] ); ?>" data-cta="<?php echo esc_attr( $proodonto_link['place'] ); ?>"><?php echo esc_html( $proodonto_link['name'] ); ?></a></li>
		<?php endforeach; ?>
	</ul>
</aside>
