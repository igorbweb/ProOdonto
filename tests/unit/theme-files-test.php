<?php
test('nenhum template gerado pelo WordPress de teste no tema', function () {
	$dir = dirname( __DIR__, 2 ) . '/wp-content/themes/proodonto';
	assert_same( false, file_exists( $dir . '/page-inicio.php' ) );
	assert_same( false, file_exists( $dir . '/assets/css/pages/inicio.css' ) );
});
