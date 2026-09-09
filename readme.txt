=== MetaForge Engine ===
Contributors: searchnscoresolutions
Tags: custom fields, custom post types, ai, metadata, gutenberg
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered Custom Fields, Custom Post Types, Taxonomies, Global Options Pages, and Zero Lock-In Metadata Engine for WordPress.

== Description ==

**MetaForge Engine** is an enterprise-grade WordPress content management architecture that combines traditional robust field mapping with dynamic, AI-assisted tools, Gutenberg block bridging, custom post ordering, and guaranteed **Zero Lock-In**.

Whether you are building complex client websites, custom post types, dynamic layout blocks, or enterprise web applications, MetaForge Engine provides an intuitive visual builder alongside a developer-friendly PHP API and multi-provider AI engine.

---

### Key Highlights & Features

*   **Multi-Provider AI Core Engine**
    *   **Unified Multi-LLM Support**: Built-in integrations for **OpenAI (ChatGPT & Responses API)**, **Anthropic Claude**, **Google Gemini**, **Groq (Llama)**, **DeepSeek**, and **OpenRouter**.
    *   **AI Layout Assistant**: Generate full field groups, sub-fields, and location rules from natural language prompts.
    *   **Schema Generator & Mock Data**: Create production-ready field schemas and populate mock fallback content automatically.
    *   **AES-256-CBC Key Encryption**: API keys are securely encrypted in the database using the site's `AUTH_KEY` or loaded directly via `wp-config.php` (`MFE_AI_API_KEY`).

*   **Guaranteed Zero Lock-In & Enterprise Data Ownership**
    *   **Native Core Storage**: All field values are stored in standard WordPress database tables (`wp_postmeta`, `wp_termmeta`, `wp_options`) as unencrypted, standard data formats.
    *   **Auto-Installed MU-Plugin Fallback Drop-in**: Auto-installs a lightweight Must-Use fallback plugin (`wp-content/mu-plugins/metaforge-stub.php`). If MetaForge Engine is deactivated or uninstalled, your front-end pages and image arrays continue rendering smoothly without fatal PHP errors or missing media.
    *   **Git Version Control Sync**: Field group definitions are automatically synchronized to local `.json` files for seamless version control and CI/CD deployment across environments.

*   **28 Enterprise Field Types**
    *   **Basic Inputs**: Text, Textarea (with configurable row height and `<br>`/`<p>` newline formatters), Number, Range / Slider, Checkbox, Radio, True/False, Link, Button / CTA, Color Picker, DateTime, Icon Picker, Code Editor.
    *   **Media & Embeds**: Image, File, WYSIWYG Editor, oEmbed (with live AJAX preview), Multi-Image Gallery (drag-and-drop sortable uploader).
    *   **Relational & Dynamic**: Select, Post Type Selector, Taxonomy (with AJAX dynamic source bindings linked to Post Type Selectors), Relationship (live search populator), User Selector (with role filter).
    *   **Nested & Structural Layouts**: Repeater (drag-and-drop rows with nested sub-fields and empty row controls), Group (nested object fields), Flexible Content (native dynamic section layout builder), Tab & Accordion UI Dividers for meta box organization.

*   **Complete WordPress Administration Suite**
    *   **Custom Post Type Manager**: Visual builder for creating and managing custom post types with rewrite rules, icons, and taxonomy bindings.
    *   **Custom Taxonomy Manager**: Visual taxonomy creation tool.
    *   **Visual Drag-and-Drop Reordering**: High-performance batch ordering engine for CPT posts and taxonomy terms with query sorting hooks (`mfe_term_order`, `mfe_post_order`).
    *   **Global Options Pages**: Create custom admin options pages backed by the `mfe_options_store` post type.
    *   **Role & Capability Manager**: Manage WordPress user roles and granular capability assignments (`manage_metaforge`).
    *   **Tools & System Logs**: Built-in authenticated System Logs viewer, export/import tools, and 1-Click "Switch to MetaForge" competitor field group migration.

