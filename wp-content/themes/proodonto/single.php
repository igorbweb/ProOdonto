<?php
/**
 * Template de post singular (página de artigo).
 *
 * Ordem do HTML = ordem do celular; no desktop o CSS (assets/css/single.css)
 * monta 3 colunas: sumário | texto | agendamento. Depois do artigo vêm as
 * unidades, a trilha de leitura (ou 3 artigos da categoria) e a barra fixa
 * do celular. Sem comentários (removidos de propósito).
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="primary" class="site-main site-main--article">

	<?php
	while ( have_posts() ) :
		the_post();
		$proodonto_post_id = get_the_ID();
		?>
		<div class="read-progress" aria-hidden="true"><span data-progress></span></div>

		<?php
		get_template_part( 'template-parts/content', 'single', array( 'article' => proodonto_article_build( $proodonto_post_id ) ) );
		get_template_part( 'template-parts/single/units-final' );
		get_template_part( 'template-parts/single/trail', null, array( 'post_id' => $proodonto_post_id ) );
		get_template_part( 'template-parts/single/sticky-bar' );
	endwhile;
	?>

</main>

<?php
get_footer();
