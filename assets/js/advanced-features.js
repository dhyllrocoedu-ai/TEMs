/**
 * TEM Advanced Features - Phase 4
 * 
 * Features:
 * - Export to CSV/Excel/PDF
 * - Dashboard analytics with charts
 * - Bulk operations
 * - Advanced search with filters
 * - Notification preferences
 * - Activity timeline
 */

// ─── Export Manager ───
class ExportManager {
    constructor() {
        this.init();
    }

    init() {
        this.injectExportButtons();
    }

    injectExportButtons() {
        // Look for tables and add export buttons
        const tables = document.querySelectorAll('.table, .tem-datatable');
        tables.forEach((table, index) => {
            const wrapper = table.closest('.card, .tem-datatable-wrapper') || table.parentElement;
            const header = wrapper.querySelector('.card-header, .tem-datatable-toolbar');
            
            if (header && !header.querySelector('.export-buttons')) {
                const exportBtns = this.createExportButtons(table, index);
                header.appendChild(exportBtns);
            }
        });
    }

    createExportButtons(table, index) {
        const container = document.createElement('div');
        container.className = 'export-buttons d-flex gap-1 ms-auto';

        const buttons = [
            { icon: 'bi-file-earmark-spreadsheet', label: 'CSV', action: () => this.exportTableToCSV(table, `export_${index}`) },
            { icon: 'bi-file-earmark-excel', label: 'Excel', action: () => this.exportTableToExcel(table, `export_${index}`) },
            { icon: 'bi-file-earmark-pdf', label: 'PDF', action: () => this.exportTableToPDF(table, `export_${index}`) },
            { icon: 'bi-printer', label: 'Print', action: () => this.printTable(table) }
        ];

        buttons.forEach(btn => {
            const button = document.createElement('button');
            button.className = 'btn btn-sm btn-outline-secondary';
            button.title = `Export as ${btn.label}`;
            button.innerHTML = `<i class="bi ${btn.icon}"></i>`;
            button.addEventListener('click', btn.action);
            container.appendChild(button);
        });

        return container;
    }

    getTableData(table) {
        const headers = [];
        const rows = [];

        // Get headers
        const headerRow = table.querySelector('tr');
        if (headerRow) {
            const ths = headerRow.querySelectorAll('th, td');
            ths.forEach(th => {
                headers.push(th.textContent.trim());
            });
        }

        // Get data rows
        const tbody = table.querySelector('tbody') || table;
        const dataRows = tbody.querySelectorAll('tr');
        dataRows.forEach(row => {
            if (row.closest('thead')) return;
            const cells = row.querySelectorAll('td');
            const rowData = [];
            cells.forEach(cell => {
                // Skip action columns
                if (cell.querySelector('.table-actions, .btn')) {
                    rowData.push('');
                } else {
                    rowData.push(cell.textContent.trim());
                }
            });
            if (rowData.some(cell => cell !== '')) {
                rows.push(rowData);
            }
        });

        return { headers, rows };
    }

