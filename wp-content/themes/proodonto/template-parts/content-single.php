<?php
/**
 * Conteúdo do artigo. Ordem: breadcrumb → H1 → linha fina → autoria
 * (revisor com CRO, atualização, tempo de leitura) → resposta rápida →
 * sumário (celular) → imagem → texto com CTAs e "Leia também" encaixados
 * (inc/single-article.php) → revisor (<address>) → aviso do responsável
 * técnico (normas de publicidade do CFO em página de saúde).
 *
 * Os dados estruturados (BlogPosting, BreadcrumbList) ficam em inc/seo.php.
 *
 * @var array $args { article: array{html: string, toc: array, quick: string} }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_article   = $args['article'] ?? array( 'html' => '', 'toc' => array(), 'quick' => '' );
$proodonto_post_id   = get_the_ID();
$proodonto_reviewer  = function_exists( 'proodonto_get_post_reviewer' ) ? proodonto_get_post_reviewer() : null;
$proodonto_modified  = get_the_modified_date();
$proodonto_has_quick = '' !== $proodonto_article['quick'];
// Com resposta rápida própria, o excerpt vira a linha fina; sem ela, o excerpt é a resposta rápida.
$proodonto_dek = ( has_excerpt() && '' !== trim( (string) proodonto_article_field( 'post_resposta_rapida', $proodonto_post_id, '' ) ) ) ? wp_strip_all_tags( get_the_excerpt() ) : '';
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'article' ); ?>>

	<?php if ( count( $proodonto_article['toc'] ) > 1 ) : ?>
		<aside class="article__toc">
			<?php get_template_part( 'template-parts/single/toc', null, array( 'toc' => $proodonto_article['toc'], 'variant' => 'side' ) ); ?>
		</aside>
	<?php endif; ?>

	<div class="article__main">
		<header class="article__header">
			<?php proodonto_breadcrumbs( array( 'variant' => 'compact' ) ); ?>

			<?php the_title( '<h1 class="article__title">', '</h1>' ); ?>

			<?php if ( $proodonto_dek ) : ?>
				<p class="article__dek"><?php echo esc_html( $proodonto_dek ); ?></p>
			<?php endif; ?>

			<p class="article__byline">
				<?php if ( $proodonto_reviewer && $proodonto_reviewer['name'] ) : ?>
					<span>
						<?php esc_html_e( 'Revisado por', 'proodonto' ); ?>
						<?php if ( $proodonto_reviewer['url'] ) : ?>
							<a href="<?php echo esc_url( $proodonto_reviewer['url'] ); ?>"><?php echo esc_html( $proodonto_reviewer['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $proodonto_reviewer['name'] ); ?>
						<?php endif; ?>
						<?php echo $proodonto_reviewer['cro'] ? esc_html( '(' . $proodonto_reviewer['cro'] . ')' ) : ''; ?>
					</span>
				<?php endif; ?>
				<span>
					<?php esc_html_e( 'Atualizado em', 'proodonto' ); ?>
					<time datetime="<?php echo esc_attr( get_the_modified_date( 'c' ) ); ?>"><?php echo esc_html( $proodonto_modified ); ?></time>
				</span>
				<span>
					<?php
					/* translators: %d: minutos de leitura */
					echo esc_html( sprintf( _n( '%d min de leitura', '%d min de leitura', proodonto_reading_time(), 'proodonto' ), proodonto_reading_time() ) );
					?>
				</span>
			</p>
		</header>

		<?php if ( $proodonto_has_quick ) : ?>
			<div class="quick" data-sticky-trigger>
				<p class="quick__label"><?php esc_html_e( 'Resposta rápida', 'proodonto' ); ?></p>
				<p class="quick__text"><?php echo esc_html( $proodonto_article['quick'] ); ?></p>
			</div>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/single/toc', null, array( 'toc' => $proodonto_article['toc'], 'variant' => 'mobile' ) ); ?>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="article__media">
				<?php the_post_thumbnail( 'proodonto-hero', array(
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'decoding'      => 'async',
					// Largura real em cada grade, para o navegador não baixar a de 1600px.
					'sizes'         => PROODONTO_ARTICLE_IMG_SIZES,
				) ); ?>
			</figure>
		<?php endif; ?>

		<div class="entry-content article__content">
			<?php
			echo $proodonto_article['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- saída de the_content.
			wp_link_pages(
				array(
					'before' => '<nav class="page-links">' . esc_html__( 'Páginas:', 'proodonto' ),
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<?php if ( $proodonto_reviewer && $proodonto_reviewer['name'] ) : ?>
			<address class="article__reviewer">
				<p class="article__reviewer-name">
					<?php if ( $proodonto_reviewer['url'] ) : ?>
						<a href="<?php echo esc_url( $proodonto_reviewer['url'] ); ?>"><?php echo esc_html( $proodonto_reviewer['name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $proodonto_reviewer['name'] ); ?>
					<?php endif; ?>
				</p>
				<p class="article__reviewer-role">
					<?php echo esc_html( trim( $proodonto_reviewer['job_title'] . ( $proodonto_reviewer['cro'] ? ', ' . $proodonto_reviewer['cro'] : '' ), ', ' ) ); ?>
				</p>
				<p class="article__reviewer-note"><?php esc_html_e( 'Revisou este conteúdo.', 'proodonto' ); ?></p>
			</address>
		<?php endif; ?>

		<p class="entry-disclaimer">
			<?php
			// Responsável técnico = revisor técnico (cirurgião-dentista com CRO),
			// não o usuário que publicou o post — ver inc/author-credentials.php.
			$proodonto_credentials = proodonto_get_author_credentials( (int) get_the_author_meta( 'ID' ) );
			$proodonto_tech_name   = $proodonto_reviewer && $proodonto_reviewer['name'] ? $proodonto_reviewer['name'] : get_the_author();
			$proodonto_tech_cro    = $proodonto_reviewer && $proodonto_reviewer['cro'] ? $proodonto_reviewer['cro'] : ( $proodonto_credentials['cro'] ? 'CRO ' . $proodonto_credentials['cro'] : '' );
			printf(
				/* translators: 1: nome do responsável técnico, 2: CRO, 3: data da última revisão */
				esc_html__( 'Responsável técnico: %1$s%2$s. Este conteúdo é informativo e não substitui uma consulta odontológica. Última revisão em %3$s.', 'proodonto' ),
				esc_html( $proodonto_tech_name ),
				$proodonto_tech_cro ? esc_html( sprintf( ' (%s)', $proodonto_tech_cro ) ) : '',
				esc_html( $proodonto_modified )
			);
			?>
		</p>
	</div>

	<aside class="article__rail" aria-label="<?php esc_attr_e( 'Agendar avaliação', 'proodonto' ); ?>">
		<?php get_template_part( 'template-parts/single/rail', null, array( 'post_id' => $proodonto_post_id ) ); ?>
	</aside>

</article>