*   **Developer API & Integrations**
    *   **Native Developer Loop API**: Built-in template helper functions (`mfe_get_field()`, `mfe_the_field()`, `mfe_have_rows()`, `mfe_the_row()`, `mfe_get_sub_field()`, `mfe_get_repeater()`, `mfe_get_option()`, `mfe_reset_rows()`).
    *   **Live PHP Code Generator**: Generates production-ready, nested PHP extraction logic directly inside the builder.
    *   **Gutenberg Block Bridge**: Automatically converts field groups into native Gutenberg blocks (`mfe/` block registry) with theme template overrides (`blocks/{slug}.php` and `template-parts/blocks/{slug}.php`).
    *   **Writable REST API**: Custom WP REST API endpoints for schema inspection and field value mutations.
    *   **WP-CLI Integration**: Execute `wp metaforge sync` in CI/CD build scripts.
    *   **Shortcode Support**: `[mfe_field name="field_name" post_id="123"]`.

---

== External Services ==

MetaForge Engine integrates optional third-party AI service providers to power its AI Layout Assistant, Schema Generator, and Content Generation tools. These services are only invoked when a site administrator explicitly configures an API key under MetaForge -> AI Settings and initiates an AI generation action.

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
* Terms of Service: https://www.deepseek.com/terms
* Privacy Policy: https://www.deepseek.com/privacy

6. OpenRouter API
* Service: OpenRouter LLM Gateway
* Purpose: Routing natural language prompts to user-selected AI models.
* Data Sent: Admin-provided prompts and field structure context. No user PII is sent.
* Condition: Sent only when OpenRouter is selected as the active AI provider in AI Settings and an AI action is triggered by an administrator.
* Terms of Service: https://openrouter.ai/terms
* Privacy Policy: https://openrouter.ai/privacy

7. MetaForge Remote Helper API (api.metaforge.dev)
* Service: MetaForge Remote Helper Endpoint
* Purpose: Optional licensing fallback check and remote AI helper proxy.
* Data Sent: Site URL, active version, and prompt context when using proxy fallback.
* Condition: Sent only when administrator explicitly initiates remote helper actions or checks plugin updates via MetaForge settings.
* Terms of Service: https://metaforge.dev/terms
* Privacy Policy: https://metaforge.dev/privacy

---

== Installation ==

1. Upload the `metaforge_engine` directory to the `/wp-content/plugins/` directory (or upload the `.zip` via **Plugins → Add New → Upload Plugin**).
2. Activate **MetaForge Engine** through the **Plugins** menu in WordPress.
3. Access **MetaForge** from the WordPress admin sidebar menu.

---

== Post-Activation Setup ==

1. **Configure AI Settings**: Navigate to **MetaForge → AI Settings** and enter your API key (OpenAI, Anthropic, Gemini, Groq, DeepSeek, or OpenRouter), or define `MFE_AI_API_KEY` in `wp-config.php`.
2. **Create Custom Post Types & Taxonomies**: Use the **MetaForge → Post Types** and **MetaForge → Taxonomies** menus to register custom content structures.
3. **Build Field Groups**: Go to **MetaForge → Field Groups** to create new field groups or use the **AI Layout Assistant** to generate them from natural language.
4. **Setup Git JSON Sync**: Enable JSON Sync under settings to commit field group definitions directly into your Git repository.

== Frequently Asked Questions ==

= Is MetaForge Engine free to use? =
Yes! MetaForge Engine is 100% GPL-licensed open source software. All 28 field types, post type builders, taxonomy tools, and developer API functions are completely free.

= Where are my custom field values stored? =
All field data is stored unencrypted in standard WordPress database tables (`wp_postmeta`, `wp_termmeta`, `wp_options`). There is zero proprietary data lock-in.

= How does the AI Assistant work? =
MetaForge Engine includes multi-provider support for OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter. You provide your own API key under **MetaForge → AI Settings**, or define `MFE_AI_API_KEY` in `wp-config.php`.

