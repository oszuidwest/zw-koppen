# ZuidWest Koppen

WordPress plugin that suggests headlines and summaries for posts in the block editor. It replaces the Mediahuis Summarizer plugin on zuidwestupdate.nl.

## How it works

Open a post and click the light bulb in the top toolbar, or open it from the three-dot menu under Panels. The sidebar has a panel for headlines and one for summaries, each with a button. You get up to five headlines or three summaries. Pick one and it becomes the title or the excerpt. It is saved with the post.

The plugin sends the title, the text and the regions as they are in the editor, so unsaved changes count. The model gets at most 12,000 characters of text.

The prompt asks for a place in every headline and summary. It uses the Yoast primary region, or else the first picked region. Without a region the model takes a place from the text, or the place in West-Brabant the news is most about. The plugin does not check the answer, so read it before you use it.

Anyone who can edit the post can use the sidebar. It only shows on posts, and not when AI is switched off for the site (`wp_supports_ai`).

## Settings

Administrators can pick a model under Settings > Headline suggestions. Automatic asks for `claude-sonnet-5-6` and then `gpt-6.2-sol`. A model you pick yourself is tried first, with those two behind it.

The same page can keep the light bulb in the toolbar for everyone, so editors can no longer unpin it. A change applies the next time an editor opens a post. It also has the style rules for headlines and summaries, in Dutch. The plugin ships plain default rules. Empty a field and save to get them back. Deleting the plugin removes these settings, unless you tick the box on the same page to keep them.

## Requirements

- WordPress 7.2 or higher
- PHP 8.4 or higher
- An AI provider under Settings > Connectors with a text model that can answer in JSON, for example the OpenAI or Anthropic provider plugin with a key

## Installation

1. Download the latest release from [GitHub Releases](https://github.com/oszuidwest/zw-koppen/releases)
2. Upload the ZIP file via WordPress Admin > Plugins > Add New > Upload Plugin
3. Activate the plugin

## Development

```bash
composer install
composer quality   # PHPCS and PHPStan

npm ci
npm run env:start  # WordPress 7.2 with the OpenAI provider, on port 8893
npm run env:composer
npm run test:php   # Integration tests, with the OpenAI API faked
npm run pot        # Regenerate languages/zw-koppen.pot
```

The sidebar is `assets/editor.js`, plain JavaScript without a build step. It runs the `zw-koppen/suggest` ability through the Abilities API.

Update `languages/zw-koppen-nl_NL.po` after `npm run pot`. The release workflow builds the `.mo` file.

## License

GPL-2.0-or-later
