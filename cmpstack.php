<?php
/**
 * Plugin Name:       CMPStack Consent Banner
 * Plugin URI:        https://www.cmpstack.io/docs/install/wordpress
 * Description:       Adds the CMPStack consent banner to your site. Google Consent Mode v2, tracker blocking, and a consent log you can export.
 * Version:           1.1.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            CMPStack
 * Author URI:        https://www.cmpstack.io
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cmpstack
 *
 * The whole plugin is one script tag in <head> plus a settings field for the site id.
 * That is not laziness — the banner is a hosted product and the tag is genuinely the
 * entire integration. A plugin that reimplemented the banner in PHP would be a second
 * implementation to keep in step with the first.
 *
 * What it does add over pasting the tag by hand:
 *   - the tag lands in <head> on every page, including ones a theme renders oddly
 *   - it is the first thing on `wp_head`, so it runs before analytics plugins inject
 *     their own tags — which is the only way blocking can catch them
 *   - it survives a theme change, which a snippet pasted into header.php does not
 */

if (!defined('ABSPATH')) {
    exit; // Called directly. WordPress is not loaded, so there is nothing to hook.
}

const CMPSTACK_OPTION_SITE_ID = 'cmpstack_site_id';
const CMPSTACK_OPTION_API     = 'cmpstack_api_url';
const CMPSTACK_OPTION_CREDIT  = 'cmpstack_show_credit';
const CMPSTACK_DEFAULT_API    = 'https://api.cmpstack.io';
const CMPSTACK_CDN            = 'https://cdn.cmpstack.io/cmpstack.js';

/**
 * Emit the tag.
 *
 * Priority PHP_INT_MIN on `wp_head` is load-bearing. The banner can only hold back a
 * script that has not run yet, and a Consent Mode default only counts if it is set
 * before the first Google tag reads it. Analytics plugins hook `wp_head` anywhere from
 * 0 upwards, so anything later than the very start is decided by whoever else is
 * installed.
 *
 * Printed with core's script-tag functions (WordPress 5.7) rather than
 * `wp_enqueue_script`, because core prints enqueued scripts at `wp_head` priority 9
 * (wp_print_head_scripts), behind every plugin that prints its tag earlier, and this
 * tag's whole value depends on being first. They are still core's functions: the
 * `wp_script_attributes` and `wp_inline_script_attributes` filters apply, so a plugin
 * that adds a Content-Security-Policy nonce reaches both tags.
 */
function cmpstack_print_tag(): void {
    $site_id = trim((string) get_option(CMPSTACK_OPTION_SITE_ID, ''));
    if ($site_id === '') {
        return; // Not configured. Silence is right: a broken tag is worse than none.
    }

    // Denied-first, inline, before the tag. If the tag itself cannot be fetched
    // nothing of ours runs — so Google Consent Mode is set to denied HERE, with no
    // request to make, and Google tags fail closed even during a CDN outage. It
    // protects Google tags only; the text is byte-identical to src/denied-first.ts in
    // the cmpstack-script repository, and a test there keeps it so.
    wp_print_inline_script_tag(
        "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}" . "\n"
        . "gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'denied',wait_for_update:500});",
        cmpstack_leave_alone(['id' => 'cmpstack-consent-default'])
    );
    // No escaping here: wp_print_script_tag escapes every attribute value itself, and
    // escaping twice would break an API URL that carries an ampersand.
    wp_print_script_tag(
        cmpstack_leave_alone([
            'id'        => 'cmpstack-consent-tag',
            // NOT async. Being first on wp_head only helps if the tag also RUNS first:
            // an async script runs whenever it finishes downloading, usually after the
            // parser has already executed the analytics plugins' inline snippets below
            // it — which then load their pixels before blocking exists. Loaded in order,
            // the loader (about 4.3 KB) is in place before any of them runs.
            'src'       => CMPSTACK_CDN,
            'data-site'   => $site_id,
            'data-api'    => cmpstack_api_url(),
            // The banner shows a "Powered by CMPStack" link only if the administrator
            // ticked the box for it on the settings page (guideline 10: no credit on
            // the public site without an explicit opt-in).
            'data-credit' => get_option(CMPSTACK_OPTION_CREDIT, '') === '1' ? 'on' : 'off',
        ])
    );
}
add_action('wp_head', 'cmpstack_print_tag', PHP_INT_MIN);

