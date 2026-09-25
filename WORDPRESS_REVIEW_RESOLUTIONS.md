# WordPress Plugin Review Resolution Report
**Plugin:** MetaForge Engine (`metaforge-engine`)  
**Account / Submission:** searchnscoresolutions  
**Date:** March 2026  

---

## Summary of Addressed Review Issues

This document tracks all issues flagged by the WordPress Plugin Review automated systems and team, along with the technical changes made to resolve each item. This report can be directly referenced when submitting the updated plugin package.

---

### Issue 1: Invalid / 404 URLs for DeepSeek in `readme.txt`

**Reported Issue:**
> "The URL(s) declared in your plugin seems to be invalid or does not work.  
> From your plugin:  
> Terms/Privacy URL: `https://www.deepseek.com/terms` - readme.txt - This URL replies us with a 404 HTTP code, meaning that it does not exists or it is not a public URL.  
> Terms/Privacy URL: `https://www.deepseek.com/privacy` - readme.txt - This URL replies us with a 404 HTTP code, meaning that it does not exists or it is not a public URL."

**Root Cause:**
DeepSeek's root domain redirects or returns 404 for `/terms` and `/privacy`. DeepSeek hosts its official, publicly accessible legal agreements and Open Platform API policies on its global CDN.

**Resolution:**
Updated `readme.txt` under the `== External Services ==` section (DeepSeek API provider) with the official, publicly accessible static agreement URLs:
* **Terms of Service:** `https://cdn.deepseek.com/policies/en-US/deepseek-open-platform-terms-of-service.html` (HTTP 200 OK)
* **Privacy Policy:** `https://cdn.deepseek.com/policies/en-US/deepseek-privacy-policy.html` (HTTP 200 OK)

**Verification:**
* Verified both DeepSeek URLs return `HTTP/2 200 OK` with `Content-Type: text/html`.
* Audited all other external service declarations in `readme.txt` (OpenAI, Anthropic, Google Gemini, Groq, OpenRouter) and verified that all terms and privacy URLs return `HTTP 200 OK`.

---

### Issue 2: Out of Date / Pre-Release Libraries (Select2)

**Reported Issue:**
> "Out of Date Libraries  
> At least one of the 3rd party libraries you're using is out of date. Please upgrade to the latest stable version for better support and security. We do not recommend you use beta releases.  
> From your plugin:  
> assets/js/vendor/select2.min.js:1 *! Select2 4.1.0-rc.0  
> # ↳ Possible URL: https://github.com/select2/select2"

**Root Cause:**
`assets/js/vendor/select2.min.js` was packaged with `4.1.0-rc.0` (a release candidate / pre-release version). The WordPress Plugin Review automated system flags any beta, alpha, or RC versions of third-party libraries.

**Resolution:**
1. Upgraded Select2 to the official, stable release **`4.1.0`**:
   * Updated `assets/js/vendor/select2.min.js` to the official production build of `Select2 4.1.0` (removed the `-rc.0` pre-release).
   * Updated `assets/css/vendor/select2.min.css` to match the official `Select2 4.1.0` release.
2. In `core/Loader.php`, updated the script and style registration versions for `mfe-select2-js` and `mfe-select2-css` to explicitly pass `'4.1.0'` instead of generic vendor versioning.
3. Audited all other vendor libraries in the repository:
   * `assets/js/vendor/sortable.min.js` was verified to already be on **`1.15.7`**, which is the latest stable release of SortableJS.
   * Confirmed zero beta, alpha, or RC dependencies remain in the entire codebase.
4. Added a dedicated `== Copyright and 3rd Party Libraries ==` section to `readme.txt` formally attributing both Select2 and SortableJS with their upstream GitHub repositories and MIT licenses.

**Verification:**
* Inspected `assets/js/vendor/select2.min.js` header: verified `/*! Select2 4.1.0 | https://github.com/select2/select2/blob/master/LICENSE.md */`.
* Scanned the entire plugin codebase for any other third-party vendor scripts and confirmed all libraries are current, production-grade stable releases.
* Tested all repository and license URLs in `readme.txt` to confirm they return `HTTP 200 OK`.

---

### Issue 3: Undocumented 3rd Party / External Service (LoremFlickr)

**Reported Issue:**
> "Undocumented use of a 3rd Party / external service  
> Plugins are permitted to require the use of third party/external services as long as they are clearly documented.  
> When your plugin reach out to external services, you must disclose it. This is true even if you are the one providing that service.  
> You are required to document it in a clear and plain language, so users are aware of: what data is sent, why, where and under which conditions.  
> Example(s) from your plugin:  
> `ai/FallbackContent.php:195 $url = 'https://loremflickr.com/1200/800/' . urlencode($keyword);`  
> # LoremFlickr is used to retrieve fallback images, but it is not documented in the readme with a corresponding Terms or Privacy link."

