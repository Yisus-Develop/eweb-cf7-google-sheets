// ========== CONFIG ==========
const FOLDER_ID = '1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt';
const MASTER_SPREADSHEET_ID = '1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U';
const SHEET_NAME = 'registros';
const WEBHOOK_SECRET = 'YOUR_WEBHOOK_SECRET';

// Master (todo)
const HEADERS_MASTER = [
  'timestamp','perfil','formulario','nombre','email','pais','ciudad',
  'institucion','telefono','origen','form_id','user_agent',
  'fecha_nacimiento','especialidad',
  'tipo_institucion','numero_estudiantes',
  'entity','poblacion','aliados_potenciales',
  'interes','company','modality','sector','mensaje'
];

// País (básico)
const HEADERS_COUNTRY = [
  'timestamp','perfil','formulario','nombre','email','pais','ciudad','institucion','telefono'
];

// Nombre de pestaña por perfil
const PERFIL_TABS = {
  zer:         'Zer',
  mentor:      'Mentor',
  institucion: 'Institución',
  ciudad:      'Ciudad',
  pioneer:     'Pioneer',
  empresa:     'Empresa',
  pais:        'País'
};
function getPerfilSheetName(perfilKey){
  const key = String(perfilKey || '').trim().toLowerCase();
  return PERFIL_TABS[key] || (key ? titleCase(key) : 'General');
}

// ========== CORE ==========
function doPost(e) {
  try {
    const body = e?.postData?.contents ? JSON.parse(e.postData.contents) : {};
    const secret = body.secret || e?.parameter?.secret || '';
    if (secret !== WEBHOOK_SECRET) {
      return ContentService.createTextOutput(JSON.stringify({ ok:false, error:'unauthorized' }))
                           .setMimeType(ContentService.MimeType.JSON);
    }

    // Detectar si viene del plugin v2 con estructura de destinos
    if (body.destinations && Array.isArray(body.destinations)) {
      return handleV2Request(body);
    }

    // Fallback: lógica original (v1)
    const rowObj = normalizeRow(body);
    const countryCanon = normalizeCountry(rowObj.pais);
    const perfilSheetName = getPerfilSheetName(rowObj.perfil);

    const lock = LockService.getScriptLock();
    lock.tryLock(30000);

    // 1) MASTER
    appendRowToSpreadsheetObj(MASTER_SPREADSHEET_ID, SHEET_NAME, HEADERS_MASTER, rowObj);

    // 2) País
    const countrySpreadsheetId = ensureCountrySpreadsheet(countryCanon);
    ensurePerfilSheet(countrySpreadsheetId, perfilSheetName);
    appendRowToSpreadsheetObj(countrySpreadsheetId, perfilSheetName, HEADERS_COUNTRY, rowObj);

    lock.releaseLock();

    return ContentService.createTextOutput(JSON.stringify({ ok:true }))
                         .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok:false, error: String(err) }))
                         .setMimeType(ContentService.MimeType.JSON);
  }
}

// ========== PLUGIN V2 - MÚLTIPLES DESTINOS ==========
function handleV2Request(body) {
  try {
    const lock = LockService.getScriptLock();
    lock.tryLock(30000);

    const rowObj = normalizeRow(body);      // normalizado para master/country
    const rawObj = Object.assign({}, body); // copia cruda para no perder campos personalizados
    if (!rawObj.timestamp) {
      rawObj.timestamp = rowObj.timestamp;  // aseguramos timestamp en sheet individual
    }
    const destinations = body.destinations || [];

    destinations.forEach(dest => {
      const type = dest.type;

      if (type === 'master') {
        // Escribir a Master con HEADERS_MASTER
        appendRowToSpreadsheetObj(MASTER_SPREADSHEET_ID, SHEET_NAME, HEADERS_MASTER, rowObj);
      
      } else if (type === 'country') {
        // Escribir a sheet de país con HEADERS_COUNTRY
        const countryCanon = normalizeCountry(dest.country || rowObj.pais);
        const perfilSheetName = getPerfilSheetName(rowObj.perfil);
        const countrySpreadsheetId = ensureCountrySpreadsheet(countryCanon);
        ensurePerfilSheet(countrySpreadsheetId, perfilSheetName);
        appendRowToSpreadsheetObj(countrySpreadsheetId, perfilSheetName, HEADERS_COUNTRY, rowObj);
      
      } else if (type === 'individual') {
        // Escribir a sheet individual con columnas DINÁMICAS
        const spreadsheetId = dest.spreadsheet_id;
        const sheetName = dest.sheet_name || 'Respuestas';
        
        if (!spreadsheetId) {
          Logger.log('WARN: Individual destination sin spreadsheet_id');
          return;
        }

        // Crear columnas dinámicamente basadas en TODAS las claves originales
        appendRowDynamic(spreadsheetId, sheetName, rawObj);
      }
    });

    lock.releaseLock();

    return ContentService.createTextOutput(JSON.stringify({ ok: true, destinations: destinations.length }))
                         .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) }))
                         .setMimeType(ContentService.MimeType.JSON);
  }
}

