# EWEB CF7 Google Sheets

Plugin de WordPress para enviar envíos de Contact Form 7 y Elementor Pro Forms a Google Sheets mediante un webhook de Google Apps Script.

## Funcionalidades

- Soporta CF7 y Elementor Pro Forms.
- Enrutamiento dinámico por formulario y perfil.
- Múltiples hojas destino (master, país e individual).
- Panel de ajustes para endpoint, secret, mapeos y destinos.
- Registro de errores con `WP_DEBUG`.

## Requisitos

- WordPress 6.0+
- PHP 8.1+
- Contact Form 7 (opcional)
- Elementor Pro Forms (opcional)
- Endpoint de Google Apps Script desplegado como Web App

## Instalación

1. Subir a `/wp-content/plugins/eweb-cf7-google-sheets/`.
2. Activar el plugin.
3. Ir a Ajustes y configurar endpoint, secret y mapeos.

## Seguridad

No subir endpoint reales, secretos webhook ni IDs reales de spreadsheets al repositorio.
Usar variables de entorno u opciones configuradas en producción.