**Root Cause:**
`ai/FallbackContent.php` and `core/Loader.php` made external HTTP requests to `loremflickr.com` to download fallback placeholder images during mock data creation and legacy image repair. LoremFlickr lacked official, publicly verifiable Terms of Service and Privacy Policy pages (returning HTTP 401 with a bot challenge), causing WordPress automated review tools to flag it as an undocumented/uncompliant external service.

**Resolution:**
1. **Eliminated External Network Dependency**:
   * Removed all calls to `loremflickr.com` from `ai/FallbackContent.php` and `core/Loader.php`.
   * Replaced external image downloading with **100% local, self-contained placeholder generation**:
     * First queries the local WordPress Media Library for an existing attachment to reuse.
     * If no existing image is found, generates a lightweight, modern SVG placeholder image (`1200x800`) directly inside the local WordPress `wp-content/uploads/` directory without making ANY external network requests.
2. **Updated `core/Loader.php`**:
   * Removed external requests to `loremflickr.com` in `repair_broken_images()`; placeholder repairs now write self-contained local SVG placeholders.
   * Removed third-party service branding notices from the admin UI.
3. **Updated `readme.txt`**:
   * Removed `7. LoremFlickr Service` completely from the `== External Services ==` section since the plugin no longer uses any external image service.
   * All remaining external services in `readme.txt` are the 6 user-configured LLM API providers (OpenAI, Anthropic, Gemini, Groq, DeepSeek, OpenRouter), all of which have valid, working HTTP 200 Terms and Privacy links.

**Verification:**
* Scanned all PHP files across the entire codebase: confirmed **zero** occurrences of `loremflickr.com` remain.
* Audited all external URLs in `readme.txt`: 100% of declared URLs return `HTTP 200 OK`.
* Tested local mock image generation: verified that local SVG placeholders are created cleanly inside `wp-content/uploads/` without external HTTP calls.

---

### Issue 4: Escaping Output in Callback/Shortcode Functions (`mfe_field`)

**Reported Issue:**
> "Callback calls to a function/method whose return values are output must be properly escaped  
> Callback calls to a function/method in which return content is later rendered on screen must ensure that all returned data is properly escaped. Since WordPress outputs these return values, escaping must be applied to the data being returned. This applies to callbacks registered with functions such as add_shortcode() or filters like the_content or the_title. As with directly echoed variables, returning unescaped data can lead to unintended output and potential security issues, including XSS vulnerabilities. Please review the affected function or method and ensure that all variables, options, and generated values included in the return are escaped using the appropriate WordPress escaping functions.  
> Example(s) from your plugin:  
> `api/functions.php:618 add_shortcode('mfe_field', function ($atts) { $atts = shortcode_atts(['name' => '', 'post_id' => null], $atts, 'mfe_field'); if (empty($atts['name'])) { return ''; } $val = mfe_get_field($atts['name'], $atts['post_id']); if (is_array($val)) { return wp_json_encode($val); } return wp_kses_post((string) $val); });`  
> # Array field values are returned through wp_json_encode without HTML escaping, allowing HTML markup in JSON values to be rendered."

**Root Cause:**
In `api/functions.php`, the `[mfe_field]` shortcode callback returned array values formatted as `wp_json_encode($val)` without wrapping the returned JSON string in an HTML escaping function. If array values contained HTML or script characters, WordPress output the raw JSON directly into the page markup, allowing HTML/script tags to be rendered in the browser.

**Resolution:**
1. Updated the `mfe_field` shortcode handler in `api/functions.php`:
   * Wrapped JSON encoded array and object returns with `esc_html((string) wp_json_encode($val))`, preventing any raw HTML or `<script>` tags inside array values from executing when rendered by WordPress.
   * Maintained `wp_kses_post((string) $val)` for scalar and formatted string values to safely allow formatting HTML while blocking malicious vectors.
   * Added strict null/empty checks returning an empty string `''` for empty values.
2. In `api/functions.php`, updated `mfe_the_field()`:
   * Replaced raw `echo wp_json_encode($value)` with `echo esc_html((string) wp_json_encode($value))` for arrays/objects.
3. Conducted a codebase-wide audit adhering to the official [WordPress Escaping Guidelines](https://developer.wordpress.org/apis/security/escaping/):
   * `admin/AdminHeader.php`: Applied late escaping `wp_kses_post($brand_label)`, `esc_url($agency_url)`, and `esc_html($agency_name)`.
   * `core/Loader.php`: Escaped admin notice message markup using `wp_kses_post()` and `esc_url()`.

**Verification:**
* Verified that array and object values output by `[mfe_field]` and `mfe_the_field()` are properly escaped via `esc_html()`.
* Audited all other shortcodes, action hooks, template views, and filter callbacks across the plugin to ensure all returned or echoed content uses context-appropriate WordPress escaping functions (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`).

---
