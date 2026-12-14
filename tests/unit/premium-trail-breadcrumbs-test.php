<?php
require_theme( 'inc/helpers.php' );

test('premium: posição na trilha', fn() => assert_same(array('index'=>2,'total'=>7,'next'=>854), proodonto_trail_slice(array(939,938,649,854,920,940,896), 649)));
test('premium: último da trilha não tem próximo', fn() => assert_same(null, proodonto_trail_slice(array(1,2), 2)['next']));
test('premium: fora da trilha', fn() => assert_same(null, proodonto_trail_slice(array(1,2), 3)));

// No premium os itens do post terminam na categoria (sem o título do post);
// item sem URL (página atual) sai do compacto.
$items = array(array('label'=>'Início','url'=>'/'),array('label'=>'Blog','url'=>'/blog/'),array('label'=>'Próteses e Implantes','url'=>'/c/'),array('label'=>'Implante dói?','url'=>''));
test('premium: compact sem barra', function () use ($items) {
	$h = proodonto_breadcrumbs_html($items, 'compact');
	assert_not_contains('/</', $h); assert_not_contains('>/<', $h);
	assert_contains('<svg', $h);
	assert_not_contains('Implante dói?', $h);
	assert_not_contains('Início', $h);
	assert_contains('class="crumbs__parent"', $h);
	assert_contains('>Próteses e Implantes</a>', $h);
	assert_contains('class="crumbs crumbs--compact', $h);
});
test('premium: default continua com barra e página atual', function () use ($items) {
	$h = proodonto_breadcrumbs_html($items, 'default');
	assert_contains('aria-current="page"', $h);
	assert_contains('class="crumbs__sep">/</li>', $h);
});