    exportTableToCSV(table, filename = 'export') {
        const { headers, rows } = this.getTableData(table);
        
        let csv = headers.join(',') + '\n';
        rows.forEach(row => {
            csv += row.map(cell => {
                // Escape commas and quotes
                if (cell.includes(',') || cell.includes('"') || cell.includes('\n')) {
                    return '"' + cell.replace(/"/g, '""') + '"';
                }
                return cell;
            }).join(',') + '\n';
        });

        this.downloadFile(csv, `${filename}.csv`, 'text/csv;charset=utf-8;');
        
        if (typeof Toast !== 'undefined') {
            Toast.success('CSV exported successfully');
        }
    }

    exportTableToExcel(table, filename = 'export') {
        const { headers, rows } = this.getTableData(table);
        
        // Create HTML table for Excel
        let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
        html += '<head><meta charset="UTF-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>';
        html += '<x:Name>Sheet1</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet>';
        html += '</x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head><body>';
        html += '<table border="1">';
        
        // Headers
        html += '<tr>';
        headers.forEach(h => {
            html += `<th style="background-color:#4f46e5;color:white;font-weight:bold;">${this.escapeHtml(h)}</th>`;
        });
        html += '</tr>';
        
        // Data rows
        rows.forEach((row, i) => {
            html += '<tr>';
            row.forEach(cell => {
                html += `<td>${this.escapeHtml(cell)}</td>`;
            });
            html += '</tr>';
        });
        
        html += '</table></body></html>';

        this.downloadFile(html, `${filename}.xls`, 'application/vnd.ms-excel');
        
        if (typeof Toast !== 'undefined') {
            Toast.success('Excel exported successfully');
        }
    }

    exportTableToPDF(table, filename = 'export') {
        // Use browser print for PDF (or integrate jsPDF if needed)
        const { headers, rows } = this.getTableData(table);
        
        // Create printable HTML
        let html = '<!DOCTYPE html><html><head><title>' + filename + '</title>';
        html += '<style>';
        html += 'body { font-family: Arial, sans-serif; margin: 20px; }';
        html += 'table { width: 100%; border-collapse: collapse; }';
        html += 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
        html += 'th { background-color: #4f46e5; color: white; }';
        html += 'tr:nth-child(even) { background-color: #f2f2f2; }';
        html += '.header { margin-bottom: 20px; }';
        html += '.header h1 { margin: 0; color: #333; }';
        html += '.header p { margin: 5px 0; color: #666; }';
        html += '</style></head><body>';
        
        html += '<div class="header">';
        html += '<h1>' + this.escapeHtml(document.title) + '</h1>';
        html += '<p>Generated: ' + new Date().toLocaleString() + '</p>';
        html += '</div>';
        
        html += '<table>';
        html += '<tr>' + headers.map(h => '<th>' + this.escapeHtml(h) + '</th>').join('') + '</tr>';
        rows.forEach(row => {
            html += '<tr>' + row.map(cell => '<td>' + this.escapeHtml(cell) + '</td>').join('') + '</tr>';
        });
        html += '</table>';
        
        html += '</body></html>';

        const printWindow = window.open('', '_blank');
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.onload = () => {
            printWindow.print();
        };
        
        if (typeof Toast !== 'undefined') {
            Toast.success('PDF print dialog opened');
        }
    }

    printTable(table) {
        const printContent = table.cloneNode(true);
        // Remove action buttons
        printContent.querySelectorAll('.table-actions, .btn, .export-buttons').forEach(el => el.remove());
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Print - ${document.title}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    table { width: 100%; border-collapse: collapse; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }
                    th { background-color: #f5f5f5; font-weight: bold; }
                    .header { margin-bottom: 20px; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                <div class="header">
                    <h2>${document.title}</h2>
                    <p>Printed: ${new Date().toLocaleString()}</p>
                </div>
                ${printContent.outerHTML}
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.onload = () => printWindow.print();
    }

    downloadFile(content, filename, mimeType) {
        const blob = new Blob([content], { type: mimeType });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Export data array to CSV (for API data)
    exportDataToCSV(data, filename = 'export') {
        if (!data || !data.length) {
            if (typeof Toast !== 'undefined') Toast.warning('No data to export');
            return;
        }

        const headers = Object.keys(data[0]);
        let csv = headers.join(',') + '\n';
        
        data.forEach(row => {
            csv += headers.map(h => {
                const cell = String(row[h] ?? '');
                if (cell.includes(',') || cell.includes('"') || cell.includes('\n')) {
                    return '"' + cell.replace(/"/g, '""') + '"';
                }
                return cell;
            }).join(',') + '\n';
        });

        this.downloadFile(csv, `${filename}.csv`, 'text/csv;charset=utf-8;');
    }
}

// ─── Analytics Charts ───
class AnalyticsManager {
    constructor() {
        this.charts = new Map();
        this.colors = {
            primary: '#4f46e5',
            primaryLight: '#818cf8',
            success: '#10b981',
            warning: '#f59e0b',
            danger: '#ef4444',
            info: '#06b6d4',
            purple: '#8b5cf6',
            pink: '#ec4899'
        };
    }

    // Simple bar chart using canvas (no external library needed)
    createBarChart(containerId, data, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) return null;

        const canvas = document.createElement('canvas');
        canvas.width = container.clientWidth || 400;
        canvas.height = container.clientHeight || 200;
        container.innerHTML = '';
        container.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const { labels, values, color = this.colors.primary } = data;
        
        const padding = { top: 20, right: 20, bottom: 40, left: 50 };
        const chartWidth = canvas.width - padding.left - padding.right;
        const chartHeight = canvas.height - padding.top - padding.bottom;
        const maxValue = Math.max(...values) * 1.1;
        const barWidth = chartWidth / labels.length * 0.7;
        const barGap = chartWidth / labels.length * 0.3;

        // Clear
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Draw grid lines
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        for (let i = 0; i <= 5; i++) {
            const y = padding.top + (chartHeight / 5) * i;
            ctx.beginPath();
            ctx.moveTo(padding.left, y);
            ctx.lineTo(canvas.width - padding.right, y);
            ctx.stroke();

            // Y-axis labels
            ctx.fillStyle = '#64748b';
            ctx.font = '11px Plus Jakarta Sans';
            ctx.textAlign = 'right';
            const value = Math.round(maxValue - (maxValue / 5) * i);
            ctx.fillText(value, padding.left - 8, y + 4);
        }

        // Draw bars
        labels.forEach((label, i) => {
            const x = padding.left + (chartWidth / labels.length) * i + barGap / 2;
            const barHeight = (values[i] / maxValue) * chartHeight;
            const y = padding.top + chartHeight - barHeight;

            // Bar gradient
            const gradient = ctx.createLinearGradient(x, y, x, y + barHeight);
            gradient.addColorStop(0, color);
            gradient.addColorStop(1, this.lightenColor(color, 0.3));
            
            ctx.fillStyle = gradient;
            this.roundedRect(ctx, x, y, barWidth, barHeight, 4);

            // X-axis labels
            ctx.fillStyle = '#64748b';
            ctx.font = '11px Plus Jakarta Sans';
            ctx.textAlign = 'center';
            ctx.fillText(label, x + barWidth / 2, canvas.height - padding.bottom + 20);

            // Value on top
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 11px Plus Jakarta Sans';
            ctx.fillText(values[i], x + barWidth / 2, y - 5);
        });

        this.charts.set(containerId, { type: 'bar', data, options });
        return canvas;
    }

    // Simple line chart
    createLineChart(containerId, data, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) return null;

        const canvas = document.createElement('canvas');
        canvas.width = container.clientWidth || 400;
        canvas.height = container.clientHeight || 200;
        container.innerHTML = '';
        container.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const { labels, datasets } = data;
        
        const padding = { top: 20, right: 20, bottom: 40, left: 50 };
        const chartWidth = canvas.width - padding.left - padding.right;
        const chartHeight = canvas.height - padding.top - padding.bottom;
        
        const allValues = datasets.flatMap(d => d.values);
        const maxValue = Math.max(...allValues) * 1.1;
        const minValue = Math.min(0, Math.min(...allValues));

        // Clear
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Draw grid
        ctx.strokeStyle = '#e2e8f0';
        ctx.lineWidth = 1;
        for (let i = 0; i <= 5; i++) {
            const y = padding.top + (chartHeight / 5) * i;
            ctx.beginPath();
            ctx.moveTo(padding.left, y);
            ctx.lineTo(canvas.width - padding.right, y);
            ctx.stroke();

            ctx.fillStyle = '#64748b';
            ctx.font = '11px Plus Jakarta Sans';
            ctx.textAlign = 'right';
            const value = Math.round(maxValue - (maxValue / 5) * i);
            ctx.fillText(value, padding.left - 8, y + 4);
        }

        // Draw each dataset
        datasets.forEach(dataset => {
            const points = dataset.values.map((value, i) => ({
                x: padding.left + (chartWidth / (labels.length - 1)) * i,
                y: padding.top + chartHeight - ((value - minValue) / (maxValue - minValue)) * chartHeight
            }));

            // Draw area fill
            if (dataset.fill) {
                ctx.beginPath();
                ctx.moveTo(points[0].x, padding.top + chartHeight);
                points.forEach(p => ctx.lineTo(p.x, p.y));
                ctx.lineTo(points[points.length - 1].x, padding.top + chartHeight);
                ctx.closePath();
                ctx.fillStyle = this.lightenColor(dataset.color || this.colors.primary, 0.8);
                ctx.fill();
            }

            // Draw line
            ctx.beginPath();
            ctx.strokeStyle = dataset.color || this.colors.primary;
            ctx.lineWidth = 2;
            ctx.lineJoin = 'round';
            points.forEach((p, i) => {
                if (i === 0) ctx.moveTo(p.x, p.y);
                else ctx.lineTo(p.x, p.y);
            });
            ctx.stroke();

            // Draw points
            points.forEach(p => {
                ctx.beginPath();
                ctx.arc(p.x, p.y, 4, 0, Math.PI * 2);
                ctx.fillStyle = dataset.color || this.colors.primary;
                ctx.fill();
                ctx.strokeStyle = '#fff';
                ctx.lineWidth = 2;
                ctx.stroke();
            });
        });

        // X-axis labels
        labels.forEach((label, i) => {
            const x = padding.left + (chartWidth / (labels.length - 1)) * i;
            ctx.fillStyle = '#64748b';
            ctx.font = '11px Plus Jakarta Sans';
            ctx.textAlign = 'center';
            ctx.fillText(label, x, canvas.height - padding.bottom + 20);
        });

        this.charts.set(containerId, { type: 'line', data, options });
        return canvas;
    }

    // Simple donut/pie chart
    createDonutChart(containerId, data, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) return null;

        const canvas = document.createElement('canvas');
        const size = Math.min(container.clientWidth || 200, container.clientHeight || 200);
        canvas.width = size;
        canvas.height = size;
        container.innerHTML = '';
        container.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const { labels, values, colors: chartColors } = data;
        
        const centerX = size / 2;
        const centerY = size / 2;
        const radius = size / 2 - 20;
        const innerRadius = radius * 0.6;
        const total = values.reduce((a, b) => a + b, 0);

        let startAngle = -Math.PI / 2;
        const defaultColors = Object.values(this.colors);

        values.forEach((value, i) => {
            const sliceAngle = (value / total) * Math.PI * 2;
            const color = chartColors?.[i] || defaultColors[i % defaultColors.length];

            ctx.beginPath();
            ctx.arc(centerX, centerY, radius, startAngle, startAngle + sliceAngle);
            ctx.arc(centerX, centerY, innerRadius, startAngle + sliceAngle, startAngle, true);
            ctx.closePath();
            ctx.fillStyle = color;
            ctx.fill();

            // Label
            if (value / total > 0.05) {
                const midAngle = startAngle + sliceAngle / 2;
                const labelRadius = (radius + innerRadius) / 2;
                const labelX = centerX + Math.cos(midAngle) * labelRadius;
                const labelY = centerY + Math.sin(midAngle) * labelRadius;
                
                ctx.fillStyle = '#fff';
                ctx.font = 'bold 11px Plus Jakarta Sans';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(Math.round((value / total) * 100) + '%', labelX, labelY);
            }

            startAngle += sliceAngle;
        });

        // Center text
        if (options.centerText) {
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 20px Plus Jakarta Sans';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(options.centerText, centerX, centerY - 8);
            
            ctx.fillStyle = '#64748b';
            ctx.font = '11px Plus Jakarta Sans';
            ctx.fillText(options.centerLabel || '', centerX, centerY + 12);
        }

        this.charts.set(containerId, { type: 'donut', data, options });
        return canvas;
    }

    // Mini sparkline
    createSparkline(containerId, values, color = '#4f46e5') {
        const container = document.getElementById(containerId);
        if (!container) return null;

        const canvas = document.createElement('canvas');
        canvas.width = container.clientWidth || 100;
        canvas.height = container.clientHeight || 30;
        container.innerHTML = '';
        container.appendChild(canvas);

        const ctx = canvas.getContext('2d');
        const padding = 2;
        const chartWidth = canvas.width - padding * 2;
        const chartHeight = canvas.height - padding * 2;
        const max = Math.max(...values);
        const min = Math.min(...values);
        const range = max - min || 1;

        const points = values.map((v, i) => ({
            x: padding + (chartWidth / (values.length - 1)) * i,
            y: padding + chartHeight - ((v - min) / range) * chartHeight
        }));

        // Area fill
        ctx.beginPath();
        ctx.moveTo(points[0].x, canvas.height);
        points.forEach(p => ctx.lineTo(p.x, p.y));
        ctx.lineTo(points[points.length - 1].x, canvas.height);
        ctx.closePath();
        ctx.fillStyle = this.lightenColor(color, 0.85);
        ctx.fill();

        // Line
        ctx.beginPath();
        ctx.strokeStyle = color;
        ctx.lineWidth = 1.5;
        points.forEach((p, i) => {
            if (i === 0) ctx.moveTo(p.x, p.y);
            else ctx.lineTo(p.x, p.y);
        });
        ctx.stroke();

        // Last point
        const last = points[points.length - 1];
        ctx.beginPath();
        ctx.arc(last.x, last.y, 3, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();
    }

    lightenColor(hex, amount) {
        const num = parseInt(hex.replace('#', ''), 16);
        const r = Math.min(255, (num >> 16) + Math.round(255 * amount));
        const g = Math.min(255, ((num >> 8) & 0x00FF) + Math.round(255 * amount));
        const b = Math.min(255, (num & 0x0000FF) + Math.round(255 * amount));
        return `rgb(${r},${g},${b})`;
    }

    // Load dashboard analytics
    async loadDashboardAnalytics() {
        try {
            const response = await fetch('/modules/reports/api_analytics.php');
            const data = await response.json();
            
            if (data.success) {
                this.renderDashboardCharts(data);
            }
        } catch (err) {
            console.warn('Failed to load analytics:', err);
        }
    }

    renderDashboardCharts(data) {
        // Violations by type chart
        if (data.violationsByType && document.getElementById('chartViolationsByType')) {
            this.createBarChart('chartViolationsByType', {
                labels: data.violationsByType.labels,
                values: data.violationsByType.values,
                color: this.colors.danger
            });
        }

        // Citations trend
        if (data.citationsTrend && document.getElementById('chartCitationsTrend')) {
            this.createLineChart('chartCitationsTrend', {
                labels: data.citationsTrend.labels,
                datasets: [{
                    values: data.citationsTrend.values,
                    color: this.colors.primary,
                    fill: true
                }]
            });
        }

        // Payment status donut
        if (data.paymentStatus && document.getElementById('chartPaymentStatus')) {
            this.createDonutChart('chartPaymentStatus', {
                labels: data.paymentStatus.labels,
                values: data.paymentStatus.values,
                colors: [this.colors.success, this.colors.warning, this.colors.danger]
            }, {
                centerText: data.paymentStatus.total || '',
                centerLabel: 'Total'
            });
        }
    }
}

// ─── Bulk Operations Manager ───
class BulkOperationsManager {
    constructor() {
        this.selectedItems = new Set();
        this.init();
    }

    init() {
        this.injectBulkUI();
    }

    injectBulkUI() {
        const tables = document.querySelectorAll('.table, .tem-datatable');
        tables.forEach(table => {
            // Add checkbox column
            const headerRow = table.querySelector('thead tr');
            if (headerRow && !headerRow.querySelector('.bulk-select-all')) {
                const th = document.createElement('th');
                th.style.width = '40px';
                th.innerHTML = '<input type="checkbox" class="bulk-select-all" title="Select all">';
                headerRow.insertBefore(th, headerRow.firstChild);

                // Add checkboxes to rows
                const tbody = table.querySelector('tbody') || table;
                tbody.querySelectorAll('tr').forEach(row => {
                    const td = document.createElement('td');
                    const id = row.dataset.id || row.id;
                    td.innerHTML = `<input type="checkbox" class="bulk-select-item" data-id="${id}">`;
                    row.insertBefore(td, row.firstChild);
                });

                // Event listeners
                const selectAll = table.querySelector('.bulk-select-all');
                selectAll?.addEventListener('change', (e) => {
                    const checked = e.target.checked;
                    table.querySelectorAll('.bulk-select-item').forEach(cb => {
                        cb.checked = checked;
                        const id = cb.dataset.id;
                        if (checked) this.selectedItems.add(id);
                        else this.selectedItems.delete(id);
                    });
                    this.updateBulkToolbar(table);
                });

                table.querySelectorAll('.bulk-select-item').forEach(cb => {
                    cb.addEventListener('change', (e) => {
                        const id = e.target.dataset.id;
                        if (e.target.checked) this.selectedItems.add(id);
                        else this.selectedItems.delete(id);
                        this.updateBulkToolbar(table);
                    });
                });
            }
        });
    }

    updateBulkToolbar(table) {
        const count = this.selectedItems.size;
        
        // Remove existing toolbar
        const existing = table.closest('.card, .tem-datatable-wrapper')?.querySelector('.bulk-toolbar');
        existing?.remove();

        if (count === 0) return;

        const wrapper = table.closest('.card, .tem-datatable-wrapper');
        if (!wrapper) return;

        const toolbar = document.createElement('div');
        toolbar.className = 'bulk-toolbar alert alert-soft-info d-flex align-items-center gap-3 mb-3';
        toolbar.innerHTML = `
            <span><strong>${count}</strong> item${count > 1 ? 's' : ''} selected</span>
            <div class="bulk-actions d-flex gap-2">
                <button class="btn btn-sm btn-outline-danger bulk-action-delete" data-action="delete">
                    <i class="bi bi-trash"></i> Delete
                </button>
                <button class="btn btn-sm btn-outline-primary bulk-action-export" data-action="export">
                    <i class="bi bi-download"></i> Export
                </button>
                <button class="btn btn-sm btn-outline-secondary bulk-action-clear" data-action="clear">
                    <i class="bi bi-x"></i> Clear
                </button>
            </div>
        `;

        const header = wrapper.querySelector('.card-header, .tem-datatable-toolbar');
        if (header) {
            header.parentNode.insertBefore(toolbar, header.nextSibling);
        } else {
            wrapper.insertBefore(toolbar, wrapper.firstChild);
        }

        // Event listeners
        toolbar.querySelector('.bulk-action-delete')?.addEventListener('click', () => this.bulkDelete());
        toolbar.querySelector('.bulk-action-export')?.addEventListener('click', () => this.bulkExport());
        toolbar.querySelector('.bulk-action-clear')?.addEventListener('click', () => this.clearSelection(table));
    }

    clearSelection(table) {
        this.selectedItems.clear();
        table.querySelectorAll('.bulk-select-item, .bulk-select-all').forEach(cb => cb.checked = false);
        const toolbar = table.closest('.card, .tem-datatable-wrapper')?.querySelector('.bulk-toolbar');
        toolbar?.remove();
    }

    async bulkDelete() {
        if (this.selectedItems.size === 0) return;

        if (typeof Confirm !== 'undefined') {
            const confirmed = await Confirm.danger(
                'Delete Selected Items',
                `Are you sure you want to delete ${this.selectedItems.size} selected item(s)? This action cannot be undone.`
            );
            if (!confirmed) return;
        }

        try {
            if (typeof Loading !== 'undefined') Loading.show('Deleting...');

            const response = await fetch(window.location.pathname, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    action: 'bulk_delete',
                    ids: Array.from(this.selectedItems)
                })
            });

            const result = await response.json();
            
            if (typeof Loading !== 'undefined') Loading.hide();

            if (result.success) {
                if (typeof Toast !== 'undefined') Toast.success(`${this.selectedItems.size} items deleted`);
                window.location.reload();
            } else {
                if (typeof Toast !== 'undefined') Toast.error(result.message || 'Delete failed');
            }
        } catch (err) {
            if (typeof Loading !== 'undefined') Loading.hide();
            if (typeof Toast !== 'undefined') Toast.error('Delete failed: ' + err.message);
        }
    }

