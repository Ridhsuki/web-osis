import { useEffect, useState } from 'react';

/**
 * Create an object URL for a selected File and return a cleanup callback
 * that revokes the URL when replaced or unmounted.
 */
export function syncObjectUrl(
    file: File | null,
    onUrlChange: (url: string | null) => void,
): (() => void) | undefined {
    if (file === null) {
        onUrlChange(null);

        return undefined;
    }

    const nextObjectUrl = URL.createObjectURL(file);
    onUrlChange(nextObjectUrl);

    return () => {
        URL.revokeObjectURL(nextObjectUrl);
    };
}

/**
 * Create a temporary object URL for a selected File and revoke it
 * whenever the file changes or the consuming component unmounts.
 */
export function useObjectUrl(file: File | null): string | null {
    const [objectUrl, setObjectUrl] = useState<string | null>(null);

    useEffect(() => syncObjectUrl(file, setObjectUrl), [file]);

    return objectUrl;
}
