<?php
/**
 * Clase Base: MC_Form_Adapter
 * Define la interfaz para normalizar datos de diferentes fuentes de formularios
 */

abstract class MC_V2_Form_Adapter {
    protected $form_data = array();
    protected $form_id = null;
    protected $form_type = null; // "cf7" o "elementor"
    
    abstract public function get_normalized_data();
    abstract public function get_form_id();
    abstract public function get_form_type();
    
    /**
     * Función auxiliar: limpiar y normalizar valores
     */
    protected function trim_value($value) {
        if (is_string($value)) {
            return trim($value);
        }
        return $value;
    }
    
    /**
     * Obtener valor con fallbacks
     */
    protected function get_value_with_fallback($keys, $data = null) {
        if ($data === null) {
            $data = $this->form_data;
        }
        
        if (!is_array($keys)) {
            $keys = array($keys);
        }
        
        foreach ($keys as $key) {
            $val = $this->trim_value($data[$key] ?? "");
            if ($val) {
                return $val;
            }
        }
        return "";
    }
    
    /**
     * Obtener campo de país con varios fallbacks
     */
    protected function get_country() {
        return $this->get_value_with_fallback(array(
            "pais_cf7", "pais_otro", "pais_ui", "pais", "country"
        ));
    }
    
    /**
     * Obtener campo de ciudad con fallbacks
     */
    protected function get_city() {
        return $this->get_value_with_fallback(array(
            "ciudad_cf7", "ciudad_ui", "ciudad", "city"
        ));
    }
    
    /**
     * Obtener nombre con múltiples variantes
     */
    protected function get_name() {
        return $this->get_value_with_fallback(array(
            "nombre", "contact_name", "your-name", "your-first-name", "name"
        ));
    }
    
    /**
     * Obtener email con fallbacks
     */
    protected function get_email() {
        return $this->get_value_with_fallback(array(
            "email", "your-email", "contact_email"
        ));
    }
    
    /**
     * Obtener teléfono con fallbacks
     */
    protected function get_phone() {
        return $this->get_value_with_fallback(array(
            "telefono", "phone", "contact_phone"
        ));
    }
    
    /**
     * Obtener perfil
     */
    protected function get_profile() {
        return $this->get_value_with_fallback(array(
            "perfil", "mc_perfil", "profile"
        ));
    }
}