    bulkExport() {
        const ids = Array.from(this.selectedItems);
        if (ids.length === 0) return;

        // Get table data for selected items
        const table = document.querySelector('.table, .tem-datatable');
        if (!table) return;

        const exportData = [];
        table.querySelectorAll('.bulk-select-item:checked').forEach(cb => {
            const row = cb.closest('tr');
            const cells = row.querySelectorAll('td');
            const rowData = {};
            cells.forEach((cell, i) => {
                if (!cell.querySelector('input[type="checkbox"]')) {
                    const header = table.querySelector(`thead th:nth-child(${i + 1})`);
                    const key = header?.textContent.trim() || `col_${i}`;
                    rowData[key] = cell.textContent.trim();
                }
            });
            exportData.push(rowData);
        });

        if (typeof Export !== 'undefined') {
            Export.exportDataToCSV(exportData, 'bulk_export');
        }
    }

    getSelectedIds() {
        return Array.from(this.selectedItems);
    }
}

// ─── Advanced Search ───
class AdvancedSearchManager {
    constructor() {
        this.filters = {};
        this.init();
    }

    init() {
        this.enhanceSearchInputs();
    }

    enhanceSearchInputs() {
        // Look for search boxes and enhance them
        document.querySelectorAll('.search-box, .tem-datatable-search').forEach(container => {
            const input = container.querySelector('input');
            if (!input || input.dataset.advancedSearch) return;

            input.dataset.advancedSearch = 'true';

            // Add filter button
            const filterBtn = document.createElement('button');
            filterBtn.className = 'btn btn-sm btn-outline-secondary ms-2';
            filterBtn.type = 'button';
            filterBtn.innerHTML = '<i class="bi bi-funnel"></i> Filters';
            filterBtn.addEventListener('click', () => this.showFilterPanel(container));
            container.appendChild(filterBtn);

            // Add keyboard shortcut hint
            input.placeholder = input.placeholder || 'Search... (Ctrl+K)';
        });
    }

