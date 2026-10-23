export type PuckBlock = {
    type: string;
    props: Record<string, unknown>;
};

export type PuckData = {
    root: { props?: Record<string, unknown> };
    content: PuckBlock[];
    zones?: Record<string, PuckBlock[]>;
};

export type TitleProps = { text: string; level: 'h1' | 'h2' | 'h3' };
export type RichTextProps = { html: string };
export type ImageProps = { src: string; alt: string; caption?: string };
export type YouTubeProps = { video_id: string };
export type BulletItem = { text: string };
export type BulletsProps = { items: BulletItem[] };
export type CarouselSlide = { src: string; alt: string; caption?: string };
export type CarouselProps = { slides: CarouselSlide[] };
export type QaItem = { question: string; answer: string };
export type QaProps = { items: QaItem[] };
export type CtaProps = {
    label: string;
    href: string;
    variant?: 'primary' | 'secondary';
};
