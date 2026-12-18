<?php
/**
 * Class DzenTest.
 *
 * @package mihdan-lite-youtube-embed
 */

namespace Mihdan\LiteYouTubeEmbed\Providers;

use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * Тесты для Providers\Dzen.
 */
final class DzenTest extends TestCase {

	/**
	 * Set up WP_Mock and common stubs before each test.
	 */
	public function setUp(): void {
		WP_Mock::setUp();

		foreach ( [ 'esc_attr', 'esc_html', 'esc_url' ] as $function ) {
			WP_Mock::userFunction( $function )->andReturnUsing(
				static function ( $value ) {
					return $value;
				}
			);
		}

		WP_Mock::userFunction( 'wp_strip_all_tags' )->andReturnUsing(
			static function ( $text ) {
				return trim( strip_tags( $text ) );
			}
		);
	}

	/**
	 * Tear down WP_Mock after each test.
	 */
	public function tearDown(): void {
		WP_Mock::tearDown();
	}

	/**
	 * Returns the video_id the first matching scheme extracts from a URL, or null.
	 *
	 * @param Dzen   $provider Provider instance.
	 * @param string $url      URL to match.
	 *
	 * @return string|null
	 */
	private function match_id( Dzen $provider, string $url ): ?string {
		$reflection = new \ReflectionMethod( $provider, 'get_schemes' );
		$reflection->setAccessible( true );

		foreach ( $reflection->invoke( $provider ) as $scheme ) {
			if ( preg_match( $scheme, $url, $matches ) ) {
				return $matches['video_id'];
			}
		}

		return null;
	}

	/**
	 * Mocks a successful HTTP response with the given body.
	 *
	 * @param string $body Response body.
	 */
	private function mock_http_ok( string $body ): void {
		WP_Mock::userFunction( 'wp_remote_get' )->andReturn( [ 'body' => $body ] );
		WP_Mock::userFunction( 'wp_remote_retrieve_response_code' )->andReturn( 200 );
		WP_Mock::userFunction( 'wp_remote_retrieve_body' )->andReturn( $body );
	}

	/**
	 * Embed links are matched, watch/shorts links are not (their ID differs from the player ID).
	 */
	public function test_scheme_matches_only_embed_links() {
		$dzen = new Dzen();

		$this->assertSame( 'vkwv7h1XubhU', $this->match_id( $dzen, 'https://dzen.ru/embed/vkwv7h1XubhU' ) );
		$this->assertSame( 'vkwv7h1XubhU', $this->match_id( $dzen, 'https://dzen.ru/embed/vkwv7h1XubhU?from_block=partner&autoplay=0' ) );
		$this->assertNull( $this->match_id( $dzen, 'https://dzen.ru/video/watch/639af89a20f78117b9ff5bfb' ) );
		$this->assertNull( $this->match_id( $dzen, 'https://dzen.ru/shorts/639af89a20f78117b9ff5bfb' ) );
	}

	/**
	 * Reads title, duration, date, description and a full-size preview from the player page meta tags.
	 */
	public function test_get_data_parses_meta_tags() {
		$this->mock_http_ok(
			'<meta property="og:title" content="«А мы сможем?» Автопром"/>' .
			'<meta property="og:duration" content="1860"/>' .
			'<meta property="og:description" content="Описание &amp; детали"/>' .
			'<meta property="og:image" content="https://avatars.dzeninfra.ru/get-zen_doc/1/pub_x/smart_crop_516x290"/>' .
			'<meta property="ya:ovs:upload_date" content="2022-12-15T13:37:59+03:00"/>'
		);

		$data = ( new Dzen() )->get_data( 'vkwv7h1XubhU' );

		$this->assertSame( '«А мы сможем?» Автопром', $data['name'] );
		$this->assertSame( 'PT0H31M0S', $data['duration'] );
		$this->assertSame( 'Описание & детали', $data['description'] );
		$this->assertSame( '2022-12-15T13:37:59+03:00', $data['upload_date'] );
		$this->assertSame( 'https://avatars.dzeninfra.ru/get-zen_doc/1/pub_x/orig', $data['thumbnail_url'] );
		$this->assertSame( 'https://dzen.ru/embed/vkwv7h1XubhU?autoplay=1', $data['embed_url'] );
	}

	/**
	 * A page without og:title (error page, not a video) gives no data.
	 */
	public function test_get_data_returns_empty_array_without_title() {
		$this->mock_http_ok( '<html><head><title>Ошибка</title></head></html>' );

		$this->assertSame( [], ( new Dzen() )->get_data( 'missing' ) );
	}

	/**
	 * Cached data is used without an HTTP request.
	 */
	public function test_handler_callback_uses_cached_data() {
		WP_Mock::userFunction( 'get_option' )->with( 'mlye_general' )->andReturn(
			[
				'player_size'   => '16x9',
				'use_microdata' => 'no',
				'use_lazy_load' => 'no',
			]
		);
		WP_Mock::userFunction( 'get_transient' )->andReturn(
			[
				'duration'      => 'PT1M0S',
				'name'          => 'Cached title',
				'description'   => '',
				'upload_date'   => '',
				'thumbnail_url' => 'https://example.com/thumb.jpg',
				'embed_url'     => 'https://dzen.ru/embed/abc?autoplay=1',
			]
		);
		WP_Mock::userFunction( 'wp_remote_get' )->never();

		$html = ( new Dzen() )->handler_callback( [ 'video_id' => 'abc' ], [], 'https://dzen.ru/embed/abc', [] );

		$this->assertStringContainsString( 'Cached title', $html );
		$this->assertStringContainsString( 'player-src="https://dzen.ru/embed/abc?autoplay=1"', $html );
	}

	/**
	 * Non-Dzen thumbnails are left untouched.
	 */
	public function test_get_large_thumbnail_ignores_foreign_urls() {
		$this->assertSame( 'https://example.com/a/b.jpg', Dzen::get_large_thumbnail( 'https://example.com/a/b.jpg' ) );
	}
}
