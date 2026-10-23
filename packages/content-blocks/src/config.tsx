import type { Config, PuckComponent } from '@puckeditor/core';
import type { FC } from 'react';
import { BulletsBlock } from './components/bullets-block';
import { CarouselBlock } from './components/carousel-block';
import { CtaBlock } from './components/cta-block';
import { ImageBlock } from './components/image-block';
import { QaBlock } from './components/qa-block';
import { RichTextBlock } from './components/rich-text-block';
import { TitleBlock } from './components/title-block';
import { YouTubeBlock } from './components/youtube-block';
import type {
    BulletsProps,
    CarouselProps,
    CtaProps,
    ImageProps,
    QaProps,
    RichTextProps,
    TitleProps,
    YouTubeProps,
} from './types';

type ContentBlocks = {
    Title: TitleProps;
    RichText: RichTextProps;
    Image: ImageProps;
    YouTube: YouTubeProps;
    Bullets: BulletsProps;
    Carousel: CarouselProps;
    QA: QaProps;
    Cta: CtaProps;
};

/**
 * Puck hands every block a `puck` prop that holds functions. Blocks are client
 * components, and a server render cannot pass functions to them, so drop it here.
 */
function block<P extends object>(Block: FC<P>): PuckComponent<P> {
    return function PuckBlock({ puck: _puck, ...props }) {
        return <Block {...(props as unknown as P)} />;
    };
}

/**
 * Shared Puck config: editor and public Render use the same blocks.
 */
export const contentBlocksConfig: Config<ContentBlocks> = {
    categories: {
        text: { title: 'טקסט', components: ['Title', 'RichText', 'Bullets'] },
        media: {
            title: 'מדיה',
            components: ['Image', 'YouTube', 'Carousel'],
        },
        engagement: { title: 'מעורבות', components: ['QA', 'Cta'] },
    },
    components: {
        Title: {
            label: 'כותרת',
            fields: {
                text: { type: 'text', label: 'טקסט' },
                level: {
                    type: 'select',
                    label: 'רמה',
                    options: [
                        { label: 'H1', value: 'h1' },
                        { label: 'H2', value: 'h2' },
                        { label: 'H3', value: 'h3' },
                    ],
                },
            },
            defaultProps: { text: 'כותרת חדשה', level: 'h2' },
            render: block(TitleBlock),
        },
        RichText: {
            label: 'טקסט עשיר',
            fields: {
                html: { type: 'textarea', label: 'תוכן HTML' },
            },
            defaultProps: {
                html: '<p>כתבו כאן את התוכן שלכם.</p>',
            },
            render: block(RichTextBlock),
        },
        Image: {
            label: 'תמונה',
            fields: {
                src: { type: 'text', label: 'כתובת תמונה' },
                alt: { type: 'text', label: 'טקסט חלופי' },
                caption: { type: 'text', label: 'כיתוב' },
            },
            defaultProps: {
                src: '/images/marketing/footer-logo-mark.png',
                alt: 'תמונה',
                caption: '',
            },
            render: block(ImageBlock),
        },
        YouTube: {
            label: 'יוטיוב',
            fields: {
                video_id: { type: 'text', label: 'מזהה סרטון' },
            },
            defaultProps: { video_id: 'dQw4w9WgXcQ' },
            render: block(YouTubeBlock),
        },
        Bullets: {
            label: 'רשימה',
            fields: {
                items: {
                    type: 'array',
                    label: 'פריטים',
                    arrayFields: {
                        text: { type: 'text', label: 'טקסט' },
                    },
                    defaultItemProps: { text: 'פריט חדש' },
                    max: 20,
                },
            },
            defaultProps: {
                items: [
                    { text: 'יתרון ראשון' },
                    { text: 'יתרון שני' },
                    { text: 'יתרון שלישי' },
                ],
            },
            render: block(BulletsBlock),
        },
        Carousel: {
            label: 'קרוסלה',
            fields: {
                slides: {
                    type: 'array',
                    label: 'שקופיות',
                    arrayFields: {
                        src: { type: 'text', label: 'כתובת תמונה' },
                        alt: { type: 'text', label: 'טקסט חלופי' },
                        caption: { type: 'text', label: 'כיתוב' },
                    },
                    defaultItemProps: {
                        src: '/images/marketing/footer-logo-mark.png',
                        alt: 'שקופית',
                        caption: '',
                    },
                    max: 12,
                },
            },
            defaultProps: {
                slides: [
                    {
                        src: '/images/marketing/footer-logo-mark.png',
                        alt: 'שקופית 1',
                        caption: '',
                    },
                ],
            },
            render: block(CarouselBlock),
        },
        QA: {
            label: 'שאלות ותשובות',
            fields: {
                items: {
                    type: 'array',
                    label: 'שאלות',
                    arrayFields: {
                        question: { type: 'text', label: 'שאלה' },
                        answer: { type: 'textarea', label: 'תשובה' },
                    },
                    defaultItemProps: {
                        question: 'שאלה לדוגמה?',
                        answer: 'תשובה לדוגמה.',
                    },
                    max: 10,
                },
            },
            defaultProps: {
                items: [
                    {
                        question: 'איך זה עובד?',
                        answer: 'בוחרים בלוקים, מסדרים, ומפרסמים.',
                    },
                ],
            },
            render: block(QaBlock),
        },
        Cta: {
            label: 'קריאה לפעולה',
            fields: {
                label: { type: 'text', label: 'כיתוב כפתור' },
                href: { type: 'text', label: 'קישור' },
                variant: {
                    type: 'select',
                    label: 'סגנון',
                    options: [
                        { label: 'ראשי', value: 'primary' },
                        { label: 'משני', value: 'secondary' },
                    ],
                },
            },
            defaultProps: {
                label: 'להתחלה',
                href: '/shaliach',
                variant: 'primary',
            },
            render: block(CtaBlock),
        },
    },
};
