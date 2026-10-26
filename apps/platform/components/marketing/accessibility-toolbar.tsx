'use client';

import { useEffect } from 'react';

const HEBREW_LABELS = {
    resetTitle: 'איפוס הגדרות',
    closeTitle: 'סגירה',
    menuTitle: 'תפריט נגישות',
    increaseText: 'הגדלת טקסט',
    decreaseText: 'הקטנת טקסט',
    increaseTextSpacing: 'הגדלת מרווח בין אותיות',
    decreaseTextSpacing: 'הקטנת מרווח בין אותיות',
    increaseLineHeight: 'הגדלת מרווח בין שורות',
    decreaseLineHeight: 'הקטנת מרווח בין שורות',
    invertColors: 'היפוך צבעים',
    grayHues: 'גווני אפור',
    underlineLinks: 'הדגשת קישורים',
    bigCursor: 'סמן גדול',
    readingGuide: 'מדריך קריאה',
    textToSpeech: 'הקראת טקסט',
    speechToText: 'הכתבה קולית',
    disableAnimations: 'כיבוי אנימציות',
    hotkeyPrefix: 'קיצור מקלדת: ',
};

/**
 * Mounts the MIT `accessibility` toolbar once per guest shell.
 * Client-only: the package touches document on construct.
 */
export function AccessibilityToolbar() {
    useEffect(() => {
        let cancelled = false;

        // Alias in next.config points at dist/main.bundle.js (UMD) for production Turbopack.
        void import('accessibility')
            .then((mod) => {
                if (cancelled || typeof window === 'undefined') {
                    return;
                }

                type AccessibilityCtor = new (options: Record<string, unknown>) => unknown;
                const Accessibility =
                    (mod as { Accessibility?: AccessibilityCtor }).Accessibility ??
                    (mod as { default?: { Accessibility?: AccessibilityCtor } }).default
                        ?.Accessibility ??
                    (window as Window & { Accessibility?: AccessibilityCtor }).Accessibility;

                if (!Accessibility) {
                    throw new Error('Accessibility constructor missing from package export');
                }

                // One instance per document — remounts (Strict Mode) would stack icons.
                const w = window as Window & { __saboAccessibility?: unknown };
                if (w.__saboAccessibility) {
                    return;
                }

                w.__saboAccessibility = new Accessibility({
                    labels: HEBREW_LABELS,
                    textToSpeechLang: 'he-IL',
                    speechToTextLang: 'he-IL',
                    language: {
                        textToSpeechLang: 'he-IL',
                        speechToTextLang: 'he-IL',
                    },
                    textPixelMode: true,
                });
            })
            .catch((error: unknown) => {
                console.error('Accessibility toolbar failed to load', error);
            });

        return () => {
            cancelled = true;
        };
    }, []);

    return null;
}
