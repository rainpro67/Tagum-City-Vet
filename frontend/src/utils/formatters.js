/**
 * Shared formatting, age calculation, and CSV / XLSX export helpers.
 */

const MONTHS_SHORT = [
  'Jan',
  'Feb',
  'Mar',
  'Apr',
  'May',
  'Jun',
  'Jul',
  'Aug',
  'Sep',
  'Oct',
  'Nov',
  'Dec'
]

/**
 * Format a timestamp or ISO string into `Nov 05, 2026`.
 * @param {string | number | Date | null | undefined} value
 * @returns {string}
 */
export function formatDate(value) {
  if (!value) return '—'
  const d =
    typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
      ? new Date(`${value}T00:00:00`)
      : new Date(value)
  if (Number.isNaN(d.getTime())) return String(value)
  return `${MONTHS_SHORT[d.getMonth()]} ${String(d.getDate()).padStart(2, '0')}, ${d.getFullYear()}`
}

/**
 * Format a timestamp into `Nov 05, 2026 · 9:14 AM`.
 * @param {string | number | Date | null | undefined} value
 * @returns {string}
 */
export function formatDateTime(value) {
  if (!value) return '—'
  const d = new Date(value)
  if (Number.isNaN(d.getTime())) return String(value)
  const h = d.getHours()
  const m = String(d.getMinutes()).padStart(2, '0')
  return `${formatDate(d)} · ${h % 12 || 12}:${m} ${h < 12 ? 'AM' : 'PM'}`
}

/**
 * Convert Date or timestamp to `YYYY-MM-DD`.
 * @param {string | number | Date} [value]
 * @returns {string}
 */
