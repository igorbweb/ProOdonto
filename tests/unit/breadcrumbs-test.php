<?php
require_theme( 'inc/seo.php' );

$items = array(array('label'=>'Início','url'=>'/'),array('label'=>'Blog','url'=>'/blog/'),array('label'=>'Próteses e Implantes','url'=>'/c/'),array('label'=>'Implante dói?','url'=>'/implante-doi/'));
test('compact sem barra', function () use ($items) {
	$h = proodonto_breadcrumbs_html($items, 'compact');
	assert_not_contains('/</', $h); assert_not_contains('>/<', $h);
	assert_contains('<svg', $h);
	assert_not_contains('Implante dói?', $h);
	assert_contains('class="crumbs__parent"', $h);
});
test('compact começa no Blog, sem Início', function () use ($items) {
	$h = proodonto_breadcrumbs_html($items, 'compact');
	assert_not_contains('Início', $h);
	assert_contains('>Blog</a>', $h);
	assert_contains('class="crumbs crumbs--compact"', $h);
});
test('default continua igual', fn() => assert_contains('aria-current="page"', proodonto_breadcrumbs_html($items, 'default')));
test('default mantém a classe breadcrumbs', fn() => assert_contains('<nav class="breadcrumbs"', proodonto_breadcrumbs_html($items, 'default')));
