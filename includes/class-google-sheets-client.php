<?php
/**
 * Clase: MC_V2_Google_Sheets_Client
 * Envía datos normalizados a Google Sheets vía Apps Script
 */

class MC_V2_Google_Sheets_Client {
    private $endpoint = null;
    private $secret = null;
    private $destinations = array();
    private $data = array();

    public function __construct($endpoint, $secret) {
        $this->endpoint = $endpoint;
        $this->secret = $secret;
    }

    /**
     * Agrega un destino (master, country, individual)
     */
    public function add_destination($destination) {
        $this->destinations[] = $destination;
    }

    /**
     * Establece los datos del formulario
     */
    public function set_data($data) {
        $this->data = $data;
    }

    /**
     * Envía todos los datos y destinos al Apps Script
     */
    public function send() {
        if (empty($this->destinations)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('[MC CF7→GS v2] No hay destinos configurados, no se envía nada');
            }
            return false;
        }

        // Payload completo que espera el Apps Script v2
        $payload = array_merge(
            $this->data, // Todos los campos del formulario
            array(
                'secret' => $this->secret,
                'destinations' => $this->destinations
            )
        );

        $args = array(
            'timeout' => 5,
            'blocking' => false,
            'headers' => array('Content-Type' => 'application/json'),
            'body' => wp_json_encode($payload)
        );

        $response = wp_remote_post($this->endpoint, $args);

        if (is_wp_error($response)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('[MC CF7→GS v2] HTTP Error: ' . $response->get_error_message());
            }
            return false;
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code >= 400 && defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[MC CF7→GS v2] Response ' . $code . ': ' . wp_remote_retrieve_body($response));
        }

        return $response;
    }

    /**
     * Método legacy para compatibilidad (envía destino por destino)
     */
    public function send_to_sheet($data, $destination) {
        $this->set_data($data);
        $this->add_destination($destination);
        return $this->send();
    }
}