/**
 * Ask caching and optimisation plugins to leave a script where it is.
 *
 * Delaying, deferring or combining these two tags moves them behind the scripts they
 * exist to come before. Each attribute is one optimiser's own opt-out:
 * `data-cfasync` is Cloudflare Rocket Loader's (Autoptimize and LiteSpeed Cache read
 * it too), `data-no-optimize` and `data-no-defer` are LiteSpeed Cache's, and
 * `nowprocket` is WP Rocket's.
 */
function cmpstack_leave_alone(array $attributes): array {
    return $attributes + [
        'data-cfasync'     => 'false',
        'data-no-optimize' => '1',
        'data-no-defer'    => '1',
        'nowprocket'       => true,
    ];
}

/** Where the banner sends decisions: the saved URL, or ours when there is none. */
function cmpstack_api_url(): string {
    $api = cmpstack_sanitize_api_url(get_option(CMPSTACK_OPTION_API, CMPSTACK_DEFAULT_API));
    return $api === '' ? CMPSTACK_DEFAULT_API : $api;
}

/** Settings → CMPStack. */
function cmpstack_settings_menu(): void {
    add_options_page(
        esc_html__('CMPStack', 'cmpstack'),
        esc_html__('CMPStack', 'cmpstack'),
        'manage_options',
        'cmpstack',
        'cmpstack_settings_page'
    );
}
add_action('admin_menu', 'cmpstack_settings_menu');

function cmpstack_register_settings(): void {
    register_setting('cmpstack', CMPSTACK_OPTION_SITE_ID, [
        'type'              => 'string',
        'sanitize_callback' => 'cmpstack_sanitize_site_id',
        'default'           => '',
    ]);
    register_setting('cmpstack', CMPSTACK_OPTION_API, [
        'type'              => 'string',
        'sanitize_callback' => 'cmpstack_sanitize_api_url',
        'default'           => CMPSTACK_DEFAULT_API,
    ]);
    register_setting('cmpstack', CMPSTACK_OPTION_CREDIT, [
        'type'              => 'string',
        'sanitize_callback' => 'cmpstack_sanitize_credit',
        'default'           => '',
    ]);
}
add_action('admin_init', 'cmpstack_register_settings');

/**
 * A site id is a UUID and nothing else.
 *
 * Sanitised rather than merely escaped: this value is written into an HTML attribute
 * on every page of the site, so anything that is not a UUID is refused and the saved
 * value is kept. Refusing at the boundary means the output path has one fewer thing to
 * be careful about.
 */
function cmpstack_sanitize_site_id($value): string {
    // A form can post an array under any name; it is not an id, so it is refused below.
    $value = is_string($value) ? trim($value) : 'invalid';
    $uuid  = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    if ($value !== '' && !preg_match($uuid, $value)) {
        // Core calls this from options.php, where the function exists; a script that
        // saves the option from the front end does not have it loaded.
        if (function_exists('add_settings_error')) {
            add_settings_error(
                CMPSTACK_OPTION_SITE_ID,
                'cmpstack_bad_site_id',
                esc_html__('That does not look like a Site ID. Copy it from Domains → Install tag in your CMPStack panel.', 'cmpstack')
            );
        }
        return (string) get_option(CMPSTACK_OPTION_SITE_ID, '');
    }

    return strtolower($value);
}

/** The credit is off unless the box was ticked. */
function cmpstack_sanitize_credit($value): string {
    return $value === '1' ? '1' : '';
}

/** https only: visitors' decisions travel to this address. Anything else is ours. */
function cmpstack_sanitize_api_url($value): string {
    return is_string($value) ? esc_url_raw(trim($value), ['https']) : '';
}

