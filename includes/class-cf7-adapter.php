<?php
/**
 * Clase: MC_V2_CF7_Adapter
 * Adapta datos de Contact Form 7 al formato normalizado y mapeo dinámico
 */

class MC_V2_CF7_Adapter extends MC_V2_Form_Adapter {
    private $contact_form = null;
    private $submission = null;

    public function __construct($contact_form, $submission) {
        $this->contact_form = $contact_form;
        $this->submission = $submission;
        $this->form_data = $submission->get_posted_data();
        $this->form_id = $contact_form->id();
        $this->form_type = "cf7";
    }

    public function get_form_id() {
        return $this->form_id;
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
        $mapped_data = $config->get_mapped_data('cf7', $this->form_id, $this->form_data);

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
            "origen" => "CF7 {$this->form_id}",
            "form_id" => (string)$this->form_id,
            "user_agent" => $_SERVER["HTTP_USER_AGENT"] ?? "",

            "fecha_nacimiento" => $this->get_profile() === "zer" ? $this->trim_value($this->form_data["fecha_nacimiento"] ?? "") : "",
            "especialidad" => $this->get_profile() === "mentor" ? $this->trim_value($this->form_data["especialidad"] ?? "") : "",
            "tipo_institucion" => $this->get_profile() === "institucion" ? $this->trim_value($this->form_data["tipo_institucion"] ?? "") : "",
            "numero_estudiantes" => $this->get_profile() === "institucion" ? $this->trim_value($this->form_data["numero_estudiantes"] ?? "") : "",
            "entity" => $this->get_profile() === "ciudad" ? $this->trim_value($this->form_data["entity"] ?? "") : "",
            "poblacion" => $this->get_profile() === "ciudad" ? $this->trim_value($this->form_data["poblacion"] ?? "") : "",
            "aliados_potenciales" => $this->get_profile() === "ciudad" ? $this->trim_value($this->form_data["aliados_potenciales"] ?? "") : "",
            "interes" => $this->get_profile() === "pioneer" ? $this->trim_value($this->form_data["interes"] ?? "") : "",
            "company" => $this->get_profile() === "empresa" ? $this->trim_value($this->form_data["company"] ?? "") : "",
            "modality" => $this->get_profile() === "empresa" ? $this->trim_value($this->form_data["modality"] ?? "") : "",
            "sector" => $this->get_profile() === "empresa" ? $this->trim_value($this->form_data["sector"] ?? "") : "",
            "mensaje" => $this->get_profile() === "pais" ? $this->trim_value($this->form_data["mensaje"] ?? "") : ""
        );

        return $data;
    }
}
