<?php
/**
 * Sumário do artigo. `variant` = 'side' (coluna esquerda, ≥1280px) ou
 * 'mobile' (<details> acima da imagem, abaixo de 1280px).
 *
 * @var array $args { toc: array<int, array{id: string, label: string}>, variant: string }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_toc = $args['toc'] ?? array();
if ( count( $proodonto_toc ) < 2 ) {
	return;
}

ob_start();
?>
<ol class="toc__list">
	<?php foreach ( $proodonto_toc as $proodonto_item ) : ?>
		<li><a href="#<?php echo esc_attr( $proodonto_item['id'] ); ?>" data-toc-link><?php echo esc_html( $proodonto_item['label'] ); ?></a></li>
	<?php endforeach; ?>
</ol>
<?php
$proodonto_list = ob_get_clean();

if ( 'mobile' === ( $args['variant'] ?? 'side' ) ) :
	?>
	<details class="toc-m">
		<summary><?php esc_html_e( 'Neste artigo', 'proodonto' ); ?></summary>
		<?php echo $proodonto_list; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado acima. ?>
	</details>
<?php else : ?>
	<nav class="toc" aria-label="<?php esc_attr_e( 'Neste artigo', 'proodonto' ); ?>">
		<p class="toc__title"><?php esc_html_e( 'Neste artigo', 'proodonto' ); ?></p>
		<?php echo $proodonto_list; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado acima. ?>
	</nav>
	<?php
endif;