= Is user data tracked or sent remotely? =
No. MetaForge Engine does not track site users or transmit telemetry without explicit opt-in consent from the site administrator.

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
* 20+ Core field types including Text, Textarea, WYSIWYG, Image, File, Gallery, Select, Checkbox, Radio, True/False, Link, Color Picker, Date/Time, Post Type Selector, Taxonomy, User, Group, Repeater, Flexible Content, Tab, Accordion, Icon Picker, Code Editor, Range Slider, and Button/CTA.
* Multi-Provider AI Core Engine with OpenAI, Anthropic Claude, Google Gemini, Groq, DeepSeek, and OpenRouter support.
* AI Layout Assistant for generating field groups from natural language prompts.
* Visual Custom Post Type & Taxonomy builders with drag-and-drop ordering.
* Gutenberg Block Bridge for rendering field groups as native editor blocks.
* Global Options Pages with unlimited sub-pages.
* Full REST API endpoints for all registered fields and field groups.
* WP-CLI `wp metaforge sync` command for CI/CD workflows.
* Zero Lock-In architecture with JSON sync and MU-plugin fallback stub.
* WordPress.org Plugin Check (PCP) compliance verified.

**Performance**
* Instant field toggle in builder UI — eliminated jQuery animation layout thrashing.
* Removed redundant page-load event loop that caused 10-second browser freezes on complex field groups.
* Batch database operations for post/taxonomy reordering.

= 0.5.5 — 2026-08-27 =

**Developed**
* New: Added 4 Modern Field Types: **Icon Picker** (`MFE_IconPickerField`), **Code Editor** (`MFE_CodeEditorField`), **Range / Slider** (`MFE_RangeField`), and **Button / CTA** (`MFE_ButtonField`).
* New: Added **System Logs & Audit Trail** tab in **MetaForge → Tools** with event type filtering, one-click log copy, and nonce-protected log clearing.
* New: Added **Switch to MetaForge** non-destructive 1-Click direct database migration tool in **MetaForge → Tools**.
* New: Added Gutenberg theme block template overrides (`template-parts/blocks/{slug}.php` and `blocks/{slug}.php`) with automatic field variable extraction.
* New: Integrated high-performance SPL class autoloader for dynamic lazy-loading of all `MFE_*` classes.

**Security & Performance**
* Security: Removed standalone unauthenticated scripts from distribution and replaced with authenticated, capability-protected admin views.
* Security: Hardened JSON Sync file paths against path traversal with canonical realpath checks.
* Security: Updated Remote SaaS licensing client with SSL validation, caching, and local/staging dev bypass.
* Performance: Replaced iterative post reorder updates with high-speed `$wpdb` batch updates and cache flushing, reducing reorder execution time on 500+ items from ~10s to ~30ms.
* Performance: Added automatic transient cache invalidation hooks on field group save, delete, trash, and restore.

= 0.5.4 — 2026-07-23 =

**Developed**
* New: Added **Rows** and **New Lines** (`Automatically add <br>`, `Automatically add paragraphs`, `No Formatting`) Presentation options for **Textarea** fields with dynamic backend render and frontend output formatters.
* New: Relocated **Accept Empty Rows?** setting under the **Presentation** tab for Repeater fields.
* New: Auto-installed Must-Use (MU) fallback drop-in (`wp-content/mu-plugins/metaforge-stub.php`) guaranteeing site uptime, zero lock-in, and smart image array resolution (`_mfe_stub_format`) even when MetaForge Engine is deactivated or uninstalled.
* New: Added `mfe_the_field($field_name, $post_id)` public developer function to directly echo formatted field values.

**Improved & Fixed**
* Improved: Defensive `if (!function_exists(...))` wrappers added across all public developer API functions in `api/functions.php`.
* Fixed: Removed background debug logging calls from `TaxonomyOrderManager.php`, eliminating disk write overhead on term queries.


= 0.5.3 — 2026-07-22 =

**Developed**
* New: Multi-image Gallery field (`MFE_GalleryField`) with media uploader frame, sortable thumbnails, and flexible return formats.
* New: WordPress User Selector field (`MFE_UserField`) supporting role filters, multi-select, and `WP_User` object outputs.
* New: Native Flexible Content Layout Builder field (`MFE_FlexibleContentField`) for dynamic section layouts.
* New: Tab (`MFE_TabField`) and Accordion (`MFE_AccordionField`) UI dividers for meta box form organization.
* New: Native MetaForge developer loop helper functions (`mfe_have_rows()`, `mfe_the_row()`, `mfe_get_sub_field()`, `mfe_reset_rows()`).
* New: Built-in front-end shortcode `[mfe_field name="field_name"]` with post_id override.
* New: Writable REST API support (`update_callback`) for custom field endpoints.
* New: WP-CLI integration command (`wp metaforge sync`) for CI/CD environments.

