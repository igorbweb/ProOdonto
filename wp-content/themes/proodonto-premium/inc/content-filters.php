<?php
/**
 * Conteúdo do editor: sumário do post, CTA no meio do texto e correção
 * de links antigos de WhatsApp.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Conteúdo do post para o single.php: texto com ids nos H2, CTAs e "Leia
 * também" encaixados, e o sumário.
 *
 * Encaixes (campos do post; posição = antes do H2 nº N, 0 desliga):
 *   - CTA 1 com um botão por unidade (post_cta_posicao, padrão 2);
 *   (CTA sem H2 suficiente: só o de menor posição vai para o fim, antes do FAQ;
 *   "Leia também" que sobra entra no fim também.)
 *   - "Leia também" (post_leia_tambem, até 2);
 *   - CTA 2 em faixa marinha (post_cta2_posicao, padrão 4).
 *
 * @return array{html:string, toc:array<int, array{id:string,label:string}>}
 */
function proodonto_post_content( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$html    = apply_filters( 'the_content', get_the_content( null, false, $post_id ) );
	$html    = str_replace( ']]>', ']]&gt;', $html );

	$inserts = array();
	$add     = static function ( $pos, $snippet ) use ( &$inserts ) {
		$pos = (int) $pos;
		if ( $pos >= 1 && '' !== $snippet ) {
			$inserts[ $pos ] = ( $inserts[ $pos ] ?? '' ) . $snippet;
		}
	};

	$svc = (int) proodonto_field( 'post_tratamento', $post_id );
	$svc = ( $svc && 'publish' === get_post_status( $svc ) ) ? $svc : 0;

	$add( proodonto_post_number( 'post_cta_posicao', $post_id, 2 ), proodonto_post_inline_cta( $post_id, $svc ) );

	// "Leia também" não é CTA: se o texto tiver menos H2, entra no fim mesmo assim.
	$extras = array();
	foreach ( proodonto_rows( 'post_leia_tambem', $post_id ) as $row ) {
		$target = (int) ( is_object( $row['post'] ?? null ) ? $row['post']->ID : ( $row['post'] ?? 0 ) );
		if ( $target && $target !== $post_id && 'publish' === get_post_status( $target ) ) {
			$pos = (int) ( $row['posicao'] ?? 0 );
			if ( $pos >= 1 ) {
				$extras[ $pos ] = ( $extras[ $pos ] ?? '' ) . proodonto_post_part( 'read-also', array( 'post_id' => $target ) );
			}
		}
	}

	$add(
		proodonto_post_number( 'post_cta2_posicao', $post_id, 4 ),
		proodonto_post_part(
			'cta-band',
			array(
				'place'      => 'cta-meio',
				'title'      => (string) ( proodonto_field( 'post_cta2_titulo', $post_id ) ?: 'Avaliação com exame de imagem na clínica' ),
				'text'       => (string) ( proodonto_field( 'post_cta2_texto', $post_id ) ?: PROODONTO_POST_OFFER ),
				'servico_id' => $svc,
			)
		)
	);

	return proodonto_post_prepare( $html, $inserts, '<section class="faq-block', $extras );
}

/** Texto aprovado da oferta de avaliação (sem preço, sem "gratuita"). */
const PROODONTO_POST_OFFER = 'Na avaliação fazemos o exame clínico e o exame de imagem aqui na clínica. Você sai com o plano escrito e o valor fechado na mesma visita.';

/** Campo numérico do post com padrão quando vazio (0 continua 0 = desligado). */
function proodonto_post_number( $name, $post_id, $default ) {
	$value = proodonto_field( $name, $post_id );
	return ( null === $value || '' === $value || false === $value ) ? (int) $default : (int) $value;
}

/** Parte de template-parts/article/ como string, para encaixar no texto. */
function proodonto_post_part( $name, $args = array() ) {
	ob_start();
	get_template_part( 'template-parts/article/' . $name, null, $args );
	return (string) ob_get_clean();
}

