=== MetaForge Engine – Custom Fields ===
Contributors: searchnscoresolutions
Donate link: https://searchnscore.com/
Tags: custom fields, custom post type, field builder, meta box, post meta
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress custom field builder & Advanced Custom Fields alternative. Create custom fields, post types, meta boxes, options pages with zero lock-in.

== Description ==

**MetaForge Engine** is a high-performance **WordPress custom field builder** and modern **Advanced Custom Fields engine** engineered for developers who demand clean architecture, fast execution, and guaranteed **Zero Lock-In**.

Whether you are building complex enterprise content models, structured UI components, nested data groups, or dynamic custom post types, MetaForge Engine delivers a visual field builder, a robust developer PHP API, and deep multi-provider AI assistance without database bloat or proprietary format traps.

---

### Why WordPress Developers Choose MetaForge Engine

*   **WordPress Custom Field Builder with Clean Database Architecture**: Create structured custom meta boxes across posts, pages, custom post types, taxonomy terms, user profiles, and global options pages. All metadata is stored in standard WordPress core tables (`wp_postmeta`, `wp_termmeta`, `wp_options`) without cryptic serialization or proprietary locks.
*   **22 Core Free Field Types Included**: Access 22 essential field types right out of the box—including Email and URL fields, nested Group containers, User Selectors, Post Type Selectors, dynamic Taxonomies, Date/Time pickers, Color pickers, Range sliders, and Buttons with zero artificial limits.
*   **Structured Nested Groups & Hierarchies**: Build multi-level data models with unlimited nesting depth, memory-safe iteration, and clean PHP template syntax.
*   **Seamless 1-Click Migration for Advanced Custom Fields**: Seamlessly migrate existing Advanced Custom Fields field groups in a single click via **MetaForge → Tools → Switch to MetaForge**. The importer automatically converts existing field groups into native MetaForge schemas, allowing developers to query fields using familiar, zero-lock-in `metaforge_*` template helpers (`metaforge_get_field()`, `metaforge_have_rows()`, `metaforge_the_row()`).
*   **WordPress Dynamic Fields & Relational Bindings**: Connect custom post types with dynamic AJAX dependencies, taxonomy terms, bidirectional user selectors, and custom query sorting hooks (`metaforge_post_order`, `metaforge_term_order`).
*   **Visual Custom Post Type & Taxonomy Managers**: Create and configure custom post types and hierarchical or tag taxonomies directly in the dashboard without writing code or installing extra plugins.
*   **Global Options Pages**: Register site-wide settings panels for headers, footers, social links, and API credentials with full field group assignment.
*   **Gutenberg Block Bridge**: Transform any field group into a native WordPress block (`metaforge/` block registry) with zero React or JavaScript boilerplate. Customize block rendering using standard PHP template overrides (`template-parts/blocks/{slug}.php`).
*   **Enterprise Multi-Provider AI Core**: Integrate OpenAI (ChatGPT & Responses API), Anthropic Claude, Google Gemini, Groq (Llama), DeepSeek, or OpenRouter to generate field groups, schemas, and realistic mock data from natural language prompts.
*   **Guaranteed Zero Lock-In**: Built-in template functions (`metaforge_get_field()`, `metaforge_have_rows()`, etc.) are defensively wrapped with `function_exists()`. If MetaForge Engine is ever deactivated, your templates remain safe from fatal PHP errors, and all custom meta remains 100% accessible via native WordPress `get_post_meta()` calls.
*   **Trash & Restore Lifecycle Module**: Full soft-delete and restore capabilities across Field Groups, Custom Post Types, Taxonomies, and Options Pages. Restored items enter Draft status with automatic duplicate slug and key conflict resolution.
*   **22 Fully Functional Field Types**: All 22 core field types are organized cleanly across 5 categories in the field builder dropdown with zero disabled or locked options.
*   **Extend with MetaForge Pro**: Unlock 8 advanced field types including Repeaters with drag-and-drop ordering, Flexible Content modular layout builder, Gallery multi-image uploader, Relationship bidirectional selector, oEmbed, Icon Picker, Code Snippet container, and Accordion panels.

---

### Developer PHP Template API & Real-World Examples

MetaForge Engine provides a developer-friendly PHP template API designed for fast theme and plugin development:

#### 1. Standard Custom Meta Field Retrieval (Free)

    <?php
    // Retrieve a formatted custom field
    $hero_title = metaforge_get_field('hero_title');
    $hero_image = metaforge_get_field('hero_image'); // Returns formatted image array

    if ($hero_title) : ?>
        <div class="hero-banner">
            <h1><?php echo esc_html($hero_title); ?></h1>
            <?php if (!empty($hero_image['url'])) : ?>
                <img src="<?php echo esc_url($hero_image['url']); ?>" alt="<?php echo esc_attr($hero_image['alt']); ?>" />
            <?php endif; ?>
        </div>
    <?php endif; ?>

#### 2. Nested Group Field Retrieval (Free)

    <?php
    // Retrieve nested associative subfields from a Group field
    $contact_group = metaforge_get_field('contact_info');

    if (!empty($contact_group)) : ?>
        <div class="contact-card">
            <p><strong>Email:</strong> <?php echo esc_html($contact_group['email'] ?? ''); ?></p>
            <p><strong>Phone:</strong> <?php echo esc_html($contact_group['phone'] ?? ''); ?></p>
        </div>
    <?php endif; ?>

#### 3. Programmatic Field Group Registration via PHP (Free)

    <?php
    // Register field groups locally in theme or plugin functions.php
    add_action('init', function () {
        if (function_exists('metaforge_add_local_field_group')) {
            metaforge_add_local_field_group([
                'key'      => 'group_property_details',
                'title'    => 'Property Specifications',
                'location' => [
                    [
                        ['param' => 'post_type', 'operator' => '==', 'value' => 'property']
                    ]
                ],
                'fields'   => [
                    [
                        'key'   => 'field_prop_price',
                        'label' => 'Listing Price',
                        'name'  => 'listing_price',
                        'type'  => 'number',
                    ],
                    [
                        'key'   => 'field_prop_agent',
                        'label' => 'Assigned Agent',
                        'name'  => 'assigned_agent',
                        'type'  => 'user',
                    ]
                ]
            ]);
        }
    });

#### 4. Direct Field Output with Automatic Formatting (Free)

    <?php
    // Directly output formatted field values with built-in escaping
    metaforge_the_field('hero_subtitle');
    metaforge_the_field('contact_email');
    ?>

#### 5. Native Gutenberg Block Template Rendering (Free)

    <?php
    /**
     * Custom block template override: template-parts/blocks/{slug}.php
     * All registered fields are dynamically available.
     */
    $title       = metaforge_get_field('block_heading');
    $button_text = metaforge_get_field('button_label');
    $button_url  = metaforge_get_field('button_link');
    ?>
    <div class="custom-metaforge-block">
        <h2><?php echo esc_html($title); ?></h2>
        <?php if (!empty($button_url)) : ?>
            <a href="<?php echo esc_url($button_url); ?>" class="btn"><?php echo esc_html($button_text); ?></a>
        <?php endif; ?>
    </div>

---

### 22 Core Free Field Types

MetaForge Engine includes 22 production-ready field types in the free core version:

