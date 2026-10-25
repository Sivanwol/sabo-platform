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

        void import('accessibility')
            .then(({ Accessibility }) => {
                if (cancelled || typeof window === 'undefined') {
                    return;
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