// ========== ESCRITURA DINÁMICA (para sheets individuales) ==========
function appendRowDynamic(spreadsheetId, sheetName, rowObj) {
  const ss = SpreadsheetApp.openById(spreadsheetId);
  let sheet = ss.getSheetByName(sheetName);
  
  if (!sheet) {
    sheet = ss.insertSheet(sheetName);
  }

  // Si el sheet está vacío, crear headers dinámicamente
  if (sheet.getLastRow() === 0) {
    const headers = Object.keys(rowObj);
    sheet.getRange(1, 1, 1, headers.length).setValues([headers]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, headers.length);
  }

  // Obtener headers actuales del sheet
  const currentHeaders = sheet.getRange(1, 1, 1, sheet.getLastColumn()).getValues()[0];
  
  // Construir fila según headers existentes
  const row = currentHeaders.map(h => rowObj[h] ?? '');
  
  sheet.appendRow(row);
}

function normalizeRow(data) {
  const nowISO = new Date();
  const safe = (k, def='') => (data[k] ?? def);

  const PERFIL_LABELS = {
    zer:         'Registro Joven (Zer)',
    mentor:      'Registro Maestros y Mentores',
    institucion: 'Registro Institución educativa',
    ciudad:      'Ciudad / Gobierno local',
    pioneer:     'Mission Partner / Pioneer',
    empresa:     'Registro Empresas',
    pais:        'Postulación de País'
  };

  const niceCity = titleCase(String(safe('ciudad','')).replace(/\s+/g,' ').trim());
  const perfilRaw  = String(safe('perfil','')).trim();
  const formulario = PERFIL_LABELS[perfilRaw] || (perfilRaw ? titleCase(perfilRaw) : 'Indefinido');

  const obj = {
    timestamp: Utilities.formatDate(nowISO, Session.getScriptTimeZone(), 'yyyy-MM-dd HH:mm:ss'),
    perfil:    perfilRaw,
    formulario,
    nombre:    String(safe('nombre','')).trim(),
    email:     String(safe('email','')).trim(),
    pais:      String(safe('pais','')).trim(),
    ciudad:    niceCity,
    institucion: String(safe('institucion','')).trim(),
    telefono:    String(safe('telefono','')).trim(),
    origen:      String(safe('origen','CF7')).trim(),
    form_id:     String(safe('form_id','')).trim(),
    user_agent:  String(safe('user_agent','')).trim(),

    fecha_nacimiento:    String(safe('fecha_nacimiento','')).trim(),
    especialidad:        String(safe('especialidad','')).trim(),
    tipo_institucion:    String(safe('tipo_institucion','')).trim(),
    numero_estudiantes:  String(safe('numero_estudiantes','')).trim(),
    entity:              String(safe('entity','')).trim(),
    poblacion:           String(safe('poblacion','')).trim(),
    aliados_potenciales: String(safe('aliados_potenciales','')).trim(),
    interes:             String(safe('interes','')).trim(),
    company:             String(safe('company','')).trim(),
    modality:            String(safe('modality','')).trim(),
    sector:              String(safe('sector','')).trim(),
    mensaje:             String(safe('mensaje','')).trim()
  };

  return obj;
}

function appendRowToSpreadsheetObj(spreadsheetId, sheetName, headers, rowObj) {
  const ss = SpreadsheetApp.openById(spreadsheetId);
  const sheet = ss.getSheetByName(sheetName) || ss.insertSheet(sheetName);
  if (sheet.getLastRow() === 0) {
    sheet.getRange(1,1,1,headers.length).setValues([headers]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, headers.length);
  }
  const row = headers.map(h => rowObj[h] ?? '');
  sheet.appendRow(row);
}

function ensureCountrySpreadsheet(countryInputRaw) {
  const country = normalizeCountry(countryInputRaw);
  const folder = DriveApp.getFolderById(FOLDER_ID);
  const filename = `Registro – ${country}`;
  const files = folder.getFilesByName(filename);
  if (files.hasNext()) {
    return files.next().getId();
  }

  const ss = SpreadsheetApp.create(filename);
  folder.addFile(DriveApp.getFileById(ss.getId()));
  try { DriveApp.getRootFolder().removeFile(DriveApp.getFileById(ss.getId())); } catch (e) {}
  return ss.getId();
}