    showFilterPanel(searchContainer) {
        // Remove existing panel
        const existing = document.getElementById('advancedFilterPanel');
        existing?.remove();

        const table = searchContainer.closest('.card, .tem-datatable-wrapper')?.querySelector('.table, .tem-datatable');
        if (!table) return;

        // Get column names
        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            const text = th.textContent.trim();
            if (text && !th.querySelector('input[type="checkbox"]')) {
                headers.push(text);
            }
        });

        const panel = document.createElement('div');
        panel.id = 'advancedFilterPanel';
        panel.className = 'card mb-3';
        panel.innerHTML = `
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-funnel me-2"></i>Advanced Filters</span>
                <button type="button" class="btn-close" id="closeFilterPanel"></button>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    ${headers.map(h => `
                        <div class="col-md-3">
                            <label class="form-label small text-muted">${h}</label>
                            <input type="text" class="form-control form-control-sm filter-input" data-column="${h}" placeholder="Filter...">
                        </div>
                    `).join('')}
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button type="button" class="btn btn-sm btn-primary" id="applyFilters">
                        <i class="bi bi-check"></i> Apply Filters
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearFilters">
                        <i class="bi bi-x"></i> Clear All
                    </button>
                </div>
            </div>
        `;

        searchContainer.parentNode.insertBefore(panel, searchContainer.nextSibling);

        document.getElementById('closeFilterPanel')?.addEventListener('click', () => panel.remove());
        document.getElementById('applyFilters')?.addEventListener('click', () => this.applyFilters(table));
        document.getElementById('clearFilters')?.addEventListener('click', () => {
            panel.querySelectorAll('.filter-input').forEach(input => input.value = '');
            this.clearFilters(table);
        });
    }

    applyFilters(table) {
        const filters = {};
        document.querySelectorAll('#advancedFilterPanel .filter-input').forEach(input => {
            if (input.value.trim()) {
                filters[input.dataset.column] = input.value.trim().toLowerCase();
            }
        });

        const tbody = table.querySelector('tbody') || table;
        const rows = tbody.querySelectorAll('tr');
        let visibleCount = 0;

        rows.forEach(row => {
            let show = true;
            const cells = row.querySelectorAll('td');

            Object.entries(filters).forEach(([column, value]) => {
                // Find column index
                const headerRow = table.querySelector('thead tr');
                const ths = headerRow?.querySelectorAll('th') || [];
                let colIndex = -1;
                ths.forEach((th, i) => {
                    if (th.textContent.trim() === column) colIndex = i;
                });

                if (colIndex >= 0 && cells[colIndex]) {
                    const cellText = cells[colIndex].textContent.toLowerCase();
                    if (!cellText.includes(value)) {
                        show = false;
                    }
                }
            });

            row.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });

        if (typeof Toast !== 'undefined') {
            Toast.info(`Showing ${visibleCount} of ${rows.length} results`);
        }
    }

    clearFilters(table) {
        const tbody = table.querySelector('tbody') || table;
        tbody.querySelectorAll('tr').forEach(row => {
            row.style.display = '';
        });
    }
}

