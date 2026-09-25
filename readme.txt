=== MetaForge Engine ===
Contributors: searchnscoresolutions
Tags: custom fields, field builder, repeater fields, flexible content, acf alternative, nested fields, custom meta fields, dynamic fields, layout builder, post types
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress custom field builder & ACF alternative. Create repeater fields, nested fields, flexible content, and dynamic meta with zero lock-in.

== Description ==

**MetaForge Engine** is a high-performance **WordPress custom field builder** and modern **ACF alternative** engineered for developers who demand clean architecture, fast execution, and guaranteed **Zero Lock-In**.

Whether you are building complex enterprise content models, repeatable UI components, nested data structures, or modular block layouts, MetaForge Engine delivers a visual field builder, a robust developer PHP API, and deep multi-provider AI assistance without database bloat or proprietary format traps.

---

### Why WordPress Developers Choose MetaForge Engine

*   **WordPress Custom Field Builder with Clean Database Architecture**: Create structured custom meta boxes across posts, pages, custom post types, taxonomy terms, user profiles, and global options pages. All metadata is stored in standard WordPress core tables (`wp_postmeta`, `wp_termmeta`, `wp_options`) without cryptic serialization or proprietary locks.
*   **WordPress Repeater Fields with High-Performance Arrays**: Manage repeatable sets of subfields with intuitive drag-and-drop reordering, instantaneous DOM cloning, and single-transient cache indexing that completely eliminates N+1 query loops on high-traffic sites.
*   **WordPress Nested Fields & Multi-Dimensional Hierarchies**: Build complex, multi-level data models (e.g. Schedule > Days > Sessions > Speakers) with unlimited nesting depth, memory-safe iteration, and clean PHP template syntax.
*   **WordPress Flexible Content & Modular Layout Builder**: Empower content editors with a modular section builder. Define reusable row layouts (Hero, Features Grid, Call to Action, Testimonials) while developers retain complete control over semantic HTML markup and template dispatching.
*   **Modern ACF Alternative with 1-Click Migration**: Seamlessly migrate existing Advanced Custom Fields (ACF) field groups in a single click via **MetaForge → Tools → Switch to MetaForge**. Full template compatibility mode allows existing `get_field()` and `have_rows()` codebases to transition smoothly without site downtime.
*   **WordPress Dynamic Fields & Relational Bindings**: Connect custom post types with dynamic AJAX dependencies, taxonomy terms, bidirectional user selectors, and custom query sorting hooks (`metaforge_post_order`, `metaforge_term_order`).
*   **Gutenberg Block Bridge**: Transform any field group into a native WordPress block (`metaforge/` block registry) with zero React or JavaScript boilerplate. Customize block rendering using standard PHP template overrides (`template-parts/blocks/{slug}.php`).
*   **Enterprise Multi-Provider AI Core**: Integrate OpenAI (ChatGPT & Responses API), Anthropic Claude, Google Gemini, Groq (Llama), DeepSeek, or OpenRouter to generate field groups, schemas, and realistic mock data from natural language prompts.
*   **Guaranteed Zero Lock-In**: Built-in template functions (`metaforge_get_field()`, `metaforge_have_rows()`, etc.) are defensively wrapped with `function_exists()`. If MetaForge Engine is ever deactivated, your templates remain safe from fatal PHP errors, and all custom meta remains 100% accessible via native WordPress `get_post_meta()` calls.

---

### Developer PHP Template API & Real-World Examples

MetaForge Engine provides a developer-friendly PHP template API designed for fast theme and plugin development:

#### 1. Standard Custom Meta Field Retrieval
```php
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
```

#### 2. High-Performance Repeater Field Loop
```php
<?php
// Loop through a repeater field using standard row syntax
if (metaforge_have_rows('pricing_features')) : ?>
    <ul class="features-list">
        <?php while (metaforge_have_rows('pricing_features')) : metaforge_the_row(); ?>
            <li>
                <span class="icon"><?php echo esc_html(metaforge_get_sub_field('icon_class')); ?></span>
                <strong><?php echo esc_html(metaforge_get_sub_field('feature_title')); ?></strong>:
                <?php echo esc_html(metaforge_get_sub_field('feature_description')); ?>
            </li>
        <?php endwhile; ?>
    </ul>
    <?php metaforge_reset_rows(); ?>
<?php endif; ?>
```

