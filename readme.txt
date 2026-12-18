=== Lite Video Embed ===
Contributors: mihdan
Tags: youtube, vk, rutube, dzen, kinescope
Requires at least: 5.0
Tested up to: 7.1
Stable tag: 1.10.0
Requires PHP: 7.4
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://www.kobzarev.com/donate/

A faster YouTube/RuTube/VK/Dzen/Kinescope embed.

== Description ==

A faster YouTube/RuTube/VK/Dzen/Kinescope embed. Renders faster than a sneeze.

Provide videos with a supercharged focus on visual performance. This custom element renders just like the real thing but approximately 224X faster.

### ✅ Supported video services ###
Paste a link on its own line in a post (or into the "Embed" block) — no shortcodes needed.

- **YouTube** — videos, Shorts and playlists (`youtube.com/watch?v=…`, `youtu.be/…`, `youtube.com/shorts/…`). An API key is optional.
- **RuTube** — videos, Shorts, live streams and playlists (`rutube.ru/video/…`, `rutube.ru/shorts/…`, `rutube.ru/live/video/…`, `rutube.ru/plst/…`). No key needed.
- **VK Video** — videos and clips (`vkvideo.ru/video-…`, `vk.com/video-…`, `vkvideo.ru/clip-…`). An access token is optional.
- **Dzen** — embed links only (`dzen.ru/embed/…`, see FAQ). No key needed.
- **Kinescope** — `kinescope.io/{id}` and `kinescope.io/embed/{id}`. No key needed.

### ⏳ Coming soon ###
- Odnoklassniki
- Vimeo
- TikTok

### ⛑️ Documentation and support

