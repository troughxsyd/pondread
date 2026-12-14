/**
 * Optional Google Sheets Sync Endpoint (Code.gs)
 * Deploy as Web App (Execute as: Me, Who has access: Anyone) if you also want
 * your Hostinger site to mirror saves directly into a Google Sheet.
 */
const SHEET_NAME = 'Pond Readings (Live)';

function doGet() {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const sheet = ss.getSheetByName(SHEET_NAME);
  if (!sheet) {
    return ContentService.createTextOutput(JSON.stringify({ ok: false, error: 'Sheet not initialized yet' }))
      .setMimeType(ContentService.MimeType.JSON);
  }
  const rows = sheet.getDataRange().getValues();
  return ContentService.createTextOutput(JSON.stringify({ ok: true, rows: rows }))
    .setMimeType(ContentService.MimeType.JSON);
}

function doPost(e) {
  const payload = JSON.parse(e.postData.contents);
  const units = (payload.data && payload.data.units) || [];
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  let sheet = ss.getSheetByName(SHEET_NAME);
  if (!sheet) {
    sheet = ss.insertSheet(SHEET_NAME);
  }
  sheet.clearContents();
  const headers = [
    'Unit Type', 'Pond / Tank No.', 'Fish No.', 'Stock Code',
    'Fish Wgt (g)', 'Pond Wgt (kg)', 'D.O. (mg/L)', 'kg/m3',
    'Growth Proj', '% Feed', 'kg Feed', 'Feed Stock', 'Notes'
  ];
  const out = [headers];
  units.forEach(u => {
    const fishNo = Number(u.fishNo) || 0;
    const fishWgt = Number(u.fishWgt) || 0;
    const pondWgt = Math.floor((fishNo * fishWgt) / 1000);
    const pct = (u.pctFeed !== null && u.pctFeed !== '') ? Number(u.pctFeed) : '';
    const kgFeed = (pct !== '') ? Number((pondWgt * (pct / 100)).toFixed(2)) : '';
    out.push([
      u.unitType, u.unitNo, fishNo, u.stockCode || '',
      fishWgt, pondWgt, u.doMgL ?? '', u.kgPerM3 ?? '',
      u.growthProj || '', pct, kgFeed, u.feedStock || '', u.notes || ''
    ]);
  });
  sheet.getRange(1, 1, out.length, headers.length).setValues(out);
  return ContentService.createTextOutput(JSON.stringify({ ok: true, updatedRows: units.length }))
    .setMimeType(ContentService.MimeType.JSON);
}
