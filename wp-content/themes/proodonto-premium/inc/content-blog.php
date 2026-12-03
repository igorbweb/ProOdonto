<?php
/**
 * Blog: migração dos posts publicados para o tema premium (16/11/2026).
 *
 * Os dados ficam em inc/blog-migracao.json (exportados de
 * proodontosergipe.com.br em 16/11/2026, já com os ajustes de copy).
 * Roda uma vez por versão (opção `proodonto_premium_blog`), ao ativar o
 * tema e na primeira tela do painel de um administrador. Cada post guarda
 * o próprio progresso na meta `_proodonto_blog`, então uma execução
 * interrompida continua de onde parou.
 *
 * Fora do domínio real (Local, staging):
 *   - post que não existe é criado PUBLICADO, com data, categoria, SEO do
 *     Yoast e imagem destacada (reaproveita a mídia local pelo nome do
 *     arquivo; se não houver, baixa de produção);
 *   - post que existe (versão antiga) recebe o conteúdo, o título, o resumo
 *     e o SEO de produção. O WP guarda revisão, dá para voltar.
 *
 * No domínio real (proodontosergipe.com.br):
 *   - o conteúdo só é trocado se o post estiver IGUAL ao exportado em 16/11
 *     (confere pelo hash). Se alguém editou depois, o post fica como está e
 *     o aviso no painel lista o que aplicar à mão;
 *   - resumo e título SEO só mudam se ainda forem os exportados;
 *   - nada de criar post publicado: se faltar algum, nasce rascunho.
 *
 * Campos do grupo "Post — conversão e busca" (resposta rápida, CTA do meio,
 * cartão lateral, faixa final, tratamento relacionado) exigem o ACF PRO.
 * Só gravam em campo vazio ou que ainda tenha o texto genérico do seed v2.
 *
 * Depois que os posts reais existem, os 4 posts de marcação vão para a
 * lixeira (não são apagados).
 */

defined( 'ABSPATH' ) || exit;

const PROODONTO_BLOG_VERSION = 1;

add_action(
	'after_switch_theme',
	static function () {
		proodonto_blog_migrate();
	},
	30
);
add_action( 'admin_init', 'proodonto_blog_migrate', 25 );
add_action( 'admin_notices', 'proodonto_blog_notice' );

/** Dados exportados (inc/blog-migracao.json). */
function proodonto_blog_data() {
	static $data = null;
	if ( null === $data ) {
		$file = __DIR__ . '/blog-migracao.json';
		$json = is_readable( $file ) ? file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$data = $json ? json_decode( $json, true ) : array();
		$data = is_array( $data ) ? $data : array();
	}
	return $data;
}

/** Domínio real? (mesma regra de proodonto_pages_status). */
function proodonto_blog_is_production() {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	return (bool) apply_filters( 'proodonto_blog_is_production', (bool) preg_match( '/(^|\.)proodontosergipe\.com\.br$/i', $host ) );
}

function proodonto_blog_migrate() {
	if ( (int) get_option( 'proodonto_premium_blog' ) >= PROODONTO_BLOG_VERSION ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || get_transient( 'proodonto_blog_lock' ) ) {
		return;
	}
	$data = proodonto_blog_data();
	if ( empty( $data['posts'] ) ) {
		return;
	}

	set_transient( 'proodonto_blog_lock', 1, 5 * MINUTE_IN_SECONDS );
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$log     = array();
	$pending = false;
	$ready   = true;

	foreach ( $data['posts'] as $p ) {
		$result = proodonto_blog_migrate_post( $p, $log );
		if ( 'pendente' === $result ) {
			$pending = true;
		}
		if ( 'publish' !== get_post_status( (int) $result ) && is_numeric( $result ) ) {
			$ready = false;
		}
	}

	if ( function_exists( 'update_field' ) ) {
		proodonto_blog_related( $data, $log );
	} else {
		$pending = true;
		$log[]   = 'ACF PRO inativo: os campos de conversão (resposta rápida, CTAs, faixa final) entram quando ele for ativado.';
	}

	if ( $ready ) {
		proodonto_blog_trash_marcacao( $log );
	}

	if ( ! $pending ) {
		update_option( 'proodonto_premium_blog', PROODONTO_BLOG_VERSION, false );
	}
	if ( $log ) {
		set_transient( 'proodonto_blog_aviso', $log, DAY_IN_SECONDS );
	}
	delete_transient( 'proodonto_blog_lock' );
}

/**
 * Um post. Devolve o ID, 'pendente' (falta imagem ou campos) ou 0.
 *
 * @param array $p   Item de blog-migracao.json.
 * @param array $log Mensagens para o aviso do painel.
 */