/**
 * Dá id aos H2, monta o sumário e encaixa HTML antes do H2 de número N.
 * Posição maior que o total de H2 vai para o fim do texto, antes do FAQ (só
 * a de menor posição, para não empilhar CTAs). H2 do FAQ ficam fora.
 *
 * @param string                      $html       Conteúdo já filtrado.
 * @param array<int, string|string[]> $inserts    Posição do H2 (1 = primeiro) => HTML.
 * @param string                      $faq_marker Início do bloco proodonto/faq (inc/blocks.php).
 * @param array<int, string|string[]> $extras     Como $inserts, para encaixes que não são CTA ("Leia também"):
 *                                                os que sobram entram todos no fim, depois do CTA.
 * @return array{html:string, toc:array<int, array{id:string,label:string}>}
 */
function proodonto_post_prepare( $html, array $inserts = array(), $faq_marker = '<section class="faq-block', array $extras = array() ) {
	$html    = (string) $html;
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

	// Ids que o autor já pôs nos H2 entram como usados antes de gerar os outros.
	$used = array();
	if ( preg_match_all( '~<h2\s[^>]*\bid\s*=\s*["\']([^"\']+)["\']~i', $body, $m ) ) {
		$used = array_fill_keys( $m[1], true );
	}

	$toc   = array();
	$count = 0;
	$body  = preg_replace_callback(
		'~<h2(\s[^>]*)?>(.*?)</h2>~is',
		static function ( $m ) use ( &$toc, &$used, &$count, &$pending, &$extra ) {
			$count++;
			$attrs = isset( $m[1] ) ? $m[1] : '';
			$label = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '~<br\s*/?>~i', ' ', $m[2] ) ), ENT_QUOTES, 'UTF-8' ) ) );

			if ( preg_match( '~\bid\s*=\s*["\']([^"\']+)["\']~i', $attrs, $idm ) ) {
				$id  = $idm[1];
				$tag = '<h2' . $attrs . '>';
			} else {
				$base = trim( preg_replace( '/[^a-z0-9-]+/', '', preg_replace( '/%[0-9a-f]{2}/i', '', sanitize_title( $label ) ) ), '-' );
				$base = '' === $base ? 'secao-' . $count : $base;
				$id   = $base;
				for ( $n = 2; isset( $used[ $id ] ); $n++ ) {
					$id = $base . '-' . $n;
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

			return $before . $tag . $m[2] . '</h2>';
		},
		$body
	);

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

/** CTA 1 no meio do texto: título + oferta + um botão por unidade (UpView). */
function proodonto_post_inline_cta( $post_id, $servico_id = 0 ) {
	$title = (string) proodonto_field( 'post_cta_titulo', $post_id );
	return proodonto_post_part(
		'cta-units',
		array(
			'place'      => 'cta-resposta',
			'title'      => '' !== $title ? $title : 'Quer saber como seria no seu caso?',
			'text'       => (string) proodonto_field( 'post_cta_texto', $post_id ),
			'servico_id' => (int) $servico_id,
		)
	);
}

/** "**trecho**" → <strong> (resposta rápida). */
function proodonto_bold( $text ) {
	$text = esc_html( (string) $text );
	return preg_replace( '/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $text );
}

/**
 * Links antigos dentro do conteúdo (wa.me, número de exemplo,
 * {{URL_AGENDAMENTO}}) viram o UpView da unidade padrão — o certo é editar
 * o post, o filtro só evita link quebrado enquanto isso.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( is_admin() || false === stripos( $content, '<a' ) ) {
			return $content;
		}
		$unit = proodonto_default_unit();
		if ( ! $unit || ! $unit['whatsapp_url'] ) {
			return $content;
		}

		$fixed = preg_replace_callback(
			'~<a\b([^>]*)\shref\s*=\s*(["\'])(.*?)\2~is',
			static function ( $m ) use ( $unit ) {
				if ( ! proodonto_is_legacy_cta_url( $m[3] ) ) {
					return $m[0];
				}
				return '<a' . $m[1] . ' data-cta="conteudo" data-cta-unit="' . esc_attr( $unit['slug'] ) . '" href="' . esc_url( $unit['whatsapp_url'] ) . '"';
			},
			$content
		);

		return is_string( $fixed ) ? $fixed : $content;
	},
	30
);