1. **Text**: Single-line text with character counters, prepends/appends, and HTML5 validation.
2. **Email**: Email input with browser validation and WordPress email sanitization.
3. **URL**: URL input with browser validation, WordPress URL escaping, and server-side validation.
4. **Textarea**: Multi-line text with customizable row height and `<br>` or `<p>` auto-formatting.
5. **Number**: Integer or floating decimal with min, max, and step boundaries.
6. **Range / Slider**: Interactive slider UI for numeric values.
7. **Checkbox**: Multi-value checkbox group with dynamic layout direction.
8. **Radio**: Single-selection radio button list.
9. **True / False**: Binary toggle switch with custom affirmative/negative labels.
10. **Link**: Comprehensive URL picker supporting internal post selection, target, and link text.
11. **Button / CTA**: Action button configurator with URL, label, styling, and target attributes.
12. **Color Picker**: Iris-based color selector with hex and rgba support.
13. **Date & Time Picker**: Customizable date, time, and datetime inputs with format presets.
14. **Image**: Media modal selector returning structured array, image URL, or attachment ID.
15. **File**: Secure media uploader supporting document and asset file types.
16. **WYSIWYG Editor**: Full WordPress TinyMCE / visual rich-text editor.
17. **Select**: Dropdown menu supporting single or multi-select with search filtering.
18. **Post Type Selector**: Dynamic post picker with post type filtering and object return formats.
19. **Taxonomy**: Term selector with dynamic AJAX bindings connected to post type selectors.
20. **User Selector**: User profile picker filtered by user role and capabilities.
21. **Group**: Nested associative subfield containers for structured object grouping.
22. **Tab**: Visual section dividers for organizing large meta boxes into clean tabs.

---

### 8 Advanced Fields in MetaForge Pro

MetaForge Pro is a separate companion plugin that adds 8 additional field types:

23. **Repeater**: High-performance repeatable subfield matrix with drag-and-drop sorting.
24. **Flexible Content**: Multi-layout modular block builder for dynamic page composition.
25. **Gallery**: Multi-image batch uploader with drag-and-drop ordering.
26. **Relationship**: Bidirectional post relational selector with live search filtering.
27. **oEmbed**: Embed video, audio, and rich media with responsive aspect wrappers.
28. **Icon Picker**: Visual vector icon selector.
29. **Code Snippet**: Syntax-formatted read-only code display container for documentation and code block presentation.
30. **Accordion**: Collapsible interface panels for complex admin forms.