function proodonto_blog_migrate_post( $p, &$log ) {
	$prod = proodonto_blog_is_production();
	$post = proodonto_pages_find( $p['slug'], 'post' );

	if ( $post && 'trash' === $post->post_status ) {
		$log[] = sprintf( '"%s" está na lixeira — não mexi.', $p['titulo'] );
		return 0;
	}

	$cats = proodonto_blog_categories( $p['categorias'] );
	$seo  = array(
		'_yoast_wpseo_focuskw'  => $p['seo']['focuskw'],
		'_yoast_wpseo_title'    => $p['seo_titulo_novo'] ? $p['seo_titulo_novo'] : $p['seo']['title'],
		'_yoast_wpseo_metadesc' => $p['seo']['metadesc'],
	);

	if ( ! $post ) {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'      => 'post',
					'post_status'    => $prod ? 'draft' : 'publish',
					'post_title'     => $p['titulo'],
					'post_name'      => $p['slug'],
					'post_content'   => $p['conteudo'],
					'post_excerpt'   => $p['resumo'],
					'post_date'      => $p['data'],
					'post_date_gmt'  => get_gmt_from_date( $p['data'] ),
					'post_author'    => get_current_user_id(),
					'post_category'  => $cats,
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'meta_input'     => $seo,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$log[] = sprintf( 'Erro ao criar "%s": %s', $p['titulo'], $id->get_error_message() );
			return 'pendente';
		}
		$state = array( 'conteudo' => PROODONTO_BLOG_VERSION );
		$log[] = sprintf( 'Criado: "%s"%s.', $p['titulo'], $prod ? ' (rascunho)' : '' );
	} else {
		$id    = (int) $post->ID;
		$state = (array) get_post_meta( $id, '_proodonto_blog', true );

		if ( (int) ( $state['conteudo'] ?? 0 ) < PROODONTO_BLOG_VERSION ) {
			$current = (string) $post->post_content;
			$same    = hash( 'sha256', $current ) === $p['hash_exportado']
				|| hash( 'sha256', trim( str_replace( "\r\n", "\n", $current ) ) ) === $p['hash_normalizado'];

			if ( ! $prod || $same ) {
				$update = array(
					'ID'           => $id,
					'post_content' => $p['conteudo'],
				);
				if ( ! $prod || '' === $post->post_excerpt || $post->post_excerpt === $p['resumo_exportado'] ) {
					$update['post_excerpt'] = $p['resumo'];
				}
				if ( ! $prod ) {
					$update['post_title'] = $p['titulo'];
				}
				$ok = wp_update_post( wp_slash( $update ), true );
				if ( is_wp_error( $ok ) ) {
					$log[] = sprintf( 'Erro ao atualizar "%s": %s', $p['titulo'], $ok->get_error_message() );
					return 'pendente';
				}
				if ( ! $prod ) {
					wp_set_post_categories( $id, $cats );
					foreach ( $seo as $key => $value ) {
						update_post_meta( $id, $key, wp_slash( $value ) );
					}
				}
				$log[] = sprintf( 'Atualizado: "%s".', $p['titulo'] );
			} else {
				$log[] = sprintf( '"%s" foi editado depois de 16/11 — conteúdo mantido; ajustes do tema premium a aplicar à mão.', $p['titulo'] );
				$state['conteudo_mantido'] = 1;
			}
			$state['conteudo'] = PROODONTO_BLOG_VERSION;
		}

		// Título SEO novo (em produção, só se ninguém mexeu).
		if ( $prod && $p['seo_titulo_novo'] ) {
			$cur = (string) get_post_meta( $id, '_yoast_wpseo_title', true );
			if ( '' === $cur || $cur === $p['seo']['title'] ) {
				update_post_meta( $id, '_yoast_wpseo_title', wp_slash( $p['seo_titulo_novo'] ) );
			}
		}
	}

	$pending = false;

	// Imagem destacada.
	if ( ! has_post_thumbnail( $id ) && ! empty( $p['imagem'] ) ) {
		$tries = (int) ( $state['imagem_tentativas'] ?? 0 );
		if ( $tries < 3 ) {
			$att = proodonto_blog_attachment( $p['imagem'], $id );
			if ( is_wp_error( $att ) || ! $att ) {
				$state['imagem_tentativas'] = $tries + 1;
				$pending                    = $tries + 1 < 3;
				$log[]                      = sprintf( 'Imagem de "%s" não baixou (%s). Tento de novo na próxima tela do painel.', $p['titulo'], is_wp_error( $att ) ? $att->get_error_message() : 'sem retorno' );
			} else {
				set_post_thumbnail( $id, $att );
			}
		}
	}

	// Campos de conversão.
	if ( (int) ( $state['campos'] ?? 0 ) < PROODONTO_BLOG_VERSION ) {
		if ( function_exists( 'update_field' ) ) {
			foreach ( $p['campos'] as $name => $value ) {
				// Conteúdo antigo mantido: a resposta rápida duplicaria a seção
				// "A resposta curta" e a posição do CTA conta H2 do texto novo.
				if ( ! empty( $state['conteudo_mantido'] ) && in_array( $name, array( 'post_resposta_rapida', 'post_cta_posicao' ), true ) ) {
					continue;
				}
				proodonto_blog_set_field( $name, $value, $id );
			}
			if ( $p['tratamento'] ) {
				$svc = get_page_by_path( $p['tratamento'], OBJECT, 'servico' );
				if ( $svc ) {
					proodonto_blog_set_field( 'post_tratamento', (int) $svc->ID, $id );
				}
			}
			$state['campos'] = PROODONTO_BLOG_VERSION;
		} else {
			$pending = true;
		}
	}

	update_post_meta( $id, '_proodonto_blog', $state );

	return $pending ? 'pendente' : $id;
}

