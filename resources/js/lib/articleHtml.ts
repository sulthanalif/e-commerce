import DOMPurify from 'dompurify';

/**
 * Bersihkan HTML dari editor dan bungkus tiap tabel dengan .jp-table-scroll.
 * Pembungkus yang bergeser ke samping, sehingga tabel tetap display: table dan mengisi lebar kolom.
 */
export function articleHtml(html: string): string {
    const container = document.createElement('div');
    container.append(DOMPurify.sanitize(html, { RETURN_DOM_FRAGMENT: true }));
    container.querySelectorAll('table').forEach((table) => {
        const wrapper = document.createElement('div');
        wrapper.className = 'jp-table-scroll';
        table.replaceWith(wrapper);
        wrapper.append(table);
    });
    return container.innerHTML;
}
