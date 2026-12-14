<?php
/**
 * Página de artigo (single de post): preparo do conteúdo, trilha de leitura
 * e links de agendamento por unidade.
 *
 * O conteúdo passa por proodonto_article_prepare(), que é pura: dá `id`
 * aos H2, monta o sumário e encaixa trechos de HTML (CTAs, "Leia também")
 * antes do H2 de número N. Os templates ficam em template-parts/single/.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Dá id aos H2, monta o sumário e encaixa HTML antes do H2 de número N.
 *
 * @param string                      $html       Conteúdo já filtrado (the_content).
 * @param array<int, string|string[]> $inserts    Posição do H2 (1 = primeiro) => HTML. Posição maior
 *                                                que o total de H2 vai para o fim do texto, antes do FAQ
 *                                                (só a de menor posição, para não empilhar CTAs).
 * @param string                      $faq_marker Início do bloco de FAQ; H2 depois dele ficam fora do sumário.
 * @param array<int, string|string[]> $extras     Como $inserts, para encaixes que não são CTA ("Leia também"):
 *                                                os que sobram entram todos no fim, depois do CTA.
 * @return array{html: string, toc: array<int, array{id: string, label: string}>}
 */
function proodonto_article_prepare( string $html, array $inserts = array(), string $faq_marker = '<section class="faq', array $extras = array() ): array {
	$faq_pos = '' === $faq_marker ? false : strpos( $html, $faq_marker );
	$body    = false === $faq_pos ? $html : substr( $html, 0, $faq_pos );
	$tail    = false === $faq_pos ? '' : substr( $html, $faq_pos );

	$collect = static function ( array $list ) {
		$out = array();
		foreach ( $list as $pos => $snippet ) {
			$snippet = is_array( $snippet ) ? implode( '', $snippet ) : (string) $snippet;
			if ( (int) $pos >= 1 && '' !== $snippet ) {
				$out[ (int) $pos ] = ( $out[ (int) $pos ] ?? '' ) . $snippet;
			}
		}
		return $out;
	};
	$pending = $collect( $inserts );
	$extra   = $collect( $extras );

	// Ids que o autor já pôs nos H2: entram como usados antes de gerar os outros.
	$used = array();
	if ( preg_match_all( '~<h2\s[^>]*\bid\s*=\s*["\']([^"\']+)["\']~i', $body, $m ) ) {
		$used = array_fill_keys( $m[1], true );
	}

	$toc   = array();
	$count = 0;
	$body  = preg_replace_callback(
		'~<h2(\s[^>]*)?>(.*?)</h2>~is',
		static function ( $match ) use ( &$toc, &$count, &$used, &$pending, &$extra ) {
			$count++;
			$attrs = $match[1] ?? '';
			$label = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '~<br\s*/?>~i', ' ', $match[2] ) ), ENT_QUOTES, 'UTF-8' ) ) );

			if ( preg_match( '~\bid\s*=\s*["\']([^"\']+)["\']~i', $attrs, $idm ) ) {
				$id  = $idm[1];
				$tag = '<h2' . $attrs . '>';
			} else {
				$base = trim( preg_replace( '/[^a-z0-9-]+/', '', preg_replace( '/%[0-9a-f]{2}/i', '', sanitize_title( $label ) ) ), '-' );
				$base = '' === $base ? 'secao-' . $count : $base;
				$id   = $base;
				for ( $i = 2; isset( $used[ $id ] ); $i++ ) {
					$id = $base . '-' . $i;
				}
				$used[ $id ] = true;
				$tag         = '<h2 id="' . esc_attr( $id ) . '"' . $attrs . '>';
			}

			if ( '' !== $label ) {
				$toc[] = array(
					'id'    => $id,
					'label' => $label,
				);
			}
			$before = ( $pending[ $count ] ?? '' ) . ( $extra[ $count ] ?? '' );
			unset( $pending[ $count ], $extra[ $count ] );

			return $before . $tag . $match[2] . '</h2>';
		},
		$body
	);

	// Encaixes sem H2 correspondente: só o de menor posição, no fim do texto e
	// antes do FAQ (dois CTAs empilhados no fim leriam como repetição).
	if ( $pending ) {
		ksort( $pending );
		$body .= reset( $pending );
	}
	ksort( $extra );
	$body .= implode( '', $extra );

	return array(
		'html' => $body . $tail,
		'toc'  => $toc,
	);
}

