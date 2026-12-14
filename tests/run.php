<?php
/**
 * Runner de testes sem dependências.
 * Uso: THEME=proodonto php tests/run.php [filtro]
 *      THEME=proodonto-premium php tests/run.php [filtro]
 * Roda os tests/unit/*-test.php do tema escolhido (os do premium começam
 * com "premium-"; os dois temas têm funções de mesmo nome, então cada
 * tema roda no seu processo). O filtro limita aos arquivos que o contêm.
 */

require __DIR__ . '/bootstrap.php';

$GLOBALS['__tests'] = array();

function test( string $name, callable $fn ): void {
	$GLOBALS['__tests'][] = array( $name, $fn );
}

function __fail( string $msg ): void {
	throw new RuntimeException( $msg );
}

function assert_same( $expected, $actual, string $msg = '' ): void {
	if ( $expected !== $actual ) {
		__fail( ( $msg ? $msg . ': ' : '' ) . 'esperado ' . var_export( $expected, true ) . ', veio ' . var_export( $actual, true ) );
	}
}

function assert_contains( string $needle, string $haystack ): void {
	if ( false === strpos( $haystack, $needle ) ) {
		__fail( 'não contém ' . var_export( $needle, true ) . ' em ' . var_export( $haystack, true ) );
	}
}

function assert_not_contains( string $needle, string $haystack ): void {
	if ( false !== strpos( $haystack, $needle ) ) {
		__fail( 'não deveria conter ' . var_export( $needle, true ) . ' em ' . var_export( $haystack, true ) );
	}
}

$filter = $argv[1] ?? '';
$files  = glob( __DIR__ . '/unit/*-test.php' );
sort( $files );
$premium = 'proodonto-premium' === ( getenv( 'THEME' ) ?: 'proodonto' );
foreach ( $files as $file ) {
	if ( $premium !== ( 0 === strpos( basename( $file ), 'premium-' ) ) ) {
		continue;
	}
	if ( '' === $filter || false !== strpos( basename( $file ), $filter ) ) {
		require $file;
	}
}

$passed = 0;
$failed = 0;
foreach ( $GLOBALS['__tests'] as list( $name, $fn ) ) {
	try {
		$fn();
		$passed++;
		echo "PASS  $name\n";
	} catch ( Throwable $e ) {
		$failed++;
		echo "FAIL  $name\n      " . $e->getMessage() . "\n";
	}
}

echo "$passed passed, $failed failed\n";
exit( $failed > 0 ? 1 : 0 );