**Improved & Security**
* Improved: Relational and taxonomy field formatting now uses single batched `get_posts()` and `update_meta_cache()` calls, eliminating N+1 database queries.
* Improved: In-memory REST API field group configuration caching.
* Security: Added AES-256-CBC encryption key security warnings in AI Settings UI.


= 0.5.0 — 2026-07-01 =

**Developed**
* New: Drag-and-drop Visual Reordering Engine for Custom Post Types (`MFE_PostOrderManager`) and Taxonomy terms (`MFE_TaxonomyOrderManager`).
* New: Color Picker (`MFE_ColorPickerField`) and DateTime (`MFE_DateTimeField`) field types.
* New: User Role & Capability Manager (`MFE_RoleManager`) for administrative capability control (`manage_metaforge`).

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
* New: Enterprise REST API Controller (`MFE_RestController`) for field schema inspection and value endpoints.
* New: Global Options Page Manager (`MFE_OptionsPageManager`) backed by the `mfe_options_store` post type.
* New: Gutenberg Block Bridge (`MFE_BlockBridge`) converting field groups to native Gutenberg blocks (`mfe/` block registry).
* New: AI Chat Panel with Layout Assistant Wizard and Fresh Layout Wizard.
* New: JSON Import/Export via AI chat interface and admin settings.


= 0.2.0 — 2026-04-01 =

**Developed**
* New: Multi-provider AI API Client (`MFE_APIClient`) supporting OpenAI (Completions & Responses API), Anthropic Claude, Google Gemini, and Groq (Llama).
* New: Dynamic relational fields (Post Type Selector, Taxonomy field with dynamic AJAX dependencies, Relationship field with live search populator).
* New: Local JSON Sync Manager (`MFE_JSONSyncManager`) for Git version control.


= 0.1.0 — 2026-02-15 =

**Developed**
* Initial public release with core engine architecture (`MFE_Loader`, `MFE_FieldManager`, `MFE_Field_Registry`).
* Visual Custom Post Type (`MFE_PostTypeManager`) and Taxonomy (`MFE_TaxonomyManager`) managers.
* Basic field types (Text, Textarea, Checkbox, Radio, True/False, Link, Image, File, WYSIWYG, Repeater, Group).
* Meta box rendering, location rules, and WP_List_Table field group management interface.

== Third-Party Services ==

MetaForge Engine integrates with third-party Large Language Model (LLM) API providers for optional, user-initiated AI field schema generation and content layout assistance. No data is sent to external services automatically or without explicit user action in the AI Assistant interface.

**Services & Data Sent:**
* **OpenAI API** (https://api.openai.com): User-submitted text prompts are sent when initiating AI field layout assistance using an OpenAI API Key.
  * Privacy Policy: https://openai.com/policies/privacy-policy/
  * Terms of Service: https://openai.com/policies/terms-of-use/
* **Anthropic Claude API** (https://api.anthropic.com): User-submitted text prompts are sent when initiating AI field layout assistance using an Anthropic API Key.
  * Privacy Policy: https://www.anthropic.com/legal/privacy
  * Terms of Service: https://www.anthropic.com/legal/terms-of-service
* **Google Gemini API** (https://generativelanguage.googleapis.com): User-submitted text prompts are sent when initiating AI field layout assistance using a Google Gemini API Key.
  * Privacy Policy: https://policies.google.com/privacy
  * Terms of Service: https://policies.google.com/terms
* **Groq API** (https://api.groq.com): User-submitted text prompts are sent when initiating AI field layout assistance using a Groq API Key.
  * Privacy Policy: https://groq.com/privacy-policy/
  * Terms of Service: https://groq.com/terms-of-service/
* **DeepSeek API** (https://api.deepseek.com): User-submitted text prompts are sent when initiating AI field layout assistance using a DeepSeek API Key.
  * Privacy Policy: https://www.deepseek.com/privacy
  * Terms of Service: https://www.deepseek.com/terms
* **OpenRouter API** (https://openrouter.ai/api): User-submitted text prompts are sent when initiating AI field layout assistance using an OpenRouter API Key.
  * Privacy Policy: https://openrouter.ai/privacy
  * Terms of Service: https://openrouter.ai/terms