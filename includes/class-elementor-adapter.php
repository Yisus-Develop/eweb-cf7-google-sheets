<?php
/**
 * Clase: MC_V2_Elementor_Adapter
 * Adapta datos de Elementor Forms al formato normalizado y mapeo dinámico
 */

class MC_V2_Elementor_Adapter extends MC_V2_Form_Adapter {
    protected $form_id = null;

    public function __construct($form_data, $form_id = null) {
        $this->form_data = $form_data;
        $this->form_id = $form_id;
        $this->form_type = "elementor";
    }

    public function get_form_id() {
        return $this->form_id ?? "unknown";
    }

    public function get_form_type() {
        return $this->form_type;
    }

    /**
     * Obtiene los datos crudos del formulario sin procesar
     */
    public function get_raw_data() {
        return $this->form_data;
    }

    public function get_normalized_data() {
        $config = MC_V2_Config_Manager::get_instance();
        $mapped_data = $config->get_mapped_data('elementor', $this->form_id, $this->form_data);

        if (!empty($mapped_data) && count($mapped_data) !== count($this->form_data)) {
            // Si hay mapeo guardado y es diferente al original, usar solo los datos mapeados
            return $mapped_data;
        }

        // Fallback: mantener datos normalizados como antes
        $perfil = $this->get_profile();

        $perfil_labels = array(
            "zer" => "Registro Joven (Zer)",
            "mentor" => "Registro Maestros y Mentores",
            "institucion" => "Registro Institución educativa",
            "ciudad" => "Ciudad / Gobierno local",
            "pioneer" => "Mission Partner / Pioneer",
            "empresa" => "Registro Empresas",
            "pais" => "Postulación de País"
        );

        $formulario = $perfil_labels[strtolower($perfil)] ?? (ucfirst($perfil) ?: "Indefinido");

        $data = array(
            "timestamp" => date("Y-m-d H:i:s"),
            "perfil" => $perfil,
            "formulario" => $formulario,
            "nombre" => $this->get_name(),
            "email" => $this->get_email(),
            "pais" => $this->get_country(),
            "ciudad" => $this->get_city(),
            "institucion" => $this->get_value_with_fallback(array("institucion", "org_name")),
            "telefono" => $this->get_phone(),
            "origen" => "Elementor " . ($this->form_id ?? "unknown"),
            "form_id" => (string)($this->form_id ?? ""),
            "user_agent" => $_SERVER["HTTP_USER_AGENT"] ?? "",

            "fecha_nacimiento" => $perfil === "zer" ? $this->trim_value($this->form_data["fecha_nacimiento"] ?? "") : "",
            "especialidad" => $perfil === "mentor" ? $this->trim_value($this->form_data["especialidad"] ?? "") : "",
            "tipo_institucion" => $perfil === "institucion" ? $this->trim_value($this->form_data["tipo_institucion"] ?? "") : "",
            "numero_estudiantes" => $perfil === "institucion" ? $this->trim_value($this->form_data["numero_estudiantes"] ?? "") : "",
            "entity" => $perfil === "ciudad" ? $this->trim_value($this->form_data["entity"] ?? "") : "",
            "poblacion" => $perfil === "ciudad" ? $this->trim_value($this->form_data["poblacion"] ?? "") : "",
            "aliados_potenciales" => $perfil === "ciudad" ? $this->trim_value($this->form_data["aliados_potenciales"] ?? "") : "",
            "interes" => $perfil === "pioneer" ? $this->trim_value($this->form_data["interes"] ?? "") : "",
            "company" => $perfil === "empresa" ? $this->trim_value($this->form_data["company"] ?? "") : "",
            "modality" => $perfil === "empresa" ? $this->trim_value($this->form_data["modality"] ?? "") : "",
            "sector" => $perfil === "empresa" ? $this->trim_value($this->form_data["sector"] ?? "") : "",
            "mensaje" => $perfil === "pais" ? $this->trim_value($this->form_data["mensaje"] ?? "") : ""
        );

        return $data;
    }
}
