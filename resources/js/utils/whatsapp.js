/**
 * Normaliza un número telefónico mexicano para abrir chat directo en WhatsApp.
 */
export function buildWhatsappUrl(phone, prefillText = '') {
    const digits = String(phone || '').replace(/\D+/g, '');
    if (digits.length < 10) return null;

    const normalized = digits.length === 10 ? `52${digits}` : digits;
    const base = `https://wa.me/${normalized}`;
    if (!prefillText) return base;
    return `${base}?text=${encodeURIComponent(prefillText)}`;
}
