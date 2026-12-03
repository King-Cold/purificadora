export const MAX_SELF_SERVICE_BOTTLES = 10;

const BLOCKED_PHONE_SEQUENCES = [
    '0123456789',
    '1234567890',
    '9876543210',
    '0987654321',
];

const DISPOSABLE_EMAIL_DOMAINS = [
    'mailinator.com',
    'yopmail.com',
    'tempmail.com',
    'temp-mail.org',
    '10minutemail.com',
    'guerrillamail.com',
    'trashmail.com',
    'sharklasers.com',
    'getnada.com',
    'dispostable.com',
    'fakeinbox.com',
];

const EASY_PASSWORDS = [
    'password',
    'contrasena',
    'contraseña',
    'clave',
    'acceso',
    'usuario',
    'cliente',
    'admin',
    'administrador',
    'qwerty',
    'qwertyui',
    'qwertyuiop',
    'asdf',
    'asdfgh',
    'asdfghjk',
    'zxcvbn',
    'abcdef',
    'abcdefg',
    'abcdefgh',
    'letmein',
    'welcome',
    'bienvenido',
    'puritronic',
    'purificadora',
    'garrafon',
    'botellon',
    'agua',
    'aguapura',
    'hocaba',
    'yucatan',
    'mexico',
];

const SEQUENTIAL_FRAGMENTS = [
    '0123', '1234', '2345', '3456', '4567', '5678', '6789',
    '9876', '8765', '7654', '6543', '5432', '4321', '3210',
    'abcd', 'bcde', 'cdef', 'defg', 'efgh', 'fghi', 'ghij',
    'qwer', 'wert', 'erty', 'rtyu', 'tyui', 'yuio', 'uiop',
    'asdf', 'sdfg', 'dfgh', 'fghj', 'ghjk', 'hjkl',
    'zxcv', 'xcvb', 'cvbn', 'vbnm',
];

const stripAccents = (value = '') =>
    String(value)
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

