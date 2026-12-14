# MetaForge Engine — Modern WordPress Custom Field Builder & Advanced Custom Fields Engine

[![Version](https://img.shields.io/badge/Version-2.1.9-brightgreen.svg)](https://wordpress.org/plugins/metaforge-engine/)
[![GPLv2 Licensed](https://img.shields.io/badge/License-GPLv2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress Compatibility](https://img.shields.io/badge/WordPress-6.0+-21759b.svg)](https://wordpress.org)
[![PHP Version](https://img.shields.io/badge/PHP-7.4%20to%208.3-777bb4.svg)](https://php.net)
[![Zero Lock-In](https://img.shields.io/badge/Architecture-Zero%20Lock--In-success.svg)](#zero-lock-in--data-ownership)

**MetaForge Engine** is a high-performance **WordPress custom field builder**, dynamic layout engine, and modern **Advanced Custom Fields engine** built for WordPress developers, agency engineers, and technical teams.

It delivers a visual field builder with 22 core free field types, nested groups, custom post type management, and an enterprise multi-provider AI core—engineered to eliminate database bloat, avoid N+1 query loops, and guarantee complete data ownership with **Zero Lock-In**. Advanced matrix fields (Repeaters, Flexible Content, Gallery, Relationship) are available via the companion plugin **[MetaForge Pro](https://github.com/BoobathiSNS/metaforge-pro)**.

---

## Table of Contents

- [Core Capabilities](#core-capabilities)
  - [WordPress Custom Field Builder (22 Core Free Fields + 8 Pro Fields)](#wordpress-custom-field-builder-22-core-free-fields--8-pro-fields)
  - [Trash & Restore Lifecycle Management](#trash--restore-lifecycle-management)
  - [WordPress Repeater Fields (MetaForge Pro)](#wordpress-repeater-fields-metaforge-pro)
  - [WordPress Nested Fields & Multi-Dimensional Hierarchies](#wordpress-nested-fields--multi-dimensional-hierarchies)
  - [WordPress Flexible Content & Modular Layout Builder (MetaForge Pro)](#wordpress-flexible-content--modular-layout-builder-metaforge-pro)
  - [High-Performance Advanced Custom Fields Architecture](#high-performance-advanced-custom-fields-architecture)
  - [WordPress Custom Meta Fields & Dynamic Fields](#wordpress-custom-meta-fields--dynamic-fields)
  - [Gutenberg Block Bridge](#gutenberg-block-bridge)
  - [Multi-Provider AI Core](#multi-provider-ai-core)
- [Developer PHP Template API](#developer-php-template-api)
  - [Basic Field Retrieval](#basic-field-retrieval)
  - [Repeater Field Loops](#repeater-field-loops)
  - [Nested Repeater Hierarchy](#nested-repeater-hierarchy)
  - [Flexible Content Layout Dispatching](#flexible-content-layout-dispatching)
  - [Global Options & Taxonomy Meta](#global-options--taxonomy-meta)
  - [Programmatic Local Field Group Registration](#programmatic-local-field-group-registration)
- [Comparison: MetaForge Engine vs Advanced Custom Fields](#comparison-metaforge-engine-vs-advanced-custom-fields)
- [Zero Lock-In & Data Ownership](#zero-lock-in--data-ownership)
- [WP-CLI & CI/CD Integration](#wp-cli--cicd-integration)
- [REST API Endpoints](#rest-api-endpoints)
- [Supported Field Types](#supported-field-types)
- [Changelog](#changelog)
- [License & Contributions](#license--contributions)

---

## Core Capabilities

### WordPress Custom Field Builder (22 Core Free Fields + 8 Pro Fields)

MetaForge Engine provides an intuitive drag-and-drop visual builder to construct custom field groups across:
* **Custom Post Types & Core Posts/Pages**
* **Categories, Tags & Custom Taxonomy Terms** (`wp_termmeta`)
* **User Profile & Account Screens** (`wp_usermeta`)
* **Global Options Pages** (`metaforge_options`)

All field settings support custom default values, placeholder text, character limits, prepends/appends, and granular location rules. The field type selector displays all **30 field types** across 5 organized categories (Basic, Content & Media, Relational, Layout & Structure, Advanced). Companion Pro fields are clearly marked with `(PRO)` badges and automatically become selectable when MetaForge Pro is activated.

### Trash & Restore Lifecycle Management

MetaForge Engine includes full lifecycle management across all four management modules (**Field Groups**, **Custom Post Types**, **Taxonomies**, and **Options Pages**):
* **Soft Deletion to Trash**: Deleting an item safely routes it to the Trash view without immediate data loss.
* **Filter Views**: Instantly toggle between active items and trashed items via `All (n) | Trash (n)` subsubsub tabs.
* **Safe Restore to Draft**: Restored items are automatically re-activated into `draft` status, allowing administrators to review and configure layouts before making them publicly active or visible.
* **Duplicate Slug & Key Collision Resolution**: If an active item already uses the restored item's slug or group key, MetaForge automatically generates a unique deduplicated slug (e.g. `property-type-2`) to protect routing tables and schemas from collisions.
* **Permanent Deletion & Purge**: Easily delete individual trashed items permanently or use **Empty Trash** for bulk removal.
* **Danger Modal Confirmation**: Unified, styled confirmation dialogs with warning icons to prevent accidental data removal.

### WordPress Repeater Fields (Available in MetaForge Pro)

> *Note: Repeater fields and nested sub-repeaters are unlocked with the **[MetaForge Pro](https://github.com/BoobathiSNS/metaforge-pro)** companion plugin.*

Traditional WordPress field builders save each subfield as a separate database row, causing hundreds of queries per page. MetaForge Engine stores repeater data as optimized, normalized structures with single-transient cache lookup:
* Unlimited subfield types (text, images, relational pickers, date pickers)
* Instantaneous drag-and-drop row reordering
* Memory-efficient batch fetching via `metaforge_get_repeater()`
* Zero N+1 query loops on high-traffic queries

### WordPress Nested Fields & Multi-Dimensional Hierarchies

Structure multidimensional data models with nested groups (Free) and sub-repeaters (Pro):
* Nest repeaters inside repeaters (e.g. Schedule &rarr; Days &rarr; Sessions &rarr; Speakers)
* Automatic depth tracking without recursion memory spikes
* Standardized loop semantics using `metaforge_have_rows()` and `metaforge_the_row()`

### WordPress Flexible Content & Modular Layout Builder (Available in MetaForge Pro)

> *Note: Flexible Content layout components are powered by the **[MetaForge Pro](https://github.com/BoobathiSNS/metaforge-pro)** companion plugin.*

Empower content teams to build bespoke landing pages using developer-defined modular blocks:
* Define modular row layouts (Hero Banner, 3-Column Features, Testimonial Slider, CTA)
* Reorder, duplicate, and toggle layouts on the fly
* Developers maintain 100% control over clean, semantic HTML markup via `get_template_part()` dispatchers

### High-Performance Advanced Custom Fields Architecture

Designed as a modern drop-in replacement for Advanced Custom Fields:
* **1-Click Migration**: Scan your database for existing field groups and postmeta under **MetaForge &rarr; Tools &rarr; Switch to MetaForge** and convert them to native MetaForge schemas in seconds.
* **Familiar Developer Workflows**: Syntax parallels classic workflows with native `metaforge_*` equivalents (`metaforge_get_field()`, `metaforge_have_rows()`, and `metaforge_the_row()`).
* **Zero Query Overhead**: Single-read database lookups avoid legacy multi-key postmeta fragmentation.

### WordPress Custom Meta Fields & Dynamic Fields

* Dynamic relational post type selectors with AJAX term filtering
* Live term and user selectors with capability filtering
* Visual Drag-and-Drop Reordering Engine for custom post types and taxonomy terms (`metaforge_post_order`, `metaforge_term_order`)

### Gutenberg Block Bridge

Transform any field group into a native WordPress block (`metaforge/` block namespace) without writing JavaScript or compiling React:
* Automatically maps field configurations to block attributes
* Supports theme template overrides via `template-parts/blocks/{slug}.php` and `blocks/{slug}.php`
* Full live preview in the Gutenberg block editor

### Multi-Provider AI Core

Generate field groups, data schemas, and realistic mock fallback data using your provider of choice:
* **Supported LLMs**: OpenAI (ChatGPT & Responses API), Anthropic Claude, Google Gemini, Groq (Llama), DeepSeek, and OpenRouter
* **Local Security**: API keys are securely encrypted with AES-256-CBC using WordPress `AUTH_KEY` or loaded directly via `MetaForge_AI_API_KEY` in `wp-config.php`
* **Zero Telemetry**: All conversational history is stored exclusively in your local database (`wp_metaforge_ai_memory`)

---

## Developer PHP Template API

MetaForge Engine helper functions are defensively wrapped with `function_exists()`, guaranteeing zero template crashes if the plugin is ever deactivated.

### Basic Field Retrieval

```php
<?php
// Retrieve a field value from the current post
$company_name = metaforge_get_field('company_name');

// Retrieve a field value from a specific post ID
$featured_title = metaforge_get_field('featured_title', 42);

// Direct echo helper
metaforge_the_field('tagline');

// Image field returns a formatted array
$hero_image = metaforge_get_field('hero_image');
if ($hero_image) : ?>
    <img 
        src="<?php echo esc_url($hero_image['url']); ?>" 
        alt="<?php echo esc_attr($hero_image['alt']); ?>" 
        width="<?php echo esc_attr($hero_image['width']); ?>" 
        height="<?php echo esc_attr($hero_image['height']); ?>" 
    />
<?php endif; ?>
```

### Repeater Field Loops *(Requires MetaForge Pro)*

> *Note: Loop helper functions (`metaforge_have_rows()`, `metaforge_the_row()`, `metaforge_get_sub_field()`) are built into MetaForge Engine for zero lock-in theme compatibility, while the Repeater field UI and builder are unlocked via **[MetaForge Pro](https://github.com/BoobathiSNS/metaforge-pro)**.*

```php
<?php
// Loop through a repeater using standard row syntax
if (metaforge_have_rows('team_members')) : ?>
    <div class="team-grid">
        <?php while (metaforge_have_rows('team_members')) : metaforge_the_row(); ?>
            <div class="team-card">
                <?php $photo = metaforge_get_sub_field('member_photo'); ?>
                <?php if ($photo) : ?>
                    <img src="<?php echo esc_url($photo['url']); ?>" alt="<?php echo esc_attr($photo['alt']); ?>">
                <?php endif; ?>
                <h3><?php echo esc_html(metaforge_get_sub_field('member_name')); ?></h3>
                <p class="role"><?php echo esc_html(metaforge_get_sub_field('member_role')); ?></p>
            </div>
        <?php endwhile; ?>
    </div>
    <?php metaforge_reset_rows(); ?>
<?php endif; ?>
```

### Nested Repeater Hierarchy *(Requires MetaForge Pro)*

```php
<?php
// Multi-level nested repeater (Days -> Sessions -> Speakers)
if (metaforge_have_rows('event_days')) : ?>
    <div class="event-schedule">
        <?php while (metaforge_have_rows('event_days')) : metaforge_the_row(); ?>
            <h2><?php echo esc_html(metaforge_get_sub_field('day_title')); ?></h2>

            <?php if (metaforge_have_rows('sessions')) : ?>
                <div class="sessions-list">
                    <?php while (metaforge_have_rows('sessions')) : metaforge_the_row(); ?>
                        <div class="session-item">
                            <h3><?php echo esc_html(metaforge_get_sub_field('session_title')); ?></h3>
                            <span class="time"><?php echo esc_html(metaforge_get_sub_field('session_time')); ?></span>

                            <?php if (metaforge_have_rows('speakers')) : ?>
                                <ul class="speakers">
                                    <?php while (metaforge_have_rows('speakers')) : metaforge_the_row(); ?>
                                        <li><?php echo esc_html(metaforge_get_sub_field('speaker_name')); ?></li>
                                    <?php endwhile; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        <?php endwhile; ?>
    </div>
    <?php metaforge_reset_rows(); ?>
<?php endif; ?>
```

### Flexible Content Layout Dispatching *(Requires MetaForge Pro)*

```php
<?php
// Flexible content modular layout builder
if (metaforge_have_rows('page_builder')) :
    while (metaforge_have_rows('page_builder')) : metaforge_the_row();
        $layout = metaforge_get_row_layout();
        // Dispatches to template-parts/blocks/{layout_slug}.php
        get_template_part('template-parts/blocks/' . sanitize_file_name($layout));
    endwhile;
    metaforge_reset_rows();
endif;
?>
```

### Global Options & Taxonomy Meta

```php
<?php
// Retrieve a value from a global Options Page
$support_phone = metaforge_get_option('support_phone_number');
// Or using the post_id identifier:
$support_email = metaforge_get_field('support_email', 'options');

// Retrieve a custom field from a Taxonomy Term
$term_id = get_queried_object_id();
$category_color = metaforge_get_field('accent_color', 'term_' . $term_id);

// Retrieve a custom field from a User Profile
$user_id = get_current_user_id();
$github_profile = metaforge_get_field('github_username', 'user_' . $user_id);
```

### Programmatic Local Field Group Registration

```php
<?php
// Register field groups directly in PHP (version control friendly)
add_action('init', function () {
    if (function_exists('metaforge_add_local_field_group')) {
        metaforge_add_local_field_group([
            'key'      => 'group_real_estate_listing',
            'title'    => 'Real Estate Listing Fields',
            'location' => [
                [
                    ['param' => 'post_type', 'operator' => '==', 'value' => 'property']
                ]
            ],
            'fields'   => [
                [
                    'key'   => 'field_prop_price',
                    'label' => 'Price ($)',
                    'name'  => 'property_price',
                    'type'  => 'number',
                ],
                [
                    'key'   => 'field_prop_bedrooms',
                    'label' => 'Bedrooms',
                    'name'  => 'property_bedrooms',
                    'type'  => 'select',
                    'choices' => [
                        '1' => '1 Bedroom',
                        '2' => '2 Bedrooms',
                        '3' => '3+ Bedrooms',
                    ],
                ],
                [
                    'key'   => 'field_prop_gallery',
                    'label' => 'Photo Gallery',
                    'name'  => 'property_gallery',
                    'type'  => 'gallery',
                ]
            ]
        ]);
    }
});
```

---

## Comparison: MetaForge Engine vs Advanced Custom Fields

| Feature | MetaForge Engine | Advanced Custom Fields |
| :--- | :--- | :--- |
| **Core Database Architecture** | Normalized, non-polluting storage with single-read query resolution | Multi-row key/reference fragmentation per field (`wp_postmeta`) |
| **Repeater Performance** | Single-transient cached array; 0 N+1 query loops | Individual row metadata lookup; up to 100+ SQL queries on large lists |
| **Nested Fields Depth** | Unlimited nested repeaters & groups | Limited by query count and server recursion timeouts |
| **Modular Flexible Content** | Native row layouts with template part dispatching | Proprietary format requiring expensive paid add-ons |
| **Gutenberg Block Bridge** | Automatic PHP block generation (`template-parts/blocks/`) | Requires manual `register_block_type` boilerplate |
| **Custom Post Type Manager** | Visual CPT builder with custom icons and rewrite rules | Requires separate CPT plugin or manual PHP code |
| **Custom Taxonomy Manager** | Visual taxonomy builder with post type associations | Requires separate plugin or manual PHP code |
| **Visual Drag-and-Drop Ordering** | Batch ordering for custom posts and terms | Not available natively |
| **Multi-Provider AI Core** | OpenAI, Claude, Gemini, Groq, DeepSeek, OpenRouter | None |
| **Zero Lock-In Guarantee** | Safe `function_exists()` wrappers; pure core meta tables | Templates throw fatal PHP errors if plugin deactivated |
| **1-Click Migration** | Native automated scanner and converter | Manual export/import |

> *Note: Repeaters and Flexible Content layouts are unlocked when paired with **[MetaForge Pro](https://github.com/BoobathiSNS/metaforge-pro)**. Core database normalization, nested group containers, CPT/Taxonomy managers, Gutenberg Block Bridge, and AI Core are 100% free built-in features.*

---

## Zero Lock-In & Data Ownership

Your content belongs to you. MetaForge Engine strictly follows open WordPress core data standards:

1. **Standard Database Tables**: All field values are stored in `wp_postmeta`, `wp_termmeta`, `wp_usermeta`, and `wp_options`.
2. **Accessible Native APIs**: You can always read your raw data via native WordPress functions:
   ```php
   $raw_value = get_post_meta($post_id, 'field_name', true);
   ```
3. **Defensive Deactivation Safety**: All public helper functions (`metaforge_get_field()`, `metaforge_the_field()`, `metaforge_have_rows()`, etc.) are defensively declared with `if (!function_exists(...))`. If MetaForge Engine is ever disabled, your front-end templates continue running without fatal PHP errors.
4. **Git JSON Sync**: Automatically sync all field groups to `.json` files in your theme or plugin repository for seamless version control.

---

## WP-CLI & CI/CD Integration

MetaForge Engine includes native WP-CLI commands for automated deployment, continuous integration, and performance benchmarking:

```bash
# Run verifiable performance benchmark comparing queries, memory, and duration
wp metaforge benchmark

# Run benchmark with custom sample reads (e.g. 100 reads)
wp metaforge benchmark --count=100

# Export raw performance benchmark metrics as JSON
wp metaforge benchmark --json

# Synchronize field groups from local JSON definitions into the database
wp metaforge sync

# Export field group configurations to local JSON
wp metaforge export
```

---

## REST API Endpoints

MetaForge Engine registers custom endpoints under the `metaforge/v1` namespace:

| Endpoint | Method | Description |
| :--- | :--- | :--- |
| `/wp-json/metaforge/v1/fields/{post_id}` | `GET` | Retrieve formatted field values for a specific post. |
| `/wp-json/metaforge/v1/fields/{post_id}` | `POST` | Update field values for a specific post (capability protected). |
| `/wp-json/metaforge/v1/schema` | `GET` | Inspect registered field groups and schema definitions. |

---

## Supported Field Types

The field builder dropdown permanently renders all **30 field types** organized across 5 distinct categories. Core free field types are immediately available, while companion PRO fields are marked with `(PRO)` badges and automatically unlocked upon activating MetaForge Pro.

### 22 Core Free Field Types
* **Basic**: Text, Email, URL, Textarea, Number, Range / Slider, Checkbox, Radio, True/False, Link, Button / CTA.
* **Content & Media**: Image, File, WYSIWYG Editor.
* **Relational**: Post Type Selector, Taxonomy Selector, User Selector.
* **Layout & Structure**: Group (Nested subfield containers), Tab.
* **Advanced**: Color Picker (Iris native WP picker), Date & Time Picker.

### 8 Advanced Fields in MetaForge Pro
* **Matrix & Relational**: Repeater (Single-query cached arrays), Flexible Content (Modular row builder), Gallery (Multi-image manager), Relationship (Bidirectional post linking).
* **Embed & Utilities**: oEmbed, Icon Picker, Code Editor (Syntax highlighted), Accordion (Collapsible admin panels).

---

## Changelog

### Version 2.1.9 (2026-12-14)
* **REST API Privacy**: Added a per-field REST visibility toggle and applied it to both registered WordPress meta and MetaForge `meta_fields` output, preserving legacy field exposure unless explicitly disabled.
* **REST Update Permissions**: Allow only exposed fields in REST writes, including nested Tab and Accordion fields, and retain omitted field values on partial updates.
* **WYSIWYG Shortcodes & Maps**: Sanitize editor HTML before executing registered shortcodes, while preserving trusted Google Maps embeds and shortcode-generated markup.
* **WordPress 7.2 Compatibility Review**: No incompatible API usage was identified by static review; runtime validation is required before updating the Tested up to value.
* **Core**: Bumped plugin and database version markers to `2.1.9`; no database schema migration was required.

### Version 2.1.8 (2026-12-14)
* **WYSIWYG Embeds**: Preserve HTTPS Google Maps iframe embeds using a trusted host/path allowlist.
* **Shortcodes**: Execute registered shortcodes in WYSIWYG output and preserve generated form/gallery markup in field helpers and block rendering.
* **Generated Templates & Wrapping**: Prevent double WYSIWYG formatting in generated templates and normalize nonbreaking spaces in headings so text wraps in narrow columns.
* **Core**: Bumped plugin and database version markers to `2.1.8`; no database schema migration was required.

### Version 2.1.7 (2026-12-10)
* **Email & URL Fields**: Added dedicated Email and URL scalar field types with native input validation, type-aware server-side sanitization, and availability in generated layouts and the REST API.
* **Post Save Collision Resolution**: Ignore untouched Button defaults and Accordion UI state when resolving duplicate field names, and preserve compatible values from colliding groups when the winning group has an empty sub-field (`core/Loader.php`).
* **JSON Field Save Synchronization**: Avoid seeding forms with stale empty JSON snapshots, synchronize data during native form submissions, and capture Select2 select, unselect, and clear events (`assets/js/field.js`).
* **Core**: Bumped plugin and database migration version markers to `2.1.7`; no database schema migration was required.

### Version 2.1.6 (2026-12-09)
* **Post Save & Collision Resolution**: Fixed `save_colliding_field_entries()`, `score_field_schema_match()`, and `has_submitted_non_empty_value()` in `core/Loader.php` so untouched groups with default sentinel values (`0`, `dashicons-admin-generic`) cannot outscore edited groups or drop valid sub-fields (`select`, `checkbox`, `group`, `gallery`), and improved read-side schema matching in `api/functions.php`.
* **Tab/Accordion Sub-Fields & JSON Unslashing**: Stopped registering nested `tab`/`accordion` sub-fields at top level in `save_fields()`, added revision/autosave guards in `save_meta_box()`, and eliminated double `wp_unslash()` on `metaforge_post_json` and `metaforge_group_json`.
* **Select Field & Code Generator**: Guarded empty `options` and used strict key comparisons in `fields/SelectField.php`, added scalar `format_value()` fallback, and guarded array outputs in `assets/js/admin.js`.
* **Core**: Bumped plugin version and database migration schema (`DB_VERSION`) to `2.1.6`.

### Version 2.1.5 (2026-12-08)
* **Field Group Settings**: Wired `Active`, `Position` (`Normal`/`Side`), and `Style` (`Default`/`Seamless`) controls in the builder (`admin/views/builder.php`), meta box registration (`core/Loader.php`), context queries (`core/FieldManager.php`), Options Pages, and Block Bridge, and added an **Inactive** status badge in `admin/FieldGroupListTable.php`.
* **Local PHP Registration**: Updated `metaforge_add_local_field_group()` in `api/functions.php` to normalize `title`, `key`, `location`, `choices`, and `return_format`.
* **Smart Shortcode**: Upgraded `[metaforge_field]` in `api/functions.php` to render `image`, `file`, `link`, `button`, `true_false`, `range` (`format="unit"`), and list/relational values cleanly.
* **Range & Number Builder UI**: Exposed `Min`, `Max`, `Step`, and `Unit` settings dynamically for Range fields in `admin/views/builder-field.php` and `assets/js/admin.js`.
* **Hygiene & Compliance**: Removed stray IDE workspace file from `fields/` and replaced static inline styles in touched templates with CSS classes.

### Version 2.1.4 (2026-12-04)
* **Core**: Synchronized MetaForge Engine plugin version and database migration version (`DB_VERSION`) to `2.1.4` for parity with MetaForge Pro `2.1.4`.

### Version 2.1.3 (2026-12-04)
* **Header Pro CTA**: Updated the top-right upgrade CTA button text to **Upgrade to MetaForge PRO** (`admin/AdminHeader.php`).
* **Performance & Benchmark Diagnostics UI**: Swapped the top two columns so **Cache & Storage Architecture** renders on the top-left and **Reproducible WP-CLI Benchmarking** renders on the top-right (`admin/ImportExport.php`).
* **Benchmark Icon Fix**: Replaced the non-existent `dashicons-terminal` icon class with `dashicons-editor-code` on the **Reproducible WP-CLI Benchmarking** header.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `2.1.3`.

### Version 2.1.2 (2026-12-03)
* **ACF Coexistence & Public API**: Removed un-prefixed global aliases (`get_field`, `have_rows`, `get_fields`, etc.) from `api/functions.php` to prevent fatal `Cannot redeclare get_field()` conflicts when activating ACF/SCF alongside MetaForge, added `metaforge_get_fields()`, and added optional `$format_value` support to `metaforge_get_field()`.
* **Migration Link Fix**: Updated the **View Field Group** link on **Tools → Switch to MetaForge** (`admin/ImportExport.php`) to `?page=metaforge&action=edit&index=...`.
* **Performance & Benchmark Diagnostics UI**: Moved **Reproducible WP-CLI Benchmarking** to the top-left next to **Cache & Storage Architecture** (top-right), moved **Verifiable Performance Benchmark** to full width at the bottom, and migrated benchmark presentation styles out of inline attributes into `assets/css/admin.css`.
* **Field & UI Alignment**: Centered vertical text alignment in native `<select>` dropdowns, fixed uploaded image preview placement/hiding (`.mfe-image-empty.is-empty` and `.has-value .hide-if-value`), and fixed `.mfe-icon-picker-control` layout overrides in `assets/css/field.css`.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `2.1.2`.

### Version 2.1.1 (2026-11-30)
* **PHP Code Generator**: Fixed multi-layout Flexible Content `elseif` syntax errors, prevented outer `$layout_type` collisions, and fixed `//` URL highlighting inside quoted strings.
* **PHP 8+ Schema Hardening**: Resolved `Undefined array key "user_return_format"` warnings and guarded condition rules/layouts inside `MetaForge_Loader::sanitize_builder_field()`.
* **Block Builder UX**: Automatically activates the **Block Settings** tab when editing block-registered field groups and preserves active tab state on save/validation redirects.
* **Flexible Content Builder**: Fixed layout deletion in WordPress `noConflict` mode and scoped layout renumbering/serialization to direct child containers.
* **Uploads & Fields**: Enabled safe uploads for `.xlsx`, `.docx`, `.pptx`, archives, fonts, and media; preserved `<span>` attributes and Text-mode edits in WYSIWYG; fixed Color Picker clearing/alignment; added dynamic `metaforge_resolve_user()` support and Options Page/Tab empty-state fixes.
* **Gutenberg Block Bridge**: Expanded recursive rendering and editor controls across Group, Tab, Accordion, File, User, Button, Repeater, and Flexible Content fields.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `2.1.1`.

### Version 2.1.0 (2026-11-24)
* **Performance**: Removed synchronous blocking HTTP checks during admin tab navigation to eliminate navigation delays across Field Groups, Post Types, Taxonomies, and Options Pages.
* **Gutenberg Blocks**: Added native Block Editor support for nested Group sub-fields, Buttons, and Links.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `2.1.0`.

### Version 2.0.0 (2026-11-20)
* **Directory Assets**: Added official high-resolution 128x128 and 256x256 icon assets (`assets/icon-128x128.png`, `assets/icon-256x256.png`) adhering strictly to WordPress.org directory requirements.
* **Review Milestone Engine**: Integrated polite, non-intrusive 5-star review encouragement notice for administrators with value milestones.
* **Discoverability**: Enhanced repository tags and FAQ documentation for high-volume developer queries.
* **Plugin Title**: Maintained official plugin title as `MetaForge Engine – Custom Fields`.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `2.0.0`.

### Version 1.0.9 (2026-11-19)
* **Accordion State Persistence**: Preserved Accordion open/collapsed toggle states across post saves and page refreshes via hidden input serialization (`_mfe_open`) and client-side storage. Excluded UI state keys from template helper return values.
* **Flexible Content Sequence Numbering**: Automatically assign and re-index sequential numbers (`1, 2, 3...`) and `#1, #2, #3` badges across all layout rows during addition, removal, and drag-and-drop sorting.
* **WordPress.org Directory Alignment**: Updated plugin title to `MetaForge Engine – Custom Fields` for enhanced search discoverability, and refreshed banner assets (`banner-1544x500.png`, `banner-772x250.png`).
* **License & Admin Polish**: Modernized License screen into a two-column responsive layout with dedicated Update Information card, 1-click update checks, native ACF-standard bottom admin footer, and server-side paginated audit logs.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `1.0.9`.

### Version 1.0.8 (2026-11-17)
* **Nested Tab Containers**: Added sub-fields container support to Tab fields, allowing fields to be created and managed directly inside tabs in the builder.
* **Universal Tab DOM Rendering**: Engineered universal tab sub-field rendering across post meta boxes, flexible layouts, repeaters, groups, taxonomies, and options pages.
* **Tab-Wise Code Generator**: Enhanced live PHP code generator modal (`</>` button) and field group code export to organize PHP variables and HTML templates tab-by-tab.
* **PHP 8 Object & Array Key Safeguards**: Defensively validated `WP_User`, `WP_Post`, and array key `id` / `ID` conversions to eliminate PHP 8 undefined array key notices.
* **Standardized Assets**: Added standardized WordPress.org screenshots (`screenshot-1.png` through `screenshot-7.png`).
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `1.0.8`.

### Version 1.0.7 (2026-11-16)
* **Trash & Restore Lifecycle Module**: Full lifecycle management across all four entity modules (Field Groups, Custom Post Types, Taxonomies, and Options Pages) with soft deletion, permanent deletion, bulk actions, and Empty Trash support.
* **Draft Restoration & Slug Conflict Guard**: Restored layouts, post types, taxonomies, and options pages are safely set to `draft` status and verified against active items, auto-generating unique deduplicated slugs to prevent schema and rewrite collisions.
* **28 Field Types Selector**: Field builder dropdown now permanently displays all 28 field types across all 5 categories, with companion PRO field types clearly indicated with `(PRO)` badges and disabled state until MetaForge Pro is activated.
* **Selection Guard Modal**: Added JavaScript selection guard and helpful upgrade modal when unlicensed PRO field types are clicked.
* **UI & UX Polish**: Unified danger confirmation modal styling with red warning icon and red action buttons across all trash and delete workflows. Soft deletes immediately update list view counts (`All` and `Trash`) without a manual browser refresh.
* **List Table Fixes**: Resolved empty state illustration masking the list tables when navigating to the Trash view for Taxonomies and Options Pages.
* **Core**: Bumped plugin version and database migration version (`DB_VERSION`) to `1.0.7`.

---

## License & Contributions

MetaForge Engine is open-source software licensed under the [GNU General Public License v2 or later (GPLv2+)](https://www.gnu.org/licenses/gpl-2.0.html).

Developed by [**SearchnScore Solutions Pvt Ltd**](https://searchnscore.com).