function cmpstack_settings_page(): void {
    if (!current_user_can('manage_options')) {
        return;
    }
    $site_id = (string) get_option(CMPSTACK_OPTION_SITE_ID, '');
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('CMPStack', 'cmpstack'); ?></h1>
        <p>
            <?php esc_html_e('Paste your Site ID below. Find it in your CMPStack panel under Domains → Install tag.', 'cmpstack'); ?>
            <a href="https://www.cmpstack.io/get-started" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Create an account', 'cmpstack'); ?></a>
        </p>
        <form action="options.php" method="post">
            <?php settings_fields('cmpstack'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="cmpstack_site_id"><?php esc_html_e('Site ID', 'cmpstack'); ?></label>
                    </th>
                    <td>
                        <input
                            type="text"
                            id="cmpstack_site_id"
                            name="<?php echo esc_attr(CMPSTACK_OPTION_SITE_ID); ?>"
                            value="<?php echo esc_attr($site_id); ?>"
                            class="regular-text code"
                            placeholder="00000000-0000-0000-0000-000000000000"
                        />
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cmpstack_api_url"><?php esc_html_e('API URL', 'cmpstack'); ?></label>
                    </th>
                    <td>
                        <input
                            type="url"
                            id="cmpstack_api_url"
                            name="<?php echo esc_attr(CMPSTACK_OPTION_API); ?>"
                            value="<?php echo esc_attr(cmpstack_api_url()); ?>"
                            class="regular-text code"
                        />
                        <p class="description">
                            <?php esc_html_e('Leave as-is unless you are on a dedicated instance. It must start with https://.', 'cmpstack'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Credit link', 'cmpstack'); ?></th>
                    <td>
                        <label for="cmpstack_show_credit">
                            <input
                                type="checkbox"
                                id="cmpstack_show_credit"
                                name="<?php echo esc_attr(CMPSTACK_OPTION_CREDIT); ?>"
                                value="1"
                                <?php checked(get_option(CMPSTACK_OPTION_CREDIT, ''), '1'); ?>
                            />
                            <?php esc_html_e('Show a “Powered by CMPStack” link in the banner', 'cmpstack'); ?>
                        </label>
                        <p class="description">
                            <?php esc_html_e('Off unless you tick it. Your visitors see the link only if you choose to show it.', 'cmpstack'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

        <h2><?php esc_html_e('External service', 'cmpstack'); ?></h2>
        <p>
            <?php esc_html_e('This plugin connects your site to CMPStack, an external service run by Teq Choice Limited. Nothing is loaded or sent until you save a Site ID. After that, every page loads the banner script from cdn.cmpstack.io, and your visitors’ browsers send page-view counts, banner views, consent decisions and banner errors to the API URL above.', 'cmpstack'); ?>
        </p>
        <p>
            <?php esc_html_e('On the Free plan, if the site goes over the monthly page-view limit two months in a row, the banner then stops each month once the limit is reached. Paid plans have no page-view limit.', 'cmpstack'); ?>
        </p>
        <p>
            <a href="https://www.cmpstack.io/terms" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Terms of service', 'cmpstack'); ?></a> |
            <a href="https://www.cmpstack.io/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Privacy policy', 'cmpstack'); ?></a>
        </p>

        <?php if ($site_id !== '') : ?>
            <h2><?php esc_html_e('Blocking other plugins', 'cmpstack'); ?></h2>
            <p>
                <?php esc_html_e('The banner holds back scripts loaded after it starts, which covers most analytics and pixel plugins. A script hard-coded into your theme’s header may already have run — mark those in your theme like this:', 'cmpstack'); ?>
            </p>
            <p><code>&lt;script type="text/plain" data-cmp="marketing" src="..."&gt;&lt;/script&gt;</code></p>
        <?php endif; ?>
    </div>
    <?php
}

/** Straight to the setting from the plugins list — the only thing anyone needs. */
function cmpstack_action_links(array $links): array {
    $settings = sprintf(
        '<a href="%s">%s</a>',
        esc_url(admin_url('options-general.php?page=cmpstack')),
        esc_html__('Settings', 'cmpstack')
    );
    array_unshift($links, $settings);
    return $links;
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'cmpstack_action_links');

/** Deleting the plugin deletes its settings, on every site of a network. */
function cmpstack_uninstall(): void {
    $options = [CMPSTACK_OPTION_SITE_ID, CMPSTACK_OPTION_API, CMPSTACK_OPTION_CREDIT];
    if (!is_multisite()) {
        foreach ($options as $option) {
            delete_option($option);
        }
        return;
    }
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $blog_id) {
        foreach ($options as $option) {
            delete_blog_option($blog_id, $option);
        }
    }
}

/**
 * A hook rather than uninstall.php, so the plugin stays one file. Registered on
 * activation, and in wp-admin for a site that updated to this version without
 * activating it again; never on a visitor's page view, where reading the option it is
 * kept in would cost a database query.
 */
function cmpstack_register_uninstall(): void {
    register_uninstall_hook(__FILE__, 'cmpstack_uninstall');
}
register_activation_hook(__FILE__, 'cmpstack_register_uninstall');
add_action('admin_init', 'cmpstack_register_uninstall');
