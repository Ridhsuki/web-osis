import type { RefObject } from 'react';
import { useCallback, useRef } from 'react';

type UseDialogReturnFocusOptions = {
    fallbackRef?: RefObject<HTMLElement | null>;
};

export type UseDialogReturnFocusResult = {
    captureTrigger: (trigger?: HTMLElement | null) => void;
    restoreFocus: () => void;
    onCloseAutoFocus: (event: Event) => void;
};

type FocusTarget = {
    isConnected: boolean;
    focus: () => void;
};

function resolveActiveElement(): HTMLElement | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const active = document.activeElement;

    if (active instanceof HTMLElement && active !== document.body) {
        return active;
    }

    return null;
}

/**
 * Restores focus to the original trigger when still connected to the DOM,
 * falling back to the provided fallback element or focusable main landmark.
 */
export function restoreControlledDialogFocus(
    trigger: FocusTarget | null,
    fallback: FocusTarget | null = null,
): boolean {
    if (trigger !== null && trigger.isConnected) {
        trigger.focus();

        return true;
    }

    if (fallback !== null && fallback.isConnected) {
        fallback.focus();

        return true;
    }

    if (typeof document !== 'undefined') {
        const mainRegion =
            document.getElementById('admin-main-content') ??
            document.querySelector('main');

        if (
            mainRegion instanceof HTMLElement &&
            mainRegion.isConnected &&
            (mainRegion.hasAttribute('tabindex') || mainRegion.tabIndex >= 0)
        ) {
            mainRegion.focus();

            return true;
        }
    }

    return false;
}

/**
 * Preserves the exact DOM trigger that opened a controlled Radix Dialog across
 * asynchronous requests, validation errors (e.g. FormErrorSummary autofocus),
 * and exit animations, restoring focus to a connected trigger or safe fallback.
 */
export function useDialogReturnFocus(
    options: UseDialogReturnFocusOptions = {},
): UseDialogReturnFocusResult {
    const { fallbackRef } = options;
    const triggerRef = useRef<HTMLElement | null>(null);

    const captureTrigger = useCallback((trigger?: HTMLElement | null): void => {
        if (trigger instanceof HTMLElement) {
            triggerRef.current = trigger;

            return;
        }

        triggerRef.current = resolveActiveElement();
    }, []);

    const restoreFocus = useCallback((): void => {
        const trigger = triggerRef.current;
        triggerRef.current = null;

        restoreControlledDialogFocus(trigger, fallbackRef?.current ?? null);
    }, [fallbackRef]);

    const onCloseAutoFocus = useCallback(
        (event: Event): void => {
            event.preventDefault();
            restoreFocus();
        },
        [restoreFocus],
    );

    return {
        captureTrigger,
        restoreFocus,
        onCloseAutoFocus,
    };
}
