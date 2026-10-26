import type { ComponentType, ReactNode } from 'react';

export type PuckBlock = {
    type: string;
    props: Record<string, unknown>;
};

export type PuckData = {
    root: { props?: Record<string, unknown> };
    content: PuckBlock[];
    zones?: Record<string, PuckBlock[]>;
};

/**
 * Text props are ReactNode because Puck swaps an inline-editable span in for the
 * string while editing (`contentEditable: true`). Saved and public data stay strings.
 */
export type TitleProps = { text: ReactNode; level: 'h1' | 'h2' | 'h3' };
/** A string is sanitized HTML. A node is Puck's inline rich-text editor. */
export type RichTextProps = { html: string | ReactNode };
export type ImageProps = { src: string; alt: string; caption?: ReactNode };
export type YouTubeProps = { video_id: string; title?: string };
export type BulletItem = { text: ReactNode };
export type BulletsProps = { items: BulletItem[] };
export type CarouselSlide = { src: string; alt: string; caption?: ReactNode };
export type CarouselProps = { slides: CarouselSlide[] };
export type QaItem = { question: ReactNode; answer: ReactNode };
export type QaProps = { items: QaItem[]; editing?: boolean };
export type CtaProps = {
    label: ReactNode;
    href: string;
    variant?: 'primary' | 'secondary';
    /** Set by the block wrapper inside the editor: the button must not navigate. */
    editing?: boolean;
};
/**
 * Puck `slot` fields are components at render time (`<Left />`), not React nodes.
 * Stored JSON still keeps them as block arrays.
 */
export type ColumnsProps = {
    columns: '2' | '3';
    left?: ComponentType<Record<string, unknown>> | ReactNode;
    center?: ComponentType<Record<string, unknown>> | ReactNode;
    right?: ComponentType<Record<string, unknown>> | ReactNode;
};
export type TableCell = { text: ReactNode };
export type TableRow = { cells: TableCell[] };
export type TableProps = {
    headers: TableCell[];
    rows: TableRow[];
    caption?: string;
    look?: 'default' | 'striped' | 'clean' | 'strong';
    textSize?: 'inherit' | 'sm' | 'md' | 'lg';
    textAlign?: 'inherit' | 'start' | 'center';
    textWeight?: 'inherit' | 'normal' | 'bold';
    borders?: 'inherit' | 'on' | 'off';
    headerFill?: 'inherit' | 'on' | 'off';
    rowStripe?: 'inherit' | 'on' | 'off';
};
export type GridProps = {
    columns: '2' | '3' | '4';
    rows: '1' | '2' | '3';
};
