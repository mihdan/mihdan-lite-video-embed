<?php
/**
 * Class Dzen.
 *
 * @package mihdan-lite-youtube-embed
 */

namespace Mihdan\LiteYouTubeEmbed\Providers;

use Mihdan\LiteYouTubeEmbed\Options;
use Mihdan\LiteYouTubeEmbed\Provider;
use Mihdan\LiteYouTubeEmbed\Utils;
use WP_Post;

/**
 * Провайдер Дзен Видео.
 *
 * У Дзена нет oEmbed, а страница просмотра (dzen.ru/video/watch/…) редиректит
 * серверные запросы на авторизацию Яндекса, и её ID не совпадает с ID плеера.
 * Поэтому поддерживаются только embed-ссылки (dzen.ru/embed/…): данные о видео
 * берутся из мета-тегов страницы плеера.
 */
class Dzen extends Provider {

	/**
	 * Schemes for Dzen.
	 *
	 * @link https://dzen.ru/embed/vkwv7h1XubhU
	 *
	 * @var array
	 */
	protected array $schemes = [
		'#https?://(?:www\.)?dzen\.ru/embed/(?P<video_id>[A-Za-z0-9_-]+)/?(?:\?.*)?$#i',
	];

	/**
	 * Provider ID.
	 *
	 * @var string
	 */
	protected string $id = 'dzen';

	/**
	 * Шаблон плеера — общий с RuTube.
	 *
	 * @var string
	 */
	protected string $template = 'rutube';

	/**
	 * Embed page URL.
	 *
	 * @var string
	 */
	protected string $api_url = 'https://dzen.ru/embed/%s';

	/**
	 * Hooks init.
	 *
	 * @return void
	 */
	public function setup_hooks(): void {
		add_action( 'init', [ $this, 'register_handler' ] );
	}

	/**
	 * Возвращает контент без изменений: Дзен встраивается только через обработчик ссылок.
	 *
	 * @param string $content Content.
	 *
	 * @return string
	 */
	public function auto_embed_content( string $content ): string {
		return $content;
	}

	/**
	 * Получает данные о видео из мета-тегов страницы плеера Дзена.
	 *
	 * @param string $video_id ID видео (часть ссылки после /embed/).
	 *
	 * @return array Данные о видео или пустой массив, если страница недоступна или это не видео.
	 */
	public function get_data( string $video_id ): array {
		$request = wp_remote_get(
			sprintf( $this->get_api_url(), rawurlencode( $video_id ) ),
			$this->get_http_args()
		);

		if ( wp_remote_retrieve_response_code( $request ) !== 200 ) {
			return [];
		}

		$meta = self::parse_meta_tags( (string) wp_remote_retrieve_body( $request ) );

		if ( empty( $meta['og:title'] ) ) {
			return [];
		}

		return [
			'duration'      => Utils::iso8601_duration( (int) ( $meta['og:duration'] ?? 0 ) ),
			'name'          => $meta['og:title'],
			'description'   => Utils::sanitize_video_description( $meta['og:description'] ?? '' ),
			'upload_date'   => $meta['ya:ovs:upload_date'] ?? '',
			'thumbnail_url' => self::get_large_thumbnail( $meta['og:image'] ?? '' ),
			'embed_url'     => $this->get_player_url( $video_id ),
		];
	}

	/**
	 * Собирает данные из текущей записи, когда страница плеера Дзена недоступна.
	 *
	 * Плеер при этом всё равно работает — его URL строится из ID видео.
	 *
	 * @param string $video_id ID видео.
	 *
	 * @return array Данные о видео.
	 */
	public function get_fallback_data( string $video_id ): array {
		$post = get_post();
		$post = $post instanceof WP_Post ? $post : null;

		$description = ( $post && ! empty( $post->post_excerpt ) )
			? $post->post_excerpt
			: Options::get( 'description', 'mlye_general' );

		return [
			'duration'      => '',
			'name'          => $post ? $post->post_title : '',
			'description'   => Utils::sanitize_video_description( $description ),
			'upload_date'   => $post ? get_post_time( 'c', false, $post, false ) : '',
			'thumbnail_url' => $post ? (string) get_the_post_thumbnail_url( $post ) : '',
			'embed_url'     => $this->get_player_url( $video_id ),
		];
	}

