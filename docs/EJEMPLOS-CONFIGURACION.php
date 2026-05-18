<?php
/**
 * EJEMPLOS DE CONFIGURACIÓN
 * 
 * Estos son ejemplos reales de cómo configurar diferentes tipos de formularios
 * Copia lo que necesites a mc-cf7-config.php
 */

// ========== EJEMPLO 1: Formulario de contacto simple ==========
/*
"cf7_1" => array(
    "spreadsheet_id" => "1CONTACT_FORM_ID",
    "sheet_name" => "Contacto General",
    "headers" => array(
        "timestamp", "nombre", "email", "telefono", "mensaje", "asunto"
    )
),
*/

// ========== EJEMPLO 2: Registro de participantes a evento ==========
/*
"cf7_2" => array(
    "spreadsheet_id" => "1EVENT_REGISTRATION_ID",
    "sheet_name" => "Participantes",
    "headers" => array(
        "timestamp", "nombre", "email", "pais", "ciudad", "institucion",
        "numero_personas", "dieta_especial", "comentarios"
    )
),
*/

// ========== EJEMPLO 3: Formulario de postulación (con Master + Individual) ==========
/*
"cf7_3" => array(
    "spreadsheet_id" => "1APPLICATION_FORM_ID",
    "sheet_name" => "Postulantes",
    "headers" => array(
        "timestamp", "perfil", "nombre", "email", "pais", "ciudad",
        "fecha_nacimiento", "especialidad", "experiencia", "referencias"
    )
),
*/

// ========== EJEMPLO 4: Formulario Elementor de socios ==========
/*
"elementor_100" => array(
    "spreadsheet_id" => "1PARTNERS_ID",
    "sheet_name" => "Nuevos Socios",
    "headers" => array(
        "timestamp", "nombre", "email", "telefono", "empresa", "sector",
        "interés", "presupuesto", "sitio_web"
    )
),
*/

// ========== MÚLTIPLES FORMULARIOS EN UN MISMO SPREADSHEET ==========
/*
Puedes reutilizar el mismo Spreadsheet con diferentes pestañas:

"cf7_10" => array(
    "spreadsheet_id" => "1SHARED_SPREADSHEET_ID", // Mismo ID
    "sheet_name" => "Formulario A",
    "headers" => array("timestamp", "nombre", "email", "tipo_consulta")
),

"cf7_11" => array(
    "spreadsheet_id" => "1SHARED_SPREADSHEET_ID", // Mismo ID
    "sheet_name" => "Formulario B",
    "headers" => array("timestamp", "nombre", "email", "producto_interes")
),

"cf7_12" => array(
    "spreadsheet_id" => "1SHARED_SPREADSHEET_ID", // Mismo ID
    "sheet_name" => "Formulario C",
    "headers" => array("timestamp", "nombre", "email", "feedback")
),
*/

// ========== FLUJO COMPLETO (Master + País + Individual) ==========
/*
Cuando alguien llena el formulario:

1. Datos van a MASTER (automático)
   - Archivo: 1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U
   - Pestaña: "registros"
   
2. Datos van a PAÍS (si hay campo país)
   - Carpeta: 1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt
   - Archivo: "Registro – Colombia" (creado automático)
   - Pestaña: "Mentor" (creada automática por perfil)
   
3. Datos van a INDIVIDUAL (si está en form_mappings)
   - Archivo: especificado en spreadsheet_id
   - Pestaña: especificada en sheet_name

Resultado: 1 envío → 3 destinos (o menos si no hay país/config individual)
*/

// ========== CAMPOS DINÁMICOS ==========
/*
Si tu formulario tiene campos que CF7/Elementor envían pero no están
en la lista predefinida, puedes agregarlos a los headers y funcionarán:

"cf7_5" => array(
    "spreadsheet_id" => "1CUSTOM_FORM_ID",
    "sheet_name" => "Respuestas",
    "headers" => array(
        "timestamp", "nombre", "email",
        "campo_personalizado_1",  // Estos se buscarán en los datos del formulario
        "campo_personalizado_2",  // Si no existen, aparecerán vacíos
        "checkbox_field"
    )
),
*/

// ========== SOLO DESTINO INDIVIDUAL (sin Master ni País) ==========
/*
Si configuras un formulario en form_mappings, SIEMPRE se enviará a Master.
Pero puedes optar por no usar el sistema de países:

1. No agregues campo "pais" en tu formulario CF7/Elementor
2. El sistema lo detectará y no creará archivo por país
3. Solo irá a: Master + Individual

Esto es útil si quieres separar flujos completamente.
*/

// ========== VARIABLES DE ENTORNO ==========
/*
Para mayor seguridad en producción, usa variables de entorno:

return array(
    "endpoint" => getenv("MC_CF7_ENDPOINT"),
    "secret" => getenv("MC_CF7_SECRET"),
    "master_spreadsheet_id" => getenv("MC_CF7_MASTER_ID"),
    "country_folder_id" => getenv("MC_CF7_COUNTRY_FOLDER"),
    
    "form_mappings" => array(
        // ... tu configuración
    )
);

En tu servidor o .htaccess:
SetEnv MC_CF7_ENDPOINT "https://script.google.com/..."
SetEnv MC_CF7_SECRET "tu-clave-secreta"
*/

// ========== CÓMO ENCONTRAR IDS DE FORMULARIOS ==========
/*
CF7 ID:
- Edita el formulario en WordPress Admin
- La URL es: /wp-admin/admin.php?page=wpcf7&post=123&action=edit
- El ID es 123

Elementor Form ID:
- Edita la página con Elementor
- Busca el widget "Form" en el canvas
- En las opciones del form, hay un "Form ID" o "Name"
- O inspecciona el HTML y busca data-form_id="456"
*/

// ========== LOGS Y DEBUG ==========
/*
Para debugging, activa esto en wp-config.php:

define("WP_DEBUG", true);
define("WP_DEBUG_LOG", true);
define("WP_DEBUG_DISPLAY", false);

Los mensajes aparecerán en: wp-content/debug.log

Busca líneas como:
[MC CF7→GS] Error: ...
[MC GS Client] HTTP Error: ...
[MC Elementor Action] Error: ...
*/
