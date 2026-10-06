# WordPress.org Plugin Submission & Review Checklist

This checklist must be executed and fully verified before submitting or releasing any version of **MetaForge** (or any related plugin) to the official WordPress.org Plugin Directory.

---

## 1. Code Standards: Inline Styles & Scripts (Strict Rule #17)
- [ ] **No Inline HTML `style="..."` Attributes**:
  - Zero static presentation styles in HTML tags (e.g. `<div style="padding:10px; margin:20px;">` is strictly forbidden).
  - All visual styles must reside in dedicated CSS stylesheets (`admin.css`, `field.css`, `pro-admin.css`, `pro-frontend.css`).
  - *Exception*: Dynamic, user-configured runtime values (e.g. subfield column width `width: 30%` calculated from user input).
- [ ] **No Raw `<style>` or `<script>` Tags in PHP**:
  - Never print `<style>` tags directly inside PHP template outputs or admin hooks.
  - Dynamic admin styles must use `wp_add_inline_style( $handle, $custom_css )`.
  - Dynamic JavaScript data must be passed via `wp_localize_script()` or `wp_add_inline_script()`.
- [ ] **Proper Asset Enqueuing**:
  - All CSS stylesheets registered and enqueued via `wp_enqueue_style()`.
  - All JS files registered and enqueued via `wp_enqueue_script()`.
  - Enqueue styles/scripts only on screens where they are actually needed (check `$hook` in `admin_enqueue_scripts`).

---

## 2. Security & Access Control
- [ ] **Direct File Access Prevention**:
  - Every single `.php` file must start with:
    ```php
    if ( ! defined( 'ABSPATH' ) ) {
        exit;
    }
    ```
- [ ] **Capability Checks (`current_user_can`)**:
  - Every admin page, settings save, REST endpoint, and AJAX handler must verify user capabilities before execution (e.g., `current_user_can( 'manage_options' )` or `current_user_can( 'manage_metaforge' )`).
- [ ] **CSRF Protection (Nonces)**:
  - Every form submission must include `wp_nonce_field()`.
  - Every handler processing POST/GET requests must verify the nonce using `check_admin_referer()`, `check_ajax_referer()`, or `wp_verify_nonce()`.
- [ ] **Input Sanitization**:
  - All input from `$_POST`, `$_GET`, `$_REQUEST`, and `$_COOKIE` must be sanitized immediately:
    - Text: `sanitize_text_field( wp_unslash( ... ) )`
    - Multiline text: `sanitize_textarea_field( wp_unslash( ... ) )`
    - Slugs/Keys: `sanitize_key( ... )`
    - Integers: `absint( ... )` or `intval( ... )`
    - URLs: `esc_url_raw( wp_unslash( ... ) )`
- [ ] **Late Output Escaping**:
  - All variables printed to HTML must be escaped at the point of output:
    - HTML: `esc_html( $var )` or `esc_html_e( '...', 'metaforge-engine' )`
    - HTML Attributes: `esc_attr( $var )` or `esc_attr_e( '...', 'metaforge-engine' )`
    - URLs: `esc_url( $var )`
    - Form textarea: `esc_textarea( $var )`
    - Rich HTML / allowed tags: `wp_kses_post( $var )`
- [ ] **Database Queries**:
  - All queries via `$wpdb` must use `$wpdb->prepare()`. No direct variable concatenation in SQL strings.
  - Table names must use `$wpdb->prefix`.

---

## 3. Strict Prefixing & Namespacing
- [ ] **Global Identifiers**:
  - Functions: `metaforge_*` or `mfe_*`
  - Classes: `MetaForge_*` or `MFE_*`
  - Constants: `METAFORGE_*` or `MFE_*`
  - Global variables: `$metaforge_*`
- [ ] **WordPress Hooks & Options**:
  - Action hooks: `metaforge_*` or `mfe_*`
  - Filter hooks: `metaforge_*` or `mfe_*`
  - Option names in `wp_options`: `metaforge_*` or `_metaforge_*`
  - Transients: `metaforge_*`
  - Custom Post Types / Taxonomies: max 20 chars, prefixed (e.g., `metaforge_group`).
