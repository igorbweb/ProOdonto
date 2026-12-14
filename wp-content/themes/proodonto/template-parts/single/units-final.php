<?php
/**
 * Fim do artigo: faixa marinha com as 3 unidades, endereço, horário e um
 * botão de agendar por unidade.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'proodonto_get_units' ) ) {
	return;
}
$proodonto_links = array_column( proodonto_article_unit_links( 'cta-final' ), null, 'slug' );
?>
<section class="units-final" id="unidades-final" aria-labelledby="units-final-title">
	<div class="units-final__inner">
		<h2 class="units-final__title" id="units-final-title"><?php esc_html_e( 'Agende sua avaliação na unidade mais perto de você', 'proodonto' ); ?></h2>
		<p class="units-final__text"><?php echo esc_html( PROODONTO_ARTICLE_OFFER ); ?></p>
		<ul class="units-final__list">
			<?php
			foreach ( proodonto_get_units() as $proodonto_unit ) :
				$proodonto_slug = sanitize_title( $proodonto_unit['name'] );
				if ( empty( $proodonto_links[ $proodonto_slug ] ) ) {
					continue;
				}
				?>
				<li class="unit-card">
					<h3 class="unit-card__name"><?php echo esc_html( $proodonto_unit['name'] ); ?></h3>
					<p class="unit-card__address"><?php echo esc_html( $proodonto_unit['address'] ); ?></p>
					<?php foreach ( proodonto_get_unit_hours_lines( $proodonto_unit, true ) as $proodonto_line ) : ?>
						<p class="unit-card__hours"><?php echo esc_html( $proodonto_line ); ?></p>
					<?php endforeach; ?>
					<a class="btn-article btn-article--light" href="<?php echo esc_url( $proodonto_links[ $proodonto_slug ]['url'] ); ?>" data-cta="cta-final">
						<?php
						/* translators: %s: nome da unidade */
						echo esc_html( sprintf( __( 'Agendar em %s', 'proodonto' ), $proodonto_unit['name'] ) );
						?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
