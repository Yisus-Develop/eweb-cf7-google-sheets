<?php

class MC_V2_Admin_Settings {
    private static $instance = null;
    private $config = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->config = MC_V2_Config_Manager::get_instance();
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_ajax_mc_v2_get_form_fields', array($this, 'ajax_get_form_fields'));
        add_action('wp_ajax_mc_v2_save_field_mapping', array($this, 'ajax_save_field_mapping'));
    }

    public function add_settings_page() {
        add_submenu_page(
            'options-general.php',
            'MC CF7→GS v2',
            'MC CF7→GS v2',
            'manage_options',
            'mc-cf7-gs-v2-settings',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings() {
        register_setting('mc_cf7_gs_v2_group', 'mc_cf7_gs_v2_endpoint');
        register_setting('mc_cf7_gs_v2_group', 'mc_cf7_gs_v2_secret');
        register_setting('mc_cf7_gs_v2_group', 'mc_cf7_gs_v2_master_id');
        register_setting('mc_cf7_gs_v2_group', 'mc_cf7_gs_v2_country_folder_id');
        register_setting('mc_cf7_gs_v2_group', 'mc_cf7_gs_v2_form_mappings', array($this, 'sanitize_form_mappings'));
    }

    public function sanitize_form_mappings($value) {
        if (!is_array($value)) {
            return array();
        }
        return array_map(function($item) {
            return array(
                'type' => sanitize_text_field($item['type'] ?? ''),
                'form_id' => sanitize_text_field($item['form_id'] ?? ''),
                'spreadsheet_id' => sanitize_text_field($item['spreadsheet_id'] ?? ''),
                'sheet_name' => sanitize_text_field($item['sheet_name'] ?? 'Respuestas')
            );
        }, $value);
    }

    public function ajax_get_form_fields() {
        check_ajax_referer('mc_v2_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No autorizado');
        }

        $form_type = sanitize_text_field($_POST['form_type'] ?? '');
        $form_id = sanitize_text_field($_POST['form_id'] ?? '');

        if (empty($form_type) || empty($form_id)) {
            wp_send_json_error('Parámetros inválidos');
        }

        if ($form_type === 'cf7') {
            $fields = $this->config->get_cf7_form_fields($form_id);
        } elseif ($form_type === 'elementor') {
            $fields = $this->config->get_elementor_form_fields($form_id);
        } else {
            wp_send_json_error('Tipo de formulario no soportado');
        }

        wp_send_json_success($fields);
    }

    public function ajax_save_field_mapping() {
        check_ajax_referer('mc_v2_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('No autorizado');
        }

        $form_type = sanitize_text_field($_POST['form_type'] ?? '');
        $form_id = sanitize_text_field($_POST['form_id'] ?? '');
        $mapping = map_deep($_POST['mapping'] ?? array(), 'sanitize_text_field');

        if (empty($form_type) || empty($form_id)) {
            wp_send_json_error('Parámetros inválidos');
        }

        $this->config->save_field_mapping($form_type, $form_id, $mapping);
        wp_send_json_success('Mapeo guardado correctamente');
    }

    public function render_settings_page() {
        $cf7_forms = $this->get_cf7_forms();
        $elementor_forms = $this->get_elementor_forms();
        ?>
        <div class="wrap">
            <h1>Configuración: MC CF7 → Google Sheets v2</h1>

            <form method="post" action="options.php">
                <?php settings_fields('mc_cf7_gs_v2_group'); ?>

                <h2>Configuración General</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="endpoint">Endpoint Apps Script *</label></th>
                        <td>
                            <input type="text" name="mc_cf7_gs_v2_endpoint" id="endpoint" 
                                   value="<?php echo esc_attr(get_option('mc_cf7_gs_v2_endpoint')); ?>" 
                                   class="regular-text" placeholder="https://script.google.com/macros/s/.../exec" required>
                            <p class="description">URL del Apps Script que recibe los datos</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="secret">Secret *</label></th>
                        <td>
                            <input type="password" name="mc_cf7_gs_v2_secret" id="secret" 
                                   value="<?php echo esc_attr(get_option('mc_cf7_gs_v2_secret')); ?>" 
                                   class="regular-text" required>
                            <p class="description">Contraseña para validar requests al Apps Script</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="master_id">Master Spreadsheet ID</label></th>
                        <td>
                            <input type="text" name="mc_cf7_gs_v2_master_id" id="master_id" 
                                   value="<?php echo esc_attr(get_option('mc_cf7_gs_v2_master_id')); ?>" 
                                   class="regular-text" placeholder="1ABC...XYZ">
                            <p class="description">ID de Google Sheet donde se consolidan todos los envíos (opcional)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="country_folder_id">Carpeta País</label></th>
                        <td>
                            <input type="text" name="mc_cf7_gs_v2_country_folder_id" id="country_folder_id" 
                                   value="<?php echo esc_attr(get_option('mc_cf7_gs_v2_country_folder_id')); ?>" 
                                   class="regular-text" placeholder="1ABC...XYZ">
                            <p class="description">ID de carpeta Google Drive para crear sheets por país (opcional)</p>
                        </td>
                    </tr>
                </table>

                <hr>

                <h2>Mapeos de Formularios (Sheets Individuales)</h2>
                <p>Asigna cada formulario a una Google Sheet específica.</p>

                <table class="form-table">
                    <tr>
                        <th scope="row">Formularios Mapeados</th>
                        <td>
                            <div id="form-mappings-container">
                                <?php $this->render_form_mappings_inputs(); ?>
                            </div>
                            <button type="button" id="add-mapping-btn" class="button">+ Agregar Mapeo</button>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Guardar Toda la Configuración'); ?>
            </form>

            <hr>

            <h2>Mapeo Dinámico de Campos</h2>
            <p>Define qué campo de tu formulario corresponde a qué columna en Google Sheets.</p>

            <div id="field-mapping-container">
                <div class="form-mapping-group">
                    <h3>Selecciona un Formulario para Mapear Campos</h3>
                    
                    <label>Tipo de Formulario:</label>
                    <select class="field-form-type-select">
                        <option value="">-- Selecciona --</option>
                        <option value="cf7">Contact Form 7</option>
                        <option value="elementor">Elementor Pro</option>
                    </select>

                    <br><br>

                    <label>Formulario:</label>
                    <select class="field-form-id-select">
                        <option value="">-- Primero selecciona el tipo --</option>
                    </select>

                    <div id="field-mapping-table-container" style="margin-top: 20px;"></div>
                </div>
            </div>
        </div>

        <style>
        .mapping-item {
            background: #f9f9f9;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 10px;
            position: relative;
        }
        .mapping-item select,
        .mapping-item input[type="text"] {
            margin-right: 10px;
            margin-bottom: 5px;
        }
        .remove-mapping-btn {
            color: #a00;
            cursor: pointer;
            position: absolute;
            top: 10px;
            right: 10px;
        }
        #field-mapping-container {
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            margin-top: 20px;
        }
        .form-mapping-group {
            margin-bottom: 30px;
            padding: 15px;
            border: 1px solid #eee;
            background: #f9f9f9;
        }
        .mapping-input {
            width: 300px;
        }
        </style>

        <script>
        jQuery(document).ready(function($) {
            const nonce = '<?php echo esc_js(wp_create_nonce('mc_v2_nonce')); ?>';
            const cf7Forms = <?php echo json_encode($cf7_forms); ?>;
            const elementorForms = <?php echo json_encode($elementor_forms); ?>;

            // --- SECCIÓN 1: MAPEO DE FORMULARIOS A SHEETS ---
            let mappingIndex = <?php echo count(get_option('mc_cf7_gs_v2_form_mappings', array())); ?>;

            $('#add-mapping-btn').on('click', function() {
                const html = `
                    <div class="mapping-item">
                        <span class="remove-mapping-btn" onclick="jQuery(this).parent().remove();">✖ Eliminar</span>
                        <br>
                        <label>Tipo:</label>
                        <select name="mc_cf7_gs_v2_form_mappings[${mappingIndex}][type]" class="form-type-selector">
                            <option value="">-- Selecciona --</option>
                            <option value="cf7">Contact Form 7</option>
                            <option value="elementor">Elementor</option>
                        </select>
                        <label>Form ID:</label>
                        <input type="text" name="mc_cf7_gs_v2_form_mappings[${mappingIndex}][form_id]" placeholder="123 o d703b52" class="regular-text">
                        <br>
                        <label>Sheet ID:</label>
                        <input type="text" name="mc_cf7_gs_v2_form_mappings[${mappingIndex}][spreadsheet_id]" placeholder="1ABC...XYZ" class="regular-text" required>
                        <label>Nombre Pestaña:</label>
                        <input type="text" name="mc_cf7_gs_v2_form_mappings[${mappingIndex}][sheet_name]" value="Respuestas" class="regular-text">
                    </div>`;
                $('#form-mappings-container').append(html);
                mappingIndex++;
            });

            $(document).on('change', '.form-type-selector', function() {
                const $this = $(this);
                const formType = $this.val();
                const $formIdInput = $this.closest('.mapping-item').find('input[name*="[form_id]"]');
                
                if (formType === 'cf7' && cf7Forms.length > 0) {
                    let html = '<select name="' + $formIdInput.attr('name') + '" class="regular-text">';
                    html += '<option value="">-- Selecciona un formulario CF7 --</option>';
                    cf7Forms.forEach(function(form) {
                        html += '<option value="' + form.id + '">' + escapeHtml(form.title) + ' (ID: ' + form.id + ')</option>';
                    });
                    html += '</select>';
                    $formIdInput.replaceWith(html);
                } else if (formType === 'elementor') {
                    $formIdInput.attr('placeholder', 'Ingresa ID de Elementor (ej: d703b52)');
                }
            });

            // --- SECCIÓN 2: MAPEO DINÁMICO DE CAMPOS ---
            $('.field-form-type-select').on('change', function() {
                const formType = $(this).val();
                const $formIdSelect = $('.field-form-id-select');
                
                $formIdSelect.html('<option value="">-- Cargando --</option>');

                if (formType === 'cf7') {
                    let options = '<option value="">-- Selecciona un formulario --</option>';
                    if (cf7Forms.length === 0) {
                        options = '<option value="">No hay formularios CF7 disponibles</option>';
                    } else {
                        cf7Forms.forEach(function(form) {
                            options += '<option value="' + form.id + '">' + escapeHtml(form.title) + ' (ID: ' + form.id + ')</option>';
                        });
                    }
                    $formIdSelect.html(options);
                } else if (formType === 'elementor') {
                    let options = '<option value="">-- Selecciona un formulario --</option>';
                    if (elementorForms.length === 0) {
                        options += '<option disabled>No hay formularios Elementor guardados como templates</option>';
                    } else {
                        elementorForms.forEach(function(form) {
                            options += '<option value="' + form.id + '">' + escapeHtml(form.title) + '</option>';
                        });
                    }
                    $formIdSelect.html(options);
                } else {
                    $formIdSelect.html('<option value="">-- Primero selecciona el tipo --</option>');
                }
            });

            $('.field-form-id-select').on('change', function() {
                const formType = $('.field-form-type-select').val();
                const formId = $(this).val();
                
                if (!formType || !formId) return;
                
                loadFormFields(formType, formId);
            });

            function loadFormFields(formType, formId) {
                $('#field-mapping-table-container').html('<p>Cargando campos...</p>');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'mc_v2_get_form_fields',
                        nonce: nonce,
                        form_type: formType,
                        form_id: formId
                    },
                    success: function(response) {
                        if (response.success) {
                            renderMappingTable(formType, formId, response.data);
                        } else {
                            $('#field-mapping-table-container').html('<p style="color: #a00;">Error: ' + response.data + '</p>');
                        }
                    },
                    error: function() {
                        $('#field-mapping-table-container').html('<p style="color: #a00;">Error al obtener campos del formulario</p>');
                    }
                });
            }

            function renderMappingTable(formType, formId, fields) {
                if (fields.length === 0) {
                    $('#field-mapping-table-container').html('<p style="color: #a00;">No se encontraron campos en este formulario.</p>');
                    return;
                }

                let html = '<h4>Campos detectados del formulario:</h4>';
                html += '<table class="widefat"><thead><tr><th>Campo del Formulario</th><th>Columna en Google Sheet</th></tr></thead><tbody>';
                
                fields.forEach(function(field) {
                    html += '<tr><td><strong>' + escapeHtml(field) + '</strong></td>';
                    html += '<td><input type="text" class="mapping-input" data-field="' + escapeHtml(field) + '" value="" placeholder="Ej: Nombre Completo" /></td></tr>';
                });
                
                html += '</tbody></table>';
                html += '<button type="button" class="button button-primary" style="margin-top: 15px;" id="save-field-mapping-btn" data-form-type="' + formType + '" data-form-id="' + formId + '">Guardar Mapeo de Campos</button>';
                
                $('#field-mapping-table-container').html(html);
            }

            $(document).on('click', '#save-field-mapping-btn', function() {
                const formType = $(this).data('form-type');
                const formId = $(this).data('form-id');
                const mapping = {};
                
                $('.mapping-input').each(function() {
                    const field = $(this).data('field');
                    const column = $(this).val();
                    if (column) {
                        mapping[field] = column;
                    }
                });

                if (Object.keys(mapping).length === 0) {
                    alert('Debes agregar al menos un mapeo de campo.');
                    return;
                }

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'mc_v2_save_field_mapping',
                        nonce: nonce,
                        form_type: formType,
                        form_id: formId,
                        mapping: mapping
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('✓ ' + response.data);
                        } else {
                            alert('Error: ' + response.data);
                        }
                    },
                    error: function() {
                        alert('Error al guardar mapeo');
                    }
                });
            });

            function escapeHtml(text) {
                const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'};
                return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
            }
        });
        </script>
        <?php
    }

    private function render_form_mappings_inputs() {
        $mappings = get_option('mc_cf7_gs_v2_form_mappings', array());
        if (empty($mappings)) {
            echo '<p class="description">No hay mapeos configurados. Haz clic en "Agregar Mapeo" para comenzar.</p>';
            return;
        }

        foreach ($mappings as $index => $mapping) {
            $type = esc_attr($mapping['type'] ?? '');
            $form_id = esc_attr($mapping['form_id'] ?? '');
            $spreadsheet_id = esc_attr($mapping['spreadsheet_id'] ?? '');
            $sheet_name = esc_attr($mapping['sheet_name'] ?? 'Respuestas');
            ?>
            <div class="mapping-item">
                <span class="remove-mapping-btn" onclick="jQuery(this).parent().remove();">✖ Eliminar</span>
                <br>
                <label>Tipo:</label>
                <select name="mc_cf7_gs_v2_form_mappings[<?php echo $index; ?>][type]" class="form-type-selector">
                    <option value="">-- Selecciona --</option>
                    <option value="cf7" <?php selected($type, 'cf7'); ?>>Contact Form 7</option>
                    <option value="elementor" <?php selected($type, 'elementor'); ?>>Elementor</option>
                </select>
                <label>Form ID:</label>
                <input type="text" name="mc_cf7_gs_v2_form_mappings[<?php echo $index; ?>][form_id]" value="<?php echo $form_id; ?>" placeholder="123 o d703b52" class="regular-text">
                <br>
                <label>Sheet ID:</label>
                <input type="text" name="mc_cf7_gs_v2_form_mappings[<?php echo $index; ?>][spreadsheet_id]" value="<?php echo $spreadsheet_id; ?>" placeholder="1ABC...XYZ" class="regular-text" required>
                <label>Nombre Pestaña:</label>
                <input type="text" name="mc_cf7_gs_v2_form_mappings[<?php echo $index; ?>][sheet_name]" value="<?php echo $sheet_name; ?>" class="regular-text">
            </div>
            <?php
        }
    }

    private function get_cf7_forms() {
        if (!class_exists('WPCF7_ContactForm')) {
            return array();
        }
        $forms = WPCF7_ContactForm::find();
        $result = array();
        foreach ($forms as $form) {
            $result[] = array(
                'id' => $form->id(),
                'title' => $form->title()
            );
        }
        return $result;
    }

    private function get_elementor_forms() {
        $args = array(
            'post_type' => 'elementor_library',
            'meta_query' => array(
                array(
                    'key' => '_elementor_template_type',
                    'value' => 'form',
                )
            ),
            'posts_per_page' => -1
        );
        $forms = get_posts($args);
        $result = array();
        foreach ($forms as $form) {
            $result[] = array(
                'id' => $form->ID,
                'title' => $form->post_title
            );
        }
        return $result;
    }
}

// Instanciar admin settings
MC_V2_Admin_Settings::get_instance();
