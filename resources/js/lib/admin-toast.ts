import { toast } from 'sonner';

export const ADMIN_NETWORK_ERROR_MESSAGE =
    'Koneksi terganggu. Silakan coba lagi.';

type AdminRequestNotificationOptions = {
    validationMessage?: string;
    serverErrorMessage: string;
    networkErrorMessage?: string;
};

/**
 * Display a deduplicated validation error toast for failed form submissions.
 */
export function notifyAdminValidationError(message: string): void {
    toast.error(message, { id: 'admin-validation-error' });
}

/**
 * Display a deduplicated server error toast for unexpected HTTP failures.
 */
export function notifyAdminServerError(message: string): void {
    toast.error(message, { id: 'admin-server-error' });
}

/**
 * Display a deduplicated network error toast when a request fails to connect.
 */
export function notifyAdminNetworkError(
    message: string = ADMIN_NETWORK_ERROR_MESSAGE,
): void {
    toast.error(message, { id: 'admin-network-error' });
}

/**
 * Build consistent Inertia visit/form error callbacks while preserving
 * module-specific Indonesian messages and avoiding duplicate toasts.
 */
export function createAdminRequestErrorHandlers({
    validationMessage,
    serverErrorMessage,
    networkErrorMessage = ADMIN_NETWORK_ERROR_MESSAGE,
}: AdminRequestNotificationOptions): {
    onError?: () => void;
    onHttpException: () => void;
    onNetworkError: () => void;
} {
    return {
        ...(validationMessage !== undefined
            ? {
                  onError: (): void => {
                      notifyAdminValidationError(validationMessage);
                  },
              }
            : {}),
        onHttpException: (): void => {
            notifyAdminServerError(serverErrorMessage);
        },
        onNetworkError: (): void => {
            notifyAdminNetworkError(networkErrorMessage);
        },
    };
}
