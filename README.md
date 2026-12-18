# Polylang Re-translate

> **This repository is no longer updated.** Version 1.2.0 is the last release here. The plugin continues as [CircleOne Polylang-uudelleenkäännös](https://github.com/CircleOneFI/circleone-polylang-retranslate), which gets the new versions and updates itself from its GitHub releases.
>
> To move, install the new plugin and delete this one. There are no settings or stored data to move. The new plugin requires WordPress 7.2, PHP 8.4 and Polylang Pro 3.8.

A WordPress plugin that adds a "Re-translate" panel to the block editor, allowing you to re-translate existing translations using DeepL machine translation.

## Description

Polylang Re-translate extends Polylang Pro by providing a convenient way to update existing translations with fresh machine translations. Instead of manually copying content and using the translation button for new posts, you can now re-translate any existing translation directly from the source post's editor.

This is particularly useful when:
- Source content has been significantly updated
- You want to refresh translations with improved DeepL models
- You need to bulk-update translations after content revisions

## Requirements

- WordPress 6.2 or higher
- PHP 7.2 or higher
- [Polylang Pro](https://polylang.pro/) 3.8 or higher
- Machine Translation enabled in Polylang Pro settings
- Active DeepL API key configured in Polylang Pro

## Installation

1. Download the plugin files
2. Upload the `polylang-retranslate` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Ensure Polylang Pro is active with Machine Translation enabled

## Usage

1. Open any post in the **default language** using the block editor and save your changes
2. Look for the **"Re-translate"** panel in the Document Settings sidebar (right side)
3. You'll see a list of existing translations for the current post
4. Click **"Re-translate"** next to any language to update that translation
5. Confirm the action when prompted (this will overwrite the existing translation)
6. The translation will be updated using DeepL

### Important Notes

- The Re-translate panel **only appears** when editing posts in the default language
- Only **existing translations** can be re-translated (use Polylang Pro's standard flow for new translations)
- Re-translating will **overwrite** the current translation content: its title, excerpt and content
- The translation post's status (draft, published, etc.) is preserved
- **Only the post itself** is re-translated. The categories, tags, images, synced patterns and navigation menus the post links to are not sent to be translated, and their translations are not changed
- The translation is made from the **saved version** of the post. While the editor has unsaved changes, the buttons are disabled
- If the translation is synchronized with the source post in Polylang, Polylang ends the synchronization when the translation is replaced

## Features

- **Block Editor Integration**: Native sidebar panel in Gutenberg
- **Re-translate All**: Bulk re-translate all languages with one click (sequential with a 1 second delay)
- **Per-Language Control**: Re-translate individual languages independently
- **Quick Edit Links**: Open translation editor directly in a new tab
- **Status Feedback**: Visual indicators for loading, success, and error states
- **Confirmation Dialog**: Prevents accidental overwrites
- **Permission Checks**: Respects WordPress capabilities (edit_post)
- **Post Type Support**: Only works with Polylang-enabled post types
- **Debug Logging**: Optional logging for troubleshooting (when WP_DEBUG is enabled)
- **Translations**: Finnish language support included

## Screenshot

The Re-translate panel in the block editor sidebar:

![Re-translate Panel](assets/screenshot.png)

## REST API

The plugin registers a REST API endpoint for the translation functionality:

Both routes are in the namespace `pll-retranslate/v1` and require a logged-in user who may edit the source post.

### List the translations

```
GET /wp-json/pll-retranslate/v1/translations?source_post_id=42
```

Returns the translations of the post that the user may edit. The list is empty when the post is not in the default language.

```json
{
  "translations": [
    {
      "lang": "en",
      "name": "English",
      "post_id": 43,
      "title": "Translated Post Title",
      "edit_url": "https://example.com/wp-admin/post.php?post=43&action=edit"
    }
  ]
}
```

### Re-translate

```
POST /wp-json/pll-retranslate/v1/translate
```

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `source_post_id` | integer | Yes | The ID of the source post to translate from |
| `target_language` | string | Yes | The target language slug (e.g., "en", "sv") |

**Success (200):**
```json
{
  "success": true,
  "post_id": 43,
  "post_title": "Translated Post Title"
}
```

**Error (4xx/5xx):**
```json
{
  "code": "error_code",
  "message": "Error description",
  "data": {
    "status": 400
  }
}
```

### Error Codes

| Code | Status | Description |
|------|--------|-------------|
| `rest_forbidden` | 403 | User lacks permission to edit the source post or the translation |
| `invalid_post_type` | 400 | Post type doesn't support translations |
| `not_default_language` | 400 | Source post is not in the default language |
| `invalid_language` | 400 | Target language is not configured, or is the default language |
| `no_translation` | 404 | No existing translation found |
| `translation_failed` | 500 | Machine translation or saving failed. The message carries Polylang's error |

## Debug Logging

When `WP_DEBUG` is enabled, the plugin logs translation operations to `wp-content/debug.log`:

```
[Polylang Re-translate] Re-translation started: user #1, source post #42 ("Post Title") -> en (target post #43)
[Polylang Re-translate] Re-translation completed: post #42 -> en (post #43) by user #1
```

To enable debug logging, add to `wp-config.php`:

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
```

## Security

The plugin implements several security measures:

- **Capability Checks**: Users must have `edit_post` capability for both source and target posts
- **Nonce Verification**: Handled automatically by WordPress REST API
- **Input Sanitization**: All inputs are sanitized (`absint`, `sanitize_key`)
- **Post Type Validation**: Only Polylang-enabled post types can be translated
- **ABSPATH Check**: Direct file access is prevented

## Hooks & Filters

The plugin currently does not provide custom hooks or filters. It integrates with Polylang Pro's existing infrastructure:

- Uses `pll_init` action for initialization
- Leverages Polylang Pro's `Machine_Translation\Processor` for translations
- Respects Polylang's post type translation settings

## Changelog

### 1.2.0
- Only the post itself is translated again. Until now the categories, tags, images, synced patterns and navigation menus the post links to were translated again as well, which overwrote their translations.
- The buttons are disabled while the editor has unsaved changes, because the translation is made from the saved version of the post.
- Works with Polylang Pro 3.9. The panel now reads the translations from the plugin's own REST route: Polylang no longer gives the editor the field the panel used, so the panel was not shown.
- A successful translation is no longer reported as failed with Polylang Pro 3.9, which returns the number of characters DeepL billed with the result.
- Only a post in the default language can be translated again, through the REST API as well.
- The link to a translation works when WordPress is installed in a subfolder.
- "All translations updated" is shown only when every language succeeded.
- The panel script is loaded only in the editor of a post type Polylang translates.
- No deprecation notice on PHP 8.6: the class constant `REST_Endpoint::NAMESPACE` is now `REST_NAMESPACE`.
- Requires Polylang Pro 3.8 or newer.
- This is the last release in this repository. The plugin continues at https://github.com/CircleOneFI/circleone-polylang-retranslate.

### 1.1.1
- Keep plugin name in English across all translations
- Exclude assets folder from release zip

### 1.1.0
- Add "Re-translate All" button for bulk translation
- Add external link icon to open translation editor in new tab
- Sequential translation with 1 second delay to avoid API rate limits
- Progress indicator for bulk translations

### 1.0.1
- Add Finnish translations
- Improve dependency notice with Polylang Pro link
- Fix translation loading for JavaScript strings

### 1.0.0
- Initial release
- Block editor Re-translate panel
- REST API endpoint for translations
- Debug logging support
- Security hardening (capability checks, input sanitization)
- Performance optimization (query caching)

## Development

### File Structure

```
polylang-retranslate/
├── polylang-retranslate.php    # Main plugin file
├── includes/
│   ├── class-linked-items.php  # Keeps linked content out of a re-translation
│   └── class-rest-endpoint.php # REST API endpoints
├── js/
│   └── retranslate-panel.js    # Block editor panel
├── languages/                   # Translation files
├── tests/                       # Tests: php tests/run.php, node tests/panel.test.js
├── assets/
│   └── screenshot.png          # Plugin screenshot
└── README.md                    # This file
```

### Coding Standards

This plugin follows:
- WordPress Coding Standards
- Polylang Pro conventions (namespaces, PHPDoc with `@since` tags)
- PSR-4 autoloading compatible structure

### Namespace

```php
WP_Syntex\Polylang_Retranslate
```

## Support

For issues and feature requests, please visit the [GitHub repository](https://github.com/teemujonkkari/polylang-retranslate/issues).

## License

GPL-3.0-or-later

This plugin is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

## Credits

- **Author**: [Teemu Jonkkari](https://github.com/teemujonkkari)
- **Repository**: [github.com/teemujonkkari/polylang-retranslate](https://github.com/teemujonkkari/polylang-retranslate)
- **Powered by**: [Polylang Pro](https://polylang.pro/) and [DeepL](https://www.deepl.com/)
