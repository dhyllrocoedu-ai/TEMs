/**
 * TEM DataTable - Reusable data table with sorting, filtering, and pagination
 * 
 * Usage:
 *   const table = new TEMDataTable('#myTable', {
 *     searchable: true,
 *     sortable: true,
 *     perPage: 10,
 *     perPageOptions: [5, 10, 25, 50, 100],
 *     pagination: true,
 *     serverSide: false,
 *     ajax: null, // URL for server-side data
 *     columns: [], // Column definitions
 *     onRowClick: null,
 *     emptyMessage: 'No records found',
 *     labels: {
 *       search: 'Search records...',
 *       perPage: 'Show {count} entries',
 *       info: 'Showing {from} to {to} of {total} entries',
 *       prev: 'Previous',
 *       next: 'Next'
 *     }
 *   });
 * 
 * Methods:
 *   table.reload() - Reload data (server-side)
 *   table.destroy() - Destroy the table instance
 *   table.getData() - Get current data
 *   table.getSelectedRows() - Get selected row data
 *   table.exportCSV() - Export data to CSV
 *   table.exportExcel() - Export data to Excel
 */

class TEMDataTable {
    constructor(selector, options = {}) {
        this.selector = selector;
        this.element = document.querySelector(selector);
        
        if (!this.element) {
            console.error(`TEMDataTable: Element "${selector}" not found`);
            return;
        }

        // Default options
        this.options = {
            searchable: true,
            sortable: true,
            perPage: 10,
            perPageOptions: [5, 10, 25, 50, 100],
            pagination: true,
            serverSide: false,
            ajax: null,
            columns: [],
            data: [],
            onRowClick: null,
            selectable: false,
            emptyMessage: 'No records found',
            loadingMessage: 'Loading...',
            labels: {
                search: 'Search records...',
                perPage: 'Show entries',
                info: 'Showing {from} to {to} of {total} entries',
                prev: '<i class="bi bi-chevron-left"></i>',
                next: '<i class="bi bi-chevron-right"></i>',
                first: '<i class="bi bi-chevron-double-left"></i>',
                last: '<i class="bi bi-chevron-double-right"></i>',
                noResults: 'No matching records found',
                export: 'Export'
            },
            classes: {
                wrapper: 'tem-datatable-wrapper',
                toolbar: 'tem-datatable-toolbar',
                search: 'tem-datatable-search form-control',
                perPage: 'tem-datatable-perpage form-select',
                info: 'tem-datatable-info text-muted small',
                pagination: 'tem-datatable-pagination pagination pagination-sm',
                table: 'tem-datatable table table-hover align-middle',
                thead: 'tem-datatable-head',
                tbody: 'tem-datatable-body',
                row: 'tem-datatable-row',
                cell: 'tem-datatable-cell',
                sortable: 'tem-datatable-sortable',
                sortAsc: 'sort-asc',
                sortDesc: 'sort-desc',
                selected: 'selected',
                loading: 'tem-datatable-loading',
                empty: 'tem-datatable-empty'
            }
        };

        // Merge options
        this.options = { ...this.options, ...options };
        this.options.labels = { ...this.options.labels, ...options.labels };
        this.options.classes = { ...this.options.classes, ...options.classes };

        // State
        this.currentPage = 1;
        this.sortColumn = null;
        this.sortDirection = 'asc';
        this.searchTerm = '';
        this.filteredData = [];
        this.originalData = [];
        this.selectedRows = new Set();
        this.isLoading = false;

        // Initialize
        this.init();
    }

    init() {
        // Store original data
        if (this.options.data && this.options.data.length > 0) {
            this.originalData = [...this.options.data];
            this.filteredData = [...this.originalData];
        } else if (!this.options.serverSide) {
            // Extract data from existing HTML table
            this.extractTableData();
        }

        // Build wrapper
        this.buildWrapper();
        
        // Build toolbar
        if (this.options.searchable || this.options.perPageOptions.length > 0) {
            this.buildToolbar();
        }

        // Add sorting
        if (this.options.sortable) {
            this.initSorting();
        }

        // Add pagination
        if (this.options.pagination) {
            this.buildPagination();
        }

        // Add row click handler
        if (this.options.onRowClick) {
            this.initRowClick();
        }

        // Add selection
        if (this.options.selectable) {
            this.initSelection();
        }

        // Load server-side data
        if (this.options.serverSide && this.options.ajax) {
            this.loadServerData();
        } else {
            this.render();
        }

        // Keyboard shortcuts
        this.initKeyboardShortcuts();
    }