	/**
	 * Разбирает мета-теги вида <meta property|name="…" content="…">.
	 *
	 * @param string $html HTML страницы.
	 *
	 * @return array<string, string> Значения content, ключ — property/name. Первое вхождение выигрывает.
	 */
	public static function parse_meta_tags( string $html ): array {
		preg_match_all( '#<meta\s+(?:property|name)="([^"]+)"\s+content="([^"]*)"#i', $html, $matches, PREG_SET_ORDER );

		$meta = [];

		foreach ( $matches as $match ) {
			if ( ! isset( $meta[ $match[1] ] ) ) {
				$meta[ $match[1] ] = html_entity_decode( $match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}
		}

		return $meta;
	}

	/**
	 * Заменяет превью 516x290 из og:image на оригинал (1280x720).
	 *
	 * Аватарки Дзена отдаются как …/{размер}, где размер — последний сегмент пути.
	 *
	 * @param string $url URL превью из og:image.
	 *
	 * @return string URL превью в исходном размере или исходный URL, если это не аватарка Дзена.
	 */
	public static function get_large_thumbnail( string $url ): string {
		if ( false === strpos( $url, '.dzeninfra.ru/' ) ) {
			return $url;
		}

		return (string) preg_replace( '#/[^/]+$#', '/orig', $url );
	}

	/**
	 * Возвращает URL плеера с автозапуском — он подгружается по клику на превью.
	 *
	 * @param string $video_id ID видео.
	 *
	 * @return string
	 */
	protected function get_player_url( string $video_id ): string {
		return sprintf( $this->get_api_url(), rawurlencode( $video_id ) ) . '?autoplay=1';
	}

	/**
	 * API-ключ Дзену не нужен.
	 *
	 * @param string $api_key Key for checking.
	 *
	 * @return array
	 */
	public function validate_api_key( string $api_key ): array {
		return [
			'success' => false,
			'data'    => '',
		];
	}

	/**
	 * Превью берётся из get_data().
	 *
	 * @param string $video_id Video ID.
	 *
	 * @return string
	 */
	public function get_preview_url( string $video_id ): string {
		return '';
	}

	/**
	 * Регистрирует обработчик embed-ссылок Дзена.
	 *
	 * @return void
	 */
	public function register_handler(): void {
		foreach ( $this->get_schemes() as $scheme ) {
			wp_embed_register_handler(
				$this->get_handler_id(),
				$scheme,
				[ $this, 'handler_callback' ]
			);
		}
	}

	/**
	 * Выводит лёгкий плеер вместо embed-ссылки Дзена.
	 *
	 * @param array  $matches Matches.
	 * @param array  $attr    Shortcode attributes. Optional.
	 * @param string $url     The URL attempting to be embedded.
	 * @param array  $rawattr Raw shortcode attributes. Optional.
	 *
	 * @return string HTML плеера.
	 */
	public function handler_callback( array $matches, array $attr, string $url, array $rawattr ): string {
		$video_id = $matches['video_id'];

		$data = $this->remember(
			$video_id,
			function () use ( $video_id ) {
				return $this->get_data( $video_id );
			}
		);

		if ( ! $data ) {
			$data = $this->get_fallback_data( $video_id );
		}

		$player_size = explode( 'x', Options::get( 'player_size', 'mlye_general', '16x9' ) );

		return $this->load_template(
			[
				'use_microdata' => ( 'yes' === Options::get( 'use_microdata', 'mlye_general' ) ),
				'use_lazy_load' => ( 'yes' === Options::get( 'use_lazy_load', 'mlye_general' ) ),
				'video_id'      => $video_id,
				'player_width'  => in_array( $player_size[0], [ '16', '4', '9' ], true ) ? 1280 : $player_size[0],
				'player_height' => in_array( $player_size[1], [ '9', '3', '16' ], true ) ? 720 : $player_size[1],
				'player_class'  => 'lite-youtube_' . $player_size[0] . 'x' . $player_size[1],
				'player_src'    => $data['embed_url'],
				'upload_date'   => $data['upload_date'],
				'duration'      => $data['duration'],
				'url'           => $url,
				'description'   => mb_substr( $data['description'], 0, 250, 'UTF-8' ) . '...',
				'name'          => $data['name'],
				'embed_url'     => $data['embed_url'],
				'preview_url'   => $data['thumbnail_url'],
			]
		);
	}
}
