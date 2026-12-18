<?php
/**
 * Class KinescopeTest.
 *
 * @package mihdan-lite-youtube-embed
 */

namespace Mihdan\LiteYouTubeEmbed\Providers;

use PHPUnit\Framework\TestCase;
use WP_Mock;

/**
 * Тесты для Providers\Kinescope.
 */
final class KinescopeTest extends TestCase {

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
	 * @param Kinescope $provider Provider instance.
	 * @param string    $url      URL to match.
	 *
	 * @return string|null
	 */
	private function match_id( Kinescope $provider, string $url ): ?string {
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
	 * Data provider of Kinescope URLs and the video_id they resolve to (null — not a video).
	 *
	 * @return array
	 */
	public function url_provider(): array {
		return [
			'numeric'        => [ 'https://kinescope.io/203613411', '203613411' ],
			'numeric embed'  => [ 'https://kinescope.io/embed/202589431', '202589431' ],
			'uuid embed'     => [ 'https://kinescope.io/embed/69511d41-c4a7-46ad-82f0-0ee77532c3c5', '69511d41-c4a7-46ad-82f0-0ee77532c3c5' ],
			'short id'       => [ 'https://kinescope.io/9cdAfqbbPcwu9GJwyxZ6jA?player_id=1', '9cdAfqbbPcwu9GJwyxZ6jA' ],
			'site page'      => [ 'https://kinescope.io/pricing', null ],
			'workspace page' => [ 'https://kinescope.io/workspace/players', null ],
		];
	}

	/**
	 * Video links are matched and site pages are not.
	 *
	 * @dataProvider url_provider
	 *
	 * @param string      $url         URL to match.
	 * @param string|null $expected_id Expected video_id.
	 */
	public function test_scheme( string $url, ?string $expected_id ) {
		$this->assertSame( $expected_id, $this->match_id( new Kinescope(), $url ) );
	}

	/**
	 * Reads the video data from the page's schema.org VideoObject.
	 */
	public function test_get_data_parses_json_ld() {
		$this->mock_http_ok(
			'<script type="application/ld+json">{"@type":"WebSite","name":"Kinescope"}</script>' .
			'<script type="application/ld+json">{"@context":"https://schema.org","@type":"VideoObject","name":"Roof Ski",' .
			'"description":"Watch &quot;Roof Ski&quot;","thumbnailUrl":"https://cdn/poster_lg/1.jpg",' .
			'"uploadDate":"2023-04-14T06:39:43+00:00","duration":"PT4M18S","embedUrl":"https://kinescope.io/embed/uuid"}</script>'
		);

		$data = ( new Kinescope() )->get_data( '203613411' );

		$this->assertSame( 'Roof Ski', $data['name'] );
		$this->assertSame( 'Watch "Roof Ski"', $data['description'] );
		$this->assertSame( 'PT4M18S', $data['duration'] );
		$this->assertSame( '2023-04-14T06:39:43+00:00', $data['upload_date'] );
		$this->assertSame( 'https://cdn/poster_lg/1.jpg', $data['thumbnail_url'] );
		$this->assertSame( 'https://kinescope.io/embed/uuid?autoplay=1', $data['embed_url'] );
	}

	/**
	 * A page without VideoObject markup gives no data.
	 */
	public function test_get_data_returns_empty_array_without_video_object() {
		$this->mock_http_ok( '<script type="application/ld+json">{"@type":"WebSite"}</script>' );

		$this->assertSame( [], ( new Kinescope() )->get_data( '203613411' ) );
	}

	/**
	 * The fallback takes the title and preview from Kinescope oEmbed.
	 */
	public function test_get_fallback_data_uses_oembed() {
		WP_Mock::userFunction( 'get_post' )->andReturn( null );
		WP_Mock::userFunction( 'get_option' )->andReturn( [] );

		$this->mock_http_ok(
			(string) json_encode(
				[
					'title'         => 'Orange trees',
					'thumbnail_url' => 'https://cdn/poster_lg/2.jpg',
				]
			)
		);

		$data = ( new Kinescope() )->get_fallback_data( '202589431' );

		$this->assertSame( 'Orange trees', $data['name'] );
		$this->assertSame( 'https://cdn/poster_lg/2.jpg', $data['thumbnail_url'] );
		$this->assertSame( 'https://kinescope.io/embed/202589431?autoplay=1', $data['embed_url'] );
	}

	/**
	 * Autoplay is appended with the right separator.
	 */
	public function test_with_autoplay() {
		$this->assertSame( 'https://kinescope.io/embed/1?autoplay=1', Kinescope::with_autoplay( 'https://kinescope.io/embed/1' ) );
		$this->assertSame( 'https://kinescope.io/embed/1?t=5&autoplay=1', Kinescope::with_autoplay( 'https://kinescope.io/embed/1?t=5' ) );
	}
}