    extractTableData() {
        const rows = this.element.querySelectorAll('tbody tr');
        const headers = this.element.querySelectorAll('thead th');
        
        this.options.columns = Array.from(headers).map((th, i) => ({
            index: i,
            title: th.textContent.trim(),
            sortable: !th.classList.contains('no-sort'),
            searchable: !th.classList.contains('no-search')
        }));

        this.originalData = Array.from(rows).map(row => {
            const cells = row.querySelectorAll('td');
            const data = {};
            cells.forEach((cell, i) => {
                data[i] = cell.textContent.trim();
                data[`html_${i}`] = cell.innerHTML;
            });
            data._row = row;
            data._id = row.dataset.id || Math.random().toString(36).substr(2, 9);
            return data;
        });

        this.filteredData = [...this.originalData];
    }

    buildWrapper() {
        // Create wrapper structure
        this.wrapper = document.createElement('div');
        this.wrapper.className = this.options.classes.wrapper;

        this.toolbarContainer = document.createElement('div');
        this.toolbarContainer.className = this.options.classes.toolbar;

        this.tableContainer = document.createElement('div');
        this.tableContainer.className = 'table-responsive';

        this.paginationContainer = document.createElement('div');
        this.paginationContainer.className = 'd-flex justify-content-between align-items-center mt-3 flex-wrap gap-2';

        // Insert wrapper before table
        this.element.parentNode.insertBefore(this.wrapper, this.element);
        
        // Move table into wrapper
        this.wrapper.appendChild(this.toolbarContainer);
        this.wrapper.appendChild(this.tableContainer);
        this.tableContainer.appendChild(this.element);
        this.wrapper.appendChild(this.paginationContainer);

        // Add classes to table
        this.element.classList.add(this.options.classes.table);
        
        // Ensure thead has proper structure
        const thead = this.element.querySelector('thead');
        if (thead) {
            thead.classList.add(this.options.classes.thead);
        }
        
        const tbody = this.element.querySelector('tbody');
        if (tbody) {
            tbody.classList.add(this.options.classes.tbody);
        }
    }

