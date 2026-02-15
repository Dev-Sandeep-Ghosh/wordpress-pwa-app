<?php

/**
 * Plugin Name: Wordpress PWA App
 * Plugin URI: https://developer.developer.developer
 * Description: Transform your WordPress website into a Progressive Web App (PWA) with install prompts for all devices - Android, iOS, Windows, and macOS.
 * Version: 1.0.0
 * Author: Sandeep Ghosh
 * Author URI: https://developer.developer.developer
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wordpress-pwa-app
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WPPWA_VERSION', '1.0.0');
define('WPPWA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPPWA_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Main PWA Plugin Class
 */
class WordPress_PWA_App
{

    /**
     * Instance of this class
     */
    private static $instance = null;

    /**
     * Plugin options
     */
    private $options;

    /**
     * Get instance of this class
     */
    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct()
    {
        $this->options = get_option('wppwa_settings', $this->get_default_options());

        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'admin_scripts'));

        // Frontend hooks
        add_action('init', array($this, 'serve_manifest'));
        add_action('init', array($this, 'serve_service_worker'));
        add_action('wp_head', array($this, 'add_pwa_meta_tags'), 1);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_pwa_scripts'), 999);
        add_action('wp_footer', array($this, 'add_install_banners'), 999);
    }

    /**
     * Get default options
     */
    private function get_default_options()
    {
        return array(
            'app_name' => get_bloginfo('name'),
            'short_name' => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'theme_color' => '#0a1628',
            'background_color' => '#ffffff',
            'app_icon' => '',
            'enable_install_banner' => 1,
            'banner_bg_color' => '#0a1628',
            'banner_accent_color' => '#c9a962',
            'dismiss_days' => 7,
        );
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu()
    {
        add_options_page(
            __('PWA Settings', 'wordpress-pwa-app'),
            __('PWA App', 'wordpress-pwa-app'),
            'manage_options',
            'wordpress-pwa-app',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register settings
     */
    public function register_settings()
    {
        register_setting('wppwa_settings_group', 'wppwa_settings', array($this, 'sanitize_settings'));

        // General Section
        add_settings_section(
            'wppwa_general_section',
            __('App Identity', 'wordpress-pwa-app'),
            array($this, 'general_section_callback'),
            'wordpress-pwa-app'
        );

        add_settings_field('app_name', __('App Name', 'wordpress-pwa-app'), array($this, 'render_text_field'), 'wordpress-pwa-app', 'wppwa_general_section', array('field' => 'app_name', 'description' => 'Full name of your app'));
        add_settings_field('short_name', __('Short Name', 'wordpress-pwa-app'), array($this, 'render_text_field'), 'wordpress-pwa-app', 'wppwa_general_section', array('field' => 'short_name', 'description' => 'Short name (max 12 characters) shown on home screen'));
        add_settings_field('description', __('Description', 'wordpress-pwa-app'), array($this, 'render_textarea_field'), 'wordpress-pwa-app', 'wppwa_general_section', array('field' => 'description', 'description' => 'Brief description of your app'));
        add_settings_field('app_icon', __('App Icon', 'wordpress-pwa-app'), array($this, 'render_image_field'), 'wordpress-pwa-app', 'wppwa_general_section', array('field' => 'app_icon', 'description' => 'App icon (recommended: 512x512px PNG)'));

        // Appearance Section
        add_settings_section(
            'wppwa_appearance_section',
            __('Appearance', 'wordpress-pwa-app'),
            array($this, 'appearance_section_callback'),
            'wordpress-pwa-app'
        );

        add_settings_field('theme_color', __('Theme Color', 'wordpress-pwa-app'), array($this, 'render_color_field'), 'wordpress-pwa-app', 'wppwa_appearance_section', array('field' => 'theme_color', 'description' => 'Browser toolbar color'));
        add_settings_field('background_color', __('Background Color', 'wordpress-pwa-app'), array($this, 'render_color_field'), 'wordpress-pwa-app', 'wppwa_appearance_section', array('field' => 'background_color', 'description' => 'Splash screen background'));
        add_settings_field('banner_bg_color', __('Banner Background', 'wordpress-pwa-app'), array($this, 'render_color_field'), 'wordpress-pwa-app', 'wppwa_appearance_section', array('field' => 'banner_bg_color', 'description' => 'Install banner background color'));
        add_settings_field('banner_accent_color', __('Banner Accent Color', 'wordpress-pwa-app'), array($this, 'render_color_field'), 'wordpress-pwa-app', 'wppwa_appearance_section', array('field' => 'banner_accent_color', 'description' => 'Install banner button/accent color'));

        // Behavior Section
        add_settings_section(
            'wppwa_behavior_section',
            __('Behavior', 'wordpress-pwa-app'),
            array($this, 'behavior_section_callback'),
            'wordpress-pwa-app'
        );

        add_settings_field('enable_install_banner', __('Enable Install Banner', 'wordpress-pwa-app'), array($this, 'render_checkbox_field'), 'wordpress-pwa-app', 'wppwa_behavior_section', array('field' => 'enable_install_banner', 'description' => 'Show install prompt banner to visitors'));
        add_settings_field('dismiss_days', __('Dismiss Duration (days)', 'wordpress-pwa-app'), array($this, 'render_number_field'), 'wordpress-pwa-app', 'wppwa_behavior_section', array('field' => 'dismiss_days', 'description' => 'Days before showing banner again after dismissal'));
    }

    /**
     * Section callbacks
     */
    public function general_section_callback()
    {
        echo '<p>' . __('Configure your app identity and icon.', 'wordpress-pwa-app') . '</p>';
    }

    public function appearance_section_callback()
    {
        echo '<p>' . __('Customize the look of your PWA and install banners.', 'wordpress-pwa-app') . '</p>';
    }

    public function behavior_section_callback()
    {
        echo '<p>' . __('Control how the install prompts behave.', 'wordpress-pwa-app') . '</p>';
    }

    /**
     * Render text field
     */
    public function render_text_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : '';
        echo '<input type="text" name="wppwa_settings[' . esc_attr($field) . ']" value="' . esc_attr($value) . '" class="regular-text">';
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render textarea field
     */
    public function render_textarea_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : '';
        echo '<textarea name="wppwa_settings[' . esc_attr($field) . ']" rows="3" class="large-text">' . esc_textarea($value) . '</textarea>';
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render color field
     */
    public function render_color_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : '#000000';
        echo '<input type="text" name="wppwa_settings[' . esc_attr($field) . ']" value="' . esc_attr($value) . '" class="wppwa-color-picker">';
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render checkbox field
     */
    public function render_checkbox_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : 0;
        echo '<input type="checkbox" name="wppwa_settings[' . esc_attr($field) . ']" value="1" ' . checked(1, $value, false) . '>';
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render number field
     */
    public function render_number_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : 7;
        echo '<input type="number" name="wppwa_settings[' . esc_attr($field) . ']" value="' . esc_attr($value) . '" min="1" max="30" class="small-text">';
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Render image field
     */
    public function render_image_field($args)
    {
        $field = $args['field'];
        $value = isset($this->options[$field]) ? $this->options[$field] : '';
?>
        <div class="wppwa-image-upload">
            <input type="hidden" name="wppwa_settings[<?php echo esc_attr($field); ?>]" id="wppwa_<?php echo esc_attr($field); ?>" value="<?php echo esc_url($value); ?>">
            <div class="wppwa-image-preview" style="margin-bottom: 10px;">
                <?php if ($value): ?>
                    <img src="<?php echo esc_url($value); ?>" style="max-width: 128px; max-height: 128px; border-radius: 12px; border: 2px solid #ddd;">
                <?php endif; ?>
            </div>
            <button type="button" class="button wppwa-upload-btn" data-field="wppwa_<?php echo esc_attr($field); ?>"><?php _e('Select Icon', 'wordpress-pwa-app'); ?></button>
            <?php if ($value): ?>
                <button type="button" class="button wppwa-remove-btn" data-field="wppwa_<?php echo esc_attr($field); ?>"><?php _e('Remove', 'wordpress-pwa-app'); ?></button>
            <?php endif; ?>
        </div>
        <?php
        if (!empty($args['description'])) {
            echo '<p class="description">' . esc_html($args['description']) . '</p>';
        }
    }

    /**
     * Sanitize settings
     */
    public function sanitize_settings($input)
    {
        $sanitized = array();

        $sanitized['app_name'] = sanitize_text_field($input['app_name'] ?? '');
        $sanitized['short_name'] = sanitize_text_field($input['short_name'] ?? '');
        $sanitized['description'] = sanitize_textarea_field($input['description'] ?? '');
        $sanitized['theme_color'] = sanitize_hex_color($input['theme_color'] ?? '#0a1628');
        $sanitized['background_color'] = sanitize_hex_color($input['background_color'] ?? '#ffffff');
        $sanitized['banner_bg_color'] = sanitize_hex_color($input['banner_bg_color'] ?? '#0a1628');
        $sanitized['banner_accent_color'] = sanitize_hex_color($input['banner_accent_color'] ?? '#c9a962');
        $sanitized['app_icon'] = esc_url_raw($input['app_icon'] ?? '');
        $sanitized['enable_install_banner'] = isset($input['enable_install_banner']) ? 1 : 0;
        $sanitized['dismiss_days'] = absint($input['dismiss_days'] ?? 7);

        return $sanitized;
    }

    /**
     * Admin scripts
     */
    public function admin_scripts($hook)
    {
        if ($hook !== 'settings_page_wordpress-pwa-app') {
            return;
        }

        wp_enqueue_media();
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        wp_add_inline_style('wp-color-picker', '
            .wppwa-settings-wrap { max-width: 800px; }
            .wppwa-settings-wrap h1 { display: flex; align-items: center; gap: 10px; }
            .wppwa-settings-wrap .form-table th { width: 200px; }
            .wppwa-header-icon { width: 32px; height: 32px; }
        ');

        wp_add_inline_script('wp-color-picker', '
            jQuery(document).ready(function($) {
                $(".wppwa-color-picker").wpColorPicker();
                
                $(".wppwa-upload-btn").on("click", function(e) {
                    e.preventDefault();
                    var button = $(this);
                    var fieldId = button.data("field");
                    var frame = wp.media({
                        title: "Select App Icon",
                        button: { text: "Use this image" },
                        multiple: false
                    });
                    frame.on("select", function() {
                        var attachment = frame.state().get("selection").first().toJSON();
                        $("#" + fieldId).val(attachment.url);
                        button.parent().find(".wppwa-image-preview").html("<img src=\"" + attachment.url + "\" style=\"max-width: 128px; max-height: 128px; border-radius: 12px; border: 2px solid #ddd;\">");
                        if (!button.parent().find(".wppwa-remove-btn").length) {
                            button.after("<button type=\"button\" class=\"button wppwa-remove-btn\" data-field=\"" + fieldId + "\">Remove</button>");
                        }
                    });
                    frame.open();
                });
                
                $(document).on("click", ".wppwa-remove-btn", function(e) {
                    e.preventDefault();
                    var fieldId = $(this).data("field");
                    $("#" + fieldId).val("");
                    $(this).parent().find(".wppwa-image-preview").html("");
                    $(this).remove();
                });
            });
        ');
    }

    /**
     * Render settings page
     */
    public function render_settings_page()
    {
        ?>
        <div class="wrap wppwa-settings-wrap">
            <h1>
                <svg class="wppwa-header-icon" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                </svg>
                <?php _e('PWA App Settings', 'wordpress-pwa-app'); ?>
            </h1>

            <form method="post" action="options.php">
                <?php
                settings_fields('wppwa_settings_group');
                do_settings_sections('wordpress-pwa-app');
                submit_button(__('Save Settings', 'wordpress-pwa-app'));
                ?>
            </form>

            <div class="card" style="max-width: 500px; margin-top: 20px;">
                <h2><?php _e('Test Your PWA', 'wordpress-pwa-app'); ?></h2>
                <p><?php _e('To test PWA installation:', 'wordpress-pwa-app'); ?></p>
                <ol>
                    <li><?php _e('Make sure your site uses HTTPS', 'wordpress-pwa-app'); ?></li>
                    <li><?php _e('Open your site in a regular (non-incognito) browser window', 'wordpress-pwa-app'); ?></li>
                    <li><?php _e('Wait for the install banner to appear, or look for the install icon in the address bar', 'wordpress-pwa-app'); ?></li>
                </ol>
                <p><a href="<?php echo home_url('/'); ?>" target="_blank" class="button"><?php _e('Visit Site', 'wordpress-pwa-app'); ?></a></p>
            </div>
        </div>
    <?php
    }

    /**
     * Serve dynamic manifest
     */
    public function serve_manifest()
    {
        if (!isset($_GET['wppwa-manifest'])) {
            return;
        }

        header('Content-Type: application/manifest+json');

        $icon_url = !empty($this->options['app_icon']) ? $this->options['app_icon'] : WPPWA_PLUGIN_URL . 'assets/default-icon.png';

        $manifest = array(
            'name' => $this->options['app_name'] ?: get_bloginfo('name'),
            'short_name' => $this->options['short_name'] ?: get_bloginfo('name'),
            'description' => $this->options['description'] ?: get_bloginfo('description'),
            'start_url' => home_url('/'),
            'scope' => home_url('/'),
            'display' => 'standalone',
            'background_color' => $this->options['background_color'] ?: '#ffffff',
            'theme_color' => $this->options['theme_color'] ?: '#0a1628',
            'orientation' => 'portrait-primary',
            'icons' => array(
                array(
                    'src' => $icon_url,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any'
                ),
                array(
                    'src' => $icon_url,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable'
                )
            )
        );

        echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Serve service worker
     */
    public function serve_service_worker()
    {
        if (!isset($_GET['wppwa-sw'])) {
            return;
        }

        header('Content-Type: application/javascript');
        header('Service-Worker-Allowed: ' . parse_url(home_url('/'), PHP_URL_PATH));

        $home = home_url('/');
        echo "const CACHE_NAME = 'wppwa-v" . WPPWA_VERSION . "';
const HOME_URL = '{$home}';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.filter((name) => name.startsWith('wppwa-') && name !== CACHE_NAME)
                    .map((name) => caches.delete(name))
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    if (event.request.url.includes('/wp-admin') || event.request.url.includes('/wp-login')) return;
    
    event.respondWith(
        fetch(event.request).catch(() => {
            return caches.match(event.request);
        })
    );
});
";
        exit;
    }

    /**
     * Add PWA meta tags to head
     */
    public function add_pwa_meta_tags()
    {
        if (is_admin()) {
            return;
        }

        $icon_url = !empty($this->options['app_icon']) ? $this->options['app_icon'] : WPPWA_PLUGIN_URL . 'assets/default-icon.png';
        $theme_color = $this->options['theme_color'] ?: '#0a1628';
        $app_name = $this->options['short_name'] ?: get_bloginfo('name');

        echo '<link rel="manifest" href="' . esc_url(home_url('/?wppwa-manifest=1')) . '">' . "\n";
        echo '<meta name="theme-color" content="' . esc_attr($theme_color) . '">' . "\n";
        echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
        echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . "\n";
        echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr($app_name) . '">' . "\n";
        echo '<link rel="apple-touch-icon" href="' . esc_url($icon_url) . '">' . "\n";
        echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url($icon_url) . '">' . "\n";
        echo '<link rel="apple-touch-icon" sizes="152x152" href="' . esc_url($icon_url) . '">' . "\n";
    }

    /**
     * Enqueue PWA scripts
     */
    public function enqueue_pwa_scripts()
    {
        if (is_admin()) {
            return;
        }

        $sw_url = home_url('/?wppwa-sw=1');
        $scope = trailingslashit(parse_url(home_url('/'), PHP_URL_PATH));
        $dismiss_days = $this->options['dismiss_days'] ?: 7;
        $enable_banner = $this->options['enable_install_banner'] ?? 1;

        $script = "
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('{$sw_url}', {scope: '{$scope}'})
                    .then(function(reg) { console.log('PWA: ServiceWorker registered'); })
                    .catch(function(err) { console.log('PWA: ServiceWorker failed', err); });
            });
        }

        let deferredPrompt;
        const installContainer = document.getElementById('wppwa-install-container');
        const installBtn = document.getElementById('wppwa-install-btn');
        const dismissBtn = document.getElementById('wppwa-dismiss-btn');
        const enableBanner = " . ($enable_banner ? 'true' : 'false') . ";
        const dismissDays = {$dismiss_days};

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            
            if (!enableBanner) return;
            
            const dismissedTime = localStorage.getItem('wppwaInstallDismissed');
            if (dismissedTime) {
                const days = (Date.now() - parseInt(dismissedTime)) / (1000 * 60 * 60 * 24);
                if (days < dismissDays) return;
            }
            
            if (installContainer) installContainer.style.display = 'flex';
        });

        if (installBtn) {
            installBtn.addEventListener('click', async () => {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                deferredPrompt = null;
                if (installContainer) installContainer.style.display = 'none';
            });
        }

        if (dismissBtn) {
            dismissBtn.addEventListener('click', () => {
                if (installContainer) installContainer.style.display = 'none';
                localStorage.setItem('wppwaInstallDismissed', Date.now().toString());
            });
        }

        window.addEventListener('appinstalled', () => {
            if (installContainer) installContainer.style.display = 'none';
            deferredPrompt = null;
        });

        if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
            if (installContainer) installContainer.style.display = 'none';
        }

        // iOS Detection
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
        const isSafari = /^((?!chrome|android).)*safari/i.test(navigator.userAgent);
        const iosContainer = document.getElementById('wppwa-ios-container');
        const iosCloseBtn = document.getElementById('wppwa-ios-close-btn');

        if (isIOS && isSafari && !window.navigator.standalone && enableBanner) {
            const iosDismissed = localStorage.getItem('wppwaIOSDismissed');
            if (iosDismissed) {
                const days = (Date.now() - parseInt(iosDismissed)) / (1000 * 60 * 60 * 24);
                if (days >= dismissDays && iosContainer) iosContainer.style.display = 'flex';
            } else if (iosContainer) {
                iosContainer.style.display = 'flex';
            }
        }

        if (iosCloseBtn) {
            iosCloseBtn.addEventListener('click', () => {
                if (iosContainer) iosContainer.style.display = 'none';
                localStorage.setItem('wppwaIOSDismissed', Date.now().toString());
            });
        }

        // Desktop Chrome/Edge fallback
        const isDesktopChrome = /Chrome/.test(navigator.userAgent) && !/Mobile/.test(navigator.userAgent) && !isIOS;
        const isDesktopEdge = /Edg/.test(navigator.userAgent) && !/Mobile/.test(navigator.userAgent);
        const desktopContainer = document.getElementById('wppwa-desktop-container');
        const desktopCloseBtn = document.getElementById('wppwa-desktop-close-btn');

        if ((isDesktopChrome || isDesktopEdge) && !window.matchMedia('(display-mode: standalone)').matches && enableBanner) {
            setTimeout(() => {
                if (!deferredPrompt && desktopContainer) {
                    const desktopDismissed = localStorage.getItem('wppwaDesktopDismissed');
                    if (desktopDismissed) {
                        const days = (Date.now() - parseInt(desktopDismissed)) / (1000 * 60 * 60 * 24);
                        if (days >= dismissDays) desktopContainer.style.display = 'flex';
                    } else {
                        desktopContainer.style.display = 'flex';
                    }
                }
            }, 3000);
        }

        if (desktopCloseBtn) {
            desktopCloseBtn.addEventListener('click', () => {
                if (desktopContainer) desktopContainer.style.display = 'none';
                localStorage.setItem('wppwaDesktopDismissed', Date.now().toString());
            });
        }

        // macOS Safari
        const isMacSafari = navigator.userAgent.includes('Mac') && isSafari && !isIOS;
        const macContainer = document.getElementById('wppwa-mac-container');
        const macCloseBtn = document.getElementById('wppwa-mac-close-btn');

        if (isMacSafari && !window.matchMedia('(display-mode: standalone)').matches && enableBanner) {
            const macDismissed = localStorage.getItem('wppwaMacDismissed');
            if (macDismissed) {
                const days = (Date.now() - parseInt(macDismissed)) / (1000 * 60 * 60 * 24);
                if (days >= dismissDays && macContainer) macContainer.style.display = 'flex';
            } else if (macContainer) {
                macContainer.style.display = 'flex';
            }
        }

        if (macCloseBtn) {
            macCloseBtn.addEventListener('click', () => {
                if (macContainer) macContainer.style.display = 'none';
                localStorage.setItem('wppwaMacDismissed', Date.now().toString());
            });
        }
        ";

        wp_add_inline_script('jquery', $script);
    }

    /**
     * Add install banners to footer
     */
    public function add_install_banners()
    {
        if (is_admin() || !($this->options['enable_install_banner'] ?? 1)) {
            return;
        }

        $app_name = $this->options['app_name'] ?: get_bloginfo('name');
        $bg_color = $this->options['banner_bg_color'] ?: '#0a1628';
        $accent_color = $this->options['banner_accent_color'] ?: '#c9a962';
    ?>
        <!-- WPPWA Install Banner -->
        <div id="wppwa-install-container" style="display: none; position: fixed; bottom: 0; left: 0; right: 0; background: <?php echo esc_attr($bg_color); ?>; padding: 15px 20px; z-index: 99999; box-shadow: 0 -4px 20px rgba(0,0,0,0.3); align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
            <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                <div style="width: 50px; height: 50px; background: <?php echo esc_attr($accent_color); ?>; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="<?php echo esc_attr($bg_color); ?>">
                        <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                    </svg>
                </div>
                <div>
                    <div style="color: <?php echo esc_attr($accent_color); ?>; font-weight: 600; font-size: 16px; margin-bottom: 3px;">Install <?php echo esc_html($app_name); ?></div>
                    <div style="color: #fff; font-size: 13px; opacity: 0.85;">Add to home screen for quick access</div>
                </div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button id="wppwa-dismiss-btn" style="background: transparent; border: 1px solid rgba(255,255,255,0.3); color: #fff; padding: 10px 20px; border-radius: 25px; cursor: pointer; font-size: 14px;">Not Now</button>
                <button id="wppwa-install-btn" style="background: <?php echo esc_attr($accent_color); ?>; border: none; color: <?php echo esc_attr($bg_color); ?>; padding: 10px 25px; border-radius: 25px; cursor: pointer; font-weight: 600; font-size: 14px;">Install</button>
            </div>
        </div>

        <!-- WPPWA iOS Banner -->
        <div id="wppwa-ios-container" style="display: none; position: fixed; bottom: 0; left: 0; right: 0; background: <?php echo esc_attr($bg_color); ?>; padding: 20px; z-index: 99999; box-shadow: 0 -4px 20px rgba(0,0,0,0.3); flex-direction: column; gap: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 45px; height: 45px; background: <?php echo esc_attr($accent_color); ?>; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="<?php echo esc_attr($bg_color); ?>">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                    </div>
                    <div>
                        <div style="color: <?php echo esc_attr($accent_color); ?>; font-weight: 600; font-size: 15px;">Install <?php echo esc_html($app_name); ?></div>
                        <div style="color: #fff; font-size: 12px; opacity: 0.8;">Add to your home screen</div>
                    </div>
                </div>
                <button id="wppwa-ios-close-btn" style="background: transparent; border: none; color: #fff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
            </div>
            <div style="background: rgba(255,255,255,0.1); border-radius: 10px; padding: 15px;">
                <div style="color: #fff; font-size: 13px; margin-bottom: 10px;">To install on your iPhone/iPad:</div>
                <div style="display: flex; align-items: center; gap: 10px; color: #fff; font-size: 13px; margin-bottom: 8px;">
                    <span style="background: <?php echo esc_attr($accent_color); ?>; color: <?php echo esc_attr($bg_color); ?>; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px;">1</span>
                    <span>Tap the <svg style="vertical-align: middle; margin: 0 3px;" width="18" height="18" viewBox="0 0 24 24" fill="<?php echo esc_attr($accent_color); ?>">
                            <path d="M16 5l-1.42 1.42-1.59-1.59V16h-2V4.83L9.41 6.42 8 5l4-4 4 4zm4 5v11c0 1.1-.9 2-2 2H6c-1.1 0-2-.9-2-2V10c0-1.1.9-2 2-2h3v2H6v11h12V10h-3V8h3c1.1 0 2 .9 2 2z" />
                        </svg> Share button</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; color: #fff; font-size: 13px;">
                    <span style="background: <?php echo esc_attr($accent_color); ?>; color: <?php echo esc_attr($bg_color); ?>; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px;">2</span>
                    <span>Select <strong style="color: <?php echo esc_attr($accent_color); ?>;">"Add to Home Screen"</strong></span>
                </div>
            </div>
        </div>

        <!-- WPPWA Desktop Banner -->
        <div id="wppwa-desktop-container" style="display: none; position: fixed; bottom: 20px; right: 20px; background: <?php echo esc_attr($bg_color); ?>; padding: 20px; z-index: 99999; box-shadow: 0 4px 30px rgba(0,0,0,0.4); border-radius: 15px; max-width: 380px; flex-direction: column; gap: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 45px; height: 45px; background: <?php echo esc_attr($accent_color); ?>; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="<?php echo esc_attr($bg_color); ?>">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                    </div>
                    <div>
                        <div style="color: <?php echo esc_attr($accent_color); ?>; font-weight: 600; font-size: 15px;">Install <?php echo esc_html($app_name); ?></div>
                        <div style="color: #fff; font-size: 12px; opacity: 0.8;">Quick access from your desktop</div>
                    </div>
                </div>
                <button id="wppwa-desktop-close-btn" style="background: transparent; border: none; color: #fff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
            </div>
            <div style="background: rgba(255,255,255,0.1); border-radius: 10px; padding: 15px;">
                <div style="color: #fff; font-size: 13px; margin-bottom: 12px;">To install on your computer:</div>
                <div style="display: flex; align-items: center; gap: 10px; color: #fff; font-size: 13px; margin-bottom: 10px;">
                    <span style="background: <?php echo esc_attr($accent_color); ?>; color: <?php echo esc_attr($bg_color); ?>; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px; flex-shrink: 0;">1</span>
                    <span>Click the <svg style="vertical-align: middle; margin: 0 3px;" width="18" height="18" viewBox="0 0 24 24" fill="<?php echo esc_attr($accent_color); ?>">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg> install icon in address bar</span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; color: #fff; font-size: 13px;">
                    <span style="background: <?php echo esc_attr($accent_color); ?>; color: <?php echo esc_attr($bg_color); ?>; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px; flex-shrink: 0;">2</span>
                    <span>Or <strong style="color: <?php echo esc_attr($accent_color); ?>;">⋮ Menu → Install <?php echo esc_html($app_name); ?></strong></span>
                </div>
            </div>
        </div>

        <!-- WPPWA macOS Safari Banner -->
        <div id="wppwa-mac-container" style="display: none; position: fixed; bottom: 20px; right: 20px; background: <?php echo esc_attr($bg_color); ?>; padding: 20px; z-index: 99999; box-shadow: 0 4px 30px rgba(0,0,0,0.4); border-radius: 15px; max-width: 320px; flex-direction: column; gap: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 40px; height: 40px; background: <?php echo esc_attr($accent_color); ?>; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="<?php echo esc_attr($bg_color); ?>">
                            <path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z" />
                        </svg>
                    </div>
                    <div style="color: <?php echo esc_attr($accent_color); ?>; font-weight: 600; font-size: 14px;">Install as Mac App</div>
                </div>
                <button id="wppwa-mac-close-btn" style="background: transparent; border: none; color: #fff; font-size: 20px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
            </div>
            <div style="color: #fff; font-size: 12px; line-height: 1.5;">
                Go to <strong style="color: <?php echo esc_attr($accent_color); ?>;">File → Add to Dock</strong> to install as a desktop app.
            </div>
        </div>
<?php
    }
}

// Initialize plugin
WordPress_PWA_App::get_instance();

// Activation hook
register_activation_hook(__FILE__, function () {
    // Set default options on activation
    if (!get_option('wppwa_settings')) {
        add_option('wppwa_settings', array(
            'app_name' => get_bloginfo('name'),
            'short_name' => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'theme_color' => '#0a1628',
            'background_color' => '#ffffff',
            'app_icon' => '',
            'enable_install_banner' => 1,
            'banner_bg_color' => '#0a1628',
            'banner_accent_color' => '#c9a962',
            'dismiss_days' => 7,
        ));
    }
});

// Deactivation hook
register_deactivation_hook(__FILE__, function () {
    // Optionally clean up
});