/**
 * Posição de um post numa trilha de leitura (lista ordenada de ids).
 *
 * @param array<int, int|string> $ids     Posts da trilha, na ordem de leitura.
 * @param int                    $current Post atual.
 * @return array{index: int, total: int, next: ?int}|null Null se o post não está na trilha.
 */
function proodonto_trail_slice( array $ids, int $current ): ?array {
	$ids   = array_values( array_map( 'intval', $ids ) );
	$index = array_search( $current, $ids, true );
	if ( false === $index ) {
		return null;
	}
	return array(
		'index' => $index,
		'total' => count( $ids ),
		'next'  => $ids[ $index + 1 ] ?? null,
	);
}

/**
 * Trilha de leitura do post (Opções do Tema → Trilhas de leitura).
 * A primeira trilha que contém o post vence; só entram posts publicados.
 *
 * @return array{title: string, ids: int[], index: int, total: int, next: ?int}|null
 */
function proodonto_get_post_trail( int $post_id ): ?array {
	static $cache = array();
	if ( array_key_exists( $post_id, $cache ) ) {
		return $cache[ $post_id ];
	}
	$cache[ $post_id ] = proodonto_find_post_trail( $post_id );
	return $cache[ $post_id ];
}

/** Busca sem cache de proodonto_get_post_trail() (rail.php e trail.php pedem a mesma trilha). */
function proodonto_find_post_trail( int $post_id ): ?array {
	if ( ! function_exists( 'get_field' ) ) {
		return null;
	}
	$trails = get_field( 'trilhas', 'option' );
	if ( ! is_array( $trails ) ) {
		return null;
	}
	foreach ( $trails as $trail ) {
		$ids = array_values(
			array_filter(
				array_map( 'intval', (array) ( $trail['trilha_posts'] ?? array() ) ),
				static fn( $id ) => $id > 0 && 'publish' === get_post_status( $id )
			)
		);
		$slice = proodonto_trail_slice( $ids, $post_id );
		if ( $slice && $slice['total'] > 1 ) {
			return array(
				'title' => (string) ( $trail['trilha_titulo'] ?? '' ),
				'ids'   => $ids,
			) + $slice;
		}
	}
	return null;
}

/**
 * Um link de agendamento por unidade (UpView), para os CTAs do artigo.
 * A URL sai sem parâmetros: o main.js completa utm/fbclid/gclid e o
 * utm_content a partir de data-cta.
 *
 * @param string $place Posição do CTA (cta-resposta, cta-meio, cta-lateral, cta-final, barra-mobile).
 * @return array<int, array{name: string, slug: string, url: string, place: string}>
 */
function proodonto_article_unit_links( string $place ): array {
	if ( ! function_exists( 'proodonto_get_units' ) ) {
		return array();
	}
	$links = array();
	foreach ( proodonto_get_units() as $unit ) {
		$slug = sanitize_title( $unit['name'] );
		$url  = proodonto_get_unit_cta_url( $slug );
		if ( '' !== $url ) {
			$links[] = array(
				'name'  => $unit['name'],
				'slug'  => $slug,
				'url'   => $url,
				'place' => $place,
			);
		}
	}
	return $links;
}

/** Largura da imagem destacada em cada grade do artigo (680px no desktop). */
const PROODONTO_ARTICLE_IMG_SIZES = '(min-width: 1280px) 680px, (min-width: 1024px) calc(100vw - 400px), calc(100vw - 32px)';

/** Texto aprovado da oferta de avaliação (sem preço, sem "gratuita"). */
const PROODONTO_ARTICLE_OFFER = 'Na avaliação fazemos o exame clínico e o exame de imagem aqui na clínica. Você sai com o plano escrito e o valor fechado na mesma visita.';

/**
 * Campo ACF do post com valor padrão (o tema funciona sem o ACF ativo).
 */
function proodonto_article_field( string $name, int $post_id, $fallback = '' ) {
	$value = function_exists( 'get_field' ) ? get_field( $name, $post_id ) : null;
	return ( null === $value || '' === $value || false === $value ) ? $fallback : $value;
}

/**
 * Uma parte de template-parts/single/ como string, para encaixar no texto.
 */