    buildToolbar() {
        const toolbar = document.createElement('div');
        toolbar.className = 'd-flex justify-content-between align-items-center mb-3 flex-wrap gap-2';

        // Per page selector
        if (this.options.perPageOptions.length > 0) {
            const perPageGroup = document.createElement('div');
            perPageGroup.className = 'd-flex align-items-center gap-2';

            const perPageLabel = document.createElement('span');
            perPageLabel.className = 'text-muted small';
            perPageLabel.textContent = this.options.labels.perPage;

            const perPageSelect = document.createElement('select');
            perPageSelect.className = this.options.classes.perPage;
            perPageSelect.style.width = 'auto';
            
            this.options.perPageOptions.forEach(num => {
                const option = document.createElement('option');
                option.value = num;
                option.textContent = num;
                if (num === this.options.perPage) option.selected = true;
                perPageSelect.appendChild(option);
            });

            perPageSelect.addEventListener('change', (e) => {
                this.options.perPage = parseInt(e.target.value);
                this.currentPage = 1;
                this.render();
            });

            perPageGroup.appendChild(perPageLabel);
            perPageGroup.appendChild(perPageSelect);
            toolbar.appendChild(perPageGroup);
        }

        // Search input
        if (this.options.searchable) {
            const searchGroup = document.createElement('div');
            searchGroup.className = 'position-relative';

            const searchIcon = document.createElement('i');
            searchIcon.className = 'bi bi-search position-absolute';
            searchIcon.style.cssText = 'left: 12px; top: 50%; transform: translateY(-50%); color: #6c757d;';

            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.className = this.options.classes.search;
            searchInput.placeholder = this.options.labels.search;
            searchInput.style.paddingLeft = '36px';

            // Debounced search
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.searchTerm = e.target.value;
                    this.currentPage = 1;
                    this.filterAndRender();
                }, 300);
            });

            searchGroup.appendChild(searchIcon);
            searchGroup.appendChild(searchInput);
            toolbar.appendChild(searchGroup);
        }

        this.toolbarContainer.appendChild(toolbar);
    }

    initSorting() {
        const headers = this.element.querySelectorAll('thead th');
        
        headers.forEach((th, index) => {
            if (th.classList.contains('no-sort')) return;

            th.classList.add(this.options.classes.sortable);
            th.style.cursor = 'pointer';
            th.style.userSelect = 'none';

            // Add sort icon
            const icon = document.createElement('i');
            icon.className = 'bi bi-arrow-down-up ms-1 opacity-50';
            icon.style.fontSize = '0.75rem';
            th.appendChild(icon);

            th.addEventListener('click', () => {
                // Update sort direction
                if (this.sortColumn === index) {
                    this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sortColumn = index;
                    this.sortDirection = 'asc';
                }

                // Update icons
                headers.forEach((h, i) => {
                    const ic = h.querySelector('i.bi');
                    if (ic) {
                        if (i === index) {
                            ic.className = `bi bi-arrow-${this.sortDirection === 'asc' ? 'up' : 'down'} ms-1`;
                            ic.style.opacity = '1';
                        } else {
                            ic.className = 'bi bi-arrow-down-up ms-1 opacity-50';
                        }
                    }
                });

                this.sortAndRender();
            });
        });
    }

    buildPagination() {
        this.updatePagination();
    }

    updatePagination() {
        this.paginationContainer.innerHTML = '';

        const totalPages = Math.ceil(this.filteredData.length / this.options.perPage);
        
        if (totalPages <= 1) return;

        // Info text
        const from = (this.currentPage - 1) * this.options.perPage + 1;
        const to = Math.min(this.currentPage * this.options.perPage, this.filteredData.length);
        const info = this.options.labels.info
            .replace('{from}', from)
            .replace('{to}', to)
            .replace('{total}', this.filteredData.length);

        const infoEl = document.createElement('div');
        infoEl.className = this.options.classes.info;
        infoEl.innerHTML = info;

        // Pagination controls
        const pagination = document.createElement('ul');
        pagination.className = this.options.classes.pagination;

        // First button
        const firstBtn = this.createPaginationButton(this.options.labels.first, () => {
            this.currentPage = 1;
            this.render();
        }, this.currentPage === 1);
        pagination.appendChild(firstBtn);

        // Previous button
        const prevBtn = this.createPaginationButton(this.options.labels.prev, () => {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.render();
            }
        }, this.currentPage === 1);
        pagination.appendChild(prevBtn);

        // Page numbers
        const maxVisible = 5;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxVisible / 2));
        let endPage = Math.min(totalPages, startPage + maxVisible - 1);
        
        if (endPage - startPage < maxVisible - 1) {
            startPage = Math.max(1, endPage - maxVisible + 1);
        }

        for (let i = startPage; i <= endPage; i++) {
            const btn = this.createPaginationButton(i, () => {
                this.currentPage = i;
                this.render();
            }, false, i === this.currentPage);
            pagination.appendChild(btn);
        }

        // Next button
        const nextBtn = this.createPaginationButton(this.options.labels.next, () => {
            if (this.currentPage < totalPages) {
                this.currentPage++;
                this.render();
            }
        }, this.currentPage === totalPages);
        pagination.appendChild(nextBtn);

        // Last button
        const lastBtn = this.createPaginationButton(this.options.labels.last, () => {
            this.currentPage = totalPages;
            this.render();
        }, this.currentPage === totalPages);
        pagination.appendChild(lastBtn);

        this.paginationContainer.appendChild(infoEl);
        this.paginationContainer.appendChild(pagination);
    }

    createPaginationButton(content, onClick, disabled = false, active = false) {
        const li = document.createElement('li');
        li.className = 'page-item';
        if (disabled) li.classList.add('disabled');
        if (active) li.classList.add('active');

        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.innerHTML = content;
        a.addEventListener('click', (e) => {
            e.preventDefault();
            if (!disabled) onClick();
        });

        li.appendChild(a);
        return li;
    }

    filterAndRender() {
        if (this.options.serverSide) {
            this.loadServerData();
            return;
        }

        const term = this.searchTerm.toLowerCase().trim();
        
        if (!term) {
            this.filteredData = [...this.originalData];
        } else {
            this.filteredData = this.originalData.filter(row => {
                return Object.keys(row).some(key => {
                    if (key.startsWith('_') || key.startsWith('html_')) return false;
                    return String(row[key]).toLowerCase().includes(term);
                });
            });
        }

        if (this.sortColumn !== null) {
            this.sortData();
        }

        this.render();
    }

    sortAndRender() {
        if (this.options.serverSide) {
            this.loadServerData();
            return;
        }

        this.sortData();
        this.render();
    }

    sortData() {
        const col = this.sortColumn;
        const dir = this.sortDirection === 'asc' ? 1 : -1;

        this.filteredData.sort((a, b) => {
            let valA = a[col];
            let valB = b[col];

            // Handle null/undefined
            if (valA == null) valA = '';
            if (valB == null) valB = '';

            // Try numeric comparison
            const numA = parseFloat(String(valA).replace(/[^0-9.-]/g, ''));
            const numB = parseFloat(String(valB).replace(/[^0-9.-]/g, ''));

            if (!isNaN(numA) && !isNaN(numB)) {
                return (numA - numB) * dir;
            }

            // String comparison
            return String(valA).localeCompare(String(valB)) * dir;
        });
    }

    render() {
        const tbody = this.element.querySelector('tbody');
        if (!tbody) return;

        // Show loading state
        if (this.isLoading) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="${this.element.querySelectorAll('thead th').length}" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                        ${this.options.loadingMessage}
                    </td>
                </tr>`;
            return;
        }

        // Calculate pagination
        const start = (this.currentPage - 1) * this.options.perPage;
        const end = start + this.options.perPage;
        const pageData = this.filteredData.slice(start, end);

        // Empty state
        if (pageData.length === 0) {
            const message = this.searchTerm ? this.options.labels.noResults : this.options.emptyMessage;
            tbody.innerHTML = `
                <tr>
                    <td colspan="${this.element.querySelectorAll('thead th').length}" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                        ${message}
                    </td>
                </tr>`;
            this.updatePagination();
            return;
        }

        // Render rows
        tbody.innerHTML = '';
        pageData.forEach((rowData, index) => {
            const tr = rowData._row ? rowData._row.cloneNode(true) : this.createRow(rowData);
            
            tr.classList.add(this.options.classes.row);
            tr.dataset.index = start + index;
            
            if (this.selectedRows.has(rowData._id)) {
                tr.classList.add(this.options.classes.selected);
            }

            tbody.appendChild(tr);
        });

        // Update pagination
        this.updatePagination();

        // Trigger render event
        this.element.dispatchEvent(new CustomEvent('temdatatable:rendered', {
            detail: { data: pageData, page: this.currentPage }
        }));
    }

    createRow(rowData) {
        const tr = document.createElement('tr');
        
        this.options.columns.forEach((col, i) => {
            const td = document.createElement('td');
            td.className = this.options.classes.cell;
            td.innerHTML = rowData[`html_${i}`] || rowData[i] || '';
            tr.appendChild(td);
        });

        return tr;
    }

    initRowClick() {
        this.element.querySelector('tbody').addEventListener('click', (e) => {
            const row = e.target.closest('tr');
            if (!row) return;

            const index = parseInt(row.dataset.index);
            const rowData = this.filteredData[index];
            
            if (rowData) {
                this.options.onRowClick(rowData, row, e);
            }
        });
    }

    initSelection() {
        // Add checkbox column
        const thead = this.element.querySelector('thead tr');
        if (thead) {
            const th = document.createElement('th');
            th.style.width = '40px';
            th.innerHTML = '<input type="checkbox" class="form-check-input tem-datatable-select-all">';
            thead.insertBefore(th, thead.firstChild);

            th.querySelector('input').addEventListener('change', (e) => {
                const checked = e.target.checked;
                const tbody = this.element.querySelector('tbody');
                tbody.querySelectorAll('tr').forEach(row => {
                    const index = parseInt(row.dataset.index);
                    const rowData = this.filteredData[index];
                    if (rowData) {
                        if (checked) {
                            this.selectedRows.add(rowData._id);
                            row.classList.add(this.options.classes.selected);
                        } else {
                            this.selectedRows.delete(rowData._id);
                            row.classList.remove(this.options.classes.selected);
                        }
                    }
                });
                row.querySelector('input[type="checkbox"]').checked = checked;
            });
        }

        // Row click for selection
        this.element.querySelector('tbody').addEventListener('click', (e) => {
            const row = e.target.closest('tr');
            if (!row || e.target.tagName === 'A' || e.target.tagName === 'BUTTON') return;

            const index = parseInt(row.dataset.index);
            const rowData = this.filteredData[index];
            
            if (rowData) {
                const checkbox = row.querySelector('input[type="checkbox"]');
                if (this.selectedRows.has(rowData._id)) {
                    this.selectedRows.delete(rowData._id);
                    row.classList.remove(this.options.classes.selected);
                    if (checkbox) checkbox.checked = false;
                } else {
                    this.selectedRows.add(rowData._id);
                    row.classList.add(this.options.classes.selected);
                    if (checkbox) checkbox.checked = true;
                }
            }
        });
    }

    initKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                const searchInput = this.toolbarContainer.querySelector('input[type="text"]');
                if (searchInput) {
                    e.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            }

            // Arrow keys for pagination
            if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
                if (e.key === 'ArrowLeft' && this.currentPage > 1) {
                    this.currentPage--;
                    this.render();
                } else if (e.key === 'ArrowRight') {
                    const totalPages = Math.ceil(this.filteredData.length / this.options.perPage);
                    if (this.currentPage < totalPages) {
                        this.currentPage++;
                        this.render();
                    }
                }
            }
        });
    }

    async loadServerData() {
        if (!this.options.ajax) return;

        this.isLoading = true;
        this.render();

        try {
            const params = new URLSearchParams({
                page: this.currentPage,
                per_page: this.options.perPage,
                search: this.searchTerm,
                sort: this.sortColumn,
                direction: this.sortDirection
            });

            const response = await fetch(`${this.options.ajax}?${params}`);
            const result = await response.json();

            if (result.success) {
                this.filteredData = result.data || [];
                this.options.perPage = result.per_page || this.options.perPage;
                this.render();
            } else {
                throw new Error(result.message || 'Failed to load data');
            }
        } catch (error) {
            console.error('TEMDataTable: Server error', error);
            if (typeof Toast !== 'undefined') {
                Toast.error('Failed to load table data');
            }
        } finally {
            this.isLoading = false;
        }
    }

    // Public methods
    reload() {
        if (this.options.serverSide) {
            this.loadServerData();
        } else {
            this.currentPage = 1;
            this.searchTerm = '';
            this.filteredData = [...this.originalData];
            this.render();
        }
    }

    destroy() {
        // Remove wrapper and restore table
        if (this.wrapper) {
            this.wrapper.parentNode.insertBefore(this.element, this.wrapper);
            this.wrapper.remove();
        }
    }

    getData() {
        return this.filteredData;
    }

    getOriginalData() {
        return this.originalData;
    }

    getSelectedRows() {
        return this.filteredData.filter(row => this.selectedRows.has(row._id));
    }

    clearSelection() {
        this.selectedRows.clear();
        this.element.querySelectorAll('tr.selected').forEach(row => {
            row.classList.remove(this.options.classes.selected);
        });
    }

    search(term) {
        this.searchTerm = term;
        this.currentPage = 1;
        this.filterAndRender();
    }

    goToPage(page) {
        const totalPages = Math.ceil(this.filteredData.length / this.options.perPage);
        if (page >= 1 && page <= totalPages) {
            this.currentPage = page;
            this.render();
        }
    }

    exportCSV(filename = 'export.csv') {
        const headers = this.options.columns.map(col => col.title);
        const rows = this.filteredData.map(row => 
            this.options.columns.map(col => {
                let val = row[col.index] || '';
                // Escape CSV values
                if (String(val).includes(',') || String(val).includes('"') || String(val).includes('\n')) {
                    val = '"' + String(val).replace(/"/g, '""') + '"';
                }
                return val;
            })
        );

        const csv = [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        URL.revokeObjectURL(url);

        if (typeof Toast !== 'undefined') {
            Toast.success('CSV exported successfully');
        }
    }

    updateData(newData) {
        this.originalData = [...newData];
        this.filteredData = [...newData];
        this.currentPage = 1;
        this.render();
    }
}

// Auto-initialize tables with data-tem-datatable attribute
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-tem-datatable]').forEach(table => {
        const options = {};
        
        // Parse data attributes
        if (table.dataset.perPage) options.perPage = parseInt(table.dataset.perPage);
        if (table.dataset.searchable === 'false') options.searchable = false;
        if (table.dataset.sortable === 'false') options.sortable = false;
        if (table.dataset.pagination === 'false') options.pagination = false;
        if (table.dataset.selectable === 'true') options.selectable = true;
        if (table.dataset.emptyMessage) options.emptyMessage = table.dataset.emptyMessage;

        new TEMDataTable(`#${table.id}`, options);
    });
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = TEMDataTable;
}