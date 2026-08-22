/**
 * Kuberam Infotech - Enterprise Export & Reporting Engine
 * Provides CSV table export and print formatted report utilities.
 */

window.exportTableToCSV = function (tableId, filename = 'kuberam_report.csv') {
    const table = document.getElementById(tableId);
    if (!table) {
        if (window.showToast) {
            showToast('Report table not found for export.', 'danger', 'Export Notice');
        }
        return;
    }

    const rows = table.querySelectorAll('tr');
    const csvContent = [];

    rows.forEach(row => {
        const rowData = [];
        const cols = row.querySelectorAll('th, td');
        
        cols.forEach(col => {
            // Exclude action buttons column if marked
            if (col.classList.contains('text-end') && col.querySelector('button, .btn')) {
                return;
            }
            let text = col.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
            text = text.replace(/"/g, '""');
            rowData.push(`"${text}"`);
        });

        if (rowData.length > 0) {
            csvContent.push(rowData.join(','));
        }
    });

    const csvBlob = new Blob([csvContent.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(csvBlob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
};
