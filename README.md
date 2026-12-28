# Icon Manager for Craft CMS

[![Latest Version](https://img.shields.io/packagist/v/lindemannrock/craft-icon-manager.svg)](https://packagist.org/packages/lindemannrock/craft-icon-manager)
[![Craft CMS](https://img.shields.io/badge/Craft%20CMS-5.12.7+-orange.svg)](https://craftcms.com/)
[![PHP](https://img.shields.io/badge/PHP-8.3+-blue.svg)](https://php.net/)
[![Logging Library](https://img.shields.io/badge/Logging%20Library-5.21.4+-green.svg)](https://github.com/LindemannRock/craft-logging-library)
[![License](https://img.shields.io/packagist/l/lindemannrock/craft-icon-manager.svg)](LICENSE.md)

Let editors find and select icons for their content, then render those selections in Twig. Icon Manager supports local SVG folders, SVGs in Craft asset volumes, sprites, Font Awesome, Material Icons, and custom icon fonts.

## License

This is a commercial plugin licensed under the [Craft License](https://craftcms.github.io/license/). It will be available on the [Craft Plugin Store](https://plugins.craftcms.com) soon. See [LICENSE.md](LICENSE.md) for details.

## ⚠️ Pre-Release

This plugin is in active development and not yet available on the Craft Plugin Store. Features and APIs may change before the initial public release.

## Table of Contents

- [Quick Start](#quick-start)
- [Features](#features)
- [Development Status](#development-status)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage and GraphQL](#usage)
- [Icon Metadata](#icon-metadata)
- [Security](#security)
- [Field Settings](#field-settings)
- [Caching](#caching)
- [Environment-Specific Paths](#environment-specific-paths)
- [SVGO Command](#svgo-command)
- [Missing Icon Handling](#missing-icon-handling)
- [Performance Tips](#performance-tips)
- [Logging](#logging)
- [Permissions](#permissions)
- [Troubleshooting](#troubleshooting)
- [Examples](#examples)
- [Support](#support)
- [License](#license-1)

## Quick Start

Create an icon set, add a field, and render your first icon:

**1. Prepare your project**

Complete [Installation](#installation), place your SVG files in the configured
[Icon Sets Path](#plugin-settings), and confirm that SVG Folder is enabled under
**Icon Manager → Settings → Icon Types**.

**2. Create your first icon set**

- Go to **Icon Manager → Icon Sets** in the Control Panel
- Click **"New Icon Set"**
- Choose **"SVG Folder"** as the type
- Select a folder inside your configured icon path (default: `@root/icons`)
- Save the icon set

**3. Add an icon field to your section**

- Go to **Settings → Fields**
- Create a new **"Icon Manager"** field
- Add it to your entry type
- Start selecting icons in your entries!

**That's it!** Icons are now available in your templates via `{{ entry.iconField.render() }}`.

See [Usage](#usage) below for template examples and advanced features.

## Features

- **Multiple Icon Formats**: Support for SVG files, SVG sprites, Font Awesome, Material Icons, and custom web fonts
- **Intuitive Interface**: Searchable icon picker with preview, tabs/dropdown for multiple sets
- **Craft Asset Sources**: Select or create folders in a Craft asset volume and read their SVG assets alongside local file sets
- **Searchable Set Preview**: Browse a set by icon name, label or keyword, see matching counts, and adjust preview size
- **Flexible Configuration**: Configure icon sets and field settings (size, labels, search)
- **Performance Optimized**: Durable file or portable Craft application caching for fast icon loading
- **Security**: SVG sanitization to prevent XSS attacks
- **Twig Integration**: Easy icon rendering in templates with automatic HTML safety
- **GraphQL Support**: Icon fields expose structured icon data in Craft GraphQL schemas

## Development Status

⚠️ **Beta Features** - The following features are currently in testing and finalization:

- **SVG Sprite support** - Basic functionality implemented, advanced features pending
- **Material Icons** - Core integration complete, variable fonts being refined
- **Font Awesome** - Free icons working, Pro/Kit support in development
- **Web Font** - Custom icon font support (TTF, WOFF, OTF) with glyph extraction

SVG folder sets can read local files or existing Craft assets. Upload files through Craft’s Assets area; direct uploads within Icon Manager and complete Font Awesome Kits/Pro management are not yet available.

Choose **Norwegian Bokmål** as your Craft account language. For custom wording, use `translations/nb/icon-manager.php`. Sites using `nb-NO` fall back to `nb`. Existing `no` and `no-NO` sites keep their `no` overrides. Nynorsk (`nn`) is separate.

## Requirements

- Craft CMS 5.12.7 or greater
- PHP 8.3 or greater
- [LindemannRock Base](https://github.com/LindemannRock/craft-plugin-base) 5.44.0+
- [Logging Library](https://github.com/LindemannRock/craft-logging-library) 5.21.4+ (required by Composer; install in Craft to enable log viewing)

## Installation

### Via Composer

```bash
cd /path/to/project
```

```bash
composer require lindemannrock/craft-icon-manager && php craft plugin/install icon-manager
```

### Using DDEV

```bash
cd /path/to/project
```

```bash
ddev composer require lindemannrock/craft-icon-manager && ddev craft plugin/install icon-manager
```

### Via Control Panel

After Composer has downloaded the package, go to **Settings → Plugins → Icon Manager → Install**.

Logging Library is required by Composer. Install or activate it in Craft to enable log viewing.

Use **Settings → Plugins → Logging Library → Install**, or run:

```bash
php craft plugin/install logging-library
```

For DDEV:

```bash
ddev craft plugin/install logging-library
```

### Updating an Existing Installation

After deploying this update, run Icon Manager’s pending migration from your
Craft project directory:

```bash
php craft migrate/up --plugin=icon-manager
```

With DDEV:

```bash
ddev craft migrate/up --plugin=icon-manager
```

Schema **1.0.1** adds the optional asset-folder setting and removes the 45 unused
optimization, scan and backup settings columns. Existing local SVG folder sets,
asset-folder selections and icon data are preserved. The migration also handles
installations where the new column was already added or old columns were
already removed. No manual SQL cleanup is needed.

Keep a database backup before upgrading: removed settings values cannot be
recovered by reversing the migration. Existing backup files remain on disk;
the migration does not delete them.

## Configuration

### Plugin Settings

Open **Icon Manager → Settings** to configure the plugin. A `config/icon-manager.php` file can override these values for each environment.

1. **Icon Sets Path**: Set the path to your icon files (default: `@root/icons`)
2. **Cache Settings**: Configure caching for better performance
3. **Interface**: Set the icon-set list page size and date/time formatting
4. **Icon Types**: Enable/disable different icon set types

### Config File

Create a `config/icon-manager.php` file to override default settings:

```bash
cp vendor/lindemannrock/craft-icon-manager/src/config.php config/icon-manager.php
```

```php
<?php

return [
    // Global settings
    '*' => [
        // Plugin display name
        'pluginName' => 'Icon Manager',

        // Default icons path
        'iconSetsPath' => '@root/src/icons',

        // Icon types to enable
        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => true,
            'font-awesome' => false,
            'material-icons' => false,
            'web-font' => false,
        ],

    ],

    // Dev environment settings
    'dev' => [
        // Use source icons in dev
        'iconSetsPath' => '@root/src/icons',

        // Cache settings for dev
        'cacheStorageMethod' => 'file',
        'enableCache' => true,
        'cacheDuration' => 3600, // 1 hour

        // Detailed logging for development
        'logLevel' => 'debug',

        // Allow all icon types for testing
        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => true,
            'font-awesome' => true,
            'material-icons' => true,
            'web-font' => true,
        ],
    ],

    // Staging environment settings
    'staging' => [
        // Production-ready icons path
        'iconSetsPath' => '@webroot/dist/assets/icons',

        // Optimize for staging
        'enableCache' => true,
        'cacheDuration' => 86400, // 1 day
    ],

    // Production environment settings
    'production' => [
        // Production icons path
        'iconSetsPath' => '@webroot/dist/assets/icons',

        // Optimize for production
        'cacheStorageMethod' => 'craft',  // Use Craft's configured application cache
        'enableCache' => true,
        'cacheDuration' => 604800, // 7 days

        // Minimal logging for production
        'logLevel' => 'warning',

        // Only stable icon types in production
        'enabledIconTypes' => [
            'svg-folder' => true,
            'svg-sprite' => false, // Beta
            'font-awesome' => false, // Beta
            'material-icons' => false, // Beta
            'web-font' => false, // Beta
        ],
    ],
];
```

Settings defined in the config file will override CP settings and show a warning message in the settings UI.

`enabledIconTypes` replaces the whole map: types omitted from a configured map
are disabled. All five switches under **Settings → Icon Types** show the effective
values and are locked while this map is configured. Edit the config file to change
them, or remove the map to manage the types in the Control Panel.

The options below cover the plugin settings. Copy the shipped `src/config.php` file when starting a project configuration.

#### Available Configuration Options

- **pluginName** - Customize the plugin display name in navigation and settings
- **iconSetsPath** - Path to icon files (supports `@root`, `@storage`, `@webroot`, absolute paths inside those roots, and environment variables that resolve inside those roots)
- **iconSetsVolumeUid** - Optional Craft volume UID used when creating asset-based SVG sets
- **iconSetsFolderUid** - Optional main folder UID within that volume; `null` uses its root
- **cacheStorageMethod** - Choose `file` (default), `craft`, or the compatible `redis` token; see [Caching](#caching)
- **enableCache** - Whether to cache icon data for better performance
- **cacheDuration** - How long to cache icon data, in seconds (60–604800; default: 86400)
- **itemsPerPage** - Number of icon sets per page in CP index (10-500, default: 100)
- **enabledIconTypes** - Enable/disable specific icon set types
- **logLevel** - Logging verbosity: error, warning, info, or debug

#### Interface Date and Time Settings

Under **Icon Manager → Settings → Interface**, leave date/time settings at their
inherited values to follow LindemannRock Base. Override them here only when Icon
Manager should display dates differently. Config-file values take precedence
over saved CP values; unset values inherit Base configuration and its defaults.

| Config key | Values |
|---|---|
| `timeFormat` | `12` or `24` |
| `monthFormat` | `numeric`, `short`, or `long` |
| `dateOrder` | `dmy`, `mdy`, or `ymd` |
| `dateSeparator` | `/`, `-`, or `.` |
| `showSeconds` | `true` or `false` |

Use `null` to inherit rather than specifying an override.

### Creating Icon Sets

1. Navigate to Icon Manager → Icon Sets in the CP
2. Click "New Icon Set"
3. Choose the type and configure settings:

After saving a set, open the **Preview** tab to browse its icons. Search by name,
label or metadata keyword, clear the search to return to the whole set, and use
the size selector to inspect small details. The field picker searches across the
sets allowed by that field; clearing its search restores the selected set.

#### SVG Folder

- Choose **Local Files** for a folder under your Icon Sets Path, or **Asset Volume** for indexed SVG assets in Craft
- Optionally include subfolders
- Local files support `metadata.json` for keywords; asset sources use asset titles and filenames
- Works great with icon libraries like:
  - [Lucide](https://lucide.dev/)
  - [Heroicons](https://heroicons.com/)
  - [Tabler Icons](https://tabler-icons.io/)
  - Any other SVG icon library

#### SVGs from a Craft Asset Volume

Local file sets and asset-based sets can be used together. General settings define the available sources; each set shows its own selected location. The main-folder field appears after you select a volume. To set up an asset source:

1. Open **Icon Manager → Settings → General**. Select an **Icon Sets Volume**, then choose its **Main Folder** or leave it at **Volume Root**. If the main folder does not exist yet, create it in Craft’s **Assets** area first.
2. Create an icon set with type **SVG Folder** and source **Asset Volume**.
3. Under **Folder Setup**, choose **Use an existing folder** and select it, or **Create a new folder**, select its parent, and enter a folder name. The new name is suggested from the set’s handle and can be changed.
4. Check the location shown on the icon set, choose whether to include subfolders, then save and open **Preview**.

The new folder is created when you click **Save**; there is no separate folder
creation button. Choosing an existing folder never creates another one. If a
folder is created but the set cannot be saved, the form keeps that folder
selected so you can retry without creating it twice. Deleting an icon set
removes the plugin configuration; it does not delete Craft assets or folders.

Use Craft’s Assets area to upload or organize SVGs. Files copied directly to a
filesystem must be indexed by Craft before they appear here. Asset titles and
filenames are searchable, and the preview shows the filename. JSON metadata
sidecars are supported only for local file sets.

Each saved set keeps its volume, main folder and selected folder by UID.
Changing the defaults affects new bindings only. Renaming an asset preserves
its icon reference, which uses `asset-{uid}`; replacing the contents of that
same Craft asset updates its rendered SVG. Deleting and uploading a new asset
creates a different reference. Moving an asset outside the selected folder
scope makes it unavailable to that set.

Asset sources read through Craft’s filesystem interface, including remote
volumes supported by your installed filesystem adapter. They require access to
the original SVG contents; a public asset URL is not required. Icon Manager
sanitizes SVG content when rendering it.

Setup, editing and refreshing require the relevant Icon Manager permission
plus permission to view assets uploaded by you and other users in the volume.
Bulk enable and disable check these permissions for every selected asset set
before updating any set. Creating subfolders also requires Craft’s **Create folders** permission. Once a
set is configured, field users and public templates can use its icons without
volume-management permissions, so choose folders intended for that library.

#### SVG Sprite

- Point to an SVG sprite file containing multiple `<symbol>` elements
- Set optional ID prefix for icon references
- **Performance**: Sprite file is loaded once and injected into the page DOM, allowing all icons to reference the same sprite
- **Best for**: Reusing icons from one prepared sprite across a page
- Supports standard SVG sprite format with `<symbol id="icon-name">` structure

#### Font Awesome

- Uses the bundled Font Awesome v7 definitions
- Configure styles (solid, regular, brands)
- Icons loaded from predefined lists
- Kit support planned for future release

#### Material Icons

- Material Icons (classic) with all styles
- Material Symbols with variable font support
- Material Symbols uses outlined variable-font defaults; axis controls are not currently exposed in the CP
- **Performance Note**: Loads fonts from Google Fonts. The browser may cache these resources, but the first download can be substantial and depends on the selected families and styles.
  - **Alternative**: For better performance, download SVG versions of only the icons you need from [Google Fonts](https://fonts.google.com/icons) and add them to an SVG folder or sprite icon set instead.

#### Web Font

- Custom icon fonts (TTF, WOFF, OTF supported)
- Automatic glyph extraction with unicode mapping
- @font-face CSS generation and serving
- Configurable CSS prefix for icon classes
- **Performance**: Font file is served through Craft and cached by the browser after first load. Font size depends on the number of glyphs in your custom font.
- **Note**: WOFF2 not currently supported - use TTF or WOFF formats

## Usage

### Field Type

Add an Icon field to any element:

1. Create a new field of type "Icon Manager"
2. Configure field settings:
   - **Show Search**: Show the search box in the picker
   - **Show Labels**: Display icon labels in the picker
   - **Icon Size**: Small (32px), Medium (48px), or Large (64px)
   - **Allowed Icon Sets**: Choose which sets are available
   - **Allow Multiple Selection**: Enable selecting multiple icons (returns array)
   - **Allow Custom Labels**: Let users add custom labels for icons
   - **Icons Per Page**: A retained field setting; the current picker renders fixed batches of 50 as you scroll. It does not use this value to paginate results.

3. Use in templates:

```twig
{# Single icon field #}
{% if entry.iconField %}
    {{ entry.iconField.render({ size: 32, class: 'my-icon' }) }}
{% endif %}

{# Multiple icons field #}
{% if entry.multipleIconsField %}
    {% for icon in entry.multipleIconsField %}
        {{ icon.render({ size: 24, class: 'icon-item' }) }}
        <span>{{ icon.displayLabel }}</span>
    {% endfor %}
{% endif %}

{# displayLabel provides smart label resolution:
   1. Site-specific custom label (if set)
   2. Per-icon JSON label
   3. Database label
   4. Translation
   5. Propagated custom label (fallback)
   6. Formatted filename
#}
```

Note: The `|raw` filter is not needed - icons are automatically rendered safely.

### GraphQL

Icon Manager fields expose GraphQL types for both single-select and multi-select field values.

Available GraphQL fields:

- `name`
- `label`
- `type`
- `value`
- `iconSetHandle`
- `customLabel`
- `svg`
- `content`

Single-select fields resolve to one icon object. Multi-select fields resolve to a list of icon objects.

Query icon fields through their entry, not as a separate root query. For example,
on a `product` entry type in the `products` section, query a single `productIcon`
and a multi-select `featureIcons` field:

```graphql
{
  entry(section: "products", slug: "example-product") {
    ... on product_Entry {
      productIcon { name label content }
      featureIcons { name label content }
    }
  }
}
```

Replace the section, entry type, slug, and field handles with yours. The Craft
GraphQL schema used for the request must have read access to the entry's section.

### Template Variables

#### Basic Icon Rendering

```twig
{# Render an icon directly #}
{{ craft.iconManager.renderIcon('myIconSet', 'arrow-right') }}

{# With options (size, class, etc.) #}
{{ craft.iconManager.renderIcon('myIconSet', 'arrow-right', {
    width: 24,
    height: 24,
    class: 'text-blue-500'
}) }}
```

#### Working with Icon Objects

```twig
{# Get icon object for more control #}
{% set icon = craft.iconManager.getIcon('myIconSet', 'star') %}

{% if icon %}
    {# Render with default settings #}
    {{ icon.render() }}

    {# Render with custom attributes #}
    {{ icon.render({
        width: 32,
        height: 32,
        class: 'icon-custom',
        'aria-label': 'Star rating'
    }) }}

    {# Get raw SVG content #}
    {{ icon.getContent() }}

    {# Access icon properties #}
    <div data-icon="{{ icon.name }}" data-set="{{ icon.iconSet.handle }}">
        {{ icon.render() }}
    </div>
{% endif %}
```

#### List Icons from a Set

```twig
{# Get all icons from a set #}
{% set icons = craft.iconManager.getIcons('myIconSet') %}

<div class="icon-grid">
    {% for icon in icons %}
        <div class="icon-item">
            {{ icon.render({ width: 24, height: 24 }) }}
            <span>{{ icon.name }}</span>
        </div>
    {% endfor %}
</div>
```

#### Search Icons

```twig
{# Search for icons across all sets #}
{% set searchResults = craft.iconManager.searchIcons('arrow') %}

{# Search within specific sets #}
{% set searchResults = craft.iconManager.searchIcons('arrow', ['myIconSet', 'fontAwesome']) %}

{% for icon in searchResults %}
    <div class="search-result">
        {{ icon.render({ width: 20, height: 20 }) }}
        <span>{{ icon.name }} ({{ icon.iconSet.name }})</span>
    </div>
{% endfor %}
```

#### Working with Icon Sets

```twig
{# Get all enabled icon sets #}
{% set iconSets = craft.iconManager.getEnabledIconSets() %}

{# Get a specific icon set #}
{% set iconSet = craft.iconManager.getIconSet('myIconSet') %}

{% if iconSet %}
    <h3>{{ iconSet.name }}</h3>
    <p>Type: {{ iconSet.type }}</p>
    <p>Icon count: {{ iconSet.icons|length }}</p>
{% endif %}
```

### Rendering Options

Pass dimensions, a CSS class, and any additional HTML attributes directly in the options map:

```twig
{{ icon.render({
    width: 24,
    height: 24,
    class: 'custom-icon-class',
    'data-icon': icon.name,
    'aria-label': 'Icon description',
    role: 'img',
    style: 'fill: currentColor;'
}) }}
```

## Icon Metadata

For local SVG folders, keywords and translated labels use different JSON files. Add
keywords to help editors find an icon, and add a per-icon sidecar when its display
label should follow the current site's language.

### Basic Structure

Place `metadata.json` beside the SVG files. Keys are filename stems; the
`keywords` array is read when the set is scanned or refreshed:

```json
{
    "star": {"keywords": ["favorite", "rating", "bookmark"]},
    "heart": {"keywords": ["love", "like", "favorite"]}
}
```

After editing keywords, use **Refresh Icons** on the set so the picker receives
the updated terms. Parts of each filename are also included as search keywords.

### Advanced Structure with Multilingual Support

For `freshly-baked.svg`, create a separate `freshly-baked.json` in the same folder:

```json
{
    "label": "Freshly Baked",
    "label_en": "Freshly Baked",
    "label_ar": "مخبوز طازج",
    "label_fr": "Fraîchement Cuit",
    "label_de": "Frisch Gebacken"
}
```

Use the primary language code with an underscore: `label_en`, `label_fr`, and so
on. A site using `en-US` or `en_GB` resolves `label_en`. Legacy forms such as
`labelEn` and `labelAr` remain supported. In the CP, the `site` request parameter
identifies the editing site's **handle**, not necessarily its language code.
On the front end, the current site's language is used.

Enable **Allow Custom Labels** on the field when editors need to override a label
for selected content. Each field selection keeps its own labels, even when several
fields or entries use the same icon. These custom labels are stored per site. Use Craft's
**Translate for each site** field translation method when icon selections should
also vary independently between sites.

### Label Resolution Priority

The `displayLabel` property resolves labels in this order:

1. Custom label for the current site.
2. Per-icon JSON language label, legacy language label, then generic `label`.
3. Stored database label.
4. Matching icon-name translation in the `icon-manager` translation category.
5. Propagated custom label, if no earlier label exists.
6. Formatted filename.

### Supported Metadata Properties

For local SVG folders, `metadata.json` supplies `keywords`; per-icon JSON sidecars
supply `label`, `label_{languageCode}`, and legacy `labelEn`-style keys. The SVG
folder scanner does not read `search.terms`, `category`, or `description` as
keyword, organization, or accessibility settings. Set accessibility attributes
explicitly in your [rendering options](#rendering-options).

Sprite and web-font keywords use a different sidecar: `icons-metadata.json` for
`icons.svg` or `icons.woff`. Map the sprite's full symbol ID or the extracted font
glyph name to an array of keywords:

```json
{
    "icon-home": ["house", "start"],
    "icon-mail": ["message", "contact"]
}
```

## Security

Icon Manager provides automatic SVG sanitization to protect against XSS (Cross-Site Scripting) attacks and malicious code injection.

### Automatic Sanitization

SVG rendering uses Craft's SVG sanitizer and an additional check for
`javascript:` content in style blocks. This removes supported unsafe markup such
as script elements and event handlers. The original files remain unchanged on
disk; sanitization is separate from SVGO source processing.

### How It Works

Use `icon.render()` for normal output. `icon.svg` returns sanitized SVG text for
SVG-file icons; `icon.content` returns content appropriate to the icon type.
Fonts and sprites have different rendering requirements, so use `render()` when
you want the plugin to register their supporting assets automatically.

### What's Not Sanitized

Rendering does not optimize your source files or rewrite their visual design.
Treat render options such as `style` and other HTML attributes as trusted template
code. Do not pass arbitrary user-supplied attributes into `render()`.

### Template Safety

Because sanitization is automatic, you **do not need** to use Twig's `|raw` filter:

```twig
{# ✓ Correct - automatically safe #}
{{ icon.render() }}

{# ✗ Not needed - redundant #}
{{ icon.render()|raw }}
```

The plugin automatically marks output as safe using Twig's `Template::raw()` after sanitization is complete.

## Field Settings

### Icon Size
Controls the display size of icons in both the field preview and picker:

- **Small**: 32x32 pixels
- **Medium**: 48x48 pixels (default)
- **Large**: 64x64 pixels

In the large picker size, font icons use 54px while SVGs use 64px. Small and medium font icons use the same 32px and 48px sizes as SVGs.

### Show Labels
When enabled, displays icon labels below icons in the picker and field preview; an icon name is used when a label is unavailable. Selected icons display the label or name as plain text, including any markup in an asset title.

### Enable Search
Shows a search box in the icon picker for matching names, labels, and keywords across the field's allowed sets. Search ignores letter case and surrounding whitespace. Clear the search or press Escape to return to the selected set.

## Caching

Icon Manager includes a comprehensive caching system for better performance:

### Configuration

```php
// config/icon-manager.php
return [
    'cacheStorageMethod' => 'file',  // 'file', 'craft', or legacy-compatible 'redis'
    'enableCache' => true,           // Enable/disable caching
    'cacheDuration' => 86400,        // Cache duration in seconds (24 hours)
];
```

**Storage Methods:**

- **File cache** - Default on hosts with durable filesystems. Stores disposable data in `storage/runtime/icon-manager/cache/` using the existing per-type paths and formats.
- **Application cache** - Uses Craft's configured cache component. The saved `craft` token is preferred; the existing `redis` token remains compatible and selects the same portable application-cache behavior.

On an ephemeral host such as Craft Cloud, File cache automatically uses a suitable cross-request application cache instead. If Craft only exposes an in-memory cache, an ephemeral filesystem cache, no cache, or an unavailable cache, persistent caching is disabled and Icon Manager recomputes the data as needed. Unknown storage tokens also disable persistent caching. Setting `enableCache` to `false` always disables persistent caching while preserving reuse within the current request.

Asset-volume collections are read from Craft’s asset index on each request and
reused within that request. They do not use the persistent collection cache or
a separate icon database copy. SVG contents are read from the current asset
when rendered. A new request sees indexed additions, renames and removals.

### Cache Management

- **Clear Icon Cache Utility**: Go to Utilities → Clear Icon Cache
- **Integrated with Craft**: Available in Utilities → Clear Caches
- **Automatic**: Cache clears when refreshing icon sets
- **Scoped invalidation**: Per-set refreshes invalidate only that icon set; manual and Craft Clear Caches actions invalidate all Icon Manager collections and decoded definitions without flushing unrelated application-cache entries

## Environment-Specific Paths

Configure different icon paths per environment:

```php
// config/icon-manager.php
return [
    'dev' => [
        'iconSetsPath' => '@root/src/icons',     // Development
    ],
    'production' => [
        'iconSetsPath' => '@webroot/assets/icons', // Production
    ],
];
```

Local SVG folder paths are stored relative to `iconSetsPath`. Move the files while preserving that relative layout when changing environments. Refresh the set if its files or metadata changed; changing the base path does not discover newly added icons.

## SVGO Command

The standalone SVGO command remains available for developer-controlled changes
to local source files. It only accepts SVG Folder sets using **Local Files**;
asset-volume sets are excluded. The Control Panel focuses on managing and previewing icons;
there are no optimization reports, scan controls, or file-rewriting actions.
SVG sanitization remains part of normal rendering.

### Console Help

Run `ddev craft icon-manager/help` for the command overview. For optimization details:

```bash
ddev craft icon-manager/help optimize
```

For fixture verification details:

```bash
ddev craft icon-manager/help optimize/verify
```

### SVGO (Advanced)

The existing SVGO command remains available for developer-controlled source
processing. It requires Node.js and SVGO in the environment running Craft:

Install SVGO in your Craft project:

```bash
npm install --save-dev svgo
```

Then check availability from the environment that runs Craft:

```bash
ddev craft icon-manager/optimize/check
```

Review your source-control or site backup before running a command that writes
SVG files. Icon Manager no longer creates optimization backups or offers a
restore screen.

Inspect the selected SVG folder set first (replace `3` with its ID):

```bash
ddev craft icon-manager/optimize --set=3 --engine=svgo --dry-run
```

Run the operation after reviewing the dry-run output:

```bash
ddev craft icon-manager/optimize --set=3 --engine=svgo
```

To use a project configuration instead:

```bash
ddev craft icon-manager/optimize --set=3 --engine=svgo --config=svgo.config.js
```

Select SVGO explicitly with `--engine=svgo` for direct commands. An old PHP
invocation does not silently switch to a different engine. Interactive mode
asks you to confirm SVGO before proceeding. The retired `--no-backup` option
is no longer part of the command.

The summary separates optimized, unchanged (skipped), and failed files. If any
file fails, the command returns a nonzero exit status, including when other
files were optimized successfully. Completed file changes are retained.

### Optimizer Verification Fixtures

Before processing a real set, test a directory of representative SVGs:

```bash
ddev craft icon-manager/optimize/verify --engine=svgo --path=path/to/svg-fixtures --config=path/to/svgo.config.mjs --keep-outputs=1
```

Verification checks execution and parseable SVG output. Inspect the rendered
results as well: structural checks cannot prove that an icon looks unchanged.

### Existing Optimization Backups

Existing backup directories are left on disk when updating. Before retiring an
old installation, record its configured backup location and copy any backups
you need to retain. Each backup contains ordinary files, so recovery can be
performed outside the plugin after comparing the backup with the current icon
set. Some backups contain only root-level files; do not treat them as complete
snapshots of all subdirectories. Refresh the affected set after a manual restore.

## Missing Icon Handling

When an icon file cannot be found:

- **In templates**: `icon.svg`/`icon.content` can return `null`; `icon.render()` produces empty markup for a missing SVG file. Looking up an unknown icon with `getIcon()` returns `null`.
- **In CP field**: Shows warning icon with tooltip
- **In logs**: Records warning with full path details

Check if an icon exists:

```twig
{% if icon.exists() %}
    {{ icon.render() }}
{% else %}
    {# Handle missing icon #}
{% endif %}
```

## Performance Tips

### For Large Icon Sets (500+ icons)

**1. Enable Caching**

```php
'enableCache' => true,
'cacheDuration' => 86400, // 24 hours
```

**2. Optimize Icon Files**

- Run SVGO on your icon sets to reduce file sizes
- Remove unnecessary metadata and comments
- Use viewBox instead of width/height for responsive scaling

**3. Limit Field Icon Sets**

- Configure fields to show only relevant icon sets
- Reduces picker loading time and improves UX

**4. Use SVG Sprites for Repeated Icons**

- Consider a sprite when many icons on the same page share one set
- The sprite is injected once, and icon elements reference its symbols
- Compare the resulting page size with your individual SVG approach

### For Material Icons

Material Icons loads external font resources. To avoid a full font dependency when you only need a few icons:

- Use only the icons you need as SVG files instead
- Download specific icons from [Google Fonts](https://fonts.google.com/icons)
- Add them to an SVG folder icon set

### Cache Strategy by Environment

```php
'dev' => [
    'cacheStorageMethod' => 'file',
    'cacheDuration' => 3600,     // 1 hour - quick iteration
],
'staging' => [
    'cacheStorageMethod' => 'file',
    'cacheDuration' => 86400,    // 1 day - balance updates/performance
],
'production' => [
    'cacheStorageMethod' => 'craft',  // Use Craft's configured application cache
    'cacheDuration' => 604800,        // 7 days - supported maximum
],
```

## Logging

Icon Manager uses the [LindemannRock Logging Library](https://github.com/LindemannRock/craft-logging-library) for centralized logging.

### Log Levels

- **Error**: Critical errors only (default)
- **Warning**: Errors and warnings
- **Info**: General information
- **Debug**: Detailed debugging (includes performance metrics, requires devMode)

### Configuration

```php
// config/icon-manager.php
return [
    'logLevel' => 'error', // error, warning, info, or debug
];
```

**Note:** Debug level requires Craft's `devMode` to be enabled. If set to debug with devMode disabled, it automatically falls back to info level.

### Log Files

- **Location**: `storage/logs/icon-manager-YYYY-MM-DD.log`
- **Retention**: 30 days (automatic cleanup via Logging Library)
- **Context**: Log entries include the details supplied by the operation
- **Web Interface**: View and filter logs in CP at Icon Manager → Logs

### Log Management
Access logs through the Control Panel:

1. Navigate to Icon Manager → Logs
2. Filter by date, level, or search terms
3. Download log files for external analysis
4. View file sizes and entry counts
5. Auto-cleanup after 30 days (configurable via Logging Library)

Logging Library is required by Composer. Install or activate it in Craft to enable log viewing. See [Installation](#installation) for CP and CLI activation steps.

## Permissions

Icon Manager provides granular permissions for controlling access to plugin features. Permissions can be assigned to user groups or individual users in **Settings → Users → User Groups** or **Users → [User] → Permissions**.

### Available Permissions

| Permission | Description |
|------------|-------------|
| **Manage icon sets** | Access the icon sets list; parent of the individual management permissions |
| **Create icon sets** | Create new icon sets |
| **Edit icon sets** | Edit existing icon sets, enable/disable sets, refresh icons |
| **Delete icon sets** | Delete icon sets |
| **Clear cache** | Clear icon caches (also controls visibility in Craft's Clear Caches utility) |
| **View logs** | Parent permission for log access |
| ↳ **View system logs** | View plugin logs in the Control Panel |
| ↳ **Download system logs** | Download log files (nested under View system logs) |
| **Manage settings** | Access and modify plugin settings |

### Permission Behavior

**Icon Sets Access:**

- The Icon Sets navigation item requires **Manage icon sets**; grant its nested permissions for the actions the user needs
- The "New Icon Set" button only appears for users with **Create icon sets** permission
- Icon set names are only clickable (linking to edit page) for users with **Edit icon sets** permission
- Delete buttons and bulk delete actions require **Delete icon sets** permission

**Cache Management:**

- The "Icon Manager caches" option in Craft's Clear Caches utility only appears for users with **Clear cache** permission
- The Clear Icon Cache utility page respects this permission

**Logs:**

- The Logs navigation item only appears for users with **View system logs** permission
- The Download button in the logs viewer requires **Download system logs** permission

**Settings:**

- The Settings navigation item only appears for users with **Manage settings** permission

### Example Permission Configurations

**Content Editor** (can use icons but not manage them):

- ✗ No Icon Manager permissions needed
- They can select icons in fields but cannot access the Icon Manager CP section

**Icon Manager** (can manage icon sets):

- ✓ Manage icon sets
- ✓ Create icon sets
- ✓ Edit icon sets
- ✓ Delete icon sets
- ✓ Clear cache

**Developer** (full access):

- ✓ All permissions

**Support Staff** (can view logs only):

- ✓ View logs
- ✓ View system logs
- ✓ Download system logs

## Troubleshooting

### Icons Not Showing in Picker

**Check icon set is enabled:**

- Go to Icon Manager → Icon Sets
- Ensure the icon set has the green "enabled" status
- Click the set and verify it's enabled in settings

**Refresh icon cache:**

- Go to Utilities → Clear Icon Cache
- Click "Refresh All Icons"
- Or go to the icon set and click "Refresh Icons"

**Check file paths:**

```php
// In config/icon-manager.php
'iconSetsPath' => '@root/icons', // Make sure this path exists
```

Verify the path exists:

```bash
ls /path/to/your/project/icons
```

### Asset Folder or Icons Unavailable

Check that the selected volume and folder still exist and that your user can
view both your own and other users’ assets in that volume. A removed or
inaccessible saved location is shown as unavailable in General settings.
Opening a set without volume access is denied; a missing folder within an
accessible volume is shown as unavailable. Changing the defaults does not move
an existing set. If a bulk enable or disable request is denied, check access to
each selected volume or retry with just the sets you can manage.

Confirm that the files appear as SVG assets in Craft’s Assets area. Include
subfolders if the files are nested, and check that the filesystem can read the
original files. Asset libraries use the current Craft index, so refreshing a
persistent plugin cache will not discover files that Craft has not indexed.

### Refresh Icons Doesn't Update the Count or Preview

You changed SVG files on disk (added new files, deleted files, removed a whole subfolder), clicked **Refresh Icons** on the icon set's edit page, but the **Icons** count and the **Preview** tab still show the pre-change state.

**Clear the plugin cache:**

- Go to **Utilities → Clear Icon Cache**. File mode removes Icon Manager's disposable cache files. Application-cache mode advances Icon Manager's private cache generation, making its previous entries unreachable without enumerating or flushing shared cache data.

**Check your Cache Storage Method:**

- Icon Manager → Settings → Cache → **Cache Storage Method**
- If set to **Application cache**, verify Craft's `cache` component is configured and available. Redis, managed Craft Cloud cache, database cache, and durable filesystem cache components are supported according to the current host.

**Check the plugin log for cache-component warnings:**

- Look for an Icon Manager or Base disposable-cache warning describing an unavailable or failing application cache.
- On durable hosts, switch to **File cache** if the application cache is unsuitable. On ephemeral hosts, configure a suitable cross-request Craft cache; Icon Manager will recompute instead of writing runtime cache files when none is available.

**Quick workaround for a single set:**

- Click **Refresh Icons** on the affected set. Saving cache settings invalidates both the old and new effective stores, so switching methods does not resurrect older Icon Manager entries.

### Settings Save Shows a Validation Error

Numeric settings such as cache duration and items per page must be whole numbers within the allowed range. If a value is invalid, Icon Manager keeps you on the same settings page and shows the field error inline.

When a setting is overridden in `config/icon-manager.php`, the Control Panel field is skipped during save. Change the config file value instead.

### Icon Type Switches Are Locked

Check `enabledIconTypes` in `config/icon-manager.php`. That map controls all five
types, including omitted types, which are disabled. Change the map there, or
remove it to use the Control Panel switches.

### A Custom Label Appears on Another Selection

Update Icon Manager and reload the content. Each selection now keeps its own
label when several fields or entries use the same icon in one request. If an
incorrect label was already saved, correct that selection in the editor and
save it again.

### Icons Not Rendering in Templates

**Check the icon exists:**

```twig
{% set icon = craft.iconManager.getIcon('mySet', 'iconName') %}
{% if icon %}
    {{ icon.render() }}
{% else %}
    Icon not found
{% endif %}
```

**Check icon set handle:**

- Icon set handles are case-sensitive
- Verify the handle in Icon Manager → Icon Sets

**Clear the plugin cache:**

Open **Utilities → Clear Caches** and select **Icon Manager caches**, or use
**Utilities → Clear Icon Cache**. Refresh the icon set when the files themselves
have changed.

### SVGO Not Working

**For CLI optimization:**

- There is no Control Panel action that writes optimized SVGs
- Direct CLI processing requires `--engine=svgo`; PHP optimization is no longer available
- Protect source files using your project backup/version-control workflow before running it

**SVGO not found:**

Follow the [SVGO setup steps](#svgo-advanced). SVGO must be available inside the
same environment that runs Craft; a host-only install may not be available to
a container. Check discovery with:

```bash
ddev craft icon-manager/optimize/check
```

**SVGO reports failed files:**

Check the reported errors and the Icon Manager log, then confirm that the SVGs
and selected SVGO configuration are valid and readable. Correct the failing
files and rerun the command. A failed run can still have optimized other files;
review those changes before retrying. An unchanged file counts as skipped, while
a failed file makes the command return a nonzero exit status.

### Performance Issues with Large Icon Sets

**Enable caching:**

```php
'enableCache' => true,
'cacheDuration' => 86400,
```

**Limit the field's icon sources:**

- Edit the Icon Manager field and select only the sets needed for this content
- The picker adds cards in batches of 50, but its initial request includes the icons and content for every allowed set
- The retained "Icons Per Page" setting does not change that request size

**Optimize SVG files:**

- Large, unoptimized SVGs slow down the picker
- Run optimization on your icon sets

### Config File Not Working

**Check file location:**

Your overrides belong in `config/icon-manager.php`. The file at
`vendor/lindemannrock/craft-icon-manager/src/config.php` is only a template;
editing it does not configure the plugin.

**Verify environment:**

```php
// Check current environment
echo Craft::$app->env; // Should match your config keys
```

**Check for syntax errors:**

```bash
php -l config/icon-manager.php
```

## Examples

Use the [template examples](#template-variables) above for single icons, lists,
search and custom rendering options. For a navigation label or button, keep the
text accessible and treat a purely decorative icon as hidden from assistive
technology, for example:

```twig
{% set icon = craft.iconManager.getIcon('navigation', 'arrow-right') %}
<a href="/contact">
    Contact
    {% if icon %}{{ icon.render({'aria-hidden': 'true'}) }}{% endif %}
</a>
```

## Support

- **Documentation**: [https://github.com/LindemannRock/craft-icon-manager](https://github.com/LindemannRock/craft-icon-manager)
- **Issues**: [https://github.com/LindemannRock/craft-icon-manager/issues](https://github.com/LindemannRock/craft-icon-manager/issues)
- **Email**: [support@lindemannrock.com](mailto:support@lindemannrock.com)

## License

This plugin is licensed under the [Craft License](https://craftcms.github.io/license/). See [LICENSE.md](LICENSE.md) for details.

---

Developed by [LindemannRock](https://lindemannrock.com)
