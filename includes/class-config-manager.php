<?php

class MC_V2_Config_Manager {
    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function get_endpoint() {
        return get_option('mc_cf7_gs_v2_endpoint', '');
    }

    public function get_secret() {
        return get_option('mc_cf7_gs_v2_secret', '');
    }

    public function get_master_spreadsheet_id() {
        return get_option('mc_cf7_gs_v2_master_id', '');
    }

    public function get_country_folder_id() {
        return get_option('mc_cf7_gs_v2_country_folder_id', '');
    }

    /**
     * Obtiene los campos reales de un formulario CF7
     */
    public function get_cf7_form_fields($form_id) {
        if (!class_exists('WPCF7_ContactForm')) {
            return array();
        }

        $form = WPCF7_ContactForm::get_instance($form_id);
        if (!$form) {
            return array();
        }

        $fields = array();
        $manager = WPCF7_FormTagsManager::get_instance();
        $scanned_tags = $manager->scan($form->get_properties()['form']);

        foreach ($scanned_tags as $tag) {
            $name = $tag->name;
            if (!empty($name)) {
                $fields[] = $name;
            }
        }

        return array_unique($fields);
    }

    /**
     * Obtiene los campos reales de un formulario Elementor
     */
    public function get_elementor_form_fields($form_id) {
        // Elementor almacena los campos en post meta
        $form_post = get_post($form_id);
        if (!$form_post) {
            return array();
        }

        $form_data = get_post_meta($form_id, '_elementor_data', true);
        if (!$form_data) {
            return array();
        }

        $form_data = json_decode($form_data, true);
        $fields = array();

        foreach ($form_data as $element) {
            if (isset($element['elements'])) {
                foreach ($element['elements'] as $field) {
                    if (isset($field['settings']['field_label'])) {
                        $label = $field['settings']['field_label'];
                        $fields[] = sanitize_title($label); // Normalizar a slug
                    }
                }
            }
        }

        return array_unique($fields);
    }

    /**
     * Obtiene el mapeo de campos guardado para un formulario específico
     */
    public function get_field_mapping($form_type, $form_id) {
        $all_mappings = get_option('mc_cf7_gs_v2_field_mappings', array());
        $key = "{$form_type}_{$form_id}";
        return $all_mappings[$key] ?? array();
    }

    /**
     * Guarda el mapeo de campos para un formulario
     */
    public function save_field_mapping($form_type, $form_id, $mapping) {
        $all_mappings = get_option('mc_cf7_gs_v2_field_mappings', array());
        $key = "{$form_type}_{$form_id}";
        $all_mappings[$key] = $mapping;
        update_option('mc_cf7_gs_v2_field_mappings', $all_mappings);
    }

    /**
     * Obtiene datos del formulario usando el mapeo guardado
     */
    public function get_mapped_data($form_type, $form_id, $raw_data) {
        $mapping = $this->get_field_mapping($form_type, $form_id);

        if (empty($mapping)) {
            // Si no hay mapeo, retornar todos los datos
            return $raw_data;
        }

        $mapped_data = array();

        foreach ($mapping as $form_field => $sheet_column) {
            if (isset($raw_data[$form_field])) {
                $mapped_data[$sheet_column] = $raw_data[$form_field];
            }
        }

        return $mapped_data;
    }

    public function get_destinations_for_form($form_type, $form_id, $data) {
        $destinations = array();

        if ($this->get_master_spreadsheet_id()) {
            $destinations[] = array(
                'type' => 'master',
                'spreadsheet_id' => $this->get_master_spreadsheet_id(),
                'sheet_name' => 'Master'
            );
        }

        if (!empty($data['pais']) && $this->get_country_folder_id()) {
            $destinations[] = array(
                'type' => 'country',
                'country' => $data['pais'],
                'folder_id' => $this->get_country_folder_id()
            );
        }

        $form_mappings = get_option('mc_cf7_gs_v2_form_mappings', array());
        foreach ($form_mappings as $mapping) {
            $mapping_type = $mapping['type'] ?? '';
            $mapping_id   = $mapping['form_id'] ?? '';
            if ($mapping_type === $form_type && (string)$mapping_id === (string)$form_id) {
                $destinations[] = array(
                    'type' => 'individual',
                    'spreadsheet_id' => $mapping['spreadsheet_id'] ?? '',
                    'sheet_name' => $mapping['sheet_name'] ?? 'Respuestas'
                );
                break;
            }
        }
        return $destinations;
    }
}
