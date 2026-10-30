"use client";

import { useEffect, useRef } from "react";

const FOCUSABLE =
    'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

/** Open modals, innermost last. Only the top one reacts to Esc and Tab. */
const openModals: symbol[] = [];

/**
 * Modal behaviour shared by the marketing dialogs: Esc closes only the top
 * modal, Tab stays inside it, body scroll is locked, and focus returns to the
 * opener on close. Attach the returned ref to the dialog element (give it
 * `tabIndex={-1}` so it can take focus when it has no focusable child). Mark one
 * child `data-autofocus` to pick the initially focused control.
 */
export function useModalA11y<T extends HTMLElement>(
    open: boolean,
    onEscape: () => void,
) {
    const ref = useRef<T>(null);
    const escapeRef = useRef(onEscape);

    useEffect(() => {
        escapeRef.current = onEscape;
    });

    useEffect(() => {
        const node = ref.current;

        if (!open || !node) {
            return;
        }

        const id = Symbol("modal");
        const opener =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        const previousOverflow = document.body.style.overflow;

        openModals.push(id);
        document.body.style.overflow = "hidden";

        (
            node.querySelector<HTMLElement>("[data-autofocus]") ??
            node.querySelector<HTMLElement>(FOCUSABLE) ??
            node
        ).focus();

        const onKey = (event: KeyboardEvent) => {
            if (openModals[openModals.length - 1] !== id) {
                return;
            }

            if (event.key === "Escape") {
                escapeRef.current();

                return;
            }

            if (event.key !== "Tab") {
                return;
            }

            const items = Array.from(
                node.querySelectorAll<HTMLElement>(FOCUSABLE),
            );
            const first = items[0];
            const last = items[items.length - 1];
            const active = document.activeElement;

            if (!first || !last || !node.contains(active)) {
                event.preventDefault();
                (first ?? node).focus();
            } else if (event.shiftKey && active === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && active === last) {
                event.preventDefault();
                first.focus();
            }
        };

        window.addEventListener("keydown", onKey);

        return () => {
            window.removeEventListener("keydown", onKey);
            openModals.splice(openModals.indexOf(id), 1);
            document.body.style.overflow = previousOverflow;

            if (opener?.isConnected) {
                opener.focus();
            }
        };
    }, [open]);

    return ref;
}
