<?php
/**
 * Class Kinescope.
 *
 * @package mihdan-lite-youtube-embed
 */

namespace Mihdan\LiteYouTubeEmbed\Providers;

use Mihdan\LiteYouTubeEmbed\Options;
use Mihdan\LiteYouTubeEmbed\Provider;
use Mihdan\LiteYouTubeEmbed\Utils;
use WP_Post;

/**
 * Провайдер Kinescope.
 *
 * Основной источник данных — разметка schema.org VideoObject (JSON-LD) на странице
 * видео: там есть название, описание, превью, дата и длительность. Если страница
 * недоступна — официальный oEmbed (только название и превью), затем данные записи.
 *
 * @link https://docs.kinescope.com/player-docs/embedding/simple-iframe-embed/
 */
class Kinescope extends Provider {

	/**
	 * Schemes for Kinescope.
	 *
	 * ID видео бывает числовым, UUID или коротким base64-идентификатором.
	 * Обычные страницы сайта (kinescope.io/pricing и т.п.) под схему не попадают.
	 *
	 * @link https://kinescope.io/203613411
	 * @link https://kinescope.io/embed/202589431
	 *
	 * @var array
	 */
	protected array $schemes = [
		'#https?://(?:www\.)?kinescope\.io/(?:embed/)?(?P<video_id>\d+|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}|[A-Za-z0-9_-]{20,24})/?(?:\?.*)?$#i',
	];

	/**
	 * Provider ID.
	 *
	 * @var string
	 */
	protected string $id = 'kinescope';

	/**
	 * Шаблон плеера — общий с RuTube.
	 *
	 * @var string
	 */
	protected string $template = 'rutube';

	/**
	 * Video page URL.
	 *
	 * @var string
	 */
	protected string $api_url = 'https://kinescope.io/%s';

	/**
	 * Provider oEmbed URL.
	 *
	 * @var string
	 */
	protected string $oembed_url = 'https://kinescope.io/oembed?format=json&url=https://kinescope.io/%s';

	/**
	 * Hooks init.
	 *
	 * @return void
	 */
	public function setup_hooks(): void {
		add_action( 'init', [ $this, 'register_handler' ] );
	}

	/**
	 * Возвращает контент без изменений: Kinescope встраивается только через обработчик ссылок.
	 *
	 * @param string $content Content.
	 *
	 * @return string
	 */
	public function auto_embed_content( string $content ): string {
		return $content;
	}

	/**
	 * Получает данные о видео из JSON-LD (schema.org VideoObject) страницы видео.
	 *
	 * @param string $video_id ID видео.
	 *
	 * @return array Данные о видео или пустой массив, если страница недоступна или разметки нет.
	 */
	public function get_data( string $video_id ): array {
		$request = wp_remote_get(
			sprintf( $this->get_api_url(), rawurlencode( $video_id ) ),
			$this->get_http_args()
		);

		if ( wp_remote_retrieve_response_code( $request ) !== 200 ) {
			return [];
		}

		$video = self::find_video_object( (string) wp_remote_retrieve_body( $request ) );

		if ( empty( $video['name'] ) ) {
			return [];
		}

		return [
			'duration'      => $video['duration'] ?? '',
			'name'          => html_entity_decode( $video['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'description'   => Utils::sanitize_video_description( html_entity_decode( $video['description'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
			'upload_date'   => $video['uploadDate'] ?? '',
			'thumbnail_url' => $video['thumbnailUrl'] ?? '',
			'embed_url'     => self::with_autoplay( $video['embedUrl'] ?? $this->get_embed_url( $video_id ) ),
		];
	}

	/**
	 * Получает название и превью через oEmbed Kinescope, а если он недоступен — из текущей записи.
	 *
	 * Плеер при этом всё равно работает — его URL строится из ID видео.
	 *
	 * @param string $video_id ID видео.
	 *
	 * @return array Данные о видео.
	 */
	public function get_fallback_data( string $video_id ): array {
		$post        = get_post();
		$post        = $post instanceof WP_Post ? $post : null;
		$description = ( $post && ! empty( $post->post_excerpt ) )
			? $post->post_excerpt
			: Options::get( 'description', 'mlye_general' );

		$data = [
			'duration'      => '',
			'name'          => $post ? $post->post_title : '',
			'description'   => Utils::sanitize_video_description( $description ),
			'upload_date'   => $post ? get_post_time( 'c', false, $post, false ) : '',
			'thumbnail_url' => $post ? (string) get_the_post_thumbnail_url( $post ) : '',
			'embed_url'     => self::with_autoplay( $this->get_embed_url( $video_id ) ),
		];

		$request = wp_remote_get(
			sprintf( $this->get_oembed_url(), rawurlencode( $video_id ) ),
			$this->get_http_args()
		);

		if ( wp_remote_retrieve_response_code( $request ) === 200 ) {
			$body = json_decode( (string) wp_remote_retrieve_body( $request ), true );

			if ( ! empty( $body['title'] ) ) {
				$data['name']          = $body['title'];
				$data['thumbnail_url'] = $body['thumbnail_url'] ?? $data['thumbnail_url'];
			}
		}

		return $data;
	}

	/**
	 * Находит в HTML блок JSON-LD с типом VideoObject.
	 *
	 * @param string $html HTML страницы.
	 *
	 * @return array Поля VideoObject или пустой массив, если разметки нет.
	 */
	public static function find_video_object( string $html ): array {
		preg_match_all( '#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $matches );

		foreach ( $matches[1] as $json ) {
			$data = json_decode( trim( $json ), true );

			if ( is_array( $data ) && 'VideoObject' === ( $data['@type'] ?? '' ) ) {
				return $data;
			}
		}

		return [];
	}

	/**
	 * Добавляет к URL плеера автозапуск — плеер подгружается по клику на превью.
	 *
	 * @param string $url URL плеера.
	 *
	 * @return string
	 */
	public static function with_autoplay( string $url ): string {
		return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . 'autoplay=1';
	}

	/**
	 * Возвращает URL плеера по ID видео.
	 *
	 * @param string $video_id ID видео.
	 *
	 * @return string
	 */
	protected function get_embed_url( string $video_id ): string {
		return 'https://kinescope.io/embed/' . rawurlencode( $video_id );
	}

	/**
	 * API-ключ Kinescope не нужен.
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
	 * Регистрирует обработчик ссылок Kinescope.
	 *
	 * Обработчики срабатывают раньше oEmbed-провайдеров, поэтому плагин Kinescope,
	 * регистрирующий oEmbed для kinescope.io, не мешает.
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
	 * Выводит лёгкий плеер вместо ссылки Kinescope.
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
