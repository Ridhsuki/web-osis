const indonesianRupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/**
 * Parse a whole-Rupiah decimal string, safe integer, or bigint into a BigInt
 * without routing through JavaScript floating-point `Number`.
 */
export function parseWholeRupiahBigInt(
    value: string | number | bigint | null | undefined,
): bigint | null {
    if (typeof value === 'bigint') {
        return value;
    }

    if (typeof value === 'number') {
        if (Number.isInteger(value) && Number.isSafeInteger(value)) {
            return BigInt(value);
        }

        return null;
    }

    if (typeof value !== 'string') {
        return null;
    }

    const trimmed = value.trim();

    if (!/^-?\d+$/.test(trimmed)) {
        return null;
    }

    try {
        return BigInt(trimmed);
    } catch {
        return null;
    }
}

/**
 * Determine whether a raw amount string represents a strictly positive whole Rupiah integer.
 */
export function isPositiveWholeRupiah(value: string): boolean {
    const parsed = parseWholeRupiahBigInt(value);

    return parsed !== null && parsed > 0n;
}

/**
 * Format a whole-Rupiah decimal string, safe integer, or bigint into Indonesian
 * Rupiah with no decimal fraction and no precision loss for large 64-bit values.
 */
export function formatRupiah(
    value: string | number | bigint | null | undefined,
): string {
    const parsed = parseWholeRupiahBigInt(value);

    return indonesianRupiahFormatter.format(parsed ?? 0n);
}
