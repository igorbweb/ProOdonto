<?php
require_theme( 'inc/single-article.php' );

test('posição na trilha', fn() => assert_same(array('index'=>2,'total'=>7,'next'=>854), proodonto_trail_slice(array(939,938,649,854,920,940,896), 649)));
test('último da trilha não tem próximo', fn() => assert_same(null, proodonto_trail_slice(array(1,2), 2)['next']));
test('fora da trilha', fn() => assert_same(null, proodonto_trail_slice(array(1,2), 3)));
test('ids em string contam', fn() => assert_same(0, proodonto_trail_slice(array('5','6'), 5)['index']));
test('um link UpView por unidade, sem parâmetro', function () {
	require_theme( 'inc/units-map.php' );
	require_theme( 'inc/cta.php' );
	$links = proodonto_article_unit_links( 'cta-meio' );
	assert_same( array( 'aracaju', 'lagarto', 'simao-dias' ), array_column( $links, 'slug' ) );
	assert_same( 'https://api.upviewcrm.com/go/proodonto-lagarto/lp-lagarto', $links[1]['url'] );
	assert_same( 'cta-meio', $links[2]['place'] );
});