function ensurePerfilSheet(spreadsheetId, sheetName){
  const ss = SpreadsheetApp.openById(spreadsheetId);
  let sheet = ss.getSheetByName(sheetName);
  if (sheet) return sheet;

  const sheets = ss.getSheets();

  if (sheets.length === 1 && sheets[0].getLastRow() === 0 && sheets[0].getLastColumn() === 0) {
    sheet = sheets[0];
    sheet.setName(sheetName);
    sheet.getRange(1, 1, 1, HEADERS_COUNTRY.length).setValues([HEADERS_COUNTRY]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, HEADERS_COUNTRY.length);
    return sheet;
  }

  sheet = ss.insertSheet(sheetName);
  sheet.getRange(1, 1, 1, HEADERS_COUNTRY.length).setValues([HEADERS_COUNTRY]);
  sheet.setFrozenRows(1);
  sheet.autoResizeColumns(1, HEADERS_COUNTRY.length);
  return sheet;
}

function normalizeCountry(value) {
  let v = String(value || '').trim();
  if (!v) return 'Indefinido';
  v = removeDiacritics(v);
  v = v.replace(/\s+/g, ' ').replace(/[-_]+/g, ' ').trim();
  const up = v.toUpperCase();

  const ALIAS = {
    'USA':'United States','EEUU':'United States','US':'United States','U.S.':'United States','U.S.A.':'United States','UNITED STATES OF AMERICA':'United States',
    'UK':'United Kingdom','U.K.':'United Kingdom','GREAT BRITAIN':'United Kingdom','ENGLAND':'United Kingdom',
    'UAE':'United Arab Emirates','EMIRATOS ARABES':'United Arab Emirates',
    'KOREA':'South Korea','SOUTH KOREA':'South Korea','NORTH KOREA':'North Korea',
    'HONG KONG':'Hong Kong','MACAO':'Macau','MACAU':'Macau',
    'RUSSIA':'Russian Federation','RU':'Russian Federation',
    'CZECH':'Czechia','CZECH REPUBLIC':'Czechia',
    'BOLIVIA':'Bolivia','VENEZUELA':'Venezuela','IRAN':'Iran','SYRIA':'Syria','CONGO':'Congo','DEMOCRATIC REPUBLIC OF THE CONGO':'Congo (DRC)','REPUBLIC OF THE CONGO':'Congo',
    'TANZANIA':'Tanzania','LAO':'Laos','VIET NAM':'Vietnam','CAPE VERDE':'Cabo Verde','TIMOR-LESTE':'Timor-Leste',
  };
  if (ALIAS[up]) return ALIAS[up];

  if (/^[A-Z]{2}$/.test(up)) {
    const name = ISO2_TO_NAME[up];
    if (name) return name;
  }

  let cleaned = up.replace(/\b(REPUBLIC|STATE|KINGDOM|ISLAMIC|DEMOCRATIC|PEOPLE'?S)\b/g, '')
                  .replace(/\b(OF|THE)\b/g, '')
                  .replace(/\s+/g, ' ').trim();
  const fromList = fuzzyFindCountry(cleaned);
  if (fromList) return fromList;

  return titleCase(v);
}

function removeDiacritics(s) {
  return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

function titleCase(str) {
  const small = new Set(['de','del','la','las','los','y','e','da','do','das','dos','of','the','and','di','du','van','von']);
  return str.toLowerCase().split(' ').map((w,i)=>{
    const lw = w.toLowerCase();
    if (i>0 && small.has(lw)) return lw;
    return lw.charAt(0).toUpperCase() + lw.slice(1);
  }).join(' ');
}

function fuzzyFindCountry(upClean) {
  if (NAME_SET[upClean]) return NAME_SET[upClean];
  for (const k in NAME_SET) {
    if (k.indexOf(upClean) >= 0) return NAME_SET[k];
  }
  return null;
}

const ISO2_TO_NAME = {
  AR:'Argentina', BO:'Bolivia', BR:'Brazil', CA:'Canada', CL:'Chile', CO:'Colombia',
  CR:'Costa Rica', CU:'Cuba', DO:'Dominican Republic', EC:'Ecuador', SV:'El Salvador',
  GT:'Guatemala', HN:'Honduras', MX:'Mexico', NI:'Nicaragua', PA:'Panama', PY:'Paraguay',
  PE:'Peru', PR:'Puerto Rico', UY:'Uruguay', VE:'Venezuela', US:'United States',
  AD:'Andorra', AT:'Austria', BE:'Belgium', BG:'Bulgaria', BY:'Belarus', CH:'Switzerland',
  CY:'Cyprus', CZ:'Czechia', DE:'Germany', DK:'Denmark', EE:'Estonia', ES:'Spain',
  FI:'Finland', FR:'France', GB:'United Kingdom', GR:'Greece', HR:'Croatia', HU:'Hungary',
  IE:'Ireland', IS:'Iceland', IT:'Italy', LT:'Lithuania', LU:'Luxembourg', LV:'Latvia',
  MC:'Monaco', MD:'Moldova', ME:'Montenegro', MK:'North Macedonia', MT:'Malta', NL:'Netherlands',
  NO:'Norway', PL:'Poland', PT:'Portugal', RO:'Romania', RS:'Serbia', RU:'Russian Federation',
  SE:'Sweden', SI:'Slovenia', SK:'Slovakia', SM:'San Marino', UA:'Ukraine', VA:'Vatican City',
  AO:'Angola', BJ:'Benin', BW:'Botswana', CD:'Congo (DRC)', CG:'Congo', CI:"Cote d'Ivoire",
  CM:'Cameroon', DZ:'Algeria', EG:'Egypt', ET:'Ethiopia', GA:'Gabon', GH:'Ghana', GM:'Gambia',
  GN:'Guinea', GQ:'Equatorial Guinea', KE:'Kenya', MA:'Morocco', MG:'Madagascar', ML:'Mali',
  MR:'Mauritania', MU:'Mauritius', MW:'Malawi', MZ:'Mozambique', NA:'Namibia', NG:'Nigeria',
  RW:'Rwanda', SD:'Sudan', SN:'Senegal', SO:'Somalia', SS:'South Sudan', TD:'Chad',
  TN:'Tunisia', TZ:'Tanzania', UG:'Uganda', ZA:'South Africa', ZM:'Zambia', ZW:'Zimbabwe',
  AE:'United Arab Emirates', AF:'Afghanistan', AM:'Armenia', AZ:'Azerbaijan', BD:'Bangladesh',
  BH:'Bahrain', BN:'Brunei', BT:'Bhutan', CN:'China', GE:'Georgia', HK:'Hong Kong',
  ID:'Indonesia', IL:'Israel', IN:'India', IQ:'Iraq', IR:'Iran', JO:'Jordan', JP:'Japan',
  KH:'Cambodia', KR:'South Korea', KW:'Kuwait', KZ:'Kazakhstan', LA:'Laos', LB:'Lebanon',
  LK:'Sri Lanka', MM:'Myanmar', MN:'Mongolia', MO:'Macau', MY:'Malaysia', NP:'Nepal',
  OM:'Oman', PH:'Philippines', PK:'Pakistan', QA:'Qatar', SA:'Saudi Arabia', SG:'Singapore',
  TH:'Thailand', TJ:'Tajikistan', TL:'Timor-Leste', TM:'Turkmenistan', TR:'Turkey',
  TW:'Taiwan', UZ:'Uzbekistan', VN:'Vietnam', YE:'Yemen',
  AU:'Australia', FJ:'Fiji', FM:'Micronesia', KI:'Kiribati', MH:'Marshall Islands',
  NR:'Nauru', NZ:'New Zealand', PG:'Papua New Guinea', PW:'Palau', SB:'Solomon Islands',
  TO:'Tonga', TV:'Tuvalu', WS:'Samoa',
  BB:'Barbados', BS:'Bahamas', GD:'Grenada', HT:'Haiti', JM:'Jamaica', KN:'Saint Kitts and Nevis',
  LC:'Saint Lucia', TT:'Trinidad and Tobago', VC:'Saint Vincent and the Grenadines'
};

const NAME_SET = (() => {
  const names = new Set(Object.values(ISO2_TO_NAME));
  [
    'Colombia','Peru','Spain','Portugal','Andorra','Morocco','Algeria','Czechia','Congo',
    'Congo (DRC)','Cote d\'Ivoire','United States','United Kingdom','United Arab Emirates',
    'Saudi Arabia','Iran','Iraq','Syria','Tanzania','Vietnam','Laos','Bolivia','Venezuela',
    'Russian Federation','Hong Kong','Macau','Taiwan','Turkey','Timor-Leste','Cabo Verde',
    'South Korea','North Korea','Greece','Ireland','Netherlands','Belgium','France','Germany',
    'Italy','Sweden','Norway','Denmark','Finland','Poland','Romania','Serbia','Slovakia','Slovenia',
    'Switzerland','Ukraine','Austria','Bulgaria','Croatia','Hungary','Lithuania','Latvia','Luxembourg',
    'Iceland','Malta','Monaco','Moldova','Montenegro','North Macedonia','San Marino','Vatican City',
  ].forEach(n => names.add(n));
  const dict = {};
  names.forEach(n => { dict[n.toUpperCase()] = n; });
  return dict;
})();