// ─── Notification Preferences ───
class NotificationPreferences {
    constructor() {
        this.storageKey = 'tem-notification-prefs';
        this.preferences = this.loadPreferences();
        this.init();
    }

    init() {
        this.injectPreferencesUI();
    }

    loadPreferences() {
        const defaults = {
            email: true,
            browser: true,
            sound: true,
            violations: true,
            payments: true,
            appeals: true,
            system: true,
            quietHours: { enabled: false, start: '22:00', end: '06:00' }
        };

        try {
            const saved = localStorage.getItem(this.storageKey);
            return saved ? { ...defaults, ...JSON.parse(saved) } : defaults;
        } catch {
            return defaults;
        }
    }

    savePreferences() {
        localStorage.setItem(this.storageKey, JSON.stringify(this.preferences));
    }

    injectPreferencesUI() {
        // Add preferences link to notification page
        const notifPage = document.querySelector('.notifications-page');
        if (notifPage) {
            const header = notifPage.querySelector('.card-header, h2, h3');
            if (header && !header.querySelector('.notif-prefs-btn')) {
                const btn = document.createElement('button');
                btn.className = 'btn btn-sm btn-outline-secondary notif-prefs-btn ms-auto';
                btn.innerHTML = '<i class="bi bi-gear"></i> Preferences';
                btn.addEventListener('click', () => this.showPreferencesModal());
                header.appendChild(btn);
            }
        }
    }

