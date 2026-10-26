import { z } from 'zod';

export const titlePropsSchema = z.object({
    text: z.string().min(1),
    level: z.enum(['h1', 'h2', 'h3']),
});

export const richTextPropsSchema = z.object({
    html: z.string().min(1),
});

export const imagePropsSchema = z.object({
    src: z.string().min(1),
    alt: z.string().min(1),
    caption: z.string().optional(),
});

export const youTubePropsSchema = z.object({
    video_id: z.string().regex(/^[a-zA-Z0-9_-]{11}$/),
    title: z.string().max(200).optional(),
});

export const bulletsPropsSchema = z.object({
    items: z
        .array(z.object({ text: z.string().min(1) }))
        .min(1)
        .max(20),
});

export const carouselPropsSchema = z.object({
    slides: z
        .array(
            z.object({
                src: z.string().min(1),
                alt: z.string().min(1),
                caption: z.string().optional(),
            }),
        )
        .min(1)
        .max(12),
});

export const qaPropsSchema = z.object({
    items: z
        .array(
            z.object({
                question: z.string().min(1),
                answer: z.string().min(1),
            }),
        )
        .min(1)
        .max(10),
});

export const ctaPropsSchema = z.object({
    label: z.string().min(1),
    href: z.string().min(1),
    variant: z.enum(['primary', 'secondary']).optional(),
});

/** Nested slot arrays; full type checks happen on the domain when saving. */
const slotBlocksSchema = z.array(
    z.object({
        type: z.string(),
        props: z.record(z.string(), z.unknown()),
    }),
);

export const columnsPropsSchema = z.object({
    columns: z.enum(['2', '3']),
    left: slotBlocksSchema.optional(),
    center: slotBlocksSchema.optional(),
    right: slotBlocksSchema.optional(),
});

export const gridPropsSchema = z.object({
    columns: z.enum(['2', '3', '4']),
    rows: z.enum(['1', '2', '3']),
});

export const tablePropsSchema = z.object({
    headers: z
        .array(z.object({ text: z.string() }))
        .min(1)
        .max(6),
    rows: z
        .array(
            z.object({
                cells: z.array(z.object({ text: z.string() })).max(6),
            }),
        )
        .min(1)
        .max(12),
    caption: z.string().max(200).optional(),
    look: z.enum(['default', 'striped', 'clean', 'strong']).optional(),
    textSize: z.enum(['inherit', 'sm', 'md', 'lg']).optional(),
    textAlign: z.enum(['inherit', 'start', 'center']).optional(),
    textWeight: z.enum(['inherit', 'normal', 'bold']).optional(),
    borders: z.enum(['inherit', 'on', 'off']).optional(),
    headerFill: z.enum(['inherit', 'on', 'off']).optional(),
    rowStripe: z.enum(['inherit', 'on', 'off']).optional(),
});

export const puckBlockSchema = z.discriminatedUnion('type', [
    z.object({ type: z.literal('Title'), props: titlePropsSchema }),
    z.object({ type: z.literal('RichText'), props: richTextPropsSchema }),
    z.object({ type: z.literal('Image'), props: imagePropsSchema }),
    z.object({ type: z.literal('YouTube'), props: youTubePropsSchema }),
    z.object({ type: z.literal('Bullets'), props: bulletsPropsSchema }),
    z.object({ type: z.literal('Carousel'), props: carouselPropsSchema }),
    z.object({ type: z.literal('QA'), props: qaPropsSchema }),
    z.object({ type: z.literal('Cta'), props: ctaPropsSchema }),
    z.object({ type: z.literal('Columns'), props: columnsPropsSchema }),
    z.object({ type: z.literal('Grid'), props: gridPropsSchema }),
    z.object({ type: z.literal('Table'), props: tablePropsSchema }),
]);

export const puckDataSchema = z.object({
    root: z.object({ props: z.record(z.string(), z.unknown()).optional() }),
    content: z.array(puckBlockSchema),
    zones: z.record(z.string(), z.array(puckBlockSchema)).optional(),
});

/** JSON Schema for domain-side validation of Puck documents. */
export const puckDataJsonSchema = z.toJSONSchema(puckDataSchema);
