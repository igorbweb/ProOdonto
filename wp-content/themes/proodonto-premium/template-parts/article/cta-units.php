<?php
/**
 * CTA 1 no meio do texto: título, oferta e um botão por unidade (UpView).
 *
 * @var array $args {
 *   @type string $place      Posição do CTA (data-cta / utm_content).
 *   @type string $title      Título.
 *   @type string $text       Texto (vazio = oferta padrão).
 *   @type int    $servico_id Tratamento do post (usa o link UpView próprio dele).
 * }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_units = proodonto_get_units();
if ( ! $proodonto_units ) {
	return;
}
$proodonto_place = $args['place'] ?? 'cta-resposta';
?>
<aside class="card cta-units" aria-label="<?php esc_attr_e( 'Agendar avaliação', 'proodonto' ); ?>">
	<p class="cta-units__t display"><?php echo esc_html( $args['title'] ?? '' ); ?></p>
	<p class="cta-units__d"><?php echo esc_html( ! empty( $args['text'] ) ? $args['text'] : PROODONTO_POST_OFFER ); ?></p>
	<ul class="cta-units__list">
		<?php foreach ( $proodonto_units as $proodonto_u ) : ?>
			<?php $proodonto_url = proodonto_unit_cta_url( $proodonto_u, (int) ( $args['servico_id'] ?? 0 ) ); ?>
			<?php if ( $proodonto_url ) : ?>
				<li>
					<?php
					echo proodonto_button( // phpcs:ignore WordPress.Security.EscapeOutput -- escapado em proodonto_button().
						array(
							'label'   => $proodonto_u['name'],
							'url'     => $proodonto_url,
							'variant' => 'outline',
							'small'   => true,
							'attrs'   => proodonto_cta_attrs( $proodonto_u, $proodonto_place ),
						)
					);
					?>
				</li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ul>
</aside>
