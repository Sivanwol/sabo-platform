/**
 * Build a WhatsApp deep link from an IL phone display string.
 * Accepts local (03-… / 05x-…) or already-international numbers.
 */
export function toWhatsAppUrl(phone: string | null | undefined): string | null {
    let digits = (phone ?? '').replace(/\D+/g, '');

    if (digits === '') {
        return null;
    }

    if (digits.startsWith('00')) {
        digits = digits.slice(2);
    }

    if (digits.startsWith('0')) {
        digits = `972${digits.slice(1)}`;
    } else if (!digits.startsWith('972')) {
        digits = `972${digits}`;
    }

    return `https://wa.me/${digits}`;
}
