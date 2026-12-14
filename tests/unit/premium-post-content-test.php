<?php
require_theme( 'inc/content-filters.php' );

test('dá id e monta sumário', function () {
	$r = proodonto_post_prepare('<p>a</p><h2>O que você sente</h2><p>b</p><h2>Os primeiros dias</h2>');
	assert_contains('<h2 id="o-que-voce-sente">', $r['html']);
	assert_same(array(array('id'=>'o-que-voce-sente','label'=>'O que você sente'),array('id'=>'os-primeiros-dias','label'=>'Os primeiros dias')), $r['toc']);
});
test('mantém id existente', fn() => assert_same('x', proodonto_post_prepare('<h2 id="x">Y</h2>')['toc'][0]['id']));
test('ids repetidos', fn() => assert_same(array('dor','dor-2'), array_column(proodonto_post_prepare('<h2>Dor</h2><h2>Dor</h2>')['toc'], 'id')));
test('insere antes do H2 nº 2', function () {
	$r = proodonto_post_prepare('<h2>A</h2><p>1</p><h2>B</h2>', array(2 => '<aside>CTA</aside>'));
	assert_contains('<p>1</p><aside>CTA</aside><h2 id="b">', $r['html']);
});
test('posição maior que o total vai antes do FAQ', function () {
	$r = proodonto_post_prepare('<h2>A</h2><p>1</p><section class="faq-block"><h2>Perguntas</h2></section>', array(5 => '<aside>CTA</aside>'));
	assert_contains('<p>1</p><aside>CTA</aside><section class="faq-block">', $r['html']);
	assert_same(array('a'), array_column($r['toc'], 'id'));
});
test('post sem H2', function () {
	$r = proodonto_post_prepare('<p>só texto</p>', array(1 => '<aside>CTA</aside>'));
	assert_same(array(), $r['toc']);
	assert_same('<p>só texto</p><aside>CTA</aside>', $r['html']);
});
test('H2 vazio ou só emoji vira secao-N', fn() => assert_same(array('secao-1','a'), array_column(proodonto_post_prepare('<h2>🦷</h2><h2>A</h2>')['toc'], 'id')));
test('id existente não colide com gerado', fn() => assert_same(array('dor','dor-2'), array_column(proodonto_post_prepare('<h2 id="dor">X</h2><h2>Dor</h2>')['toc'], 'id')));
test('sobras viram um só encaixe no fim (o de menor posição)', function () {
	$r = proodonto_post_prepare('<h2>A</h2><p>1</p>', array(2 => '<aside>CTA1</aside>', 4 => '<aside>CTA2</aside>'));
	assert_same('<h2 id="a">A</h2><p>1</p><aside>CTA1</aside>', $r['html']);
});
test('premium: H2 sem texto fica fora do sumário', fn() => assert_same(array('a'), array_column(proodonto_post_prepare('<h2> </h2><h2>A</h2>')['toc'], 'id')));
test('premium: marcador real do bloco FAQ (faq-block)', function () {
	$r = proodonto_post_prepare('<h2>A</h2><p>1</p><h2>B</h2><p>2</p><section class="faq-block"><h2 class="h2 h2--sm">Perguntas frequentes</h2><div class="card faq"></div></section>', array(3 => '<aside>CTA</aside>', 5 => '<aside>CTA2</aside>'));
	assert_contains('<p>2</p><aside>CTA</aside><section class="faq-block">', $r['html']);
	assert_not_contains('CTA2', $r['html']);
	assert_same(array('a','b'), array_column($r['toc'], 'id'));
});
test('premium: Leia também que sobra entra no fim junto do CTA', function () {
	$r = proodonto_post_prepare('<h2>A</h2><p>1</p>', array(2 => '<aside>CTA1</aside>', 4 => '<aside>CTA2</aside>'), '<section class="faq-block', array(3 => '<aside>LEIA</aside>'));
	assert_same('<h2 id="a">A</h2><p>1</p><aside>CTA1</aside><aside>LEIA</aside>', $r['html']);
});
test('premium: H2 com <br> separa as palavras', function () {
	$r = proodonto_post_prepare('<h2>Implante<br>dói?</h2>');
	assert_same(array(array('id'=>'implante-doi','label'=>'Implante dói?')), $r['toc']);
});
