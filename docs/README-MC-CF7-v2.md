# MC CF7 & Elementor → Google Sheets v2

Sistema avanzado para enviar datos de formularios WordPress (Contact Form 7 y Elementor) a múltiples Google Sheets.

## ✨ Características

✅ **Soporte CF7 + Elementor**: Funciona con Contact Form 7 y Elementor Forms  
✅ **Master consolidado**: Un archivo con todos los registros  
✅ **Separación por país**: Archivos individuales por país + perfil  
✅ **Formularios individuales**: Cada formulario puede tener su propio Spreadsheet  
✅ **Mapeo flexible**: Configurable sin tocar código  
✅ **Múltiples destinos**: Un formulario puede escribir en varios Sheets  
✅ **No-bloqueante**: No ralentiza el sitio  

## 📦 Instalación

### 1. Copiar archivos

```
wp-content/
├── mu-plugins/
│   ├── mc-cf7-google-sheets-v2.php        (archivo principal)
│   ├── mc-cf7-config.php                   (configuración)
│   └── mc-cf7-gs/                          (carpeta con clases)
│       ├── class-config-manager.php
│       ├── class-form-adapter.php
│       ├── class-cf7-adapter.php
│       ├── class-elementor-adapter.php
│       ├── class-google-sheets-client.php
│       └── class-elementor-action.php
```

### 2. Actualizar Google Apps Script

- Abre [script.google.com](https://script.google.com)
- Crea un nuevo proyecto
- Copia todo el contenido de `Apps-Script-Code.js`
- Deploya como "Aplicación web" con:
  - Ejecutar como: Tu cuenta
  - Acceso: Cualquiera, incluso anónimos
- Copia la URL del endpoint

### 3. Configurar WordPress

- Edita `mc-cf7-config.php`
- Reemplaza:
  - `endpoint`: URL de tu Google Apps Script
  - `secret`: Clave secreta (debe coincidir en Apps Script)
  - `master_spreadsheet_id`: ID de tu Spreadsheet Master
  - `country_folder_id`: ID de carpeta en Google Drive (para archivos por país)

## ⚙️ Configuración

### Obtener IDs de Google

**Google Spreadsheet ID:**
```
URL: https://docs.google.com/spreadsheets/d/1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U/edit
ID: 1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U (entre /d/ y /edit)
```

**Google Drive Folder ID:**
```
URL: https://drive.google.com/drive/folders/1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt
ID: 1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt (al final de la URL)
```

### Mapear formularios individuales

En `mc-cf7-config.php`, agregar a `form_mappings`:

```php
"form_mappings" => array(
    // Formulario CF7 con ID 123
    "cf7_123" => array(
        "spreadsheet_id" => "1TU_SPREADSHEET_ID_AQUI",
        "sheet_name" => "Respuestas",
        "headers" => array("timestamp", "nombre", "email", "mensaje")
    ),
    
    // Formulario Elementor con ID 456
    "elementor_456" => array(
        "spreadsheet_id" => "2OTRO_SPREADSHEET_ID",
        "sheet_name" => "Elementor",
        "headers" => array("timestamp", "nombre", "email", "pais")
    ),
)
```

## 📊 Flujo de datos

Cada envío de formulario va automáticamente a:

```
1. MASTER
   └─ Spreadsheet único
   └─ Pestaña: "registros"
   └─ Contiene: todos los campos

2. PAÍS (si hay campo país)
   └─ Carpeta de países en Drive
   └─ Archivo: "Registro – Colombia" (por país)
   └─ Pestaña: "Zer" / "Mentor" / etc. (por perfil)
   └─ Contiene: solo campos básicos

3. FORMULARIO INDIVIDUAL (si está en config)
   └─ Spreadsheet específico configurado
   └─ Pestaña: "Respuestas" (o la que especifiques)
   └─ Contiene: headers personalizados
```

## 🔧 Headers disponibles

Campos comunes (todos):
```
timestamp, perfil, formulario, nombre, email, pais, ciudad,
institucion, telefono, origen, form_id, user_agent
```

Campos por perfil (solo se llenan si aplica):
```
Zer:          fecha_nacimiento
Mentor:       especialidad
Institución:  tipo_institucion, numero_estudiantes
Ciudad:       entity, poblacion, aliados_potenciales
Pioneer:      interes
Empresa:      company, modality, sector
País:         mensaje
```

## 🔐 Seguridad

- La `secret` en `mc-cf7-config.php` debe coincidir con `WEBHOOK_SECRET` en Apps Script
- Usa variables de entorno en producción:
  ```php
  "secret" => getenv("MC_CF7_SECRET") ?: "default-secret"
  ```
- Never commit secrets to version control

## 🐛 Debugging

Activa `WP_DEBUG` en `wp-config.php`:
```php
define("WP_DEBUG", true);
define("WP_DEBUG_LOG", true);
define("WP_DEBUG_DISPLAY", false);
```

Los logs se guardarán en `wp-content/debug.log`

## ❓ Preguntas frecuentes

**P: ¿Qué pasa si no configuro un formulario en form_mappings?**  
R: Se enviará a Master + País (si aplica), pero NO a archivo individual

**P: ¿Puedo cambiar los nombres de las pestañas?**  
R: Sí, configúralos en `sheet_name` en `form_mappings`

**P: ¿Cómo agregar un nuevo formulario?**  
R: 
1. Obtén el ID: edita el formulario en WordPress, la URL tiene `post=XXX`
2. Agrega a `form_mappings` en `mc-cf7-config.php`
3. Crea un nuevo Spreadsheet en Google (o reutiliza uno existente)
4. Configura el ID y headers

**P: ¿Funciona con Elementor Form Builder normal?**  
R: Solo con Elementor Pro (que tiene Forms Pro)

**P: ¿Puedo usar el mismo Spreadsheet para múltiples formularios?**  
R: Sí, solo asegúrate de que cada uno tenga pestañas diferentes (`sheet_name`)

## 📝 Ejemplo completo

```php
// mc-cf7-config.php
return array(
    "endpoint" => "https://script.google.com/macros/s/YOUR_DEPLOYMENT_ID/exec",
    "secret" => "X9d!s2@7LmQ#r8pBz4T\$w3Fj6HnV1uK",
    "master_spreadsheet_id" => "1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U",
    "country_folder_id" => "1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt",
    
    "form_mappings" => array(
        "cf7_1" => array(
            "spreadsheet_id" => "1myFormSheet123",
            "sheet_name" => "Contacto",
            "headers" => array("timestamp", "nombre", "email", "asunto", "mensaje")
        ),
    )
);
```

## 🚀 Mejoras futuras

- [ ] Panel de admin para mapear formularios
- [ ] Validación de campos
- [ ] Webhooks personalizados
- [ ] Sincronización bidireccional
- [ ] Exportación a Excel

## 📄 Licencia

MIT - Libre para usar y modificar

## 💬 Soporte

Contacta a Mars Challenge para soporte técnico