/**
 * Grava um campo do grupo Post se estiver vazio ou ainda com o texto
 * genérico que o seed v2 colocou em todos os posts.
 */
function proodonto_blog_set_field( $name, $value, $post_id ) {
	if ( '' === $value || null === $value ) {
		return;
	}
	$generic = array(
		'post_cta_titulo'  => 'Quer saber o que o seu caso precisa?',
		'post_cta_texto'   => 'Exame de imagem na clínica e plano escrito com valor fechado, na mesma visita.',
		'post_final_texto' => 'Escolha a unidade mais perto e fale direto com a equipe pelo WhatsApp.',
		'post_cta_posicao' => '3', // valor padrão do campo
	);
	$key     = 'field_po_post_' . $name;
	$current = get_field( $key, $post_id, false );
	$empty   = null === $current || '' === $current || false === $current || array() === $current;

	if ( $empty || ( isset( $generic[ $name ] ) && (string) $current === $generic[ $name ] ) ) {
		update_field( $key, $value, $post_id );
	}
}

/** IDs das categorias pelo slug (cria a que faltar). */
function proodonto_blog_categories( $list ) {
	$ids = array();
	foreach ( (array) $list as $cat ) {
		$term = get_category_by_slug( $cat['slug'] );
		if ( ! $term ) {
			$new  = wp_insert_term( $cat['nome'], 'category', array( 'slug' => $cat['slug'] ) );
			$term = is_wp_error( $new ) ? null : get_term( $new['term_id'], 'category' );
		}
		if ( $term && ! is_wp_error( $term ) ) {
			$ids[] = (int) $term->term_id;
		}
	}
	return $ids;
}

/**
 * Mídia da imagem destacada: reaproveita a que já existe na biblioteca
 * (mesmo caminho, ou mesmo nome com outra extensão — o EWWW troca .jpg por
 * .webp); senão baixa de produção.
 *
 * @return int|WP_Error
 */
function proodonto_blog_attachment( $img, $post_id ) {
	global $wpdb;

	$file = ltrim( (string) $img['arquivo'], '/' );
	$id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1", $file ) ); // phpcs:ignore WordPress.DB
	if ( ! $id ) {
		$stem = substr( $file, 0, strrpos( $file, '.' ) );
		$id   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s LIMIT 1", $wpdb->esc_like( $stem ) . '.%' ) ); // phpcs:ignore WordPress.DB
	}
	if ( $id && 'attachment' === get_post_type( $id ) ) {
		return $id;
	}

	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$att = media_sideload_image( $img['url'], $post_id, $img['alt'], 'id' );
	if ( ! is_wp_error( $att ) ) {
		update_post_meta( (int) $att, '_wp_attachment_image_alt', wp_slash( $img['alt'] ) );
	}
	return $att;
}

/** "Posts do blog relacionados" dos tratamentos, se ainda vazios. */
function proodonto_blog_related( $data, &$log ) {
	if ( empty( $data['relacionados'] ) ) {
		return;
	}
	foreach ( $data['relacionados'] as $svc_slug => $slugs ) {
		$svc = get_page_by_path( $svc_slug, OBJECT, 'servico' );
		if ( ! $svc ) {
			continue;
		}
		$current = get_field( 'field_servico_posts_relacionados', $svc->ID, false );
		if ( ! empty( $current ) ) {
			continue;
		}
		$ids = array();
		foreach ( $slugs as $slug ) {
			$post = get_page_by_path( $slug, OBJECT, 'post' );
			if ( $post && 'publish' === $post->post_status ) {
				$ids[] = (int) $post->ID;
			}
		}
		if ( $ids ) {
			update_field( 'field_servico_posts_relacionados', $ids, $svc->ID );
			$log[] = sprintf( '"%s": %d post(s) relacionados.', $svc->post_title, count( $ids ) );
		}
	}
}

/** Posts de marcação → lixeira (só depois que os reais estão publicados). */
function proodonto_blog_trash_marcacao( &$log ) {
	$ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_proodonto_marcacao', // phpcs:ignore WordPress.DB.SlowDBQuery
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		wp_trash_post( $id );
	}
	if ( $ids ) {
		$log[] = sprintf( '%d post(s) de marcação foram para a lixeira.', count( $ids ) );
	}
}

/** Resumo da migração, uma vez, para quem rodou. */
function proodonto_blog_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$log = get_transient( 'proodonto_blog_aviso' );
	if ( ! $log ) {
		return;
	}
	delete_transient( 'proodonto_blog_aviso' );
	echo '<div class="notice notice-info is-dismissible"><p><strong>PróOdonto Premium — blog</strong></p><ul style="list-style:disc;padding-left:1.5em">';
	foreach ( (array) $log as $line ) {
		echo '<li>' . esc_html( $line ) . '</li>';
	}
	echo '</ul></div>';
}