- [ ] **CSS & JS Handle Names**:
  - Stylesheet handles: `metaforge-*` (e.g., `metaforge-admin-css`).
  - Script handles: `metaforge-*` (e.g., `metaforge-admin-js`).
  - CSS root class names: `.metaforge-*` or `.mfe-*`.

---

## 4. External Services & CDNs (Guideline #7 & #8)
- [ ] **Zero Third-Party CDNs**:
  - No loading scripts, styles, or fonts from external CDNs (e.g., Google Fonts, cdnjs, unpkg, jsdelivr) without explicit user opt-in or self-hosting.
  - All libraries (Select2, CodeMirror, icons) must be bundled locally in `assets/vendor/`.
- [ ] **AI & External API Transparency**:
  - Any external API call (e.g. OpenAI, Anthropic, Gemini, Groq) must:
    - Only execute when triggered by an explicit user action (e.g. clicking "Generate Fields" or testing connection).
    - Provide clear disclosure in `readme.txt` under `== Privacy Policy ==` / `== Third-Party Services ==` stating what data is sent, to whom, and a link to the service's Terms of Service and Privacy Policy.

---

## 5. Internationalization (i18n)
- [ ] **Static Text Domains**:
  - The text domain must always be a string literal matching the plugin slug: `'metaforge-engine'`.
  - Never use a variable, constant, or expression as the text domain (e.g., `__( 'Text', $text_domain )` is forbidden).
- [ ] **Translation Functions**:
  - Every human-readable string displayed to the user must be wrapped in `__()`, `_e()`, `esc_html__()`, `esc_html_e()`, `esc_attr__()`, `_n()`, or `_x()`.

---

## 6. Plugin Header & `readme.txt` Compliance
- [ ] **Main Plugin File Header**:
  - `Plugin Name: MetaForge Engine`
  - `Version:` matches `readme.txt` `Stable tag:` exactly.
  - `Requires at least:` matches `readme.txt`.
  - `Requires PHP:` matches `readme.txt`.
  - `Text Domain: metaforge-engine`
  - `License:` GPL-2.0-or-later (or compatible).
- [ ] **Valid `readme.txt`**:
  - Passes WordPress.org `readme.txt` validator.
  - Includes required sections: `=== MetaForge Engine ===`, `Contributors:`, `Tags:`, `Requires at least:`, `Tested up to:`, `Stable tag:`, `License:`, `== Description ==`, `== Installation ==`, `== Changelog ==`.
  - Changelog entry present for the version being released.

---

## 7. Lifecycle & Clean Uninstall
- [ ] **Activation Hook**:
  - Does not flush rewrite rules unconditionally on every page load (only on activation).
  - Does not fail or produce output/headers already sent.
- [ ] **Deactivation Hook**:
  - Does NOT delete user data, field groups, or options on deactivation.
- [ ] **Uninstall Hook (`uninstall.php`)**:
  - Checks `if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;`.
  - Removes custom capabilities, options, and transients cleanly if an uninstall cleanup option is set.

---

## 8. Verification & Automated Quality Checks
Run these commands in PowerShell prior to submitting:

```powershell
# 1. PHP Syntax Check on all files (0 errors required)
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }

# 2. Check for any leftover inline style attributes
Get-ChildItem -Recurse -Include *.php | Select-String 'style="'

# 3. Check for any leftover raw style tags
Get-ChildItem -Recurse -Include *.php | Select-String '<style'

# 4. Run PHP CodeSniffer (WPCS)
vendor/bin/phpcs --standard=phpcs.xml.dist
```

- [ ] **WordPress Plugin Check (PCP)**:
  - Test via the official WordPress **Plugin Check (PCP)** plugin in a test WordPress installation.
  - Must produce **0 Errors** and **0 Warnings**.