export function toIsoDate(value = new Date()) {
  const d = value instanceof Date ? value : new Date(value)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/**
 * Format 24-hour slot integer (e.g. 8 -> "8:00–9:00 AM").
 * @param {number} hour
 * @returns {string}
 */
export function formatHourRange(hour) {
  const start = hour % 12 || 12
  const end = (hour + 1) % 12 || 12
  const suffix = hour < 12 ? 'AM' : 'PM'
  return `${start}:00–${end}:00 ${suffix}`
}

/**
 * Format HH:MM string (e.g. "14:30" -> "2:30pm").
 * @param {string} timeStr
 * @returns {string}
 */
export function formatShortTime(timeStr) {
  if (!timeStr) return ''
  const [h, m] = timeStr.split(':').map(Number)
  return `${h % 12 || 12}${m ? `:${String(m).padStart(2, '0')}` : ''}${h < 12 ? 'am' : 'pm'}`
}

/**
 * Compute human-readable age from birth date.
 * @param {string | number | Date} dob
 * @param {string | number | Date} [refDate]
 * @returns {string}
 */
export function calcAge(dob, refDate = new Date()) {
  if (!dob) return '—'
  const birth =
    typeof dob === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(dob)
      ? new Date(`${dob}T00:00:00`)
      : new Date(dob)
  const now = refDate instanceof Date ? refDate : new Date(refDate)
  if (Number.isNaN(birth.getTime())) return '—'
  let months =
    (now.getFullYear() - birth.getFullYear()) * 12 +
    (now.getMonth() - birth.getMonth()) -
    (now.getDate() < birth.getDate() ? 1 : 0)
  months = Math.max(1, months)
  const years = Math.floor(months / 12)
  const rem = months % 12
  if (!years) return `${months} mo${months === 1 ? '' : 's'}`
  if (!rem) return `${years} yr${years === 1 ? '' : 's'}`
  return `${years} yr${years === 1 ? '' : 's'}, ${rem} mo${rem === 1 ? '' : 's'}`
}

/**
 * Mask email for OTP display (`ad••@yourcity.gov`).
 * @param {string} email
 * @returns {string}
 */
export function maskEmail(email) {
  const [local = '', domain = ''] = String(email).split('@')
  const visible = local.length > 2 ? local.slice(0, 2) : local.slice(0, 1)
  return `${visible}••@${domain}`
}

/**
 * CSV cell escaping with formula-injection protection.
 * @param {unknown} v
 * @returns {string}
 */
function csvCell(v) {
  let s = String(v ?? '')
  if (/^[=+\-@]/.test(s)) s = `'${s}`
  return `"${s.replace(/"/g, '""')}"`
}

/**
 * Download an array of rows as a UTF-8 BOM CSV file.
 * @param {string} filename
 * @param {string[]} headers
 * @param {Array<Array<unknown>>} rows
 */
export function downloadCsv(filename, headers, rows) {
  const lines = [headers, ...rows].map(r => r.map(csvCell).join(','))
  const blob = new Blob(['\ufeff' + lines.join('\r\n')], {
    type: 'text/csv;charset=utf-8;'
  })
  triggerDownload(filename, blob)
}

function triggerDownload(filename, blob) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

/* ---------- Lightweight dependency-free XLSX generator ---------- */

const CRC_TABLE = (() => {
  const t = []
  for (let n = 0; n < 256; n++) {
    let c = n
    for (let k = 0; k < 8; k++) {
      c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1
    }
    t[n] = c >>> 0
  }
  return t
})()

function crc32(bytes) {
  let c = -1
  for (let i = 0; i < bytes.length; i++) {
    c = CRC_TABLE[(c ^ bytes[i]) & 255] ^ (c >>> 8)
  }
  return (c ^ -1) >>> 0
}

function zipStore(files) {
  const enc = new TextEncoder()
  const out = []
  const cen = []
  let off = 0
  const u16 = n => [n & 255, (n >> 8) & 255]
  const u32 = n => [n & 255, (n >> 8) & 255, (n >> 16) & 255, (n >>> 24) & 255]

  for (const f of files) {
    const nm = enc.encode(f.name)
    const data = enc.encode(f.data)
    const crc = crc32(data)
    const sz = data.length
    const common = [
      ...u16(20),
      ...u16(0),
      ...u16(0),
      ...u16(0),
      ...u16(0x21),
      ...u32(crc),
      ...u32(sz),
      ...u32(sz),
      ...u16(nm.length),
      ...u16(0)
    ]
    out.push(Uint8Array.from([0x50, 0x4b, 3, 4, ...common]), nm, data)
    cen.push(
      Uint8Array.from([
        0x50,
        0x4b,
        1,
        2,
        ...u16(20),
        ...common,
        ...u16(0),
        ...u16(0),
        ...u16(0),
        ...u32(0),
        ...u32(off)
      ]),
      nm
    )
    off += 30 + nm.length + sz
  }

  const cenSize = cen.reduce((n, a) => n + a.length, 0)
  return new Blob(
    [
      ...out,
      ...cen,
      Uint8Array.from([
        0x50,
        0x4b,
        5,
        6,
        0,
        0,
        0,
        0,
        ...u16(files.length),
        ...u16(files.length),
        ...u32(cenSize),
        ...u32(off),
        0,
        0
      ])
    ],
    {
      type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    }
  )
}

function xmlEsc(v) {
  return String(v ?? '').replace(
    /[&<>"]/g,
    c =>
      ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;'
      })[c]
  )
}

function colLetter(idx) {
  let s = ''
  let n = idx
  while (n >= 0) {
    s = String.fromCharCode((n % 26) + 65) + s
    n = Math.floor(n / 26) - 1
  }
  return s
}

/**
 * Download an Excel `.xlsx` workbook formatted with Tagum City Veterinary Office header.
 * @param {object} options
 * @param {string} options.filename
 * @param {string} options.sheetName
 * @param {string} options.title
 * @param {string} options.meta
 * @param {string[]} options.headers
 * @param {Array<Array<unknown>>} options.rows
 */
