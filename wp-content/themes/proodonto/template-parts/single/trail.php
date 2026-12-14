<?php
/**
 * Depois do artigo: a trilha de leitura (etapa atual + card do próximo) ou,
 * sem trilha, 3 artigos da mesma categoria.
 *
 * @var array $args { post_id: int }
 */

defined( 'ABSPATH' ) || exit;

$proodonto_post_id = (int) ( $args['post_id'] ?? get_the_ID() );
$proodonto_trail   = proodonto_get_post_trail( $proodonto_post_id );

if ( $proodonto_trail ) :
	$proodonto_next = $proodonto_trail['next'];
	?>
	<section class="trail" aria-labelledby="trail-title">
		<div class="trail__inner">
			<h2 class="trail__title" id="trail-title"><?php echo esc_html( $proodonto_trail['title'] ? $proodonto_trail['title'] : __( 'Continue a leitura', 'proodonto' ) ); ?></h2>
			<p class="trail__step">
				<?php
				/* translators: 1: etapa atual, 2: total de etapas */
				echo esc_html( sprintf( __( 'Você leu a parte %1$d de %2$d', 'proodonto' ), $proodonto_trail['index'] + 1, $proodonto_trail['total'] ) );
				?>
			</p>
			<ol class="trail__steps">
				<?php foreach ( $proodonto_trail['ids'] as $proodonto_i => $proodonto_id ) : ?>
					<li class="<?php echo esc_attr( $proodonto_i <= $proodonto_trail['index'] ? 'is-done' : '' ); ?>"<?php echo $proodonto_id === $proodonto_post_id ? ' aria-current="step"' : ''; ?>>
						<a href="<?php echo esc_url( get_permalink( $proodonto_id ) ); ?>"><?php echo esc_html( get_the_title( $proodonto_id ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php if ( $proodonto_next ) : ?>
				<a class="trail-next" href="<?php echo esc_url( get_permalink( $proodonto_next ) ); ?>">
					<?php if ( has_post_thumbnail( $proodonto_next ) ) : ?>
						<?php echo get_the_post_thumbnail( $proodonto_next, 'proodonto-card', array( 'loading' => 'lazy', 'decoding' => 'async', 'class' => 'trail-next__img', 'alt' => '' ) ); ?>
					<?php endif; ?>
					<span class="trail-next__body">
						<span class="trail-next__label"><?php esc_html_e( 'Próximo da trilha', 'proodonto' ); ?></span>
						<span class="trail-next__title"><?php echo esc_html( get_the_title( $proodonto_next ) ); ?></span>
					</span>
				</a>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return;
endif;

$proodonto_related = proodonto_get_related_posts( $proodonto_post_id, 3 );
if ( ! $proodonto_related->have_posts() ) {
	return;
}
$proodonto_categories = get_the_category( $proodonto_post_id );
$proodonto_heading    = $proodonto_categories
	/* translators: %s: nome da categoria */
	? sprintf( __( 'Mais em %s', 'proodonto' ), $proodonto_categories[0]->name )
	: __( 'Continue lendo', 'proodonto' );
?>
<section class="trail trail--related" aria-labelledby="trail-title">
	<div class="trail__inner">
		<h2 class="trail__title" id="trail-title"><?php echo esc_html( $proodonto_heading ); ?></h2>
		<div class="trail__grid">
			<?php
			while ( $proodonto_related->have_posts() ) :
				$proodonto_related->the_post();
				?>
				<a class="trail-card" href="<?php the_permalink(); ?>">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'proodonto-card', array( 'loading' => 'lazy', 'decoding' => 'async', 'class' => 'trail-card__img', 'alt' => '' ) ); ?>
					<?php endif; ?>
					<span class="trail-card__title"><?php the_title(); ?></span>
				</a>
			<?php endwhile; ?>
		</div>
	</div>
</section>
<?php
wp_reset_postdata();
