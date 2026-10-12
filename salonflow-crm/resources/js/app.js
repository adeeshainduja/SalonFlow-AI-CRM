import Chart from 'chart.js/auto';

// Expose Chart globally for blade inline scripts if needed
window.Chart = Chart;

// Global Toast Notification Helper
window.showToast = function (message, type = 'success', duration = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg text-sm font-medium transition-all duration-300 transform translate-y-4 opacity-0 border`;

    let iconSvg = '';
    if (type === 'success') {
        toast.classList.add('bg-white', 'text-gray-900', 'border-emerald-200');
        iconSvg = `<svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`;
    } else if (type === 'warning') {
        toast.classList.add('bg-white', 'text-gray-900', 'border-amber-200');
        iconSvg = `<svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>`;
    } else if (type === 'error') {
        toast.classList.add('bg-white', 'text-gray-900', 'border-red-200');
        iconSvg = `<svg class="w-5 h-5 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>`;
    } else {
        toast.classList.add('bg-white', 'text-gray-900', 'border-blue-200');
        iconSvg = `<svg class="w-5 h-5 text-blue-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`;
    }

    toast.innerHTML = `
        ${iconSvg}
        <span class="flex-1">${message}</span>
        <button type="button" class="text-gray-400 hover:text-gray-600 focus:outline-none" onclick="this.parentElement.remove()">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    `;

    container.appendChild(toast);

    // Animate in
    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-4', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    });

    // Auto remove
    setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('translate-y-4', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, duration);
};

// Modal helpers
window.openModal = function (modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
};

window.closeModal = function (modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
};

// Sidebar Accordion Handler
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Toggle
    const mobileMenuBtn = document.getElementById('mobile-menu-toggle');
    const sidebar = document.getElementById('app-sidebar');
    const mobileBackdrop = document.getElementById('mobile-sidebar-backdrop');

    if (mobileMenuBtn && sidebar && mobileBackdrop) {
        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
            mobileBackdrop.classList.toggle('hidden');
        });

        mobileBackdrop.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            mobileBackdrop.classList.add('hidden');
        });
    }

    // 2. Sidebar Single-Open Accordion Logic
    const accordionHeaders = document.querySelectorAll('[data-sidebar-accordion]');
    accordionHeaders.forEach(header => {
        header.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = header.getAttribute('data-sidebar-accordion');
            const targetMenu = document.getElementById(targetId);
            const isCurrentlyOpen = targetMenu && !targetMenu.classList.contains('hidden');

            // Close all other accordions
            accordionHeaders.forEach(otherHeader => {
                const otherTargetId = otherHeader.getAttribute('data-sidebar-accordion');
                const otherMenu = document.getElementById(otherTargetId);
                const chevron = otherHeader.querySelector('[data-accordion-chevron]');

                if (otherMenu) {
                    otherMenu.classList.add('hidden');
                }
                if (chevron) {
                    chevron.classList.remove('rotate-90');
                }
            });

            // If it wasn't open, open this one
            if (!isCurrentlyOpen && targetMenu) {
                targetMenu.classList.remove('hidden');
                const chevron = header.querySelector('[data-accordion-chevron]');
                if (chevron) {
                    chevron.classList.add('rotate-90');
                }
            }
        });
    });

    // 3. Keep active link's accordion expanded on load
    const activeLink = document.querySelector('.sidebar-link-active');
    if (activeLink) {
        const parentAccordionMenu = activeLink.closest('[data-accordion-menu]');
        if (parentAccordionMenu) {
            parentAccordionMenu.classList.remove('hidden');
            const menuId = parentAccordionMenu.id;
            const correspondingHeader = document.querySelector(`[data-sidebar-accordion="${menuId}"]`);
            if (correspondingHeader) {
                const chevron = correspondingHeader.querySelector('[data-accordion-chevron]');
                if (chevron) {
                    chevron.classList.add('rotate-90');
                }
            }
        }
    }

    // 4. Global ESC key closes open modals
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-modal-container]:not(.hidden)').forEach(modal => {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            });
        }
    });

    // 5. Global Search Shortcut (Cmd+K / Ctrl+K)
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            window.openModal('global-search-modal');
        }
    });
});

// CSV Export Utility
window.exportTableToCSV = function (tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) {
        window.showToast('Table not found for export', 'error');
        return;
    }

    const rows = table.querySelectorAll('tr');
    const csv = [];
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = [];
        cols.forEach(col => {
            let text = col.innerText.replace(/"/g, '""').trim();
            // remove action button labels if needed
            rowData.push(`"${text}"`);
        });
        if (rowData.length > 0) {
            csv.push(rowData.join(','));
        }
    });

    const csvContent = "data:text/csv;charset=utf-8," + csv.join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    window.showToast(`Report downloaded: ${filename}`, 'success');
};