If you have some questions or suggestions, welcome to our [support forum](https://wordpress.org/support/plugin/mihdan-lite-youtube-embed/).

### 💙 Love Lite Video Embed?
If the plugin was useful, rate it with a [5 star rating](https://wordpress.org/support/plugin/mihdan-lite-youtube-embed/reviews/) and write a few nice words.

### 🏳️ Translations
- [Russian](https://translate.wordpress.org/locale/ru/default/wp-plugins/mihdan-lite-youtube-embed/) – (ru_RU)

Can you help with plugin translation? Please feel free to contribute!

### 🧪 Quality
The plugin's code is covered by an automated PHPUnit test suite and checked with PHPCS/Psalm on every change.

== Installation ==

1. Install the plugin through the "Plugins → Add New" screen in WordPress, or upload the plugin files to the `/wp-content/plugins/mihdan-lite-youtube-embed` directory.
2. Activate the plugin through the "Plugins" screen.
3. Paste a YouTube, RuTube, VK Video, Dzen or Kinescope link on its own line in a post (or into the "Embed" block) — the plugin replaces it with a lightweight player. No keys are required for this.
4. Optionally, open "Settings → Lite Video Embed" to adjust the player size, lazy load and microdata ("General" tab) and to add API keys for richer video data:
   * YouTube — an API key from [Google Cloud Console](https://console.cloud.google.com/apis/library/youtube.googleapis.com) with the "YouTube Data API v3" enabled.
   * VK Video — a user access token (see FAQ).
   * RuTube, Dzen, Kinescope — no key needed.

== Frequently Asked Questions ==

= Do I need an API key? =

No. Videos from all services are embedded without any keys. Keys only let the plugin fetch richer data (preview image, title, description, duration) for YouTube and VK.

= Which key do I need for VK Video? =

A user access token — the service key of a VK app does not work for the `video.get` method. You can get one at [vkhost.github.io](https://vkhost.github.io/): choose an app, grant the `video` and `offline` permissions (so the token does not expire) and copy the `access_token` value from the address bar into the "VK Video" tab. A YouTube key is not needed for VK.

Without a token VK videos are still embedded, but the preview image and title are taken from the post (its featured image and title).

= How do I embed a RuTube video? =

Paste a link on its own line or into the "Embed" block. Supported links:

* `https://rutube.ru/video/{id}/`
* `https://rutube.ru/shorts/{id}/`
* `https://rutube.ru/live/video/{id}/`
* `https://rutube.ru/plst/{id}/` (playlist)

= How do I embed a Dzen video? =

Only embed links are supported: `https://dzen.ru/embed/{id}`. A regular link from the address bar (`dzen.ru/video/watch/…`) will not work — Dzen has no oEmbed and its ID differs from the player ID.

To get the embed link, open the video, click "Share" → "Embed" and copy the address from the `src="…"` attribute of the iframe code. Paste it on its own line or into the "Embed" block.

= How do I embed a Kinescope video? =

Paste a link on its own line or into the "Embed" block. Supported links:

* `https://kinescope.io/{id}`
* `https://kinescope.io/embed/{id}`

If the video is restricted to specific domains in Kinescope, add your site to the allowed list.

= Which VK links are supported? =

* `https://vkvideo.ru/video-{owner}_{id}`
* `https://vk.com/video-{owner}_{id}`
* `https://vkvideo.ru/clip-{owner}_{id}`

= I changed the settings, but the video looks the same =

WordPress caches embeds. Open the "Tools" tab in the plugin settings, check "Clear Cache" and save.

== Changelog ==

= 1.10.0 (18.12.2026) =
* Added Dzen video embeds (`dzen.ru/embed/…` links)
* Added Kinescope video embeds (`kinescope.io/{id}` and `kinescope.io/embed/{id}` links)
* Settings are split into tabs: "General" (applies to all services), "YouTube", "VK Video", "RuTube", "Dzen" and "Kinescope"; existing YouTube settings are migrated automatically
* Added contextual help: click «?» next to a setting to open step-by-step instructions (YouTube API key, VK access token, supported links, clearing the cache)
* Video data for Dzen and Kinescope is cached for a day; "Clear Cache" resets it
* Fixed RuTube and VK links not being embedded at all since 1.9.2: their handlers were registered too late on the `init` hook
* Fixed a PHP warning and a missing script in the block editor when creating or editing a post
* Fixed VK videos without a preview: the preview is now taken from the current VK API response
* Fixed a broken player for VK videos restricted by their owner and for VK videos embedded without an access token
* Fixed the VK Video settings: the access token description pointed to Google and mentioned the YouTube API
* No broken image is shown when a video has no preview
* Added installation steps and FAQ about API keys and supported links to the readme

= 1.9.4 (06.10.2026) =
* Fixed YouTube playlist embeds never refreshing on the frontend: WordPress ignored the 1-hour cache TTL there, so playlists are now re-fetched once their cache is older than an hour

= 1.9.3 (31.08.2026) =
* Fixed a low-resolution thumbnail (hqdefault) on YouTube playlist embeds by resolving the playlist's first video and applying the same auto-quality preview lookup used for single videos
* Playlist embeds are now cached for 1 hour instead of 24, so a newly added video shows up sooner

= 1.9.2 (29.08.2026) =
* Fixed a broken preview when embedding a YouTube playlist link
* The playlist preview now shows the title of its default video instead of the playlist's own title
* Fixed a fatal error when the video description is empty and no fallback description is set in plugin settings
* Fixed the responsive (16:9 etc.) preview image always loading a low-resolution thumbnail on wide containers by making the `sizes` attribute match the actual player width
* Fixed a "Translation loading was triggered too early" notice on WordPress 6.7+ by deferring plugin setup to the `init` hook

= 1.9.1 (26.08.2026) =
* Fixed the "Other plugins by the author" tab showing the wrong plugin list
* Fixed the plugin cards on that tab not laying out in a grid

= 1.9.0 (26.08.2026) =
* Added ability to embed VK videos
* Added support for the new vkvideo.ru domain and VK clips
* Added support for RuTube Shorts, live streams and playlists
* Fixed invalid video duration in schema.org markup for YouTube, RuTube and VK videos
* Removed a non-functional placeholder Gutenberg block

= 1.8.0 (02.05.2024) =
* Latte package has been removed
* Fixed RuTube player display error
* Fixed an error of displaying player in block editor

= 1.7.3 (30.11.2023) =
* Added integration with the Clearfy plugin from Creative Motion

= 1.7.2 (28.11.2023) =
* Added setting to clean up the database when the plugin is uninstalled
* Fixed a fatal error occurring when deleting the cache

= 1.7.1 (17.11.2023) =
* Fixed the hook `mlye/youtube/render`

= 1.7.0 (16.11.2023) =
* Added ability to embed RuTube videos
* Added support for WordPress 6.2 +
* Added the hook `mlye/youtube/render`
* Updated RegEx for iframe support

= 1.6.11 (17.01.2023) =
* Added support for YouTube Shorts (9:16)

= 1.6.10 (07.11.2022) =
* Added support for WordPress 6.1 +
* Added ability to hide related videos

= 1.6.9 (06.08.2022) =
* Added support for WordPress 6.0 +
* Added ability to automatically insert the name of the video in the description, if the YouTube API is not connected.

= 1.6.8 (06.12.2021) =
* Added support for PHP8
* Updated RegEx for iframe support

= 1.6.7 (06.12.2021) =
* Fixed bug with support YouTube iframe

= 1.6.6 (25.10.2021) =
* Fixed bug with muted video on mobile devices

= 1.6.5 (19.08.2021) =
* Added default margin for the player

= 1.6.4 (20.03.2021) =
* Added support for True Image & Lazy Load
* Added the ability to pass parameters to the YouTube player
* Fixed bug with duplicate Lozad library
* Fixed bug with a prev/next page embedding in Gutenberg Editor

= 1.6.3 (07.03.2021) =
* Fixed bug with a responsive video cover

= 1.6.2 (05.03.2021) =
* Added support for WPShop themes
* Wrapped player with a custom tag to prevent many bugs

= 1.6.1 (16.02.2021) =
* Remove OceanWP wrapper for YouTube videos.
* Fixed bug with `[embed]` shortcode
* Fixed bug with `wpautop`

= 1.6.0 (02.02.2021) =
* Added support for iframe version of YouTube embed
* Added support for Elementor page builder
* Added video title if no API key is specified
* Added option for setting HTTP requests timeout
* Added video title on the frontend
* Fixed bug with preview metadata
* Fixed bug with preview lazy load
* Fixed bug with preview position

= 1.5.3 (01.02.2021) =
* Added support for WordPress 5.6

= 1.5.2 (02.11.2020) =
* Added settings for auto get max preview size
* Fixed bugs with microdata

= 1.5.1 (29.10.2020) =
* Fixed notices

= 1.5.0 (28.10.2020) =
* Added lozad.js for Lazy Load support
* Added minify version of assets
* Fixed bugs

= 1.4.8 (21.10.2020) =
* Clear cache on plugin uninstall

= 1.4.7 (01.08.2020) =
* Added support for Gutenberg
* Code refactoring
* WPCS & PHPDoc

= 1.4.6 (31.07.2020) =
* Added support for short link
* Added support for embedUrl
* Added setting for default video description
* Added validation API key

= 1.4.5 (31.07.2020) =
* Fixed bug with microdata

= 1.4.4 (22.07.2020) =
* Fixed bugs
* Added OceanWP theme support
* Added responsive sizes to player
* Added microdata for video from API

= 1.4.3 (22.07.2020) =
* Fixed bugs
* Added support for player size
* Clear embed cache on plugin update

= 1.4 (21.07.2020) =
* Fixed bugs
* Added video duration support

= 1.3 (24.06.2020) =
* Fixed bugs
* Flush oEmbed cache on plugin activate/deactivate
* Flush oEmbed cache on plugin settings page