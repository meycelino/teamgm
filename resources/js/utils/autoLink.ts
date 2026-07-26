/**
 * Convert plain text with URLs into HTML where URLs are clickable links.
 * Safe against XSS — only URL patterns are converted; the rest is escaped.
 */
export function autoLink(text: string | null | undefined): string {
    if (!text) return '';

    const escaped = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    return escaped.replace(
        /(https?:\/\/[^\s<>"']+)/g,
        '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-teal-600 hover:underline break-all">$1</a>',
    );
}

/** Convert newlines to <br> and auto-link URLs */
export function autoLinkNl(text: string | null | undefined): string {
    if (!text) return '';
    return autoLink(text).replace(/\n/g, '<br>');
}