export function downloadXlsx({
  filename,
  sheetName = 'Report',
  title,
  meta,
  headers,
  rows
}) {
  const X = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n'
  const M = 'http://schemas.openxmlformats.org/'
  const cell = (v, i, r, st) =>
    typeof v === 'number'
      ? `<c r="${colLetter(i)}${r}" s="${st}"><v>${v}</v></c>`
      : `<c r="${colLetter(i)}${r}" s="${st}" t="inlineStr"><is><t>${xmlEsc(v)}</t></is></c>`
  const rowXml = (n, cells, ht) =>
    `<row r="${n}"${ht ? ` ht="${ht}" customHeight="1"` : ''}>${cells}</row>`

  const lastCol = colLetter(Math.max(0, headers.length - 1))
  let sd =
    rowXml(1, cell('TAGUM CITY VETERINARY OFFICE', 0, 1, 3), 24) +
    rowXml(2, cell(title, 0, 2, 4), 18) +
    rowXml(3, cell(meta, 0, 3, 5)) +
    rowXml(5, headers.map((h, i) => cell(h, i, 5, 1)).join(''), 20)

  rows.forEach((r, k) => {
    const n = 6 + k
    sd += rowXml(n, r.map((v, i) => cell(v, i, n, 2)).join(''))
  })

  const xf = (f, fl, b, ct) =>
    `<xf numFmtId="0" fontId="${f}" fillId="${fl}" borderId="${b}" xfId="0" applyFont="1" applyFill="1" applyBorder="1"${ct ? ' applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' : '/>'}`
  const bd = '<color rgb="FF9AA39E"/>'
  const ft = x => `<font>${x}<name val="Arial"/></font>`
  const colsXml = headers
    .map(
      (h, i) =>
        `<col min="${i + 1}" max="${i + 1}" width="${Math.max(12, Math.min(32, String(h).length + 6))}" customWidth="1"/>`
    )
    .join('')

  const blob = zipStore([
    {
      name: '[Content_Types].xml',
      data:
        X +
        `<Types xmlns="${M}package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>`
    },
    {
      name: '_rels/.rels',
      data:
        X +
        `<Relationships xmlns="${M}package/2006/relationships"><Relationship Id="rId1" Type="${M}officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>`
    },
    {
      name: 'xl/workbook.xml',
      data:
        X +
        `<workbook xmlns="${M}spreadsheetml/2006/main" xmlns:r="${M}officeDocument/2006/relationships"><sheets><sheet name="${xmlEsc(sheetName.slice(0, 30))}" sheetId="1" r:id="rId1"/></sheets></workbook>`
    },
    {
      name: 'xl/_rels/workbook.xml.rels',
      data:
        X +
        `<Relationships xmlns="${M}package/2006/relationships"><Relationship Id="rId1" Type="${M}officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="${M}officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>`
    },
    {
      name: 'xl/styles.xml',
      data:
        X +
        `<styleSheet xmlns="${M}spreadsheetml/2006/main"><fonts count="5">${ft('<sz val="10"/>')}${ft('<b/><sz val="10"/>')}${ft('<b/><sz val="14"/><color rgb="FF136C3A"/>')}${ft('<b/><sz val="11"/>')}${ft('<sz val="9"/><color rgb="FF5C665F"/>')}</fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCEBE1"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin">${bd}</left><right style="thin">${bd}</right><top style="thin">${bd}</top><bottom style="thin">${bd}</bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6">${[xf(0, 0, 0), xf(1, 2, 1, 1), xf(0, 0, 1), xf(2, 0, 0), xf(3, 0, 0), xf(4, 0, 0)].join('')}</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>`
    },
    {
      name: 'xl/worksheets/sheet1.xml',
      data:
        X +
        `<worksheet xmlns="${M}spreadsheetml/2006/main"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>${colsXml}</cols><sheetData>${sd}</sheetData><mergeCells count="3"><mergeCell ref="A1:${lastCol}1"/><mergeCell ref="A2:${lastCol}2"/><mergeCell ref="A3:${lastCol}3"/></mergeCells><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>`
    }
  ])

  triggerDownload(filename, blob)
}
