<?php
/**
 * Plugin Name: EWEB - CF7 Google Sheets
 * Description: Send CF7 and Elementor form submissions to Google Sheets with configurable routing and mappings.
 * Author: Yisus Develop
 * Version: 2.1.0
 * Requires at least: 6.0
 * Requires PHP: 8.1+
 * Text Domain: eweb-cf7-google-sheets
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

require_once plugin_dir_path( __FILE__ ) . 'includes/class-eweb-github-updater.php';

add_action( 'init', function() {
    new EWEB_GitHub_Updater( array(
        'owner'       => 'Yisus-Develop',
        'repo'        => 'eweb-cf7-google-sheets',
        'plugin_file' => plugin_basename( __FILE__ ),
        'version'     => '2.1.0',
    ) );
} );

require_once plugin_dir_path(__FILE__) . 'includes/class-config-manager.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-form-adapter.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-cf7-adapter.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-elementor-adapter.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-google-sheets-client.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-elementor-action.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-admin-settings.php';

// CF7 integration
add_action('wpcf7_mail_sent', function($contact_form) {
    if (!class_exists('WPCF7_Submission')) return;

    $submission = WPCF7_Submission::get_instance();
    if (!$submission) return;

    try {
        $adapter = new MC_V2_CF7_Adapter($contact_form, $submission);
        $data = $adapter->get_normalized_data();
        $config = MC_V2_Config_Manager::get_instance();
        
        $destinations = $config->get_destinations_for_form('cf7', $contact_form->id(), $data);
        
        if (empty($destinations)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('[MC CF7→GS v2] No hay destinos configurados para form ' . $contact_form->id());
            }
            return;
        }

        $client = new MC_V2_Google_Sheets_Client($config->get_endpoint(), $config->get_secret());
        $client->set_data($data);
        
        foreach ($destinations as $destination) {
            $client->add_destination($destination);
        }
        
        $client->send();
        
    } catch (Exception $e) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[MC CF7→GS v2] Error: ' . $e->getMessage());
        }
    }
});

// Elementor integration
if (class_exists('ElementorPro\Modules\Forms\Actions\Action_Base')) {
    add_action('elementor_pro/forms/actions/register', function($form_actions_registrar) {
        $form_actions_registrar->register(new MC_V2_Elementor_Action());
    });
}