    showPreferencesModal() {
        const existing = document.getElementById('notifPrefsModal');
        existing?.remove();

        const modalHtml = `
            <div class="modal fade" id="notifPrefsModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-bell me-2"></i>Notification Preferences</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <h6 class="text-muted text-uppercase small mb-3">Channels</h6>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefBrowser" ${this.preferences.browser ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefBrowser">Browser Notifications</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefSound" ${this.preferences.sound ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefSound">Sound Alerts</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefEmail" ${this.preferences.email ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefEmail">Email Notifications</label>
                                </div>
                            </div>
                            
                            <h6 class="text-muted text-uppercase small mb-3">Notification Types</h6>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefViolations" ${this.preferences.violations ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefViolations">New Violations</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefPayments" ${this.preferences.payments ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefPayments">Payment Updates</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefAppeals" ${this.preferences.appeals ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefAppeals">Appeal Updates</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefSystem" ${this.preferences.system ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefSystem">System Alerts</label>
                                </div>
                            </div>

                            <h6 class="text-muted text-uppercase small mb-3">Quiet Hours</h6>
                            <div class="mb-3">
                                <div class="form-check form-switch">
                                    <input type="checkbox" class="form-check-input" id="prefQuietHours" ${this.preferences.quietHours.enabled ? 'checked' : ''}>
                                    <label class="form-check-label" for="prefQuietHours">Enable Quiet Hours</label>
                                </div>
                                <div class="row g-2 mt-1" id="quietHoursTimes" style="${this.preferences.quietHours.enabled ? '' : 'display:none'}">
                                    <div class="col-6">
                                        <label class="form-label small">From</label>
                                        <input type="time" class="form-control form-control-sm" id="prefQuietStart" value="${this.preferences.quietHours.start}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small">To</label>
                                        <input type="time" class="form-control form-control-sm" id="prefQuietEnd" value="${this.preferences.quietHours.end}">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary btn-sm" id="saveNotifPrefs">Save Preferences</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHtml);

        // Quiet hours toggle
        document.getElementById('prefQuietHours')?.addEventListener('change', (e) => {
            document.getElementById('quietHoursTimes').style.display = e.target.checked ? '' : 'none';
        });

        // Save
        document.getElementById('saveNotifPrefs')?.addEventListener('click', () => {
            this.preferences = {
                browser: document.getElementById('prefBrowser').checked,
                sound: document.getElementById('prefSound').checked,
                email: document.getElementById('prefEmail').checked,
                violations: document.getElementById('prefViolations').checked,
                payments: document.getElementById('prefPayments').checked,
                appeals: document.getElementById('prefAppeals').checked,
                system: document.getElementById('prefSystem').checked,
                quietHours: {
                    enabled: document.getElementById('prefQuietHours').checked,
                    start: document.getElementById('prefQuietStart').value,
                    end: document.getElementById('prefQuietEnd').value
                }
            };
            this.savePreferences();
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('notifPrefsModal'));
            modal?.hide();
            
            if (typeof Toast !== 'undefined') Toast.success('Preferences saved');
        });

        const modal = new bootstrap.Modal(document.getElementById('notifPrefsModal'));
        modal.show();
    }

    isInQuietHours() {
        if (!this.preferences.quietHours.enabled) return false;
        
        const now = new Date();
        const currentTime = now.getHours() * 60 + now.getMinutes();
        const [startH, startM] = this.preferences.quietHours.start.split(':').map(Number);
        const [endH, endM] = this.preferences.quietHours.end.split(':').map(Number);
        const startTime = startH * 60 + startM;
        const endTime = endH * 60 + endM;

        if (startTime > endTime) {
            // Overnight quiet hours
            return currentTime >= startTime || currentTime <= endTime;
        }
        return currentTime >= startTime && currentTime <= endTime;
    }

    shouldNotify(type) {
        if (this.isInQuietHours()) return false;
        return this.preferences[type] ?? true;
    }
}

// ─── Activity Timeline ───
class ActivityTimeline {
    constructor() {
        this.init();
    }

    init() {
        this.injectTimelineUI();
    }

    injectTimelineUI() {
        // Look for audit log pages or detail pages
        const auditPage = document.querySelector('[data-page="audit"], .audit-page');
        if (auditPage) return; // Already has timeline

        // Add timeline to detail views
        const detailCards = document.querySelectorAll('.card[data-entity-id]');
        detailCards.forEach(card => {
            const entityId = card.dataset.entityId;
            const entityType = card.dataset.entityType;
            if (entityId && entityType) {
                this.loadTimeline(card, entityType, entityId);
            }
        });
    }

    async loadTimeline(container, entityType, entityId) {
        try {
            const response = await fetch(`/modules/audit/api_timeline.php?type=${entityType}&id=${entityId}`);
            const data = await response.json();

            if (data.success && data.timeline?.length) {
                this.renderTimeline(container, data.timeline);
            }
        } catch (err) {
            console.warn('Failed to load timeline:', err);
        }
    }

    renderTimeline(container, events) {
        const timelineHtml = `
            <div class="activity-timeline mt-4">
                <h6 class="text-muted text-uppercase small mb-3">
                    <i class="bi bi-clock-history me-1"></i>Activity Timeline
                </h6>
                <div class="timeline-items">
                    ${events.map((event, i) => `
                        <div class="timeline-item ${i === 0 ? 'timeline-item-latest' : ''}">
                            <div class="timeline-dot ${this.getTimelineDotClass(event.action)}"></div>
                            <div class="timeline-content">
                                <div class="timeline-header">
                                    <strong>${this.escapeHtml(event.action)}</strong>
                                    <span class="timeline-time">${this.timeAgo(event.timestamp)}</span>
                                </div>
                                <div class="timeline-body">
                                    ${this.escapeHtml(event.description || '')}
                                    ${event.user ? `<br><small class="text-muted">by ${this.escapeHtml(event.user)}</small>` : ''}
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;

        container.insertAdjacentHTML('beforeend', timelineHtml);
    }

    getTimelineDotClass(action) {
        const classes = {
            'create': 'timeline-dot-success',
            'update': 'timeline-dot-primary',
            'delete': 'timeline-dot-danger',
            'payment': 'timeline-dot-success',
            'appeal': 'timeline-dot-warning',
            'login': 'timeline-dot-info'
        };

        for (const [key, cls] of Object.entries(classes)) {
            if (action.toLowerCase().includes(key)) return cls;
        }
        return 'timeline-dot-secondary';
    }

    timeAgo(timestamp) {
        const seconds = Math.floor((Date.now() - new Date(timestamp).getTime()) / 1000);
        
        if (seconds < 60) return 'just now';
        if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
        if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
        if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;
        return new Date(timestamp).toLocaleDateString();
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }
}

// ─── Initialize All Advanced Features ───
document.addEventListener('DOMContentLoaded', () => {
    // Initialize export manager
    window.Export = new ExportManager();

    // Initialize analytics
    window.Analytics = new AnalyticsManager();

    // Initialize bulk operations
    window.BulkOps = new BulkOperationsManager();

    // Initialize advanced search
    window.AdvancedSearch = new AdvancedSearchManager();

    // Initialize notification preferences
    window.NotifPrefs = new NotificationPreferences();

    // Initialize activity timeline
    window.Timeline = new ActivityTimeline();

    // Load dashboard analytics if on dashboard
    if (window.location.pathname.includes('dashboard')) {
        window.Analytics.loadDashboardAnalytics();
    }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        ExportManager,
        AnalyticsManager,
        BulkOperationsManager,
        AdvancedSearchManager,
        NotificationPreferences,
        ActivityTimeline
    };
}