<?php
/**
 * CTA 2: faixa marinha com arco teal no meio do texto, um botão por unidade.
 *
 * @var array $args {
 *   @type string $place      Posição do CTA (data-cta / utm_content).
 *   @type string $title      Título.
 *   @type string $text       Texto.
 *   @type int    $servico_id Tratamento do post.
 * }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_units = proodonto_get_units();
if ( ! $proodonto_units ) {
	return;
}
$proodonto_place = $args['place'] ?? 'cta-meio';
?>
<aside class="cta-band" aria-label="<?php esc_attr_e( 'Agendar avaliação', 'proodonto' ); ?>">
	<?php echo proodonto_arc( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput -- SVG do tema. ?>
	<p class="cta-band__t display"><?php echo esc_html( $args['title'] ?? '' ); ?></p>
	<p class="cta-band__d"><?php echo esc_html( $args['text'] ?? '' ); ?></p>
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
							'variant' => 'light',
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
