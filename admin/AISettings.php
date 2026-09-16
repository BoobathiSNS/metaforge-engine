<?php

if (!defined('ABSPATH')) {
    exit;
}

class MFE_AISettings
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu'], 50);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_ajax_mfe_ai_test_connection', [$this, 'test_connection']);
    }

    public function test_connection()
    {
        check_ajax_referer('mfe_ai_test_connection_nonce', 'nonce');

        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }
        
        $test_key   = sanitize_text_field(wp_unslash($_POST['api_key'] ?? ''));
        $test_model = sanitize_text_field(wp_unslash($_POST['model'] ?? ''));

        $is_wp_ai = function_exists('wp_ai_client_prompt');
        if ($test_model === 'auto_wp_ai' && $is_wp_ai) {
            $test_key = 'wp_ai_core';
        }

        if (empty($test_key) && !$is_wp_ai) {
            wp_send_json_error(['message' => 'Please enter an API key to test.']);
        }

        $clean_test_key = class_exists('MFE_APIClient') ? MFE_APIClient::decrypt_key($test_key) : $test_key;

        // Temporarily override the saved options so the client uses the unsaved ones
        add_filter('pre_option_mfe_ai_settings', function() use ($clean_test_key, $test_model) {
            return [
                'api_key' => $clean_test_key,
                'model'   => $test_model
            ];
        });

        // This is a dry run with minimal tokens
        $client = new MFE_APIClient();

        $system = "You are a test script. Respond with exactly 'OK'.";
        $user   = "Test connection.";
        
        $response = $client->generate($system, $user, false);
        
        if (is_wp_error($response)) {
            $error_data = $response->get_error_data();
            $retry      = isset($error_data['retry_after']) ? intval($error_data['retry_after']) : 0;
            wp_send_json_error([
                'message'     => $response->get_error_message(),
                'code'        => $response->get_error_code(),
                'retry_after' => $retry
            ]);
        }
        
        wp_send_json_success(['message' => 'Connection successful! Engine is ready.']);
    }

    public function admin_menu()
    {
        add_submenu_page(
            'metaforge',
            'AI Settings',
            'AI Settings',
            'manage_metaforge',
            'mfe_ai_settings',
            [$this, 'admin_page']
        );
    }

    public function register_settings()
    {
        register_setting('mfe_ai_settings_group', 'mfe_ai_settings', [$this, 'sanitize_settings']);
    }

    public function sanitize_settings($input)
    {
        $sanitized = [];
        if (isset($input['api_key'])) {
            $raw_key = sanitize_text_field($input['api_key']);
            $sanitized['api_key'] = class_exists('MFE_APIClient') ? MFE_APIClient::encrypt_key($raw_key) : $raw_key;
        }
        if (isset($input['model'])) {
            $sanitized['model'] = sanitize_text_field($input['model']);
        }
        $sanitized['detect_layout'] = isset($input['detect_layout']) ? '1' : '0';
        $sanitized['generate_schema'] = isset($input['generate_schema']) ? '1' : '0';
        $sanitized['fallback_ai'] = isset($input['fallback_ai']) ? '1' : '0';

        if (isset($input['telemetry_consent']) && $input['telemetry_consent'] === '1') {
            update_option('mfe_telemetry_consent', 'yes');
            $sanitized['telemetry_consent'] = '1';
        } else {
            update_option('mfe_telemetry_consent', 'no');
            $sanitized['telemetry_consent'] = '0';
        }

        return $sanitized;
    }

    public function admin_page()
    {
        if (!current_user_can('manage_metaforge')) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        if (isset($_GET['settings-updated']) && sanitize_text_field(wp_unslash($_GET['settings-updated']))) {
            add_settings_error('mfe_ai_messages', 'mfe_ai_message', 'Settings Saved Successfully', 'updated');
        }

        $options = get_option('mfe_ai_settings', [
            'api_key'     => '',
            'model'       => 'gemini-2.0-flash-lite',
            'detect_layout'   => '0',
            'generate_schema' => '0',
            'fallback_ai'     => '0',
            'telemetry_consent' => '0'
        ]);

        $options['telemetry_consent'] = (get_option('mfe_telemetry_consent', 'no') === 'yes') ? '1' : '0';

        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('ai_settings'); ?>
            <?php
            $docs_link = '<a href="https://github.com/BoobathiSNS/metaforge-engine#readme" target="_blank" class="mfe-btn-secondary"><span class="dashicons dashicons-book-alt"></span> Documentation</a>';
            MFE_AdminHeader::render_sub_header('AI Settings', '', $docs_link);
            ?>

            <?php
            $errors = get_settings_errors('mfe_ai_messages');
            foreach ($errors as $error) {
                $class = ($error['type'] === 'error') ? 'mfe-notice-error' : 'mfe-notice-success';
                echo '<div class="' . esc_attr($class) . '"><p>' . esc_html($error['message']) . '</p></div>';
            }
            if (!defined('AUTH_KEY')) {
                echo '<div class="notice notice-warning inline mfe-mb-10"><p><strong>🔒 Security Recommendation:</strong> <code>AUTH_KEY</code> is not explicitly set in <code>wp-config.php</code>. Define a unique <code>AUTH_KEY</code> or <code>MFE_AI_API_KEY</code> in <code>wp-config.php</code> for maximum API key encryption security.</p></div>';
            }
            ?>

            <div class="mfe-builder-wrap">
                <form action="options.php" method="post">
                    <?php settings_fields('mfe_ai_settings_group'); ?>

                    <!-- AI API Key Configuration Card -->
                    <div class="mfe-card mfe-mb-20">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-admin-network"></span> AI Provider API Configuration
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <?php if (function_exists('wp_ai_client_prompt')) : ?>
                                <div class="mfe-ai-core-notice">
                                    <span class="dashicons dashicons-admin-generic mfe-ai-core-notice-icon"></span>
                                    <div>
                                        <strong>WordPress Core AI Client Active (WordPress 7.0+)</strong><br>
                                        Your site supports centralized AI providers via <strong>Settings &gt; Connectors</strong>. MetaForge can automatically use your site's default AI provider without requiring you to enter an API key below. Direct API keys below are optional and serve as a custom fallback.
                                    </div>
                                </div>
                            <?php endif; ?>
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row">Provider API Key</th>
                                    <td>
                                        <?php 
                                        $has_key = !empty($options['api_key']); 
                                        $display_api_key = class_exists('MFE_APIClient') ? MFE_APIClient::decrypt_key($options['api_key']) : $options['api_key'];
                                        ?>
                                        <div class="mfe-ai-key-container">
                                            <div class="mfe-ai-key-input-wrap">
                                                <input type="password" name="mfe_ai_settings[api_key]" id="mfe-ai-api-key"
                                                    value="<?php echo esc_attr($display_api_key); ?>" class="regular-text mfe-ai-key-input <?php echo $has_key ? 'is-configured' : ''; ?>" <?php echo $has_key ? 'readonly="readonly"' : ''; ?> />
                                                
                                                <button type="button" class="mfe-toggle-eye-btn mfe-ai-eye-btn" data-target="#mfe-ai-api-key" title="Toggle visibility">
                                                    <span class="dashicons dashicons-visibility mfe-ai-eye-icon"></span>
                                                </button>
                                            </div>

                                            <?php if ($has_key): ?>
                                                <button type="button" class="button mfe-edit-api-btn">Edit</button>
                                                <button type="button" class="button mfe-ai-test-btn is-hidden">Test Connection</button>
                                            <?php else: ?>
                                                <button type="button" class="button mfe-edit-api-btn is-hidden">Edit</button>
                                                <button type="button" class="button mfe-ai-test-btn">Test Connection</button>
                                            <?php endif; ?>
                                        </div>

                                        <div id="mfe-ai-test-result" class="mfe-ai-test-status <?php echo $has_key ? '' : 'is-hidden'; ?>">
                                            <?php if ($has_key): ?>
                                                <span class="mfe-ai-test-success"><span class="dashicons dashicons-yes-alt"></span> API Key Configured</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="description">
                                            Your API key is stored securely using AES-256-CBC encryption in the database.<br>
                                            <?php if (function_exists('wp_ai_client_prompt')) : ?>
                                                <strong>WordPress AI Client:</strong> Centrally managed under <a href="<?php echo esc_url(admin_url('options-general.php?page=connectors')); ?>">Settings &gt; Connectors</a>.<br>
                                            <?php endif; ?>
                                            <strong>DeepSeek:</strong> Get your key at <a href="https://platform.deepseek.com/api_keys" target="_blank">platform.deepseek.com</a><br>
                                            <strong>Google Gemini:</strong> Get a free API key at <a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com</a><br>
                                            <strong>Groq (Fast / Free Llama 3):</strong> Get a free tier key at <a href="https://console.groq.com/keys" target="_blank">console.groq.com</a><br>
                                            <strong>OpenAI:</strong> Get an API key at <a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a><br>
                                            <strong>Anthropic (Claude):</strong> Get a key at <a href="https://console.anthropic.com/settings/keys" target="_blank">console.anthropic.com</a><br>
                                            <strong>OpenRouter:</strong> Universal gateway key at <a href="https://openrouter.ai/keys" target="_blank">openrouter.ai</a>
                                        </p>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">AI Model Selection</th>
                                    <td>
                                        <select name="mfe_ai_settings[model]" class="mfe-ai-model-select" id="mfe-ai-model-select">
                                            <?php if (function_exists('wp_ai_client_prompt')) : ?>
                                                <optgroup label="— WordPress Core AI Client (WordPress 7.0+)">
                                                    <option value="auto_wp_ai" <?php selected($options['model'], 'auto_wp_ai'); ?>>Default Site AI Provider (Settings &gt; Connectors)</option>
                                                </optgroup>
                                            <?php endif; ?>
                                            <optgroup label="— DeepSeek Direct API">
                                                <option value="deepseek-chat" <?php selected($options['model'], 'deepseek-chat'); ?>>DeepSeek V3 (High Intelligence, Low Cost)</option>
                                                <option value="deepseek-reasoner" <?php selected($options['model'], 'deepseek-reasoner'); ?>>DeepSeek R1 (Deep Reasoning Engine)</option>
                                            </optgroup>
                                            <optgroup label="— Groq (Fast Free Tier API)">
                                                <option value="deepseek-r1-distill-llama-70b" <?php selected($options['model'], 'deepseek-r1-distill-llama-70b'); ?>>DeepSeek R1 Distill Llama 70B (Groq Fast)</option>
                                                <option value="llama-3.3-70b-versatile" <?php selected($options['model'], 'llama-3.3-70b-versatile'); ?>>Llama 3.3 70B (Versatile &amp; Fast)</option>
                                                <option value="llama-3.1-8b-instant" <?php selected($options['model'], 'llama-3.1-8b-instant'); ?>>Llama 3.1 8B (Extremely Fast ⚡)</option>
                                            </optgroup>
                                            <optgroup label="— Google Gemini">
                                                <option value="gemini-2.5-flash" <?php selected($options['model'], 'gemini-2.5-flash'); ?>>Gemini 2.5 Flash (Recommended ⚡)</option>
                                                <option value="gemini-2.5-pro" <?php selected($options['model'], 'gemini-2.5-pro'); ?>>Gemini 2.5 Pro (Advanced Reasoning)</option>
                                                <option value="gemini-2.0-flash-lite" <?php selected($options['model'], 'gemini-2.0-flash-lite'); ?>>Gemini 2.0 Flash Lite (Free &amp; Super Fast)</option>
                                                <option value="gemini-2.0-flash" <?php selected($options['model'], 'gemini-2.0-flash'); ?>>Gemini 2.0 Flash</option>
                                                <option value="gemini-1.5-pro" <?php selected($options['model'], 'gemini-1.5-pro'); ?>>Gemini 1.5 Pro</option>
                                            </optgroup>
                                            <optgroup label="— OpenAI">
                                                <option value="gpt-4o-mini" <?php selected($options['model'], 'gpt-4o-mini'); ?>>GPT-4o Mini (Fast &amp; Cost-effective)</option>
                                                <option value="gpt-4o" <?php selected($options['model'], 'gpt-4o'); ?>>GPT-4o (Omni Benchmark Leader)</option>
                                                <option value="gpt-4.5-preview" <?php selected($options['model'], 'gpt-4.5-preview'); ?>>GPT-4.5 Preview</option>
                                                <option value="o3-mini" <?php selected($options['model'], 'o3-mini'); ?>>o3-mini (Reasoning Model)</option>
                                                <option value="o1" <?php selected($options['model'], 'o1'); ?>>o1 (Full Reasoning Model)</option>
                                            </optgroup>
                                            <optgroup label="— Anthropic Claude">
                                                <option value="claude-3-7-sonnet" <?php selected($options['model'], 'claude-3-7-sonnet'); ?>>Claude 3.7 Sonnet (Hybrid Reasoning)</option>
                                                <option value="claude-3-5-sonnet" <?php selected($options['model'], 'claude-3-5-sonnet'); ?>>Claude 3.5 Sonnet</option>
                                                <option value="claude-3-5-haiku" <?php selected($options['model'], 'claude-3-5-haiku'); ?>>Claude 3.5 Haiku (Fast)</option>
                                                <option value="claude-3-opus" <?php selected($options['model'], 'claude-3-opus'); ?>>Claude 3 Opus</option>
                                            </optgroup>
                                            <optgroup label="— OpenRouter Gateway">
                                                <option value="openrouter/auto" <?php selected($options['model'], 'openrouter/auto'); ?>>OpenRouter Auto Route</option>
                                            </optgroup>
                                        </select>
                                        <p class="description">Select the target AI model. Ensure your API Key corresponds to your chosen provider key.</p>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="mfe-card mfe-mb-20">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-admin-generic"></span> Feature Toggles
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <table class="form-table">
                                <tr valign="top">
                                    <th scope="row">Smart Layout Detection</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[detect_layout]" value="1" <?php checked($options['detect_layout'], '1'); ?> />
                                            Enable AI-suggested UI layouts based on field types
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">Schema Generation</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[generate_schema]" value="1" <?php checked($options['generate_schema'], '1'); ?> />
                                            Automatically generate structured schema (JSON-LD) for SEO
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">Fallback AI Generation</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[fallback_ai]" value="1" <?php checked($options['fallback_ai'], '1'); ?> />
                                            Allow AI to generate placeholder content when fields are left blank
                                        </label>
                                    </td>
                                </tr>
                                <tr valign="top">
                                    <th scope="row">SaaS Telemetry Option</th>
                                    <td>
                                        <label>
                                            <input type="checkbox" name="mfe_ai_settings[telemetry_consent]" value="1" <?php checked($options['telemetry_consent'], '1'); ?> />
                                            Enable SaaS Telemetry Opt-in (Anonymous usage telemetry to improve AI performance and suggestions)
                                        </label>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <p class="submit">
                        <button type="submit" class="mfe-btn-primary">Save Settings</button>
                    </p>
                </form>
            </div>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }
}
