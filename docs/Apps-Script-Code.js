/**
 * GOOGLE APPS SCRIPT - VERSIÓN 2.0
 * Recibe datos de múltiples destinos desde WordPress
 * Escribe en Master, País (por formulario) y archivos individuales
 * 
 * Instrucciones:
 * 1. Abre Google Apps Script (script.google.com)
 * 2. Crea un nuevo proyecto
 * 3. Reemplaza todo el código con esto
 * 4. Despliega como "Aplicación web" con "Ejecutar como: Tú" y "Acceso: Cualquiera"
 * 5. Copia la URL del endpoint a tu mc-cf7-config.php
 */

// ========== CONFIG ==========
const FOLDER_ID = "1-BeuTWgy6mPGo8yQjmpu0Iht25KMx1xt";
const MASTER_SPREADSHEET_ID = "1aHhJPCa5WNi-9qwh40Xgm5bikeu6bB1ZuwJAmCJ_S8U";
const WEBHOOK_SECRET = "X9d!s2@7LmQ#r8pBz4T\$w3Fj6HnV1uK";

// ========== CORE ==========
function doPost(e) {
  try {
    const body = e?.postData?.contents ? JSON.parse(e.postData.contents) : {};
    const secret = body.secret || e?.parameter?.secret || "";
    
    if (secret !== WEBHOOK_SECRET) {
      return ContentService.createTextOutput(JSON.stringify({ ok: false, error: "unauthorized" }))
                           .setMimeType(ContentService.MimeType.JSON);
    }
    
    const data = body.data || {};
    const destinations = body.destinations || [];
    
    const lock = LockService.getScriptLock();
    lock.tryLock(30000);
    
    // Procesar cada destino
    for (const dest of destinations) {
      processDestination(dest, data);
    }
    
    lock.releaseLock();
    
    return ContentService.createTextOutput(JSON.stringify({ ok: true }))
                         .setMimeType(ContentService.MimeType.JSON);
                         
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: String(err) }))
                         .setMimeType(ContentService.MimeType.JSON);
  }
}

function processDestination(destination, data) {
  try {
    if (destination.type === "master") {
      appendToMaster(data, destination);
    } else if (destination.type === "country") {
      appendToCountry(data, destination);
    } else if (destination.type === "individual") {
      appendToIndividual(data, destination);
    }
  } catch (err) {
    Logger.log("Error procesando destino: " + String(err));
  }
}

// ========== MASTER (archivo consolidado) ==========
function appendToMaster(data, destination) {
  const ss = SpreadsheetApp.openById(MASTER_SPREADSHEET_ID);
  const sheet = ss.getSheetByName(destination.sheet_name) || ss.insertSheet(destination.sheet_name);
  
  // Inicializar headers si está vacío
  if (sheet.getLastRow() === 0) {
    const headers = destination.headers || [];
    sheet.getRange(1, 1, 1, headers.length).setValues([headers]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, headers.length);
  }
  
  // Agregar fila
  const row = (destination.headers || []).map(h => data[h] || "");
  sheet.appendRow(row);
}

// ========== PAÍS (archivo dinámico por país) ==========
function appendToCountry(data, destination) {
  const countryCanon = normalizeCountry(destination.country);
  const folder = DriveApp.getFolderById(FOLDER_ID);
  const filename = "Registro – " + countryCanon;
  
  // Buscar o crear archivo
  let spreadsheetId = null;
  const files = folder.getFilesByName(filename);
  
  if (files.hasNext()) {
    spreadsheetId = files.next().getId();
  } else {
    const newSS = SpreadsheetApp.create(filename);
    folder.addFile(DriveApp.getFileById(newSS.getId()));
    try { DriveApp.getRootFolder().removeFile(DriveApp.getFileById(newSS.getId())); } catch (e) {}
    spreadsheetId = newSS.getId();
  }
  
  // Asegurar pestaña por perfil
  const ss = SpreadsheetApp.openById(spreadsheetId);
  const sheetName = destination.sheet_name || "General";
  let sheet = ss.getSheetByName(sheetName);
  
  if (!sheet) {
    const sheets = ss.getSheets();
    if (sheets.length === 1 && sheets[0].getLastRow() === 0) {
      sheet = sheets[0];
      sheet.setName(sheetName);
    } else {
      sheet = ss.insertSheet(sheetName);
    }
    
    const headers = destination.headers || [];
    sheet.getRange(1, 1, 1, headers.length).setValues([headers]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, headers.length);
  }
  
  // Agregar fila
  const row = (destination.headers || []).map(h => data[h] || "");
  sheet.appendRow(row);
}

// ========== FORMULARIO INDIVIDUAL ==========
function appendToIndividual(data, destination) {
  const ss = SpreadsheetApp.openById(destination.spreadsheet_id);
  const sheet = ss.getSheetByName(destination.sheet_name) || ss.insertSheet(destination.sheet_name);
  
  // Inicializar si está vacío
  if (sheet.getLastRow() === 0) {
    const headers = destination.headers || [];
    sheet.getRange(1, 1, 1, headers.length).setValues([headers]);
    sheet.setFrozenRows(1);
    sheet.autoResizeColumns(1, headers.length);
  }
  
  // Agregar fila
  const row = (destination.headers || []).map(h => data[h] || "");
  sheet.appendRow(row);
}

// ========== NORMALIZADORES (del código original) ==========
function normalizeCountry(value) {
  let v = String(value || "").trim();
  if (!v) return "Indefinido";
  
  v = removeDiacritics(v);
  v = v.replace(/\s+/g, " ").replace(/[-_]+/g, " ").trim();
  const up = v.toUpperCase();
  
  const ALIAS = {
    "USA": "United States", "EEUU": "United States", "US": "United States",
    "UK": "United Kingdom", "GREAT BRITAIN": "United Kingdom",
    "UAE": "United Arab Emirates", "EMIRATOS ARABES": "United Arab Emirates",
    "KOREA": "South Korea", "NORTH KOREA": "North Korea",
    "RUSSIA": "Russian Federation", "RU": "Russian Federation",
    "CZECH": "Czechia", "CZECH REPUBLIC": "Czechia",
    "BOLIVIA": "Bolivia", "VENEZUELA": "Venezuela", "IRAN": "Iran",
  };
  
  if (ALIAS[up]) return ALIAS[up];
  
  if (/^[A-Z]{2}$/.test(up)) {
    const name = ISO2_TO_NAME[up];
    if (name) return name;
  }
  
  return titleCase(v);
}

function removeDiacritics(s) {
  return s.normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

function titleCase(str) {
  const small = new Set(["de", "del", "la", "las", "los", "y", "e", "da", "do", "of", "the", "and"]);
  return str.toLowerCase().split(" ").map((w, i) => {
    const lw = w.toLowerCase();
    if (i > 0 && small.has(lw)) return lw;
    return lw.charAt(0).toUpperCase() + lw.slice(1);
  }).join(" ");
}

// Base de datos ISO2 → Nombre (resumida para brevedad)
const ISO2_TO_NAME = {
  AR: "Argentina", BR: "Brazil", CA: "Canada", CL: "Chile", CO: "Colombia",
  MX: "Mexico", PE: "Peru", US: "United States", ES: "Spain", FR: "France",
  DE: "Germany", IT: "Italy", UK: "United Kingdom", JP: "Japan", CN: "China",
  AU: "Australia", NZ: "New Zealand", ZA: "South Africa", IN: "India",
  // Agregar más países según sea necesario
};
