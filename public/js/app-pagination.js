/**
 * Shared HTML escape utility to prevent DOM XSS when rendering dynamic data.
 */
window.escHtml = window.escHtml || function (str) {
    return String(str ?? '').replace(/[&<>"']/g, function (m) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[m];
    });
};

/**
 * Shared CSV formula-injection sanitizer and cell formatter (CWE-1236).
 */
window.sanitizeCsvCell = window.sanitizeCsvCell || function (val) {
    if (val === null || val === undefined) {
        return '';
    }
    if (typeof val === 'number' || typeof val === 'boolean') {
        return String(val);
    }
    const str = String(val);
    if (str === '' || /^-\d+(?:\.\d+)?%?$/.test(str)) {
        return str;
    }
    if (/^(?:[\t\r]|[\x20]*[=+\-@])/.test(str)) {
        return "'" + str;
    }
    return str;
};

window.csvCell = window.csvCell || function (val, delimiter = ';', forceQuote = false) {
    let text = window.sanitizeCsvCell(val).replace(/"/g, '""');
    if (forceQuote || text.includes(delimiter) || text.includes('"') || text.includes('\n') || text.includes('\r')) {
        return `"${text}"`;
    }
    return text;
};

/**
 * Shared client-side pagination renderer matching Soft Rounded Floating Pills.
 */
window.AppPagination = {
    chevronLeft: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="pg-chevron-icon" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>',
    chevronRight: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="pg-chevron-icon" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',

    renderItemsFromRange(currentPage, lastPage, options = {}) {
        const windowSize = Number(options.windowSize ?? 2);

        let items = '';
        items += currentPage > 1
            ? `<li class="page-item"><a class="page-link" href="#" data-page="${currentPage - 1}" aria-label="Sebelumnya" title="Sebelumnya">${this.chevronLeft}</a></li>`
            : `<li class="page-item disabled" aria-disabled="true"><span class="page-link">${this.chevronLeft}</span></li>`;

        const start = Math.max(1, currentPage - windowSize);
        const end = Math.min(lastPage, currentPage + windowSize);

        if (start > 1) {
            items += '<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>';
            if (start > 2) {
                items += '<li class="page-item disabled"><span class="page-link pg-ellipsis">&hellip;</span></li>';
            }
        }

        for (let i = start; i <= end; i++) {
            items += i === currentPage
                ? `<li class="page-item active" aria-current="page"><span class="page-link">${i}</span></li>`
                : `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
        }

        if (end < lastPage) {
            if (end < lastPage - 1) {
                items += '<li class="page-item disabled"><span class="page-link pg-ellipsis">&hellip;</span></li>';
            }
            items += `<li class="page-item"><a class="page-link" href="#" data-page="${lastPage}">${lastPage}</a></li>`;
        }

        items += currentPage < lastPage
            ? `<li class="page-item"><a class="page-link" href="#" data-page="${currentPage + 1}" aria-label="Selanjutnya" title="Selanjutnya">${this.chevronRight}</a></li>`
            : `<li class="page-item disabled" aria-disabled="true"><span class="page-link">${this.chevronRight}</span></li>`;

        return items;
    },

    renderFromRange(currentPage, lastPage, options = {}) {
        const sizeClass = options.size ? `pagination-${options.size}` : 'pagination-sm';
        const justifyClass = options.justify ? `justify-content-${options.justify}` : 'justify-content-center';
        const ulId = options.id ? ` id="${options.id}"` : '';
        const wrapNav = options.wrapNav !== false;
        const items = this.renderItemsFromRange(currentPage, lastPage, options);

        const ul = `<ul class="pagination ${sizeClass} ${justifyClass} mb-0"${ulId}>${items}</ul>`;
        return wrapNav ? `<nav aria-label="Navigasi halaman">${ul}</nav>` : ul;
    },

    renderCompactStatus(paginator, options = {}) {
        const sizeClass = options.size ? `pagination-${options.size}` : 'pagination-sm';
        const justifyClass = options.justify ? `justify-content-${options.justify}` : 'justify-content-center';

        let items = '';
        items += paginator.prev_page_url
            ? `<li class="page-item"><a class="page-link" href="${window.escHtml(paginator.prev_page_url)}" aria-label="Sebelumnya" title="Sebelumnya">${this.chevronLeft}</a></li>`
            : `<li class="page-item disabled" aria-disabled="true"><span class="page-link">${this.chevronLeft}</span></li>`;

        items += `<li class="page-item pg-status disabled"><span class="page-link">Hal ${window.escHtml(paginator.current_page)} / ${window.escHtml(paginator.last_page)}</span></li>`;

        items += paginator.next_page_url
            ? `<li class="page-item"><a class="page-link" href="${window.escHtml(paginator.next_page_url)}" aria-label="Selanjutnya" title="Selanjutnya">${this.chevronRight}</a></li>`
            : `<li class="page-item disabled" aria-disabled="true"><span class="page-link">${this.chevronRight}</span></li>`;

        return `<nav aria-label="Navigasi halaman"><ul class="pagination ${sizeClass} ${justifyClass} mb-0">${items}</ul></nav>`;
    },

    renderLaravelLinks(links, options = {}) {
        const sizeClass = options.size ? `pagination-${options.size}` : 'pagination-sm';
        const justifyClass = options.justify ? `justify-content-${options.justify}` : 'justify-content-center';

        let items = '';
        if (Array.isArray(links)) {
            links.forEach((link) => {
                const rawLabel = String(link.label ?? '');
                const isPrev = rawLabel.includes('Previous') || rawLabel.includes('Sebelumnya') || rawLabel.includes('&laquo;');
                const isNext = rawLabel.includes('Next') || rawLabel.includes('Selanjutnya') || rawLabel.includes('&raquo;');

                if (rawLabel === '...') {
                    items += '<li class="page-item disabled"><span class="page-link pg-ellipsis">&hellip;</span></li>';
                    return;
                }

                const content = isPrev ? this.chevronLeft : (isNext ? this.chevronRight : window.escHtml(rawLabel));
                const ariaAttr = isPrev ? ' aria-label="Sebelumnya" title="Sebelumnya"' : (isNext ? ' aria-label="Selanjutnya" title="Selanjutnya"' : '');

                if (link.active) {
                    items += `<li class="page-item active" aria-current="page"><span class="page-link">${content}</span></li>`;
                } else if (link.url) {
                    items += `<li class="page-item"><a class="page-link" href="${window.escHtml(link.url)}"${ariaAttr}>${content}</a></li>`;
                } else {
                    items += `<li class="page-item disabled" aria-disabled="true"><span class="page-link"${ariaAttr}>${content}</span></li>`;
                }
            });
        }

        return `<nav aria-label="Navigasi halaman"><ul class="pagination ${sizeClass} ${justifyClass} mb-0">${items}</ul></nav>`;
    }
};