#### 3. Nested Fields & Multi-Level Repeater Hierarchy
```php
<?php
// 3-Level nested hierarchy: Conference Days > Track Sessions > Speakers
if (metaforge_have_rows('conference_days')) : ?>
    <div class="conference-schedule">
        <?php while (metaforge_have_rows('conference_days')) : metaforge_the_row(); ?>
            <h3><?php echo esc_html(metaforge_get_sub_field('day_label')); ?></h3>
            
            <?php if (metaforge_have_rows('sessions')) : ?>
                <div class="sessions-grid">
                    <?php while (metaforge_have_rows('sessions')) : metaforge_the_row(); ?>
                        <div class="session-card">
                            <h4><?php echo esc_html(metaforge_get_sub_field('session_title')); ?></h4>
                            <span class="time"><?php echo esc_html(metaforge_get_sub_field('start_time')); ?></span>

                            <?php if (metaforge_have_rows('speakers')) : ?>
                                <ul class="speakers-list">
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

#### 4. Flexible Content Layout Builder Dispatcher
```php
<?php
// Modular flexible layout builder dispatcher
if (metaforge_have_rows('page_sections')) :
    while (metaforge_have_rows('page_sections')) : metaforge_the_row();
        $layout = metaforge_get_row_layout();
        // Dispatches to template-parts/blocks/{layout}.php
        get_template_part('template-parts/blocks/' . sanitize_file_name($layout));
    endwhile;
    metaforge_reset_rows();