function proodonto_article_render_part( string $name, array $args = array() ): string {
	ob_start();
	get_template_part( 'template-parts/single/' . $name, null, $args );
	return (string) ob_get_clean();
}

/**
 * Conteúdo do artigo pronto para imprimir: texto com ids nos H2, CTAs e
 * "Leia também" encaixados, sumário e resposta rápida.
 *
 * @return array{html: string, toc: array, quick: string}
 */
function proodonto_article_build( int $post_id ): array {
	$html = apply_filters( 'the_content', get_the_content( null, false, $post_id ) );
	$html = str_replace( ']]>', ']]&gt;', $html );

	$inserts = array();
	$add     = static function ( int $pos, string $snippet ) use ( &$inserts ) {
		if ( $pos >= 1 && '' !== $snippet ) {
			$inserts[ $pos ] = ( $inserts[ $pos ] ?? '' ) . $snippet;
		}
	};

	$add(
		(int) proodonto_article_field( 'post_cta1_posicao', $post_id, 2 ),
		proodonto_article_render_part(
			'cta-units',
			array(
				'place' => 'cta-resposta',
				'title' => (string) proodonto_article_field( 'post_cta1_titulo', $post_id, 'Quer saber como seria no seu caso?' ),
			)
		)
	);

	// "Leia também" não é CTA: se o texto tiver menos H2, entra no fim mesmo assim.
	$extras = array();
	foreach ( (array) proodonto_article_field( 'post_leia_tambem', $post_id, array() ) as $row ) {
		$target = (int) ( $row['post'] ?? 0 );
		if ( $target && $target !== $post_id && 'publish' === get_post_status( $target ) ) {
			$pos = (int) ( $row['posicao'] ?? 0 );
			if ( $pos >= 1 ) {
				$extras[ $pos ] = ( $extras[ $pos ] ?? '' ) . proodonto_article_render_part( 'read-also', array( 'post_id' => $target ) );
			}
		}
	}

	$add(
		(int) proodonto_article_field( 'post_cta2_posicao', $post_id, 4 ),
		proodonto_article_render_part(
			'cta-band',
			array(
				'place' => 'cta-meio',
				'title' => (string) proodonto_article_field( 'post_cta2_titulo', $post_id, 'Avaliação com exame de imagem na clínica' ),
				'text'  => (string) proodonto_article_field( 'post_cta2_texto', $post_id, PROODONTO_ARTICLE_OFFER ),
			)
		)
	);

	$prepared = proodonto_article_prepare( $html, $inserts, '<section class="faq', $extras );

	$quick = trim( (string) proodonto_article_field( 'post_resposta_rapida', $post_id, '' ) );
	if ( '' === $quick && has_excerpt( $post_id ) ) {
		$quick = wp_strip_all_tags( get_the_excerpt( $post_id ) );
	}
	$prepared['quick'] = $quick;

	return $prepared;
}

/**
 * Seletor de unidade + botão de agendar (coluna direita e barra do celular).
 * O link já sai certo para Aracaju; o single.js troca o href quando a
 * pessoa escolhe outra unidade.
 */
function proodonto_article_unit_picker( string $place, string $button = 'Agendar avaliação' ): void {
	$links = proodonto_article_unit_links( $place );
	if ( ! $links ) {
		return;
	}
	$id = 'unidade-' . $place;
	?>
	<div class="unit-pick" data-unit-pick>
		<label class="unit-pick__label" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Unidade', 'proodonto' ); ?></label>
		<select class="unit-pick__select" id="<?php echo esc_attr( $id ); ?>">
			<?php foreach ( $links as $link ) : ?>
				<option value="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['name'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<a class="btn-article" href="<?php echo esc_url( $links[0]['url'] ); ?>" data-cta="<?php echo esc_attr( $place ); ?>"><?php echo esc_html( $button ); ?></a>
	</div>
	<?php
}

/**
 * Slug do post para o main.js pôr em utm_campaign dos CTAs do artigo.
 */
function proodonto_print_post_slug_meta(): void {
	if ( is_singular( 'post' ) ) {
		echo '<meta name="proodonto-post" content="' . esc_attr( get_post_field( 'post_name', get_queried_object_id() ) ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'proodonto_print_post_slug_meta', 2 );
