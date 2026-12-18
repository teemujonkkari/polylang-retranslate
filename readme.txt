=== Polylang Re-translate ===
Contributors: teemujonkkari
Tags: polylang, translation, deepl, multilingual, machine-translation
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.2
Stable tag: 1.2.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Re-translate existing translations using DeepL directly from the block editor. Requires Polylang Pro 3.8 or newer with Machine Translation enabled.

== Description ==

**This plugin is no longer updated.** Version 1.2.0 is the last release. The plugin continues as CircleOne Polylang-uudelleenkäännös at https://github.com/CircleOneFI/circleone-polylang-retranslate, which gets the new versions and updates itself from its GitHub releases. To move, install the new plugin and delete this one: there are no settings or stored data to move. The new plugin requires WordPress 7.2, PHP 8.4 and Polylang Pro 3.8.

Polylang Re-translate extends Polylang Pro by adding a "Re-translate" panel to the block editor sidebar. This allows you to update existing translations with fresh machine translations without leaving the editor.

**Use Cases:**

* Source content has been significantly updated
* You want to refresh translations with improved DeepL models
* You need to bulk-update translations after content revisions

**Features:**

* **Re-translate All** - Bulk re-translate all languages with one click
* **Block Editor Integration** - Native sidebar panel in Gutenberg
* **Per-Language Control** - Re-translate individual languages independently
* **Quick Edit Links** - Open translation editor directly in a new tab
* **Status Feedback** - Visual indicators for loading, success, and error states
* **Confirmation Dialog** - Prevents accidental overwrites
* **Permission Checks** - Respects WordPress capabilities
* **Debug Logging** - Optional logging when WP_DEBUG is enabled
* **Translations** - Finnish language support included

**Requirements:**

* Polylang Pro 3.8 or higher
* Machine Translation enabled in Polylang Pro settings
* Active DeepL API key configured in Polylang Pro

== Installation ==

1. Upload the `polylang-retranslate` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Ensure Polylang Pro is active with Machine Translation enabled
4. Open any post in the default language to see the Re-translate panel

== Frequently Asked Questions ==

= Why don't I see the Re-translate panel? =

The panel only appears when:
* You are editing a post in the default language
* The post has existing translations
* Polylang Pro is active with Machine Translation enabled

= Why are the buttons disabled? =

The editor has unsaved changes. The translation is made from the saved version of the post, so save first.

= Will this overwrite my existing translations? =

Yes, for the post itself. Re-translating will replace the title, excerpt and content of the translation with a fresh machine translation. A confirmation dialog prevents accidental overwrites. The categories, tags, images, synced patterns and navigation menus the post links to keep their translations.

= Does this work with all post types? =

It works with any post type that has translation support enabled in Polylang settings.

== Changelog ==

= 1.2.0 =
* Only the post itself is translated again. Until now the categories, tags, images, synced patterns and navigation menus the post links to were translated again as well, which overwrote their translations.
* The buttons are disabled while the editor has unsaved changes, because the translation is made from the saved version of the post.
* Works with Polylang Pro 3.9. The panel now reads the translations from the plugin's own REST route: Polylang no longer gives the editor the field the panel used, so the panel was not shown.
* A successful translation is no longer reported as failed with Polylang Pro 3.9, which returns the number of characters DeepL billed with the result.
* Only a post in the default language can be translated again, through the REST API as well.
* The link to a translation works when WordPress is installed in a subfolder.
* "All translations updated" is shown only when every language succeeded.
* The panel script is loaded only in the editor of a post type Polylang translates.
* No deprecation notice on PHP 8.6: the class constant `REST_Endpoint::NAMESPACE` is now `REST_NAMESPACE`.
* Requires Polylang Pro 3.8 or newer.
* This is the last release in this repository. The plugin continues at https://github.com/CircleOneFI/circleone-polylang-retranslate.

= 1.1.1 =
* Keep plugin name in English across all translations
* Exclude assets folder from release zip

= 1.1.0 =
* Add "Re-translate All" button for bulk translation
* Add external link icon to open translation editor in new tab
* Sequential translation with 1 second delay to avoid API rate limits
* Progress indicator for bulk translations

= 1.0.1 =
* Add Finnish translations
* Improve dependency notice with Polylang Pro link
* Fix translation loading for JavaScript strings

= 1.0.0 =
* Initial release
* Block editor Re-translate panel
* REST API endpoint for translations
* Debug logging support
* Security hardening (capability checks, input sanitization)
* Performance optimization (query caching)

== Upgrade Notice ==

= 1.1.0 =
New feature: Re-translate all languages at once with the new bulk translation button.

= 1.0.0 =
Initial release.
