# ZuidWest Koppen

WordPress plugin that suggests headlines and summaries for posts in the block editor. It replaces the Mediahuis Summarizer plugin on zuidwestupdate.nl.

## How it works

In the block editor, posts get a "Headline suggestions" sidebar. Open it with the light bulb in the top toolbar, or from ⋮ → Panels. It has two buttons:

- Suggest headlines: five headlines. A click on one makes it the post title.
- Suggest summaries: three summaries. A click on one puts it in the excerpt field.

The plugin sends the title, the text and the region as they are in the editor, saved or not. A click only changes the field in the editor. It is saved with the post, or by an autosave.

The prompt asks for a place in every headline and summary; the plugin does not check it, so editors do. The place is the Yoast primary region if it is picked, otherwise the first picked region. Both come from the editor, saved or not. Without a region the model takes the place from the text, or picks the place in West-Brabant the news is most about.

The request goes through the WordPress AI Client to the provider set up under Settings → Connectors. The panel calls the `zw-koppen/suggest` ability through the Abilities API REST route. Anyone who can edit the post can use it.

## Settings

Settings → Headline suggestions, for administrators:

- Model: Automatic, or a model from the providers under Settings → Connectors. Automatic asks for Claude Sonnet 5.6, then `gpt-6.2-sol`. If the chosen model is no longer available, WordPress picks another one.
- Headline rules and summary rules: the style rules in the prompt, in Dutch. Empty a field to go back to the default rules.

## Requirements

- WordPress 7.2 or higher
- PHP 8.4 or higher
- An AI provider for text under Settings → Connectors, for example the OpenAI or Anthropic provider plugin with a key

## Installation

1. Download the latest release from [GitHub Releases](https://github.com/oszuidwest/zw-koppen/releases)
2. Upload the ZIP file via WordPress Admin → Plugins → Add New → Upload Plugin
3. Activate the plugin

When AI is switched off for the site (`wp_supports_ai`), the panel does not show.

## Development

```bash
composer install
composer quality   # PHPCS and PHPStan

npm ci
npm run env:start  # WordPress 7.2 with the OpenAI provider in wp-env
npm run env:composer
npm run test:php   # Integration tests
npm run pot        # Regenerate languages/zw-koppen.pot
```

Update `languages/zw-koppen-nl_NL.po` after `npm run pot`. The release workflow builds the `.mo` file.

## License

GPL-2.0-or-later
