<?php
/**
 * Class Settings.
 *
 * @package mihdan-lite-youtube-embed
 */

namespace Mihdan\LiteYouTubeEmbed;

use WP_Plugin_Install_List_Table;

/**
 * Class Settings.
 *
 * @package mihdan-lite-youtube-embed
 */
class Settings {
	/**
	 * WP_OSA instance.
	 *
	 * @var Options $wposa
	 */
	private $wposa;

	/**
	 * Settings constructor.
	 *
	 * @param Options $wposa WP_OSA instance.
	 */
	public function __construct( Options $wposa ) {
		$this->wposa = $wposa;

		$this->setup_hooks();
		$this->setup_fields();
	}

	/**
	 * Init hooks.
	 *
	 * @return void
	 */
	public function setup_hooks() {
		add_filter( 'install_plugins_nonmenu_tabs', array( $this, 'install_plugins_nonmenu_tabs' ) );
		add_filter( 'install_plugins_table_api_args_' . Utils::get_plugin_slug(), array( $this, 'install_plugins_table_api_args' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'load-settings_page_' . Utils::get_plugin_slug(), array( $this, 'add_help_tabs' ) );
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );
	}

	/**
	 * Add the plugin-install grid layout class so the plugin cards on the "Plugins" settings tab
	 * lay out in the same grid as the core "Add Plugins" screen, which its CSS scopes to that class.
	 *
	 * @param string $classes Existing body classes.
	 *
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		if ( ! isset( $_GET['page'] ) || Utils::get_plugin_slug() !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page check.
			return $classes;
		}

		return $classes . ' plugin-install-php';
	}

	/**
	 * Подключает скрипты для вкладки «Плагины» и значков «?» контекстной помощи.
	 *
	 * @param string $hook_suffix Хук текущей страницы админки.
	 *
	 * @return void
	 */
	public function admin_enqueue_scripts( $hook_suffix = '' ) {
		wp_enqueue_script( 'plugin_install' );
		wp_enqueue_script( 'updates' );
		add_thickbox();

		if ( 'settings_page_' . Utils::get_plugin_slug() !== $hook_suffix ) {
			return;
		}

		// Клик по «?» раскрывает панель «Помощь» WordPress и переключает её на нужную вкладку.
		$js = "document.addEventListener( 'click', function ( e ) {
			var toggle = e.target.closest( '.mlye-help-tab-toggle' ), link, tab;
			if ( ! toggle ) { return; }
			e.preventDefault();
			link = document.getElementById( 'contextual-help-link' );
			if ( link && 'true' !== link.getAttribute( 'aria-expanded' ) ) { link.click(); }
			tab = document.querySelector( '#tab-link-mlye_' + toggle.dataset.tab + ' a' );
			if ( tab ) { tab.click(); }
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} );";

		$css = '.mlye-help-tab-toggle{display:inline-block;width:14px;height:14px;line-height:14px;margin-left:4px;text-align:center;border:2px solid #2271b1;border-radius:50%;color:#2271b1;font-size:12px;text-decoration:none;cursor:help;vertical-align:text-bottom;user-select:none}';

		wp_add_inline_script( 'common', $js );
		wp_add_inline_style( 'common', $css );
	}

	/**
	 * Добавляет вкладки контекстной помощи («Помощь» вверху страницы) на экран настроек плагина.
	 *
	 * Подробные инструкции живут здесь, а у полей — короткое описание и значок «?»,
	 * который открывает нужную вкладку (см. Options::get_help_tab_toggle()).
	 *
	 * @return void
	 */
	public function add_help_tabs() {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return;
		}

		$tabs = array(
			'general'         => array(
				'title'   => __( 'How it works', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>How it works</h2><p>Paste a link to a video on its own line in a post, or into the "Embed" block. The plugin replaces the heavy player with a lightweight preview; the real player is loaded only when the visitor clicks it.</p><p>Supported services: <strong>YouTube</strong>, <strong>RuTube</strong>, <strong>VK Video</strong>, <strong>Dzen</strong> and <strong>Kinescope</strong>. No API keys are required — keys only let the plugin fetch richer video data (preview, title, description, duration).</p><p>Settings on the "General" tab (player size, lazy load, microdata) apply to all services.</p>', 'mihdan-lite-youtube-embed' ),
			),
			'youtube_api_key' => array(
				'title'   => __( 'YouTube API key', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>YouTube API key</h2><p>Optional. Without a key videos are still embedded and the title is taken from YouTube oEmbed. With a key the plugin also fetches the description, duration and upload date for schema.org markup.</p><h3>How to get a key</h3><ol><li>Open <a href="https://console.cloud.google.com/apis/library/youtube.googleapis.com" target="_blank">YouTube Data API v3</a> in Google Cloud Console and create a project if you have none.</li><li>Click "Enable".</li><li>Go to "APIs &amp; Services → Credentials", click "Create credentials → API key".</li><li>Copy the key into the "API Key" field on the "YouTube" tab and save.</li></ol>', 'mihdan-lite-youtube-embed' ),
			),
			'vk_access_token' => array(
				'title'   => __( 'VK access token', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>VK access token</h2><p>Optional. Without a token VK videos are still embedded, but the preview image and title are taken from the post (its featured image and title). With a token the plugin fetches the real preview, title, description and duration via the VK API method <code>video.get</code>.</p><p>A <strong>user access token</strong> is required — the service key of a VK app does not work for <code>video.get</code>. A YouTube key is not needed for VK.</p><h3>How to get a token</h3><ol><li>Open <a href="https://vkhost.github.io/" target="_blank">vkhost.github.io</a> and choose any app.</li><li>In the settings, grant the <code>video</code> and <code>offline</code> permissions (<code>offline</code> makes the token never expire).</li><li>Allow access; you will be redirected to a page whose address contains <code>access_token=vk1.a...</code>.</li><li>Copy the value between <code>access_token=</code> and <code>&amp;expires_in</code> into the "Access Token" field on the "VK Video" tab and save.</li></ol><p>Do not share the token with anyone: it gives access to your VK account.</p>', 'mihdan-lite-youtube-embed' ),
			),
			'rutube'          => array(
				'title'   => __( 'RuTube', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>RuTube</h2><p>RuTube needs no API key or settings — just paste a link on its own line or into the "Embed" block. Supported links:</p><ul><li><code>https://rutube.ru/video/{id}/</code></li><li><code>https://rutube.ru/shorts/{id}/</code></li><li><code>https://rutube.ru/live/video/{id}/</code></li><li><code>https://rutube.ru/plst/{id}/</code> — playlist</li></ul>', 'mihdan-lite-youtube-embed' ),
			),
			'dzen'            => array(
				'title'   => __( 'Dzen', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>Dzen</h2><p>No API key is needed. Only <strong>embed links</strong> of the form <code>https://dzen.ru/embed/{id}</code> are supported: Dzen has no oEmbed, and a regular link from the address bar (<code>dzen.ru/video/watch/…</code>) has a different ID than the player.</p><h3>How to get the embed link</h3><ol><li>Open the video on dzen.ru.</li><li>Click "Share" → "Embed" (or "Code for embedding").</li><li>In the iframe code, copy the address from the <code>src="…"</code> attribute, e.g. <code>https://dzen.ru/embed/vkwv7h1XubhU</code>. Parameters after <code>?</code> can be left as is.</li><li>Paste it on its own line in a post or into the "Embed" block.</li></ol><p>The title, preview, duration and upload date are taken from the Dzen player page automatically.</p>', 'mihdan-lite-youtube-embed' ),
			),
			'kinescope'       => array(
				'title'   => __( 'Kinescope', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>Kinescope</h2><p>No API key is needed — paste a link to the video on its own line or into the "Embed" block. Supported links:</p><ul><li><code>https://kinescope.io/{id}</code> — a share link</li><li><code>https://kinescope.io/embed/{id}</code> — a player link</li></ul><p>The title, description, preview, duration and upload date are taken from the video page automatically.</p><p>If the video is restricted to specific domains in Kinescope, add your site to the allowed list, otherwise the player will not start.</p>', 'mihdan-lite-youtube-embed' ),
			),
			'cache'           => array(
				'title'   => __( 'Cache', 'mihdan-lite-youtube-embed' ),
				'content' => __( '<h2>Cache</h2><p>WordPress caches embeds, so changes in the settings or in the video itself may not show up on already published posts. To refresh them, open the "Tools" tab, check "Clear Cache" and save.</p>', 'mihdan-lite-youtube-embed' ),
			),
		);

		foreach ( $tabs as $id => $tab ) {
			$screen->add_help_tab(
				array(
					'id'      => 'mlye_' . $id,
					'title'   => $tab['title'],
					'content' => $tab['content'],
				)
			);
		}

		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__( 'Need help?', 'mihdan-lite-youtube-embed' ) . '</strong></p>' .
			'<p><a href="https://wordpress.org/support/plugin/mihdan-lite-youtube-embed/" target="_blank">' . esc_html__( 'Support forum', 'mihdan-lite-youtube-embed' ) . '</a></p>' .
			'<p><a href="https://t.me/+BMLrs_JudDg3Y2Zi" target="_blank">' . esc_html__( 'Telegram chat', 'mihdan-lite-youtube-embed' ) . '</a></p>'
		);
	}

	/**
	 * Add plugin's own tab to the "Add Plugins" screen.
	 *
	 * @param array $tabs Existing tabs.
	 *
	 * @return array
	 */
	public function install_plugins_nonmenu_tabs( $tabs ) {

		$tabs[] = Utils::get_plugin_slug();

		return $tabs;
	}

	/**
	 * Build API args for the plugin's "Add Plugins" tab.
	 *
	 * @param array $args Default args.
	 *
	 * @return array
	 */
	public function install_plugins_table_api_args( $args ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- required by the install_plugins_table_api_args_{slug} filter signature.
		global $paged;

		return array(
			'page'     => $paged,
			'per_page' => 100,
			'locale'   => get_user_locale(),
			'author'   => 'mihdan',
		);
	}

	/**
	 * Register settings sections and fields.
	 *
	 * @return void
	 */
	public function setup_fields() {

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_general',
				'title' => __( 'General', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_youtube',
				'title' => __( 'YouTube', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'       => 'general_notice',
				'type'     => 'html',
				'name'     => __( 'How it works', 'mihdan-lite-youtube-embed' ),
				'help_tab' => 'general',
				'desc'     => __( 'Paste a YouTube, RuTube, VK Video, Dzen or Kinescope link on its own line (or into the "Embed" block) and the plugin replaces it with a lightweight player.<br />The settings on this tab apply to all video services. Service-specific options are on the tabs of each service.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_youtube',
			array(
				'id'          => 'api_key',
				'type'        => 'text',
				'name'        => __( 'API Key', 'mihdan-lite-youtube-embed' ),
				'placeholder' => 'AIzaSyDe12JAR7DaIzUSGFIfiMuPPIOf1YMaKr4',
				'help_tab'    => 'youtube_api_key',
				'desc'        => __( 'Optional. Needed only to fetch the description, duration and upload date of YouTube videos.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'      => 'timeout',
				'type'    => 'select',
				'name'    => __( 'Timeout', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					5  => 5,
					10 => 10,
					15 => 15,
					20 => 20,
					25 => 25,
					30 => 30,
					60 => 60,
					90 => 90,
				),
				'default' => 5,
				'desc'    => __( 'Timeout for HTTP requests', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'      => 'use_microdata',
				'type'    => 'select',
				'name'    => __( 'Use Microdata', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'yes' => __( 'Yes', 'mihdan-lite-youtube-embed' ),
					'no'  => __( 'No', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'yes',
				'desc'    => __( 'Add schema.org markup for video', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'   => 'description',
				'type' => 'textarea',
				'name' => __( 'Description', 'mihdan-lite-youtube-embed' ),
				'desc' => __( 'Default video description for microdata', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'      => 'use_lazy_load',
				'type'    => 'select',
				'name'    => __( 'Use Lazy Load', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'yes' => __( 'Yes', 'mihdan-lite-youtube-embed' ),
					'no'  => __( 'No', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'yes',
				'desc'    => __( 'Add <code>loading="lazy"</code> attribute for preview', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'      => 'use_async_load',
				'type'    => 'select',
				'name'    => __( 'Use Async Load', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'yes' => __( 'Yes', 'mihdan-lite-youtube-embed' ),
					'no'  => __( 'No', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'yes',
				'desc'    => __( 'Add <code>decoding="async"</code> attribute for preview', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_youtube',
			array(
				'id'      => 'iframe_support',
				'type'    => 'select',
				'name'    => __( 'Iframe Support', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'yes' => __( 'Yes', 'mihdan-lite-youtube-embed' ),
					'no'  => __( 'No', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'no',
				'desc'    => __( 'Enable if you want to lazy-load YouTube iframe Embeds<br />(not recommended, use WordPress YouTube Embeds instead).', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_youtube',
			array(
				'id'      => 'hide_related_video',
				'type'    => 'select',
				'name'    => __( 'Hide Related Video', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'yes' => __( 'Yes', 'mihdan-lite-youtube-embed' ),
					'no'  => __( 'No', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'no',
				'desc'    => __( 'This option is for deleting the related video from another channel when using YouTube oEmbed.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_youtube',
			array(
				'id'      => 'preview_quality',
				'type'    => 'select',
				'name'    => __( 'Preview Quality', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'auto'          => __( 'Auto', 'mihdan-lite-youtube-embed' ),
					'sddefault'     => __( 'Standard Quality', 'mihdan-lite-youtube-embed' ),
					'mqdefault'     => __( 'Medium Quality', 'mihdan-lite-youtube-embed' ),
					'hqdefault'     => __( 'High Quality', 'mihdan-lite-youtube-embed' ),
					'maxresdefault' => __( 'Maximum Resolution', 'mihdan-lite-youtube-embed' ),
				),
				'default' => 'auto',
			)
		);

		$this->wposa->add_field(
			'mlye_general',
			array(
				'id'      => 'player_size',
				'type'    => 'radio',
				'name'    => __( 'Player Size', 'mihdan-lite-youtube-embed' ),
				'options' => array(
					'16x9'     => __( 'Responsive (16:9 player)', 'mihdan-lite-youtube-embed' ),
					'9x16'     => __( 'Shorts (9:16 player)', 'mihdan-lite-youtube-embed' ),
					'420x236'  => __( '420x236 (Mini 16:9 player)', 'mihdan-lite-youtube-embed' ),
					'560x315'  => __( '560x315 (Smaller 16:9 player)', 'mihdan-lite-youtube-embed' ),
					'640x360'  => __( '640x360 (YouTube default for 16:9-ratio video)', 'mihdan-lite-youtube-embed' ),
					'853x480'  => __( '853x480 (Larger 16:9 player)', 'mihdan-lite-youtube-embed' ),
					'1280x720' => __( '1280x720 (Maxi 16:9 player)', 'mihdan-lite-youtube-embed' ),
					'4x3'      => __( 'Responsive (4:3 player)', 'mihdan-lite-youtube-embed' ),
					'420x315'  => __( '420x315 (Smaller 4:3 player)', 'mihdan-lite-youtube-embed' ),
					'480x360'  => __( '480x360 (Standard value, YouTube default for 4:3-ratio video)', 'mihdan-lite-youtube-embed' ),
					'640x480'  => __( '640x480 (Larger 4:3 player)', 'mihdan-lite-youtube-embed' ),
					'960x720'  => __( '960x720 (Maxi 4:3 player)', 'mihdan-lite-youtube-embed' ),
				),
				'default' => '16x9',
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_vk_video',
				'title' => __( 'VK Video', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_vk_video',
			array(
				'id'          => 'access_token',
				'type'        => 'text',
				'name'        => __( 'Access Token', 'mihdan-lite-youtube-embed' ),
				'placeholder' => 'vk1.a.i3cFnUkRpoWSlUq3l921Oqc5...',
				'help_tab'    => 'vk_access_token',
				'desc'        => __( 'Optional. A <strong>user access token</strong> (not the service key of an app) to fetch the real preview, title and duration of VK videos.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_rutube',
				'title' => __( 'RuTube', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_rutube',
			array(
				'id'       => 'rutube_notice',
				'help_tab' => 'rutube',
				'type'     => 'html',
				'name'     => __( 'How to embed', 'mihdan-lite-youtube-embed' ),
				'desc'     => __( 'RuTube needs no API key or settings — just paste a link to the video on its own line or into the "Embed" block.<br />Supported links:<br /><code>https://rutube.ru/video/{id}/</code><br /><code>https://rutube.ru/shorts/{id}/</code><br /><code>https://rutube.ru/live/video/{id}/</code><br /><code>https://rutube.ru/plst/{id}/</code> (playlist)<br />Player size, lazy load and microdata are configured on the "General" tab.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_dzen',
				'title' => __( 'Dzen', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_dzen',
			array(
				'id'       => 'dzen_notice',
				'type'     => 'html',
				'name'     => __( 'How to embed', 'mihdan-lite-youtube-embed' ),
				'help_tab' => 'dzen',
				'desc'     => __( 'Dzen needs no API key or settings, but only <strong>embed links</strong> are supported: <code>https://dzen.ru/embed/{id}</code>.<br />A regular link from the address bar (<code>dzen.ru/video/watch/…</code>) will not work — its ID differs from the player ID.<br />To get the embed link, open the video, click "Share" → "Embed" and copy the address from the <code>src="…"</code> attribute.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_kinescope',
				'title' => __( 'Kinescope', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_kinescope',
			array(
				'id'       => 'kinescope_notice',
				'type'     => 'html',
				'name'     => __( 'How to embed', 'mihdan-lite-youtube-embed' ),
				'help_tab' => 'kinescope',
				'desc'     => __( 'Kinescope needs no API key or settings — just paste a link to the video on its own line or into the "Embed" block.<br />Supported links:<br /><code>https://kinescope.io/{id}</code><br /><code>https://kinescope.io/embed/{id}</code><br />The video must be available for embedding (not restricted to specific domains that exclude your site).', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_tools',
				'title' => __( 'Tools', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_tools',
			array(
				'id'       => 'clear_cache',
				'help_tab' => 'cache',
				'type'     => 'checkbox',
				'name'     => __( 'Clear Cache', 'mihdan-lite-youtube-embed' ),
				'desc'     => __( 'Clear oEmbed cache for all posts.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_tools',
			[
				'id'   => 'delete_plugin_data',
				'type' => 'checkbox',
				'name' => __( 'Delete plugin data', 'mihdan-lite-youtube-embed' ),
				'desc' => __( 'Delete plugin data upon uninstall.', 'mihdan-lite-youtube-embed' ),
			]
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_contacts',
				'title' => __( 'Contacts', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_contacts',
			array(
				'id'   => 'description',
				'type' => 'html',
				'name' => __( 'Telegram', 'mihdan-lite-youtube-embed' ),
				'desc' => __( '🆘 Связаться со мной можно в телеграм <a href="https://t.me/+BMLrs_JudDg3Y2Zi" target="_blank">чате поддержки</a>.', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_contacts',
			array(
				'id'   => 'donate',
				'type' => 'html',
				'name' => __( 'Donate', 'mihdan-lite-youtube-embed' ),
				'desc' => __( '❤️ Помочь в развитии проекта можно на <a href="https://www.kobzarev.com/donate/" target="_blank">официальнос сайте</a>', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_section(
			array(
				'id'    => 'mlye_plugins',
				'title' => __( 'Plugins', 'mihdan-lite-youtube-embed' ),
				'desc'  => __( 'Другие плагины автора', 'mihdan-lite-youtube-embed' ),
			)
		);

		$this->wposa->add_field(
			'mlye_plugins',
			array(
				'id'   => 'plugins',
				'type' => 'html',
				'name' => '',
				'desc' => function () {
					$transient = Utils::get_plugin_slug() . '-plugins';
					$cached    = get_transient( $transient );

					if ( false !== $cached ) {
						return $cached;
					}

					ob_start();
					require_once ABSPATH . 'wp-admin/includes/class-wp-plugin-install-list-table.php';
					$_REQUEST['tab'] = Utils::get_plugin_slug();
					$table = new WP_Plugin_Install_List_Table();
					$table->prepare_items();

					$table->display();

					$content = ob_get_clean();
					set_transient( $transient, $content, 1 * DAY_IN_SECONDS );

					return $content;
				},
			)
		);
	}
}
