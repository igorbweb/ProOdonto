/**
 * Página de artigo nas 4 larguras do wireframe.
 *
 * Uso:
 *   BASE_URL=http://prodonto.local POST_PATH=/implante-dentario-doi/ npx playwright test tests/e2e/single.spec.mjs
 * Tema premium: THEME_CLASS=premium (os links do UpView só recebem os utm no
 * pointerdown/clique, e os comportamentos já existentes do premium ficam de fora).
 * Opcional: CHROME_PATH=/caminho/do/chrome (usa o Chrome instalado em vez do baixado pelo Playwright).
 */
import { test, expect } from '@playwright/test';

const BASE_URL = process.env.BASE_URL || 'http://prodonto.local';
const POST_PATH = process.env.POST_PATH || '/implante-dentario-doi/';
const WIDTHS = [ 1440, 1280, 820, 390 ];
const PREMIUM = process.env.THEME_CLASS === 'premium';

/** href do primeiro link com esse data-cta, depois do que o JS do tema faz antes da navegação. */
async function ctaHref( page, place ) {
	const link = page.locator( `[data-cta="${ place }"]` ).first();
	if ( PREMIUM ) {
		await link.dispatchEvent( 'pointerdown' );
	}
	return new URL( await link.getAttribute( 'href' ) );
}

if ( process.env.CHROME_PATH ) {
	test.use( { launchOptions: { executablePath: process.env.CHROME_PATH } } );
}

for ( const width of WIDTHS ) {
	test.describe( `artigo em ${ width }px`, () => {
		test.use( { viewport: { width, height: 900 } } );

		test.beforeEach( async ( { page } ) => {
			await page.goto( BASE_URL + POST_PATH, { waitUntil: 'load' } );
		} );

		test( 'estrutura e regras de CTA', async ( { page } ) => {
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( 'nav.crumbs--compact' ) ).not.toContainText( '/' );

			const order = await page.evaluate( () => {
				const quick = document.querySelector( '.quick' );
				const cta = document.querySelector( '[data-cta="cta-resposta"]' );
				return quick && cta ? quick.compareDocumentPosition( cta ) & Node.DOCUMENT_POSITION_FOLLOWING : 0;
			} );
			expect( order ).toBeTruthy();

			const bad = await page.$$eval( 'main a[href*="upviewcrm.com"]', ( links ) =>
				links.filter( ( a ) => a.target === '_blank' || /noreferrer/.test( a.rel ) ).length
			);
			expect( bad ).toBe( 0 );

			const text = ( await page.locator( 'body' ).innerText() ).toLowerCase();
			expect( text ).not.toContain( 'gratuita' );
			expect( text ).not.toContain( 'sem custo' );
		} );

		test( 'colunas por largura', async ( { page } ) => {
			if ( width >= 1280 ) {
				await expect( page.locator( '.article__toc' ) ).toBeVisible();
				await expect( page.locator( '.article__rail' ) ).toBeVisible();
				await expect( page.locator( '.toc-m' ) ).toBeHidden();
			} else if ( width >= 1024 ) {
				await expect( page.locator( '.article__rail' ) ).toBeVisible();
				await expect( page.locator( '.toc-m' ) ).toBeVisible();
			} else {
				await expect( page.locator( '.toc-m' ) ).toBeVisible();
				await expect( page.locator( '.article__rail' ) ).toBeHidden();
			}
		} );

		test( 'sem rolagem lateral', async ( { page } ) => {
			const overflow = await page.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );
			expect( overflow ).toBeLessThanOrEqual( 0 );
		} );
	} );
}

test.describe( 'comportamento (JS)', () => {
	test( 'utm_content e utm_campaign por posição, sem parâmetro na visita', async ( { page } ) => {
		const errors = [];
		// Erro de JS conta; recurso que não carregou (ex.: fonte Coolvetica, sem licença web) não.
		page.on( 'pageerror', ( err ) => errors.push( err.message ) );
		page.on( 'console', ( msg ) => msg.type() === 'error' && ! /Failed to load resource/.test( msg.text() ) && errors.push( msg.text() ) );
		await page.goto( BASE_URL + POST_PATH );
		const url = await ctaHref( page, 'cta-resposta' );
		expect( url.searchParams.get( 'utm_content' ) ).toBe( 'cta-resposta' );
		expect( url.searchParams.get( 'utm_campaign' ) ).toBe( POST_PATH.replace( /\//g, '' ) );
		expect( errors ).toEqual( [] );
	} );

	test( 'utm_content do anúncio vence o data-cta', async ( { page } ) => {
		await page.goto( BASE_URL + POST_PATH + '?utm_source=meta&utm_content=anuncio-x' );
		const url = await ctaHref( page, 'cta-resposta' );
		expect( url.searchParams.get( 'utm_content' ) ).toBe( 'anuncio-x' );
		expect( url.searchParams.get( 'utm_source' ) ).toBe( 'meta' );
	} );

	test( 'seletor de unidade troca o link do botão', async ( { page } ) => {
		test.skip( PREMIUM, 'comportamento próprio do tema no ar' );
		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASE_URL + POST_PATH );
		await page.locator( '.article__rail select' ).selectOption( { label: 'Lagarto' } );
		const url = new URL( await page.locator( '.article__rail [data-cta="cta-lateral"]' ).getAttribute( 'href' ) );
		expect( url.pathname ).toContain( 'proodonto-lagarto' );
		expect( url.searchParams.get( 'utm_content' ) ).toBe( 'cta-lateral' );
	} );

	test( 'barra fixa no celular aparece depois da resposta rápida', async ( { page } ) => {
		test.skip( PREMIUM, 'comportamento próprio do tema no ar' );
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( BASE_URL + POST_PATH );
		await expect( page.locator( '.sticky-bar' ) ).toBeHidden();
		await page.mouse.wheel( 0, 1200 );
		await expect( page.locator( '.sticky-bar' ) ).toBeVisible();
	} );

	test( 'sumário marca a seção atual', async ( { page } ) => {
		test.skip( PREMIUM, 'comportamento próprio do tema no ar' );
		await page.setViewportSize( { width: 1440, height: 900 } );
		await page.goto( BASE_URL + POST_PATH );
		const id = await page.locator( '.article__content h2' ).nth( 1 ).getAttribute( 'id' );
		// Leva o H2 para a faixa de 20%–30% da altura da tela (rootMargin do single.js).
		await page.evaluate( ( h ) => window.scrollTo( 0, document.getElementById( h ).getBoundingClientRect().top + window.scrollY - 220 ), id );
		await expect( page.locator( `.article__toc a[href="#${ id }"]` ) ).toHaveAttribute( 'aria-current', 'true' );
	} );

	test( 'com prefers-reduced-motion nada anima', async ( { page } ) => {
		test.skip( PREMIUM, 'comportamento próprio do tema no ar' );
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.goto( BASE_URL + POST_PATH );
		const durations = await page.$$eval( '.read-progress span, .sticky-bar', ( els ) => els.map( ( el ) => getComputedStyle( el ).transitionDuration ) );
		durations.forEach( ( d ) => expect( d ).toBe( '0s' ) );
	} );
} );
