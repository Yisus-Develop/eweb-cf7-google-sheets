<?php
/**
 * Clase: MC_V2_Elementor_Action
 * Action personalizado para Elementor Forms que envía datos a Google Sheets
 */

if (!class_exists("ElementorPro\Modules\Forms\Classes\Action_Base")) {
    return;
}

use ElementorPro\Modules\Forms\Classes\Action_Base;

class MC_V2_Elementor_Action extends Action_Base {

    public function get_name() {
        return "mc_google_sheets_v2";
    }

    public function get_label() {
        return "MC - Google Sheets v2";
    }

    public function register_settings_section($widget) {
        // Opcional: configuración en el editor
    }

    public function on_export($element) {
        // Opcional: exportación
    }

    public function run($record, $ajax_handler) {
        try {
            $form_data = array();
            $raw_fields = $record->get('fields');
            
            foreach ($raw_fields as $field_id => $field) {
                $form_data[$field_id] = $field['value'];
            }

            $form_id = $record->get_form_settings('id');
            $adapter = new MC_V2_Elementor_Adapter($form_data, $form_id);
            $data = $adapter->get_normalized_data();

            $config = MC_V2_Config_Manager::get_instance();
            $destinations = $config->get_destinations_for_form('elementor', $form_id, $data);

            if (empty($destinations)) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    error_log('[MC CF7→GS v2] Elementor: No hay destinos configurados para form ' . $form_id);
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
                error_log('[MC CF7→GS v2] Elementor Error: ' . $e->getMessage());
            }
        }
    }
}