Learn more about the separate [MetaForge Pro](https://metaforgeengine.com/) companion plugin.

---

### Complete WordPress Administration Suite

*   **Custom Post Type Manager**: Register and configure custom post types with custom slugs, REST API exposure, dashicons, menu positioning, and hierarchical attributes.
*   **Custom Taxonomy Manager**: Register hierarchical (category-like) and flat (tag-like) custom taxonomies mapped to any registered post type.
*   **Visual Drag-and-Drop Reordering**: High-performance batch ordering engine for custom post types and taxonomy terms with query sorting hooks (`metaforge_post_order`, `metaforge_term_order`).
*   **Global Options Pages**: Register custom options pages for site-wide settings (header, footer, social links, API credentials) backed by the `metaforge_options` post type.
*   **Role & Capability Manager**: Configure custom WordPress user roles and fine-grained capability assignments (`manage_metaforge`).
*   **JSON Sync & Version Control**: Automatically export field group schemas to `.json` files within your theme or plugin for Git version control and team synchronization.
*   **WP-CLI Integration**: Execute `wp metaforge sync` in continuous integration and automated deployment scripts.
*   **Tools & System Logs**: Built-in authenticated System Logs viewer, export/import tools, and 1-Click "Switch to MetaForge" competitor field group migration.

---

== External Services ==

MetaForge Engine integrates optional third-party AI service providers to power its AI Layout Assistant, Schema Generator, and Fallback Content tools. All AI features are disabled by default and strictly opt-in. When an administrator configures an API key under **MetaForge → AI Settings** and uses the **AI Layout Assistant**, the entered prompt and field schema context are sent to the selected AI provider. If an administrator explicitly enables **Schema Generation** or **Fallback AI Generation** and checks the **Post-Save AI Data Consent** option, saving a post automatically sends the post title, post content, and custom-field values (which may contain personal data if entered into those fields) to the selected AI provider. MetaForge Engine does not collect telemetry, analytics, or track users; data is sent only to the AI provider configured by the site administrator.

*   **OpenAI API**: Generates field schemas, post types, and realistic mock data from natural language prompts. [Terms of Service](https://openai.com/policies/terms-of-use/) | [Privacy Policy](https://openai.com/policies/privacy-policy/)
*   **Anthropic Claude API**: Natural language schema and meta box generation. [Terms of Service](https://www.anthropic.com/legal/terms) | [Privacy Policy](https://www.anthropic.com/legal/privacy)
*   **Google Gemini API**: Fast prompt-based layout, content, and schema structure creation. [Terms of Service](https://ai.google.dev/terms) | [Privacy Policy](https://policies.google.com/privacy)
*   **Groq API**: High-speed inference for open models (Llama). [Terms of Service](https://groq.com/terms-of-use) | [Privacy Policy](https://groq.com/privacy-policy)
*   **DeepSeek API**: Intelligent custom schema design and field modeling. [Terms of Service](https://cdn.deepseek.com/policies/en-US/deepseek-terms-of-use.html) | [Privacy Policy](https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html)
*   **OpenRouter API**: Multi-model gateway routing for user-selected LLM models. [Terms of Service](https://openrouter.ai/terms) | [Privacy Policy](https://openrouter.ai/privacy)

### Third-Party Open Source Libraries

MetaForge Engine bundles the following open-source third-party libraries:
*   **Select2**: Searchable dropdowns. Source: https://github.com/select2/select2 (License: MIT)
*   **SortableJS**: Drag-and-drop reordering engine. Source: https://github.com/SortableJS/Sortable (License: MIT)

---

== Installation ==

1. Upload the `metaforge-engine` directory to the `/wp-content/plugins/` directory (or install via **Plugins → Add New → Upload Plugin**).
2. Activate **MetaForge Engine** through the **Plugins** menu in WordPress.
3. Access **MetaForge** from the WordPress admin sidebar menu.

### Post-Activation Quick Start

1. **Configure AI Settings**: (Optional) Navigate to **MetaForge → AI Settings** to connect your preferred AI provider, or define `MetaForge_AI_API_KEY` in `wp-config.php`.
2. **Create Custom Post Types & Taxonomies**: Use the visual **Post Types** and **Taxonomies** managers to register custom content structures with zero code.
3. **Build Field Groups**: Go to **MetaForge → Field Groups** to add custom fields or use the **AI Layout Assistant** to generate schemas from natural language.
4. **Setup Git JSON Sync**: Enable local JSON Sync under settings to commit field definitions directly into your theme or plugin repository for team version control.

== Frequently Asked Questions ==

= Is MetaForge Engine a drop-in Advanced Custom Fields (ACF) alternative? =
Yes. MetaForge Engine is engineered as a modern, high-performance Advanced Custom Fields alternative with zero data lock-in. You can migrate existing custom field groups in a single click under MetaForge → Tools → Switch to MetaForge. Your field definitions are cleanly converted, and your templates can query data using familiar developer helper functions (`metaforge_get_field()`, `metaforge_have_rows()`, `metaforge_the_row()`). Built-in defensive function wrappers ensure your website never crashes with fatal PHP errors even if the plugin is deactivated.

= Is MetaForge Engine free to use for WordPress custom fields? =
Yes! MetaForge Engine is 100% GPL-licensed open source software. All 22 core field types (including Email, URL, Group, Post Type Selector, Taxonomy, User Selector, Date/Time, Color Picker, Range, and Button), visual custom post type builders, taxonomy managers, global options pages, and developer PHP helper functions are completely free.

= What advanced fields are included in MetaForge Pro? =
MetaForge Pro unlocks 8 advanced enterprise field types: Repeater fields with drag-and-drop reordering, Flexible Content modular layout builder, Gallery multi-image uploader, Relationship bidirectional selector, oEmbed, Icon Picker, Code Snippet container, and Accordion panels, along with advanced layout workflows.

= What makes MetaForge Engine different from other custom field builders? =
MetaForge Engine was designed from the ground up as a modern, high-performance Advanced Custom Fields builder. It delivers familiar developer workflows (`metaforge_get_field()`, `metaforge_have_rows()`, `metaforge_the_row()`) combined with modern architectural advantages: single-transient configuration caching to eliminate N+1 database queries, native multi-provider AI schema generation, built-in visual custom post type & taxonomy managers, drag-and-drop post/term ordering, and a 1-click migration tool under MetaForge → Tools.

= Where is my custom field and meta box data stored in WordPress? =
All custom field data is stored in standard WordPress core database tables (`wp_postmeta`, `wp_termmeta`, `wp_options`). There is zero proprietary data lock-in. Field values can be retrieved at any time using native WordPress functions like `get_post_meta($post_id, 'field_name', true)`.

= How do I display custom fields in WordPress theme templates? =
MetaForge Engine provides clean, zero-lock-in template helpers:
* `metaforge_get_field('field_name')`: Returns formatted field data.
* `metaforge_the_field('field_name')`: Directly echoes sanitized field output.
* `metaforge_have_rows('repeater_name')` & `metaforge_the_row()`: Iterates through repeaters and flexible content layouts.
All functions are defensively wrapped with `function_exists()`, ensuring your templates never crash if the plugin is deactivated.

= How does the 1-click migration from Advanced Custom Fields work? =
Under **MetaForge → Tools → Switch to MetaForge**, the plugin automatically scans your database for existing custom field groups and legacy configurations and converts them into native MetaForge format in seconds. Once imported, your existing content remains intact, and you can query your data cleanly using MetaForge's template helpers.

= How can I independently verify MetaForge's performance and query optimization? =
You can verify MetaForge's single-transient caching and 0 N+1 query loop prevention directly on your own server. Navigate to **MetaForge → Tools → Performance & Benchmark** to run a live side-by-side benchmark measuring SQL query counts, memory usage, and execution duration, or execute `wp metaforge benchmark` directly in your terminal via WP-CLI.

= How do nested fields and Repeater fields perform on high-traffic websites? =
Nested Group fields are included free in MetaForge Engine. Repeatable matrix fields (available in MetaForge Pro) bundle repeater rows into optimized, indexed JSON structures, resolving entire repeater trees in a single database read. This eliminates the multi-query performance bottleneck (N+1 queries) found in older custom field plugins.

= How does the Flexible Content modular layout builder work? =
Available in MetaForge Pro, MetaForge's Flexible Content field allows content creators to stack customizable layouts (such as Hero Banners, 2-Column Text, Quote blocks, or Feature Grids) in any order. In theme templates, developers use `metaforge_have_rows('page_sections')` and `metaforge_get_row_layout()` to dynamically include semantic template parts via `get_template_part('template-parts/blocks/' . $layout)`.

= Can I create Gutenberg blocks using MetaForge custom fields? =
Yes! The Gutenberg Block Bridge automatically registers any field group as a native WordPress block (`metaforge/` block registry) with zero React or JavaScript boilerplate. Developers can render the block output using simple PHP template files (`template-parts/blocks/{slug}.php`).

= Can I register custom field groups programmatically in PHP code? =
Yes! MetaForge Engine includes full support for programmatic field group registration via `metaforge_add_local_field_group()`. You can define field groups in your theme's `functions.php` or a custom functionality plugin, keeping your schemas under version control alongside automated Git JSON Sync.

= Can I add custom fields to Taxonomies, User Profiles, and Options Pages? =
Yes. MetaForge Engine includes comprehensive location rule targeting for Custom Post Types, Pages, Posts, Categories, Tags, Custom Taxonomies, User Profile screens, and custom Global Options Pages registered via the built-in Options Page Manager.

= What happens if MetaForge Engine is deactivated? Will my site crash? =
No. MetaForge Engine enforces a strict Zero Lock-In architecture. All public helper functions (`metaforge_get_field()`, `metaforge_the_field()`, `metaforge_have_rows()`, etc.) are defensively wrapped with `function_exists()`. If the plugin is ever deactivated, your theme templates continue executing without fatal PHP errors, and all your raw custom meta remains 100% accessible via standard WordPress `get_post_meta()` calls.

= How does the built-in AI Schema Assistant work? =
MetaForge Engine includes multi-provider AI support for OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter. You provide your own API key under **MetaForge → AI Settings** or define `MetaForge_AI_API_KEY` in `wp-config.php`. The assistant can generate complete field schemas, post types, and realistic mock data from simple natural language prompts.

= Is user data or metadata tracked or transmitted remotely? =
MetaForge Engine does not track site users, collect telemetry, or send background analytics. All AI conversational memory is stored locally in your WordPress database (`wp_metaforge_ai_memory`). External requests are sent only to your configured AI provider when an administrator uses the AI Layout Assistant, or automatically on post save if an administrator explicitly enables Schema Generation or Fallback AI Generation along with Post-Save AI Data Consent under **MetaForge → AI Settings**.

== Screenshots ==

1. Build Smarter Custom Fields, Without the Complexity — Visual Field Group Builder with drag-and-drop reordering and live PHP code generator.
2. Manage Custom Post Types with Ease — Visual Custom Post Type manager with advanced schema and menu configuration.
3. Organize Your Content, Your Way! — Custom Taxonomy visual manager for hierarchical categories and flat tags.
4. One Place for All Your WordPress Settings! — Global Options Pages visual manager for site-wide settings and branding.
5. Smarter Performance. Faster WordPress! — Verifiable Performance Benchmarks, single-transient query optimization, and 1-click ACF migration.
6. Power Your WordPress with AI Intelligence! — Enterprise Multi-Provider AI Core settings (OpenAI, Gemini, Claude, Groq, DeepSeek, OpenRouter).

== Upgrade Notice ==
= 2.2.0 =
Version 2.2.0 adds explicit opt-in consent for post-save AI data transmission, restricts WP-CLI exports to a protected uploads directory, removes macro-enabled Office MIME types, and hardens field-group and taxonomy bulk deletion checks.

= 2.1.9 =
Version 2.1.9 adds field-level REST API visibility and hardens REST and front-end form writes. Clear page caches after updating so forms receive the new group-bound security nonces. Verified on WordPress 7.2.

= 2.1.8 =
Version 2.1.8 fixes WYSIWYG Google Maps embeds and shortcode rendering, prevents generated templates from formatting WYSIWYG output twice, and fixes headings that overflow because of nonbreaking spaces.

= 2.1.7 =
Version 2.1.7 adds Email and URL fields and improves saves for field groups with duplicate names. It also prevents untouched Button and Accordion defaults from overriding entered values and synchronizes JSON field data on form submissions and Select2 changes.

= 2.1.6 =
Version 2.1.6 fixes cross-group field name collisions where default values or mismatched schemas could overwrite saved fields, adds revision/autosave guards, preserves backslashes on JSON saves, and hardens Select field rendering.

= 2.1.5 =
Version 2.1.5 activates Field Group Active, Position (Normal/Side), and Seamless Style settings, adds Inactive status badges, fixes local PHP group registration, upgrades [metaforge_field] shortcode rendering, and exposes Range slider settings.

= 2.1.4 =
Version 2.1.4 aligns MetaForge Engine core version parity with MetaForge Pro 2.1.4, supporting White-Label sidebar branding updates, logo uploads, and suite-wide v2.1.4 synchronization.

= 2.1.3 =
Version 2.1.3 updates the top-right Pro upgrade button label, restores Cache & Storage Architecture to top-left alongside Reproducible WP-CLI Benchmarking on top-right, and fixes the missing benchmark section icon with a valid WordPress Dashicon.

= 2.1.2 =
Version 2.1.2 fixes the ACF plugin activation fatal conflict by enforcing prefixed metaforge_* functions, fixes the migration View Field Group link, reorganizes the Benchmark layout, refines select/image/Icon Picker UI, and adds metaforge_get_fields().

= 2.1.1 =
Version 2.1.1 fixes multi-layout Flexible Content template generation, eliminates PHP 8+ warnings, enables Office/archive uploads, fixes layout deletion and Block Settings default tab selection, and improves Color Picker, WYSIWYG, User Selector, and Block Bridge reliability.

= 2.1.0 =
Version 2.1.0 resolves administrative navigation freezes and white-screen loading delays across Field Groups, Post Types, Taxonomies, and Options Pages, and provides native Gutenberg editor rendering for nested Group sub-fields, Buttons, and Links.

= 2.0.0 =
Major release: official WordPress.org 128x128 and 256x256 high-resolution icon assets, non-intrusive 5-star review milestone engine, optimized search tags and FAQ schema, and core architectural polish.

= 1.0.9 =
Version 1.0.9 preserves Accordion collapse/expand states across updates and page refreshes, adds sequential numbering to Flexible Content layouts, updates plugin title and official directory banner assets, and delivers responsive license updates.

= 1.0.8 =
Version 1.0.8 introduces nested sub-fields support for Tab fields, universal DOM rendering across posts, flexible layouts, and repeaters, tab-wise PHP code generation, standardized WordPress screenshot assets, and defensive PHP 8+ object validation.

= 1.0.7 =
Version 1.0.7 introduces the Trash and restore lifecycle module across all list tables (Field Groups, Post Types, Taxonomies, Options Pages), duplicate slug conflict detection on item restoration, and ensures all 28 field types are permanently visible in the builder dropdown with PRO indicators.

= 1.0.6 =
Version 1.0.6 updates author URLs to searchnscore.com, refreshes official brand logo icons, enhances ACF migration detection with clear "Already Converted" status badges and re-sync options, and refines admin links.

= 1.0.5 =
Version 1.0.5 delivers Block, Row, and Table layout enhancements, adds horizontal scroll protections for Table columns, fixes Tab alignment and conditional logic toggles, enables Repeater-to-Group fallback migration, and automates conditional logic detection on re-sync.

= 1.0.4 =
Version 1.0.4 integrates the WordPress Iris Color Picker, streamlines post-edit layouts, fixes Conditional Logic row visibility, adds live Select choices copy badges, resolves Group subfield extraction in PHP Code Generator, and fixes Gutenberg Block toggle persistence.

= 1.0.3 =
Version 1.0.3 introduces semantic H3/H4 group headers and card containers, a compact Color Picker UI with quick presets, deduplicated variable extraction in the PHP template code generator for nested groups, and field builder accordion improvements.

= 1.0.2 =
Version 1.0.2 adds dynamic image return formats (array/url/id), auto-dismissing toast notifications with manual close buttons, persistent Gutenberg block settings tabs, robust image URL resolution fallbacks, and complete WordPress Plugin Check compliance.

= 1.0.1 =
Version 1.0.1 introduces field builder UI handling for companion Pro fields, a comprehensive FAQ overhaul covering developer template functions and data storage, and refreshed repository search tags and descriptions.

= 1.0.0 =
First stable public release on WordPress.org. Includes 20 core field types, AI Layout Assistant, visual builders for Custom Post Types & Taxonomies, and zero lock-in architecture.

== Changelog ==
= 2.2.0 — 2026-12-17 =
* Security: Added an explicit `post_save_ai_consent` opt-in requirement (off by default) before post-save Schema Generation or Fallback AI Generation can transmit post titles, post content, or custom-field values to a configured third-party AI provider, and updated `readme.txt` and WordPress Privacy Policy disclosures (`admin/AISettings.php`, `ai/SchemaGenerator.php`, `ai/FallbackContent.php`, `metaforge-engine.php`, `readme.txt`).
* Security: Restricted WP-CLI `export --output` writes to a protected `uploads/metaforge-engine/exports/` directory via `WP_Filesystem` with `.htaccess` and `index.php` direct-access protection (`core/CLICommand.php`).
* Security: Removed macro-enabled Office MIME types (`xlsm`, `xltm`, `xlsb`, `docm`, `dotm`, `pptm`) from the upload MIME filter and explicitly blocked those extensions (`core/Loader.php`).
* Security: Verified `metaforge_group` post type before trashing, restoring, or permanently deleting field groups, and verified plugin ownership before unregistering taxonomies/post types or modifying field-group location rules (`admin/FieldGroupListTable.php`, `core/Loader.php`, `admin/TaxonomyManager.php`, `admin/TaxonomyListTable.php`, `admin/PostTypeManager.php`).
* Core: Bumped plugin and database version markers to 2.2.0; no database schema migration was required.

= 2.1.9 — 2026-12-14 =
* Added: Introduced a per-field REST API visibility setting and applied it consistently to WordPress registered meta and MetaForge's `meta_fields` responses; legacy fields retain their existing REST exposure unless explicitly disabled (`admin/views/builder-field.php`, `assets/js/admin.js`, `core/Loader.php`, `api/RestController.php`).
* Fixed: Restricted REST updates to exposed submitted fields, including nested Tab and Accordion fields, without clearing omitted values; preserved field sanitization and edit permissions (`api/RestController.php`).
* Fixed: Sanitized WYSIWYG editor HTML before formatting and executing registered shortcodes, preserving trusted Google Maps iframe embeds and plugin-generated shortcode markup (`fields/WysiwygField.php`, `api/functions.php`, `blocks/BlockBridge.php`).
* Compatibility: Verified WordPress 7.2 compatibility and bumped `Tested up to` to `7.2`.
* Core: Bumped plugin and database version markers to 2.1.9; no database schema migration was required.

= 2.1.8 — 2026-12-14 =
* Fixed: Preserved HTTPS Google Maps iframe embeds in WYSIWYG fields using a trusted host/path allowlist (`fields/WysiwygField.php`).
* Improved: Executed registered shortcodes in WYSIWYG output and preserved shortcode-generated markup in field helpers and block rendering (`fields/WysiwygField.php`, `api/functions.php`, `blocks/BlockBridge.php`).
* Fixed: Prevented generated templates from formatting already-formatted WYSIWYG values a second time, and normalized nonbreaking spaces in headings so they can wrap in narrow columns (`assets/js/admin.js`, `fields/WysiwygField.php`).
* Core: Bumped plugin and database version markers to 2.1.8; no database schema migration was required.

= 2.1.7 — 2026-12-10 =
* Added: Dedicated Email and URL fields with HTML input validation, server-side sanitization and validation, and scalar REST API registration. The ACF importer maps its Email and URL fields to these native types (`fields/EmailField.php`, `fields/UrlField.php`, `admin/ImportExport.php`).
* Fixed: Improved collision handling for groups with duplicate field names so untouched Button defaults and Accordion UI state do not override entered values, and compatible values can be preserved when the winning group has empty sub-fields (`core/Loader.php`).
* Fixed: Avoided initializing stale empty JSON snapshots and synchronized field data during native form submissions; added Select2 select, unselect, and clear event handling (`assets/js/field.js`).
* Core: Bumped plugin and database migration version markers to 2.1.7; no database schema migration was required.

= 2.1.6 — 2026-12-09 =
* Fixed: Resolved cross-group field name collision bugs in `MetaForge_Loader::save_colliding_field_entries()`, `score_field_schema_match()`, and `has_submitted_non_empty_value()` where untouched groups with default sentinel values (`0` on `true_false`/`range`, `dashicons-admin-generic` on `icon_picker`) could outscore edited groups and discard valid scalar/array sub-fields (e.g. `select` vs `checkbox`) (`core/Loader.php`).
* Fixed: Removed bogus top-level `$entries_by_key` registration for nested `tab` and `accordion` sub-fields in `save_fields()`, preventing empty flat lookups from deleting or overwriting unrelated post meta (`core/Loader.php`).
* Fixed: Added `wp_is_post_revision()` / `wp_is_post_autosave()` guard in `save_meta_box()`, prevented double `wp_unslash()` stripping valid backslashes when decoding JSON payloads (`metaforge_post_json` / `metaforge_group_json`), and updated `metaforge_score_field_config_for_value()` to match saved option keys and array/scalar shapes accurately on read (`core/Loader.php`, `api/functions.php`).
* Fixed: Added array/type checks, strict option comparison, and scalar `format_value()` normalization in `MetaForge_SelectField`, plus defensive array formatting in the PHP Code Generator (`fields/SelectField.php`, `assets/js/admin.js`).
* Core: Bumped plugin version and database migration schema (`DB_VERSION`) to 2.1.6.

= 2.1.5 — 2026-12-08 =
* Fixed: Field Group **Style** (`Default` / `Seamless`), **Position** (`Normal` / `Side`), and **Active** toggle settings now persist with proper values and control meta box registration, rendering, Options Pages, and Block Bridge visibility (`admin/views/builder.php`, `core/Loader.php`, `core/FieldManager.php`, `admin/OptionsPageManager.php`, `blocks/BlockBridge.php`, `assets/css/field.css`).
* Added: Displayed an **Inactive** status badge in the Field Groups list table when a group is disabled (`admin/FieldGroupListTable.php`, `assets/css/admin.css`).
* Fixed: Normalized `'title'`, `'key'`, `'location'`, `'choices'`, and `'return_format'` inside `metaforge_add_local_field_group()` so programmatic local PHP field groups match and render cleanly (`api/functions.php`).
* Improved: Upgraded `[metaforge_field]` shortcode output to cleanly render `image`, `file`, `link`, `button`, `true_false`, `range` (with `format="unit"`), and list/relational values instead of raw JSON (`api/functions.php`).
* Improved: Exposed **Range Settings** (`Min`, `Max`, `Step`, `Unit`) alongside **Number Constraints** dynamically in the Field Builder (`admin/views/builder-field.php`, `assets/js/admin.js`).
* Cleanup: Removed leftover IDE workspace file from `fields/` and migrated remaining static inline presentation styles in builder/header/file templates into `admin.css`.
* Core: Bumped plugin version and database migration schema (`DB_VERSION`) to 2.1.5.

= 2.1.4 — 2026-12-04 =
* Core: Synchronized MetaForge Engine plugin version and database migration schema (`DB_VERSION`) to 2.1.4 for full suite parity with MetaForge Pro 2.1.4.

= 2.1.3 — 2026-12-04 =
* Improved: Simplified the header Pro CTA button label to **Upgrade to MetaForge PRO** by removing the extra tag pill (`admin/AdminHeader.php`).
* Improved: Interchanged the top two cards on **Tools → Performance & Benchmark**, placing **Cache & Storage Architecture** on the top-left and **Reproducible WP-CLI Benchmarking** on the top-right (`admin/ImportExport.php`).
* Fixed: Replaced the invalid `dashicons-terminal` class on the **Reproducible WP-CLI Benchmarking** card header with `dashicons-editor-code` so the section icon renders properly.
* Core: Bumped plugin version and database migration schema (`DB_VERSION`) to 2.1.3.

= 2.1.2 — 2026-12-03 =
* Fixed: Eliminated the ACF/SCF plugin activation fatal error (`Cannot redeclare get_field()`) by removing un-prefixed global theme aliases from `api/functions.php` and enforcing strict `metaforge_*` function prefixing.
* Added: Added prefixed `metaforge_get_fields()` and optional `$format_value = true` parameter support to `metaforge_get_field()` for full raw/formatted parity (`api/functions.php`).
* Fixed: Updated the **View Field Group** link under **Tools → Switch to MetaForge** (`admin/ImportExport.php`) to route to `?page=metaforge&action=edit&index=...`, resolving the "Sorry, you are not allowed to access this page." error.
* Improved: Reorganized the Tools Performance & Benchmark layout by placing Reproducible WP-CLI Benchmarking (top-left) alongside Cache & Storage Architecture (top-right) and moving Verifiable Performance Benchmark to full width at the bottom.
* Improved: Moved Performance & Benchmark presentation styles out of inline HTML attributes into `assets/css/admin.css` and updated dynamic result row rendering to safe DOM construction.
* Fixed: Centered vertical text alignment in native `<select>` dropdowns across `.mfe-input`, Button, Icon Picker, Table, and Row fields (`assets/css/field.css`).
* Fixed: Scoped `.mfe-image-empty` flex display and enforced `.has-value .hide-if-value` so uploaded image previews replace the upload box cleanly, and excluded `.mfe-icon-picker-control` from block/accordion `.mfe-input` overrides (`assets/css/field.css`).
* Core: Bumped plugin version and database migration schema (`DB_VERSION`) to 2.1.2.

= 2.1.1 — 2026-11-30 =
* Fixed: PHP Code Generator emitting invalid whitespace before `elseif` across multi-layout Flexible Content templates, and isolated per-field layout variables so outer `$layout_type` is never overwritten.
* Fixed: PHP 8+ `Undefined array key "user_return_format"` warning and missing condition operator fallback in `MetaForge_Loader::sanitize_builder_field()`.
* Fixed: Default to the **Block Settings** tab instead of **Location Rules** when editing Gutenberg block field groups, preserving the active tab across saves and redirects.
* Fixed: Flexible Content layout delete buttons in the Field Group Builder failing due to global `$` usage in WordPress `noConflict` mode; scoped layout renumbering and serialization cleanly.
* Fixed: Expanded allowed upload MIME types (`xlsx`, `docx`, `pptx`, archives, fonts, media) with finfo verification and executable blocking so spreadsheets and office documents upload seamlessly.
* Fixed: Preserved allowed `<span>` attributes and Text-mode edits in WYSIWYG fields, fixed Color Picker alignment/clearing, dynamically resolved User Selector outputs (`metaforge_resolve_user()`), and hardened Options Page & Tab container sanitization.
* Improved: Expanded Gutenberg Block Bridge editor/frontend rendering for Group, Tab, Accordion, File, User, Color Picker, Button, Repeater, and Flexible Content fields, and prevented duplicate block registration.
* Core: Bumped plugin version and database migration schema to 2.1.1.

= 2.1.0 — 2026-11-24 =
* Performance: Prevented administrative navigation delay and white screen loading stalls across Field Groups, Post Types, Taxonomies, and Options Pages by removing synchronous blocking HTTP requests during tab switches.
* Gutenberg Blocks: Added native rendering and editing support for nested Group sub-fields, Buttons, and Links inside the Gutenberg Block editor.
* Core: Bumped plugin version and database migration schema to 2.1.0.

= 2.0.0 — 2026-11-20 =
* Assets: Added official high-resolution 128x128 and 256x256 icon assets (`icon-128x128.png`, `icon-256x256.png`) adhering strictly to WordPress.org directory specifications.
* New: Added non-intrusive, milestone-based 5-star review encouragement notice for active site administrators.
* SEO & Ranking: Enhanced WordPress.org search tags and added high-intent ACF alternative FAQ.
* Maintained: Official plugin title retained as "MetaForge Engine – Custom Fields".
* Core: Bumped plugin version and database migration version to 2.0.0.

= 1.0.9 — 2026-11-19 =
* Fixed: Preserved Accordion open/collapse states across post saves and refreshes with persistent hidden state (_mfe_open) and client-side storage fallback.
* New: Sequential numbering (1, 2, 3...) and sequence badges (#1, #2, #3) for Flexible Content layouts with real-time re-indexing on add, remove, and drag-and-drop sort.
* Improved: Official plugin title updated to "MetaForge Engine – Custom Fields" for high-impact search SEO discoverability.
* Improved: Refreshed official WordPress.org banner assets (banner-1544x500.png, banner-772x250.png).
* Improved: Modernized Pro license screen with 2-column responsive layout, dedicated Update Information sidebar, and 1-click update checks.
* Core: Bumped plugin version and database migration version to 1.0.9.

= 1.0.8 — 2026-11-17 =
* New: Nested Tab Sub-Fields container support allowing direct field creation inside Tab containers in the visual builder.
* New: Universal Tab Sub-Field DOM rendering across all contexts (post meta boxes, flexible content layouts, repeaters, groups, taxonomies, user profiles, and options pages).
* New: Tab-wise PHP code generation in builder modal (</> button) and field group code export with dynamic frontend tab switcher.
* New: Standardized WordPress screenshot assets (screenshot-1.png through screenshot-7.png) for official WordPress.org plugin directory and dashboard info modal.
* Fixed: Defensive WP_User, WP_Post, and array key id / ID object validation preventing PHP 8 undefined array key warnings.
* Improved: Recursive sanitization and namespaced storage for tab sub-fields, preventing field name collisions between tabs.
* Core: Bumped plugin version and database migration version to 1.0.8.

= 1.0.7 — 2026-11-16 =
* New: Trash & Restore lifecycle module across all list tables (Field Groups, Custom Post Types, Taxonomies, and Options Pages) with soft deletion, permanent deletion, bulk actions, and Empty Trash support.
* New: Item restoration now safely restores items to Draft status, allowing administrators to review layouts and configurations before publishing.
* New: Duplicate slug and key collision detection upon restore, automatically calculating unique identifiers if active items share the same slug.
* Improved: Field builder dropdown now permanently displays all 28 field types across all 5 categories, with companion PRO field types clearly indicated and disabled until a Pro license key is activated.
* Improved: Added selection guard and upgrade prompt modal in JavaScript when unlicensed PRO field types are selected.
* UI: Unified danger confirmation modal styling with red warning icon and red action buttons across all delete and trash operations.
* UI: Immediate list table views refresh on soft delete, displaying updated All and Trash counts without requiring a manual page reload.
* Fixed: Resolved empty state placeholder masking list tables when navigating to the Trash view in Taxonomies and Options Pages.
* Core: Bumped plugin version and database migration version to 1.0.7.

= 1.0.6 — 2026-11-13 =
* Improved: Updated SearchnScore Solutions author URL to searchnscore.com across plugin headers, navigation header badges, and admin footers.
* Improved: Refreshed official brand logo icons in plugin assets.
* Improved: Enhanced "Switch to MetaForge" ACF migration UI to accurately detect already-converted field groups, displaying completion badges, direct edit links, and adaptive "Re-sync" actions.
* Fixed: Resolved repeated conversion notice by cross-referencing existing MetaForge field groups against detected external ACF field groups.

= 1.0.5 — 2026-11-03 =

**Display Layout Modes (Block, Row, Table, Tabs)**
* Improved: Restored standard vertical Block layout baseline with full-width fields, stacked labels, and clean container spacing.
* New: Row layout (20/80 side-by-side split) featuring 20% left label column with slate background and right divider, and 80% full-width input controls.
* Improved: Nested group, repeater, and flexible content fields inside Row layout now expand to 100% full-width cards, eliminating horizontal squishing.
* Fixed: Unified Tab view content UI across all Page and Post edit screens, presenting a modern 20/80 side-by-side label and input distribution with slate headers and seamless tab container integration.
* Fixed: Corrected Button and Link field alignment in Tab view UI, ensuring identical 18px left margin alignment with standard inputs, vertical centering, and refined preview pill styling.
* Fixed: Resolved horizontal checkbox and radio button flow in Row layout and Tab panels, preventing unwanted vertical stacking and cross-axis centering.
* Fixed: Strictly eliminated duplicate and leftover tab divider headings at the bottom of metabox and group card containers.
* Fixed: Resolved issue where field groups containing tab dividers were erroneously hidden on post add/edit screens due to overly broad descendant selector matching.
* Improved: Balanced Table column distribution preventing column squishing and text overlapping, with proportional column budgeting across all fields.
* Fixed: Eliminated redundant horizontal scroll on table views when all columns fit within viewport bounds.
* Fixed: Resolved checkbox and radio choice group layout overrides, ensuring generous 18px horizontal spacing and 8px box-to-label separation across both manually created and ACF-imported field groups.
* Fixed: Strictly aligned checkbox and radio choice groups flush left in Table layout columns, eliminating staggered zig-zag indentations.
* Fixed: Corrected Tab navigation alignment, removed extraneous left padding offset, and ensured proper baseline border integration for seamless tab switching.
* Fixed: Resolved issue where single tab sections displayed duplicate tabs ("Tab 1", "Tab 2") by ensuring nested tab endpoint dividers within Row and Table containers are properly identified, retaining configured tab labels and cleanly placing subsequent fields below the tab structure.
* Fixed: Nested group and repeater fields inside Table cells preserve internal labels and retain proper column containment.

**Conditional Logic**
* Fixed: Resolved display override conflicts where layout rules overrode .mfe-condition-hidden, ensuring fields conditionally controlled by radio buttons and checkboxes reliably toggle visibility.
* Improved: Enhanced conditional logic watcher matching to support both value attributes and label text for radio buttons, with multi-level scope discovery across nested containers.

**Tools & Migration**
* New: Added zero-lock fallback auto-conversion of ACF Repeater fields to Group fields during migration when MetaForge Pro is deactivated, preserving 100% of subfields and database values.
* New: Automatic re-sync of conditional logic rules and condition sources when clicking 'Re-sync Choices' on Checkbox, Radio, and Select fields.
* Fixed: Preserved choice field layout ('horizontal' vs 'vertical') and auto-populated raw choices string when importing ACF field groups via JSON.
* Fixed: Corrected success and notice message alignment in admin panels.


= 1.0.4 — 2026-10-30 =

**Post-Edit Screen & Layout Enhancements**
* Improved: Modernized post/page edit metabox styling with clean frameless containers, eliminating redundant outer borders and padding.
* Fixed: Removed redundant field group title rendering inside post-edit metaboxes.
* Improved: Removed horizontal dividing border below Group and Sub-Group card headers for a seamless card body flow.

**Field Builder & Conditional Logic**
* Fixed: Resolved Conditional Logic rule rows visibility issue caused by .mfe-hidden CSS !important conflict on .mfe-condition-rules-wrap.
* Improved: Updated metaforge_refresh_condition_fields to discover condition sources across all siblings (before and after), ancestor scopes, and top-level fields.
* New: Native WordPress Iris Color Picker (wp-color-picker) integration with interactive popup color wheel, hex input, default palette, and Clear button.
* Fixed: Added dual template prefix matching (/(?:MetaForge|MFE)_FIELD_PREFIX/g) in dynamic field and sub-field insertion.
* Fixed: Resolved Textarea 'New Lines' and 'Rows' settings persistence on field group save, and prevented duplicate <br> break tags in template code and value formatting.

**Select & Choices UI**
* Fixed: Real-time copy badge generation in .mfe-choices-copy-col while typing or clicking 'Re-sync Choices', eliminating the need to save the field group first.
* Improved: Implemented dynamic line-height alignment (28px) and instantaneous vertical scrolling in .mfe-choices-wrap with mouse wheel forwarding.

**Code Generator & Block Settings**
* Fixed: Full recursive subfield extraction for Group fields (e.g. Layouts) in the PHP Template Code modal.
* Fixed: Removed forced redirection to Block Settings on field group save, and resolved .mfe-hidden conflict when toggling 'Enable Gutenberg Block'.

= 1.0.3 — 2026-10-29 =

**UI & Field Enhancements**
* New: Differentiated Group and nested Sub-Group fields on post/page edit screens using semantic heading tags (H3 for root groups, H4 for nested sub-groups), icon badges, and clean card containers (.mfe-group-card).
* New: Redesigned Color Picker field UI with a compact inline layout, custom rounded swatch preview box, uppercase monospace hex input with `#` prefix, 8 quick preset color dots, and one-click default reset button.
* Improved: Real-time synchronization across color picker swatch, native color dialog, text hex input, presets, and reset buttons in `assets/js/field.js`.
* Fixed: Field body accordion expand/collapse toggle behavior in field builder views.

**PHP Code Generator & Template Logic**
* Fixed: Resolved variable collision and duplicate variable naming in the PHP template code generator when nested groups or multiple sub-groups share identical field slugs (e.g., `title`), automatically scoping sub-group variables (e.g., `$banner_layout_title` vs `$about_layout_title`).
* New: Added semantic sub-group comments (`<!-- Sub-Group: {label} -->`) and container wrapper elements in generated frontend HTML markup for nested groups.

**Core & Stability**
* Fixed: Syntax error fix in `FieldManager.php` and verified binary equality across release distribution trees.

= 1.0.2 — 2026-10-28 =

**Core & Field Formatting**
* New: Dynamic image return format options ('array', 'url', 'id') in field group settings, format value engine, and PHP template code generator.
* New: Universal theme compatibility aliases (`get_field()`, `the_field()`, `have_rows()`, `the_row()`, `get_sub_field()`, `reset_rows()`) for seamless migration from legacy field engines.
* New: Recursive repeater and group sub-field value formatter (`metaforge_format_field()`).
* Fixed: Image URL resolution fallback when `image_downsize()` returns false (e.g. for PNGs, SVGs, or uncompressed media), ensuring reliable fallback to `wp_get_attachment_url()`. Built-in template generator updated with dual fallback.

**Admin UI & Builder Improvements**
* New: Auto-dismissing toast notifications (4s for success, 10s for warnings/errors) with manual close button and hover-pause behavior.
* New: URL query parameter cleaner removing `?saved=1` on load so page refresh does not re-display old messages.
* Improved: Gutenberg Block Settings tab automatically remains active upon saving when block registration is enabled.
* Security: Replaced unescaped `$pro_disabled_attr` with WordPress native `disabled()` helper across all companion Pro field selector options for strict WordPress Security escaping compliance (`WordPress.Security.EscapeOutput`).

= 1.0.1 — 2026-10-27 =

**Field Builder & UI Improvements**
* Improved: Companion Pro field types (Repeater, Flexible Content, Gallery, Relationship, oEmbed, Icon Picker, Code Snippet, Accordion) now display in the field type selector with clear '(PRO Only)' indicators and disabled status when MetaForge Pro is installed without an active license key.
* Improved: Prevented invalid field group configuration saves when attempting to add unlicensed Pro fields without proper activation.

**Documentation & Repository Optimization**
* Documentation: Complete overhaul of the Frequently Asked Questions (FAQ) section with 14 comprehensive questions addressing developer workflows, zero lock-in guarantees, and performance benchmarks.
* Documentation: Added real-world theme template code examples demonstrating `metaforge_get_field()`, `metaforge_the_field()`, `metaforge_have_rows()`, and `metaforge_the_row()`.
* Documentation: Added detailed explanations of database storage architecture (`wp_postmeta`, `wp_termmeta`, `wp_options`) and single-read performance caching to eliminate N+1 query loops.
* Documentation: Detailed the 1-Click Migration scanner under MetaForge → Tools for converting existing Advanced Custom Fields groups into native MetaForge schemas.
* Documentation: Refined repository search tags (`advanced custom fields, custom fields, field builder, meta box, custom post type`) and tagline for improved WordPress.org directory indexing.
* Documentation: Standardized phrasing across plugin descriptions and documentation headers.

= 1.0.0 — 2026-10-07 =

**First Stable Public Release — WordPress.org Directory Release**
* Official WordPress.org directory submission and comprehensive review compliance.
* 20 Core free field types: Text, Textarea, Number, Range / Slider, Checkbox, Radio, True/False, Link, Button / CTA, Color Picker, DateTime, Image, File, WYSIWYG, Select, Post Type Selector, Taxonomy, User, Group, and Tab.
* 8 MetaForge Pro field types decoupled to companion plugin (`metaforge-pro`): Repeater, Flexible Content, Gallery, Relationship, oEmbed, Icon Picker, Code Snippet, and Accordion.
* Security: Removed arbitrary code and script insertion ("Allow Embed Code" option and embed modal removed from free builder; standard WordPress sanitizers enforced on all fields).
* Security: Hardened script-context JSON-LD output in Schema Generator using JSON_HEX_TAG to prevent script block breakout.
* Security: Context-appropriate late output escaping applied across all admin templates, eliminating unescaped echoes.
* Security: Shortcode [metaforge_field] return values sanitized and escaped using esc_html and wp_kses_post.
* Standards: Consistent >= 4 character distinctive prefixing standardized across entire codebase (metaforge_ / METAFORGE_ / MetaForge_).
* Standards: "Tested up to" declared strictly in readme.txt only (removed from main PHP plugin header).
* Libraries: Upgraded bundled Select2 to official stable release 4.1.0 (removed pre-release tags).
* External Services: Eliminated external image service calls in favor of 100% self-contained local SVG placeholder generation.
* Multi-Provider AI Core Engine with OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter support with verified HTTP 200 terms and privacy agreements.
* AI Layout Assistant for generating field groups from natural language prompts.
* Visual Custom Post Type & Taxonomy builders with drag-and-drop ordering.
* Gutenberg Block Bridge for rendering field groups as native editor blocks.
* Global Options Pages with unlimited sub-pages.
* Full REST API endpoints for all registered fields and field groups.
* WP-CLI `wp metaforge sync` command for CI/CD workflows.
* Zero Lock-In architecture with JSON sync and native WordPress meta storage.

**Performance**
* Instant field toggle in builder UI — eliminated jQuery animation layout thrashing.
* Removed redundant page-load event loop that caused 10-second browser freezes on complex field groups.
* Batch database operations for post/taxonomy reordering.

= 0.5.5 — 2026-08-27 =

**Developed**
* New: Added modern field types: Range / Slider (`MetaForge_RangeField`) and Button / CTA (`MetaForge_ButtonField`).
* New: Added **System Logs & Audit Trail** tab in **MetaForge → Tools** with event type filtering, one-click log copy, and nonce-protected log clearing.
* New: Added **Switch to MetaForge** non-destructive 1-Click direct database migration tool in **MetaForge → Tools**.
* New: Added Gutenberg theme block template overrides (`template-parts/blocks/{slug}.php` and `blocks/{slug}.php`) with automatic field variable extraction.
* New: Integrated high-performance SPL class autoloader for dynamic lazy-loading of all `MetaForge_*` classes.

**Security & Performance**
* Security: Removed standalone unauthenticated scripts from distribution and replaced with authenticated, capability-protected admin views.
* Security: Hardened JSON Sync file paths against path traversal with canonical realpath checks.
* Security: Enhanced AI API remote client with SSL validation, timeout handling, and secure error reporting.
* Performance: Replaced iterative post reorder updates with high-speed `$wpdb` batch updates and cache flushing, reducing reorder execution time on 500+ items from ~10s to ~30ms.
* Performance: Added automatic transient cache invalidation hooks on field group save, delete, trash, and restore.

= 0.5.4 — 2026-07-23 =

**Developed**
* New: Added **Rows** and **New Lines** (`Automatically add <br>`, `Automatically add paragraphs`, `No Formatting`) Presentation options for **Textarea** fields with dynamic backend render and frontend output formatters.
* New: Defensive `function_exists` wrappers added across public helper functions (`metaforge_get_field`, `metaforge_the_field`, etc.) guaranteeing site uptime and zero lock-in even when MetaForge Engine is deactivated.
* New: Added `metaforge_the_field($field_name, $post_id)` public developer function to directly echo formatted field values.

**Improved & Fixed**
* Improved: Defensive `if (!function_exists(...))` wrappers added across all public developer API functions in `api/functions.php`.
* Fixed: Removed background debug logging calls from `TaxonomyOrderManager.php`, eliminating disk write overhead on term queries.


= 0.5.3 — 2026-07-22 =

**Developed**
* New: WordPress User Selector field (`MetaForge_UserField`) supporting role filters, multi-select, and `WP_User` object outputs.
* New: Tab (`MetaForge_TabField`) UI dividers for meta box form organization.
* New: Native MetaForge developer loop helper functions (`metaforge_have_rows()`, `metaforge_the_row()`, `metaforge_get_sub_field()`, `metaforge_reset_rows()`).
* New: Built-in front-end shortcode `[metaforge_field name="field_name"]` with post_id override.
* New: Writable REST API support (`update_callback`) for custom field endpoints.
* New: WP-CLI integration command (`wp metaforge sync`) for CI/CD environments.

**Improved & Security**
* Improved: Relational and taxonomy field formatting now uses single batched `get_posts()` and `update_meta_cache()` calls, eliminating N+1 database queries.
* Improved: In-memory REST API field group configuration caching.
* Security: Added AES-256-CBC encryption key security warnings in AI Settings UI.


= 0.5.0 — 2026-07-01 =

**Developed**
* New: Drag-and-drop Visual Reordering Engine for Custom Post Types (`MetaForge_PostOrderManager`) and Taxonomy terms (`MetaForge_TaxonomyOrderManager`).
* New: Color Picker (`MetaForge_ColorPickerField`) and DateTime (`MetaForge_DateTimeField`) field types.

**Improved**
* Improved: Enhanced location rule matcher for taxonomy pages and user profile edit screens.


= 0.4.0 — 2026-06-04 =

**Developed**
* New: Live DOM-based PHP Code Generator inside the Field Group Builder — updates instantly as fields are edited without requiring a save.
* New: Dynamic select field placeholder generation based on field labels (e.g., "— Select Page Type —").

**Improved & Fixed**
* Improved: Field duplication performs a deep copy of form state including select values, textarea content, and radio/checkbox checked states.
* Improved: Builder field property regex now handles all field attributes for robust index renumbering.
* Fixed: Select, PostType, and Taxonomy dropdown fields showing blank empty options instead of descriptive placeholders.
* Fixed: Builder field renumbering dropping `taxonomy_slug`, `dynamic_source`, and `appearance` attributes during reorder.


= 0.3.0 — 2026-05-10 =

**Developed**
* New: Enterprise REST API Controller (`MetaForge_RestController`) for field schema inspection and value endpoints.
* New: Global Options Page Manager (`MetaForge_OptionsPageManager`) backed by the `metaforge_options` post type.
* New: Gutenberg Block Bridge (`MetaForge_BlockBridge`) converting field groups to native Gutenberg blocks (`metaforge/` block registry).
* New: AI Chat Panel with Layout Assistant Wizard and Fresh Layout Wizard.
* New: JSON Import/Export via AI chat interface and admin settings.


= 0.2.0 — 2026-04-01 =

**Developed**
* New: Multi-provider AI API Client (`MetaForge_APIClient`) supporting OpenAI (Completions & Responses API), Anthropic Claude, Google Gemini, and Groq (Llama).
* New: Dynamic relational fields (Post Type Selector, Taxonomy field with dynamic AJAX dependencies, Relationship field with live search populator).
* New: Local JSON Sync Manager (`MetaForge_JSONSyncManager`) for Git version control.


= 0.1.0 — 2026-02-15 =

**Developed**
* Initial public release with core engine architecture (`MetaForge_Loader`, `MetaForge_FieldManager`, `MetaForge_Field_Registry`).
* Visual Custom Post Type (`MetaForge_PostTypeManager`) and Taxonomy (`MetaForge_TaxonomyManager`) managers.
* Basic field types (Text, Textarea, Number, Checkbox, Radio, True/False, Link, Image, File, WYSIWYG, Group).
* Meta box rendering, location rules, and WP_List_Table field group management interface.