endif;
?>
```

#### 5. Programmatic Field Group Registration via PHP
```php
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
                    'key'   => 'field_prop_gallery',
                    'label' => 'Property Gallery',
                    'name'  => 'property_gallery',
                    'type'  => 'gallery',
                ]
            ]
        ]);
    }
});
```

---

### 28 Supported Field Types

1. **Text**: Single-line text with character counters, prepends/appends, and HTML5 validation.
2. **Textarea**: Multi-line text with customizable row height and `<br>` or `<p>` auto-formatting.
3. **Number**: Integer or floating decimal with min, max, and step boundaries.
4. **Range / Slider**: Interactive slider UI for numeric values.
5. **Checkbox**: Multi-value checkbox group with dynamic layout direction.
6. **Radio**: Single-selection radio button list.
7. **True / False**: Binary toggle switch with custom affirmative/negative labels.
8. **Link**: Comprehensive URL picker supporting internal post selection, target, and link text.
9. **Button / CTA**: Action button configurator with URL, label, styling, and target attributes.
10. **Color Picker**: Iris-based color selector with hex and rgba support.
11. **Date & Time Picker**: Customizable date, time, and datetime inputs with format presets.
12. **Image**: Media modal selector returning structured array, image URL, or attachment ID.
13. **File**: Secure media uploader supporting document and asset file types.
14. **WYSIWYG Editor**: Full WordPress TinyMCE / visual rich-text editor.
15. **Select**: Dropdown menu supporting single or multi-select with search filtering.
16. **Post Type Selector**: Dynamic post picker with post type filtering and object return formats.
17. **Taxonomy**: Term selector with dynamic AJAX bindings connected to post type selectors.
18. **User Selector**: User profile picker filtered by user role and capabilities.
19. **Group**: Nested associative subfield containers for structured object grouping.
20. **Tab**: Visual section dividers for organizing large meta boxes into clean tabs.
21. **Repeater**: High-performance repeatable subfield matrix with drag-and-drop sorting.
22. **Flexible Content**: Multi-layout modular block builder for dynamic page composition.
23. **Gallery**: Multi-image batch uploader with drag-and-drop ordering.
24. **Relationship**: Bidirectional post relational selector with live search filtering.
25. **oEmbed**: Embed video, audio, and rich media with responsive aspect wrappers.
26. **Icon Picker**: Visual vector icon selector.
27. **Code Editor**: Syntax-highlighted code container (HTML, CSS, JS, JSON, PHP).
28. **Accordion**: Collapsible interface panels for complex admin forms.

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

MetaForge Engine integrates optional third-party AI service providers to power its AI Layout Assistant, Schema Generator, and Content Generation tools. MetaForge Engine supports the official WordPress 7.0+ Core AI Client (`wp_ai_client_prompt()`), allowing site administrators to use centralized AI providers configured under Settings > Connectors. For sites running earlier WordPress versions (WP 6.x) or users who wish to supply their own API keys, MetaForge Engine connects directly to user-configured LLM providers. These services are only invoked when a site administrator explicitly configures an API key under MetaForge -> AI Settings and initiates an AI generation action.

1. OpenAI API
* Service: OpenAI LLM APIs (ChatGPT & Responses API)
* Purpose: Powering natural language field schema generation and content creation.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when OpenAI is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://openai.com/policies/terms-of-use/
* Privacy Policy: https://openai.com/policies/privacy-policy/

2. Anthropic Claude API
* Service: Anthropic Messages API
* Purpose: Powering natural language field schema generation and content creation.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when Anthropic is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://www.anthropic.com/legal/terms
* Privacy Policy: https://www.anthropic.com/legal/privacy

3. Google Gemini API
* Service: Google Generative AI API
* Purpose: Powering natural language field schema generation and content creation.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when Google Gemini is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://ai.google.dev/terms
* Privacy Policy: https://policies.google.com/privacy

4. Groq API
* Service: Groq LPU Inference Cloud API
* Purpose: Fast natural language field schema generation and content creation using open models.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when Groq is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://groq.com/terms-of-use/
* Privacy Policy: https://groq.com/privacy-policy/

5. DeepSeek API
* Service: DeepSeek API
* Purpose: Powering natural language field schema generation and content creation.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when DeepSeek is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://cdn.deepseek.com/policies/en-US/deepseek-open-platform-terms-of-service.html
* Privacy Policy: https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html

6. OpenRouter API
* Service: OpenRouter LLM Gateway
* Purpose: Routing natural language prompts to user-selected AI models.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when OpenRouter is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://openrouter.ai/terms
* Privacy Policy: https://openrouter.ai/privacy

---

== Copyright and 3rd Party Libraries ==

MetaForge Engine bundles the following open-source third-party libraries:

* Select2:
    * Source: https://github.com/select2/select2
    * License: MIT (https://github.com/select2/select2/blob/master/LICENSE.md)
    * Copyright: (c) 2012-2020 Kevin Brown, Igor Vaynberg, and Select2 contributors

* SortableJS:
    * Source: https://github.com/SortableJS/Sortable
    * License: MIT (https://github.com/SortableJS/Sortable/blob/master/LICENSE)
    * Copyright: (c) 2019-2024 Lebedev Konstantin and SortableJS contributors

---

== Installation ==

1. Upload the `metaforge-engine` directory to the `/wp-content/plugins/` directory (or upload the `.zip` via **Plugins → Add New → Upload Plugin**).
2. Activate **MetaForge Engine** through the **Plugins** menu in WordPress.
3. Access **MetaForge** from the WordPress admin sidebar menu.

---

== Post-Activation Setup ==

1. **Configure AI Settings**: Navigate to **MetaForge → AI Settings** and enter your API key (OpenAI, Anthropic, Gemini, Groq, DeepSeek, or OpenRouter), or define `MetaForge_AI_API_KEY` in `wp-config.php`.
2. **Create Custom Post Types & Taxonomies**: Use the **MetaForge → Post Types** and **MetaForge → Taxonomies** menus to register custom content structures.
3. **Build Field Groups**: Go to **MetaForge → Field Groups** to create new field groups or use the **AI Layout Assistant** to generate them from natural language.
4. **Setup Git JSON Sync**: Enable JSON Sync under settings to commit field group definitions directly into your Git repository.

== Frequently Asked Questions ==

= Is MetaForge Engine free to use? =
Yes! MetaForge Engine is 100% GPL-licensed open source software. All 28 field types, post type builders, taxonomy tools, and developer API functions are completely free.

= How does MetaForge Engine compare as an ACF alternative? =
MetaForge Engine was designed from the ground up as a modern, lightweight alternative to Advanced Custom Fields (ACF). It provides familiar developer workflows (`metaforge_get_field()`, `metaforge_have_rows()`, `metaforge_the_row()`) alongside significant architectural improvements: single-transient configuration caching to eliminate N+1 database queries, native multi-provider AI schema generation, built-in visual custom post type & taxonomy managers, drag-and-drop post/term ordering, and a 1-click ACF migration tool under MetaForge → Tools.

= Where are my custom field values stored? =
All field data is stored unencrypted in standard WordPress database tables (`wp_postmeta`, `wp_termmeta`, `wp_options`). There is zero proprietary data lock-in. Field values can be retrieved at any time using native WordPress functions like `get_post_meta($post_id, 'field_name', true)`.

= How do repeater fields and nested fields perform on high-traffic sites? =
Traditional WordPress custom field plugins often execute one database query per subfield per row, creating severe performance degradation (hundreds of SQL queries per page). MetaForge Engine bundles repeater rows and multidimensional nested fields into optimized JSON structures while indexing searchable keys, resolving entire repeater trees in a single database read with memory-safe loops.

= How does the Flexible Content field builder work? =
MetaForge Engine's Flexible Content field allows content creators to stack customizable layouts (e.g. Hero Banner, Two Columns, Quote, Feature Grid) in any order. In theme templates, developers use `metaforge_have_rows('page_sections')` and `metaforge_get_row_layout()` to dynamically include semantic template parts via `get_template_part('template-parts/blocks/' . $layout)`.

= Can I register field groups locally in PHP instead of the database? =
Yes! MetaForge Engine includes full support for programmatic field group registration via `metaforge_add_local_field_group()`. You can define field groups in your theme's `functions.php` or a custom functionality plugin, making them completely version-controlled without database dependencies.

= How does the 1-click migration from Advanced Custom Fields (ACF) work? =
Under MetaForge → Tools → Switch to MetaForge, the plugin automatically detects existing `acf-field-group` and `acf-field` posts in your database and converts their configuration schemas into native MetaForge format. Your existing template code can either use MetaForge's template compatibility mode or be migrated to `metaforge_*` functions at your own pace.

= Can I use custom fields on Taxonomies, User Profiles, and Options Pages? =
Yes. MetaForge Engine includes full location rule targeting for Custom Post Types, Pages, Posts, Categories, Tags, Custom Taxonomies, User Profile screens, and custom Global Options Pages registered via the Options Page Manager.

= What happens if MetaForge Engine is deactivated? Will my site crash? =
No. MetaForge Engine enforces a strict Zero Lock-In architecture. All public helper functions (`metaforge_get_field()`, `metaforge_the_field()`, `metaforge_have_rows()`, etc.) are defensively wrapped with `function_exists()`. If the plugin is ever deactivated, your site templates will continue executing without fatal PHP errors, and all your raw custom meta remains accessible via standard WordPress `get_post_meta()` calls.

= How does the AI Assistant work? =
MetaForge Engine includes multi-provider support for OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter. You provide your own API key under MetaForge → AI Settings, or define `MetaForge_AI_API_KEY` in `wp-config.php`.

= Is user data tracked or sent remotely? =
No. MetaForge Engine does not track site users, collect telemetry, or transmit any background phone-home data. All AI conversational memory is stored strictly within your local WordPress database (`wp_metaforge_ai_memory`).

== Screenshots ==

1. Visual Field Group Builder with drag-and-drop field reordering and live PHP code generator.
2. AI Layout Assistant generating custom field schemas from natural language prompts.
3. Post Type and Custom Taxonomy visual manager dashboard.
4. Field type configuration panel with presentation options and location rules.

== Upgrade Notice ==

= 1.0.0 =
First stable public release on WordPress.org. Includes 20+ field types, AI Layout Assistant, visual builders for Custom Post Types & Taxonomies, and zero lock-in architecture.

== Changelog ==

= 1.0.0 — 2026-09-09 =

**First Stable Public Release**
* Official WordPress.org directory submission.
* 20 Core free field types: Text, Textarea, Number, Range / Slider, Checkbox, Radio, True/False, Link, Button / CTA, Color Picker, DateTime, Image, File, WYSIWYG, Select, Post Type Selector, Taxonomy, User, Group, and Tab.
* Multi-Provider AI Core Engine with OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter support.
* AI Layout Assistant for generating field groups from natural language prompts.
* Visual Custom Post Type & Taxonomy builders with drag-and-drop ordering.
* Gutenberg Block Bridge for rendering field groups as native editor blocks.
* Global Options Pages with unlimited sub-pages.
* Full REST API endpoints for all registered fields and field groups.
* WP-CLI `wp metaforge sync` command for CI/CD workflows.
* Zero Lock-In architecture with JSON sync and native WordPress meta storage.
* WordPress.org Plugin Check (PCP) compliance verified.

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
* New: User Role & Capability Manager (`MetaForge_RoleManager`) for administrative capability control (`manage_metaforge`).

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