export function sanitizePersonName(value) {
    return String(value ?? '')
        .replace(/[^\p{L}\s.'-]/gu, '')
        .replace(/\s{2,}/g, ' ');
}

export function validatePersonName(value) {
    const clean = String(value ?? '').trim().replace(/\s+/g, ' ');
    if (!clean) {
        return 'Ingresa tu nombre completo.';
    }
    if (/\d/.test(clean)) {
        return 'El nombre no debe contener números ni cantidades.';
    }
    if (!/^[\p{L}\s.'-]+$/u.test(clean)) {
        return 'El nombre solo puede contener letras, espacios, puntos o guiones.';
    }
    const letters = clean.match(/\p{L}/gu) || [];
    if (letters.length < 3) {
        return 'Ingresa un nombre válido de al menos 3 letras.';
    }
    if (/(.)\1{3,}/iu.test(clean)) {
        return 'El nombre contiene demasiados caracteres repetidos seguidos.';
    }
    if (clean.length > 120) {
        return 'El nombre no debe superar los 120 caracteres.';
    }
    return '';
}

export function sanitizeNickname(value) {
    return String(value ?? '')
        .replace(/[^\p{L}\p{N}\s.#'-]/gu, '')
        .replace(/\s{2,}/g, ' ');
}

export function validateNickname(value) {
    const clean = String(value ?? '').trim().replace(/\s+/g, ' ');
    if (!clean) {
        return 'El apodo para entregas es obligatorio.';
    }
    if (!/^[\p{L}\p{N}\s.#'-]+$/u.test(clean)) {
        return 'El apodo contiene caracteres no permitidos.';
    }
    const letters = clean.match(/\p{L}/gu) || [];
    if (letters.length < 2) {
        return 'El apodo debe incluir al menos 2 letras (no solo números).';
    }
    if (/(.)\1{3,}/iu.test(clean)) {
        return 'El apodo contiene demasiados caracteres repetidos seguidos.';
    }
    if (clean.length > 100) {
        return 'El apodo no debe superar los 100 caracteres.';
    }
    return '';
}

export function sanitizePhone(value) {
    return String(value ?? '').replace(/\D/g, '').slice(0, 10);
}

export function validatePhone(value) {
    const raw = String(value ?? '').trim();
    if (!raw) {
        return 'Ingresa tu número de celular.';
    }
    if (/\p{L}/u.test(raw)) {
        return 'El número de celular solo debe contener dígitos, sin letras.';
    }
    const digits = raw.replace(/[\s\-()]/g, '');
    if (!/^\d{10}$/.test(digits)) {
        return 'El número de celular debe tener exactamente 10 dígitos.';
    }
    if (digits[0] === '0' || digits[0] === '1') {
        return 'Ingresa un número celular válido de 10 dígitos (no debe iniciar con 0 ni 1).';
    }
    if (/^(\d)\1{9}$/.test(digits) || /^(\d{2})\1{4}$/.test(digits)) {
        return 'Ingresa un número de celular real, sin repetir los mismos dígitos.';
    }
    if (BLOCKED_PHONE_SEQUENCES.includes(digits)) {
        return 'Ingresa un número de celular real (evita secuencias como 1234567890).';
    }
    return '';
}

export function validateEmailDomain(value) {
    const email = String(value ?? '').trim().toLowerCase();
    if (!email) {
        return 'Ingresa tu correo electrónico.';
    }
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(email)) {
        return 'Ingresa un correo electrónico completo con dominio válido (ej. nombre@correo.com).';
    }
    const domain = email.split('@')[1] || '';
    if (DISPOSABLE_EMAIL_DOMAINS.includes(domain)) {
        return 'No se permiten correos temporales o desechables.';
    }
    if (email.length > 255) {
        return 'El correo no debe superar los 255 caracteres.';
    }
    return '';
}

export function validateBottlesCount(value, max = MAX_SELF_SERVICE_BOTTLES) {
    if (value === '' || value === null || value === undefined) {
        return '';
    }
    const numeric = Number(value);
    if (!Number.isInteger(numeric)) {
        return 'La cantidad de botellones debe ser un número entero.';
    }
    if (numeric < 0) {
        return 'La cantidad mínima permitida es 0 botellones.';
    }
    if (numeric > max) {
        return `La cantidad máxima permitida es de ${max} botellones.`;
    }
    return '';
}

export function evaluatePassword(passwordValue, personalContext = {}) {
    const password = String(passwordValue ?? '');
    const normalized = stripAccents(password);
    const alphaCore = normalized.replace(/[^a-z]/g, '');

    const hasNoSpaces = password.length > 0 && !/\s/.test(password);
    const hasMinLength = password.length >= 8;
    const withinMaxLength = password.length <= 64;
    const hasLower = /\p{Ll}/u.test(password);
    const hasUpper = /\p{Lu}/u.test(password);
    const hasNumber = /\d/.test(password);
    const hasSymbol = /[^\p{L}\d\s]/u.test(password);
    const noRepeated = !/(.)\1{2,}/iu.test(password);
    const notEasyWord =
        password.length === 0 ||
        (!EASY_PASSWORDS.includes(normalized) && !(alphaCore && EASY_PASSWORDS.includes(alphaCore)));
    const noSequence = !SEQUENTIAL_FRAGMENTS.some((seq) => normalized.includes(seq));

    let noPersonalData = true;
    const email = stripAccents(personalContext.email || '').trim();
    if (email && email.includes('@')) {
        const localPart = email.split('@')[0];
        if ((localPart.length >= 4 && normalized.includes(localPart)) || (localPart.length === 3 && alphaCore === localPart)) {
            noPersonalData = false;
        }
    }
    const name = stripAccents(personalContext.name || '').trim();
    if (noPersonalData && name) {
        const words = name.split(/[\s.'-]+/).filter(Boolean);
        if (words.some((w) => (w.length >= 4 && normalized.includes(w)) || (w.length === 3 && alphaCore === w))) {
            noPersonalData = false;
        }
    }
    const phoneDigits = String(personalContext.phone || '').replace(/\D/g, '');
    if (noPersonalData && phoneDigits.length >= 6) {
        const fragments = [phoneDigits, phoneDigits.slice(0, 6), phoneDigits.slice(-6)];
        if (fragments.some((frag) => frag && normalized.includes(frag))) {
            noPersonalData = false;
        }
    }

    let error = '';
    if (!password) {
        error = 'Ingresa una contraseña.';
    } else if (!hasNoSpaces) {
        error = 'La contraseña no debe contener espacios.';
    } else if (!hasMinLength) {
        error = 'La contraseña debe tener al menos 8 caracteres.';
    } else if (!withinMaxLength) {
        error = 'La contraseña no debe superar los 64 caracteres.';
    } else if (!hasLower || !hasUpper) {
        error = 'Incluye al menos una letra mayúscula y una minúscula.';
    } else if (!hasNumber) {
        error = 'Incluye al menos un número.';
    } else if (!noRepeated) {
        error = 'Evita repetir el mismo carácter 3 o más veces seguidas.';
    } else if (!notEasyWord) {
        error = 'Esa contraseña es demasiado fácil o común. Elige una más segura.';
    } else if (!noSequence) {
        error = 'Evita secuencias predecibles como "1234", "abcd" o "qwer".';
    } else if (!noPersonalData) {
        error = 'La contraseña no debe incluir tu nombre, correo o teléfono.';
    }

    const antiEasyPassed = password.length > 0 && noRepeated && notEasyWord && noSequence && noPersonalData && hasNoSpaces;

    const checks = [
        { key: 'length', label: 'Mín. 8 caracteres', passed: hasMinLength && withinMaxLength && hasNoSpaces },
        { key: 'mixed', label: 'Mayúscula y minúscula', passed: hasLower && hasUpper },
        { key: 'number', label: 'Al menos 1 número', passed: hasNumber },
        { key: 'antiEasy', label: 'Sin datos tuyos ni secuencias', passed: antiEasyPassed },
    ];

    let score = 0;
    if (hasMinLength && hasNoSpaces) score += 1;
    if (hasLower && hasUpper) score += 1;
    if (hasNumber) score += 1;
    if (antiEasyPassed && (password.length >= 10 || hasSymbol)) score += 1;
    if (error && score > 2) score = 2;

    let label = 'Muy débil';
    let barColor = 'bg-[#E82147]';
    let textColor = 'text-[#B91C3C]';
    if (score >= 4 && !error) {
        label = 'Muy segura';
        barColor = 'bg-[#26845B]';
        textColor = 'text-[#26845B]';
    } else if (score === 3 && !error) {
        label = 'Segura';
        barColor = 'bg-[#0071BA]';
        textColor = 'text-[#0071BA]';
    } else if (score >= 2) {
        label = 'Mejorable';
        barColor = 'bg-amber-500';
        textColor = 'text-amber-700';
    }

    return {
        valid: !error,
        error,
        checks,
        score,
        label,
        barColor,
        textColor,
    };
}

const ALLOWED_GOOGLE_MAPS_HOSTS = [
    'google.com',
    'www.google.com',
    'google.com.mx',
    'www.google.com.mx',
    'maps.google.com',
    'maps.google.com.mx',
    'maps.app.goo.gl',
    'goo.gl',
    'g.co',
];

export function buildGoogleMapsUrl(latitude, longitude, fallbackUrl = '') {
    const lat = Number(latitude);
    const lng = Number(longitude);
    if (
        latitude !== null &&
        latitude !== '' &&
        longitude !== null &&
        longitude !== '' &&
        Number.isFinite(lat) &&
        Number.isFinite(lng)
    ) {
        return `https://www.google.com/maps?q=${Number(lat.toFixed(7))},${Number(lng.toFixed(7))}`;
    }
    const clean = String(fallbackUrl || '').trim();
    return clean || null;
}

export function parseGoogleMapsLocation(rawInput) {
    const text = String(rawInput || '').trim();
    if (!text) {
        return { latitude: null, longitude: null, google_maps_url: null, error: '' };
    }

    const patterns = [
        /[?&](?:q|query|ll)=(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i,
        /@(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i,
        /!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/i,
        /^geo:(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i,
        /^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/,
    ];

    for (const pattern of patterns) {
        const match = text.match(pattern);
        if (match) {
            const lat = Number(match[1]);
            const lng = Number(match[2]);
            if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                const roundedLat = Number(lat.toFixed(7));
                const roundedLng = Number(lng.toFixed(7));
                return {
                    latitude: roundedLat,
                    longitude: roundedLng,
                    google_maps_url: `https://www.google.com/maps?q=${roundedLat},${roundedLng}`,
                    error: '',
                };
            }
        }
    }

    try {
        const candidateUrl = text.startsWith('http://') ? text.replace(/^http:\/\//i, 'https://') : text;
        const parsed = new URL(candidateUrl);
        const host = parsed.hostname.toLowerCase();
        const path = parsed.pathname.toLowerCase();
        const isGoogleHost = ALLOWED_GOOGLE_MAPS_HOSTS.includes(host);
        const isValidGooglePath =
            !['google.com', 'www.google.com', 'google.com.mx', 'www.google.com.mx', 'goo.gl'].includes(host) ||
            path.startsWith('/maps');

        if (parsed.protocol === 'https:' && isGoogleHost && isValidGooglePath) {
            return {
                latitude: null,
                longitude: null,
                google_maps_url: parsed.toString(),
                error: '',
            };
        }
    } catch {
        // Fall through to error message
    }

    return {
        latitude: null,
        longitude: null,
        google_maps_url: null,
        error: 'Pega un enlace válido de Google Maps (ej. https://maps.app.goo.gl/...) o coordenadas (20.8143, -89.2499).',
    };
}
