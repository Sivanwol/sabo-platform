import type { Config, PuckComponent } from '@puckeditor/core';
import type { FC } from 'react';
import { BulletsBlock } from './components/bullets-block';
import { CarouselBlock } from './components/carousel-block';
import { ColumnsBlock } from './components/columns-block';
import { CtaBlock } from './components/cta-block';
import { GridBlock } from './components/grid-block';
import { ImageBlock } from './components/image-block';
import { QaBlock } from './components/qa-block';
import { RichTextBlock } from './components/rich-text-block';
import { TableBlock } from './components/table-block';
import { TitleBlock } from './components/title-block';
import { YouTubeBlock } from './components/youtube-block';
import { guestRichTextField } from './richtext-options';
import type {
    BulletsProps,
    CarouselProps,
    ColumnsProps,
    CtaProps,
    GridProps,
    ImageProps,
    QaProps,
    RichTextProps,
    TableProps,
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
    Columns: ColumnsProps;
    Grid: GridProps;
    Table: TableProps;
};

/**
 * Puck hands every block a `puck` prop that holds functions. Blocks are client
 * components, and a server render cannot pass functions to them, so drop it here.
 */
function block<P extends object>(Block: FC<P>): PuckComponent<P> {
    return function PuckBlock({ puck, ...props }) {
        // Blocks that care (Cta, QA) read `editing`; the rest ignore it.
        const editing = puck?.isEditing ? { editing: true } : {};

        return <Block {...(props as unknown as P)} {...editing} />;
    };
}

/**
 * Shared Puck config: editor and public Render use the same blocks.
 */
export type { ContentBlocks };

export const contentBlocksConfig: Config<ContentBlocks> = {
    categories: {
        text: { title: 'טקסט', components: ['Title', 'RichText', 'Bullets', 'Table'] },
        layout: { title: 'פריסה', components: ['Columns', 'Grid'] },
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
                text: { type: 'text', label: 'טקסט', contentEditable: true },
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
                html: guestRichTextField('תוכן'),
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
                caption: { type: 'text', label: 'כיתוב', contentEditable: true },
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
                title: { type: 'text', label: 'כותרת הסרטון' },
            },
            defaultProps: { video_id: 'dQw4w9WgXcQ', title: 'סרטון יוטיוב' },
            render: block(YouTubeBlock),
        },
        Bullets: {
            label: 'רשימה',
            fields: {
                items: {
                    type: 'array',
                    label: 'פריטים',
                    arrayFields: {
                        text: { type: 'text', label: 'טקסט', contentEditable: true },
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
                        caption: { type: 'text', label: 'כיתוב', contentEditable: true },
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
                        question: { type: 'text', label: 'שאלה', contentEditable: true },
                        answer: guestRichTextField('תשובה'),
                    },
                    defaultItemProps: {
                        question: 'שאלה לדוגמה?',
                        answer: '<p>תשובה לדוגמה.</p>',
                    },
                    max: 10,
                },
            },
            defaultProps: {
                items: [
                    {
                        question: 'איך זה עובד?',
                        answer: '<p>בוחרים בלוקים, מסדרים, ומפרסמים.</p>',
                    },
                ],
            },
            render: block(QaBlock),
        },
        Cta: {
            label: 'קריאה לפעולה',
            fields: {
                label: { type: 'text', label: 'כיתוב כפתור', contentEditable: true },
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
        Columns: {
            label: 'עמודות',
            fields: {
                columns: {
                    type: 'radio',
                    label: 'מספר עמודות',
                    options: [
                        { label: '2', value: '2' },
                        { label: '3', value: '3' },
                    ],
                },
                left: { type: 'slot', label: 'עמודה ימנית' },
                center: { type: 'slot', label: 'עמודה אמצעית' },
                right: { type: 'slot', label: 'עמודה שמאלית' },
            },
            defaultProps: {
                columns: '2',
                left: [],
                center: [],
                right: [],
            },
            render: block(ColumnsBlock),
        },
        Grid: {
            label: 'רשת',
            fields: {
                columns: {
                    type: 'radio',
                    label: 'עמודות',
                    options: [
                        { label: '2', value: '2' },
                        { label: '3', value: '3' },
                        { label: '4', value: '4' },
                    ],
                },
                rows: {
                    type: 'radio',
                    label: 'שורות',
                    options: [
                        { label: '1', value: '1' },
                        { label: '2', value: '2' },
                        { label: '3', value: '3' },
                    ],
                },
            },
            defaultProps: {
                columns: '2',
                rows: '1',
            },
            render: block(GridBlock),
        },
        Table: {
            label: 'טבלה',
            fields: {
                caption: { type: 'text', label: 'כיתוב טבלה' },
                look: {
                    type: 'select',
                    label: 'מראה',
                    options: [
                        { label: 'ברירת מחדל', value: 'default' },
                        { label: 'מפוספס', value: 'striped' },
                        { label: 'נקי', value: 'clean' },
                        { label: 'מודגש', value: 'strong' },
                    ],
                },
                textSize: {
                    type: 'select',
                    label: 'גודל טקסט',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'קטן', value: 'sm' },
                        { label: 'רגיל', value: 'md' },
                        { label: 'גדול', value: 'lg' },
                    ],
                },
                textAlign: {
                    type: 'select',
                    label: 'יישור טקסט',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'לימין', value: 'start' },
                        { label: 'למרכז', value: 'center' },
                    ],
                },
                textWeight: {
                    type: 'select',
                    label: 'משקל טקסט',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'רגיל', value: 'normal' },
                        { label: 'מודגש', value: 'bold' },
                    ],
                },
                borders: {
                    type: 'select',
                    label: 'גבולות',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'קווים', value: 'on' },
                        { label: 'בלי', value: 'off' },
                    ],
                },
                headerFill: {
                    type: 'select',
                    label: 'רקע כותרת',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'רקע', value: 'on' },
                        { label: 'בלי', value: 'off' },
                    ],
                },
                rowStripe: {
                    type: 'select',
                    label: 'פסים בשורות',
                    options: [
                        { label: 'כמו המראה', value: 'inherit' },
                        { label: 'פסים', value: 'on' },
                        { label: 'בלי', value: 'off' },
                    ],
                },
                headers: {
                    type: 'array',
                    label: 'כותרות',
                    arrayFields: {
                        text: { type: 'text', label: 'כותרת', contentEditable: true },
                    },
                    defaultItemProps: { text: 'עמודה' },
                    max: 6,
                    min: 1,
                },
                rows: {
                    type: 'array',
                    label: 'שורות (טקסט ישן)',
                    arrayFields: {
                        cells: {
                            type: 'array',
                            label: 'תאים',
                            arrayFields: {
                                text: { type: 'text', label: 'תא', contentEditable: true },
                            },
                            defaultItemProps: { text: '' },
                            max: 6,
                        },
                    },
                    defaultItemProps: {
                        cells: [{ text: '' }, { text: '' }],
                    },
                    max: 12,
                    min: 1,
                },
            },
            defaultProps: {
                look: 'default',
                textSize: 'inherit',
                textAlign: 'inherit',
                textWeight: 'inherit',
                borders: 'inherit',
                headerFill: 'inherit',
                rowStripe: 'inherit',
                headers: [{ text: 'נושא' }, { text: 'פרטים' }],
                rows: [
                    { cells: [{ text: 'שורה 1' }, { text: '' }] },
                    { cells: [{ text: 'שורה 2' }, { text: '' }] },
                ],
            },
            render: block(TableBlock),
        },
    },
};
