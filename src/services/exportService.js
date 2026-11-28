import { jsPDF } from 'jspdf'
import autoTable from 'jspdf-autotable'
import * as XLSX from 'xlsx'

export function exportToExcel(rows, fileName = 'informe.xlsx', sheetName = 'Datos') {
  const sheet = XLSX.utils.json_to_sheet(rows)
  const workbook = XLSX.utils.book_new()
  XLSX.utils.book_append_sheet(workbook, sheet, sheetName)
  XLSX.writeFile(workbook, fileName)
}

export function exportToPdf({ title, columns, rows, fileName = 'informe.pdf' }) {
  const document = new jsPDF()
  document.text(title, 14, 16)
  autoTable(document, {
    startY: 24,
    head: [columns],
    body: rows,
  })
  document.save(fileName)
}
