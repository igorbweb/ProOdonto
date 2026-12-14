<?php
/**
 * Barra fixa do celular (<1024px): aparece depois da resposta rápida
 * (assets/js/single.js tira o `hidden`) e some perto do fim da página.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sticky-bar" data-sticky-bar hidden>
	<p class="sticky-bar__text"><?php esc_html_e( 'Avaliação com exame de imagem', 'proodonto' ); ?></p>
	<?php proodonto_article_unit_picker( 'barra-mobile', __( 'Agendar', 'proodonto' ) ); ?>
</div>
