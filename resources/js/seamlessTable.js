/**
 * Seamless Client-Side Table & List Engine for D'Aesthetic Clinic.
 * Provides instant 10-row/item pagination and multi-column sorting without full page reloads.
 * Supports both standard HTML tables (tbody > tr) and modern card lists ([data-seamless-container] > [data-seamless-item]).
 */
export default function seamlessTable(options = {}) {
    return {
        perPage: Number(options.perPage) || 10,
        currentPage: 1,
        sortBy: options.defaultSort || 'newest',
        searchQuery: options.defaultSearch || '',
        selectedStatus: options.defaultStatus || 'all',
        selectedCategory: options.defaultCategory || '',
        selectedTier: options.defaultTier || '',
        selectedPayment: options.defaultPayment || '',
        selectedDate: options.defaultDate || 'all',
        dateFrom: options.defaultDateFrom || '',
        dateTo: options.defaultDateTo || '',
        selectedMethod: options.defaultMethod || '',
        selectedCustomerType: options.defaultCustomerType || '',
        selectedSource: options.defaultSource || '',
        totalItems: 0,
        totalPages: 1,
        startItem: 0,
        endItem: 0,
        rows: [],
        filteredRows: [],

        init() {
            this.$nextTick(() => {
                this.scanRows();
                this.apply();
            });

            this.$watch('sortBy', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('searchQuery', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedStatus', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedCategory', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedTier', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedPayment', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedDate', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('dateFrom', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('dateTo', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedMethod', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedCustomerType', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('selectedSource', () => {
                this.currentPage = 1;
                this.apply();
            });

            this.$watch('currentPage', () => {
                this.updateVisibility();
            });
        },

        resetFilters() {
            this.searchQuery = '';
            this.selectedStatus = 'all';
            this.selectedCategory = '';
            this.selectedTier = '';
            this.selectedPayment = '';
            this.selectedDate = 'all';
            this.dateFrom = '';
            this.dateTo = '';
            this.selectedMethod = '';
            this.selectedCustomerType = '';
            this.selectedSource = '';
            this.sortBy = options.defaultSort || 'newest';
            this.currentPage = 1;
            this.apply();
        },

        getContainer() {
            return this.$el.querySelector('tbody') 
                || this.$el.querySelector('[data-seamless-container]') 
                || this.$el.querySelector('.seamless-container');
        },

        scanRows() {
            const container = this.getContainer();
            if (!container) {
                return;
            }

            const isTable = container.tagName.toLowerCase() === 'tbody';
            const itemSelector = isTable 
                ? 'tr:not([data-seamless-empty]):not([data-seamless-ignore])' 
                : '[data-seamless-item]:not([data-seamless-empty]):not([data-seamless-ignore]), .seamless-item:not([data-seamless-empty]):not([data-seamless-ignore])';

            const elements = Array.from(container.querySelectorAll(itemSelector));
            const parseDateValue = value => {
                if (!value) {
                    return 0;
                }

                const parsed = Number(value);
                if (!isNaN(parsed) && parsed > 0) {
                    return parsed > 1e11 ? parsed : parsed * 1000;
                }

                const parsedDate = Date.parse(value);
                return isNaN(parsedDate) ? 0 : parsedDate;
            };

            this.rows = elements.map((el, index) => {
                const sortName = el.dataset.sortName 
                    || el.querySelector('[data-sort-name]')?.textContent?.trim() 
                    || (isTable ? el.cells[0]?.textContent?.trim() : '') 
                    || '';
                
                const sortDate = el.dataset.sortDate || el.querySelector('[data-sort-date]')?.textContent?.trim() || '';
                const dateVal = parseDateValue(sortDate);
                const bookingDateVal = parseDateValue(el.dataset.sortBooking || sortDate);
                const treatmentDateVal = parseDateValue(el.dataset.sortTreatment || sortDate);

                const sortNum = parseFloat(el.dataset.sortNum || el.querySelector('[data-sort-num]')?.textContent?.replace(/[^0-9.-]+/g, '')) || 0;
                const sortStatus = (el.dataset.sortStatus || el.querySelector('[data-sort-status]')?.textContent?.trim() || '').toLowerCase();
                const filterCategory = (el.dataset.filterCategory || '').toLowerCase();
                const filterCategories = (el.dataset.filterCategories || el.dataset.filterCategory || '')
                    .toLowerCase()
                    .split(',')
                    .map(c => c.trim())
                    .filter(Boolean);
                const filterTier = (el.dataset.filterTier || '').toLowerCase();
                const filterStatus = (el.dataset.filterStatus || sortStatus).toLowerCase();
                const isFeatured = el.dataset.isFeatured === '1' || el.dataset.isFeatured === 'true';
                const isPromo = el.dataset.isPromo === '1' || el.dataset.isPromo === 'true';
                const filterPayment = (el.dataset.filterPayment || '').toLowerCase();
                const filterDate = (el.dataset.filterDate || '').toLowerCase();
                const filterDateIso = (el.dataset.filterDateIso || filterDate.split(' ').find(t => /^\d{4}-\d{2}-\d{2}$/.test(t)) || '').trim();
                const filterMethod = (el.dataset.filterMethod || '').toLowerCase();
                const filterCustomerType = (el.dataset.filterCustomerType || '').toLowerCase();
                const filterSource = (el.dataset.filterSource || '').toLowerCase();

                const searchIndex = (el.dataset.searchIndex || '').toLowerCase();
                const text = `${searchIndex} ${(el.textContent || '')}`.toLowerCase().replace(/\s+/g, ' ');

                return {
                    el,
                    index,
                    name: sortName,
                    dateVal,
                    bookingDateVal,
                    treatmentDateVal,
                    num: sortNum,
                    status: sortStatus,
                    filterStatus,
                    filterCategory,
                    filterCategories,
                    filterTier,
                    isFeatured,
                    isPromo,
                    filterPayment,
                    filterDate,
                    filterDateIso,
                    filterMethod,
                    filterCustomerType,
                    filterSource,
                    text,
                };
            });

            this.totalItems = this.rows.length;
            this.totalPages = Math.max(1, Math.ceil(this.totalItems / this.perPage));
        },

        apply() {
            const q = this.searchQuery.trim().toLowerCase();
            const statusFilter = this.selectedStatus.trim().toLowerCase();
            const catFilter = this.selectedCategory.trim().toLowerCase();
            const tierFilter = this.selectedTier.trim().toLowerCase();
            const paymentFilter = this.selectedPayment.trim().toLowerCase();
            const dateFilter = this.selectedDate.trim().toLowerCase();
            const methodFilter = this.selectedMethod.trim().toLowerCase();
            const customerTypeFilter = this.selectedCustomerType.trim().toLowerCase();
            const sourceFilter = this.selectedSource.trim().toLowerCase();

            let filtered = this.rows.filter(r => {
                if (q && !r.text.includes(q)) {
                    return false;
                }
                if (statusFilter && statusFilter !== 'all' && statusFilter !== 'semua') {
                    if (statusFilter === 'featured') {
                        if (!r.isFeatured) return false;
                    } else if (statusFilter === 'promo') {
                        if (!r.isPromo) return false;
                    } else if (statusFilter === 'active') {
                        if (r.status !== 'active') return false;
                    } else if (statusFilter === 'archived') {
                        if (r.status !== 'archived') return false;
                    } else if (statusFilter === 'draft') {
                        if (r.status !== 'draft') return false;
                    } else if (r.filterStatus !== statusFilter && r.status !== statusFilter && !r.filterStatus.split(' ').includes(statusFilter)) {
                        return false;
                    }
                }
                if (catFilter && catFilter !== 'all' && catFilter !== 'semua' && catFilter !== '') {
                    const matchDirect = r.filterCategory === catFilter || r.filterCategory.includes(catFilter);
                    const matchArray = r.filterCategories && r.filterCategories.includes(catFilter);
                    if (!matchDirect && !matchArray) {
                        return false;
                    }
                }
                if (tierFilter && tierFilter !== 'all' && tierFilter !== 'semua' && r.filterTier !== tierFilter) {
                    return false;
                }
                if (paymentFilter && paymentFilter !== 'all' && paymentFilter !== 'semua' && r.filterPayment !== paymentFilter) {
                    return false;
                }
                if (dateFilter && dateFilter !== 'all' && dateFilter !== 'semua') {
                    const toLocalIso = d => {
                        const y = d.getFullYear();
                        const m = String(d.getMonth() + 1).padStart(2, '0');
                        const day = String(d.getDate()).padStart(2, '0');
                        return `${y}-${m}-${day}`;
                    };
                    const now = new Date();
                    const todayIso = toLocalIso(now);
                    const rowIso = r.filterDateIso;

                    if (dateFilter === 'range') {
                        const from = (this.dateFrom || '').trim();
                        const to = (this.dateTo || '').trim();
                        if ((from || to) && (!rowIso || (from && rowIso < from) || (to && rowIso > to))) {
                            return false;
                        }
                    } else if (dateFilter === 'today') {
                        if (rowIso !== todayIso && !r.filterDate.split(' ').includes('today')) {
                            return false;
                        }
                    } else if (dateFilter === 'yesterday') {
                        const yest = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
                        const yestIso = toLocalIso(yest);
                        if (rowIso !== yestIso && !r.filterDate.split(' ').includes('yesterday')) {
                            return false;
                        }
                    } else if (dateFilter === 'tomorrow') {
                        const tom = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
                        const tomIso = toLocalIso(tom);
                        if (rowIso !== tomIso && !r.filterDate.split(' ').includes('tomorrow')) {
                            return false;
                        }
                    } else if (dateFilter === '7d') {
                        const start7 = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6);
                        const start7Iso = toLocalIso(start7);
                        if (!rowIso || rowIso < start7Iso || rowIso > todayIso) {
                            return false;
                        }
                    } else if (dateFilter === '30d') {
                        const start30 = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 29);
                        const start30Iso = toLocalIso(start30);
                        if (!rowIso || rowIso < start30Iso || rowIso > todayIso) {
                            return false;
                        }
                    } else if (dateFilter === 'month') {
                        const mStartIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`;
                        const mEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                        const mEndIso = toLocalIso(mEnd);
                        if (!rowIso || rowIso < mStartIso || rowIso > mEndIso) {
                            return false;
                        }
                    } else {
                        const isDirectMatch = r.filterDate === dateFilter || rowIso === dateFilter;
                        const isTokenMatch = r.filterDate.split(' ').includes(dateFilter);
                        if (!isDirectMatch && !isTokenMatch) {
                            return false;
                        }
                    }
                }
                if (this.dateFrom && dateFilter !== 'range') {
                    if (!r.filterDateIso || r.filterDateIso < this.dateFrom) return false;
                }
                if (this.dateTo && dateFilter !== 'range') {
                    if (!r.filterDateIso || r.filterDateIso > this.dateTo) return false;
                }
                if (methodFilter && methodFilter !== 'all' && methodFilter !== 'semua' && r.filterMethod !== methodFilter) {
                    return false;
                }
                if (customerTypeFilter && customerTypeFilter !== 'all' && customerTypeFilter !== 'semua' && r.filterCustomerType !== customerTypeFilter) {
                    return false;
                }
                if (sourceFilter && sourceFilter !== 'all' && sourceFilter !== 'semua' && r.filterSource !== sourceFilter) {
                    return false;
                }
                return true;
            });

            // Apply sorting
            if (this.sortBy && this.sortBy !== 'default') {
                filtered.sort((a, b) => {
                    switch (this.sortBy) {
                        case 'newest':
                        case 'date_desc':
                            if (b.dateVal !== a.dateVal && (b.dateVal || a.dateVal)) {
                                return b.dateVal - a.dateVal;
                            }
                            return b.index - a.index;

                        case 'oldest':
                        case 'date_asc':
                            if (b.dateVal !== a.dateVal && (b.dateVal || a.dateVal)) {
                                return a.dateVal - b.dateVal;
                            }
                            return a.index - b.index;

                        case 'booking_newest':
                            if (b.bookingDateVal !== a.bookingDateVal && (b.bookingDateVal || a.bookingDateVal)) {
                                return b.bookingDateVal - a.bookingDateVal;
                            }
                            return b.index - a.index;

                        case 'booking_oldest':
                            if (b.bookingDateVal !== a.bookingDateVal && (b.bookingDateVal || a.bookingDateVal)) {
                                return a.bookingDateVal - b.bookingDateVal;
                            }
                            return a.index - b.index;

                        case 'treatment_earliest':
                            if (b.treatmentDateVal !== a.treatmentDateVal && (b.treatmentDateVal || a.treatmentDateVal)) {
                                return a.treatmentDateVal - b.treatmentDateVal;
                            }
                            return a.index - b.index;

                        case 'treatment_latest':
                            if (b.treatmentDateVal !== a.treatmentDateVal && (b.treatmentDateVal || a.treatmentDateVal)) {
                                return b.treatmentDateVal - a.treatmentDateVal;
                            }
                            return b.index - a.index;

                        case 'name_asc':
                        case 'name':
                            return a.name.localeCompare(b.name, 'id', { numeric: true, sensitivity: 'base' });

                        case 'name_desc':
                            return b.name.localeCompare(a.name, 'id', { numeric: true, sensitivity: 'base' });

                        case 'num_desc':
                        case 'price_desc':
                        case 'points_desc':
                        case 'rating_desc':
                        case 'stock_desc':
                            return b.num - a.num;

                        case 'num_asc':
                        case 'price_asc':
                        case 'points_asc':
                        case 'rating_asc':
                        case 'stock_asc':
                            return a.num - b.num;

                        case 'status':
                        case 'status_asc':
                            return a.status.localeCompare(b.status, 'id');

                        default:
                            return 0;
                    }
                });
            }

            // Reorder in DOM
            const container = this.getContainer();
            if (container) {
                filtered.forEach(r => container.appendChild(r.el));
            }

            this.filteredRows = filtered;
            this.totalItems = filtered.length;
            this.totalPages = Math.max(1, Math.ceil(this.totalItems / this.perPage));

            if (this.currentPage > this.totalPages) {
                this.currentPage = this.totalPages;
            }
            if (this.currentPage < 1) {
                this.currentPage = 1;
            }

            this.updateVisibility();
        },

        updateVisibility() {
            if (!this.filteredRows) {
                this.filteredRows = this.rows;
            }

            const startIndex = (this.currentPage - 1) * this.perPage;
            const endIndex = startIndex + this.perPage;

            this.rows.forEach(r => {
                const isMatch = this.filteredRows.includes(r);
                if (!isMatch) {
                    r.el.style.display = 'none';
                    return;
                }

                const visibleIndex = this.filteredRows.indexOf(r);
                if (visibleIndex >= startIndex && visibleIndex < endIndex) {
                    r.el.style.display = '';
                } else {
                    r.el.style.display = 'none';
                }
            });

            this.startItem = this.totalItems === 0 ? 0 : startIndex + 1;
            this.endItem = Math.min(endIndex, this.totalItems);

            // Handle empty state row/card
            const container = this.getContainer();
            let emptyEl = container ? container.querySelector('[data-seamless-empty]') : null;
            if (this.totalItems === 0) {
                if (!emptyEl && container) {
                    const isTable = container.tagName.toLowerCase() === 'tbody';
                    emptyEl = document.createElement(isTable ? 'tr' : 'div');
                    emptyEl.setAttribute('data-seamless-empty', 'true');
                    if (isTable) {
                        emptyEl.innerHTML = `
                            <td colspan="100" class="py-12 px-4 text-center text-navy-500">
                                <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                                    <div class="w-10 h-10 rounded-2xl bg-ivory-100 flex items-center justify-center text-navy-400">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <p class="font-bold text-navy-900 text-sm">Tidak ada data ditemukan</p>
                                    <p class="text-xs text-navy-500">Tidak ada baris yang sesuai dengan pencarian atau filter yang dipilih.</p>
                                </div>
                            </td>
                        `;
                    } else {
                        emptyEl.className = 'py-12 px-4 text-center text-navy-500 bg-white rounded-2xl border border-ivory-200';
                        emptyEl.innerHTML = `
                            <div class="flex flex-col items-center justify-center gap-2 max-w-sm mx-auto">
                                <div class="w-10 h-10 rounded-2xl bg-ivory-100 flex items-center justify-center text-navy-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                </div>
                                <p class="font-bold text-navy-900 text-sm">Tidak ada data ditemukan</p>
                                <p class="text-xs text-navy-500">Tidak ada data yang sesuai dengan pencarian atau filter yang dipilih.</p>
                            </div>
                        `;
                    }
                    container.appendChild(emptyEl);
                }
                if (emptyEl) {
                    emptyEl.style.display = '';
                }
            } else if (emptyEl) {
                emptyEl.style.display = 'none';
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.scrollToTop();
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.scrollToTop();
            }
        },

        goToPage(p) {
            if (p >= 1 && p <= this.totalPages) {
                this.currentPage = p;
                this.scrollToTop();
            }
        },

        scrollToTop() {
            const rect = this.$el.getBoundingClientRect();
            if (rect.top < 0) {
                this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        get pageNumbers() {
            const pages = [];
            const maxVisible = 5;
            let start = Math.max(1, this.currentPage - 2);
            let end = Math.min(this.totalPages, start + maxVisible - 1);
            if (end - start + 1 < maxVisible) {
                start = Math.max(1, end - maxVisible + 1);
            }
            for (let i = start; i <= end; i++) {
                pages.push(i);
            }
            return pages;
        }
    };
}
