import type { PuckData } from "@sabo/content-blocks/types";
import { normalizePuckData } from "@sabo/content-blocks/normalize";
import { puckDataSchema } from "@sabo/content-blocks/schemas";
import { z } from "zod";

const seoSchema = z.object({
    title: z.string().default(""),
    description: z.string().default(""),
    keywords: z.string().default(""),
    canonical_url: z.string().nullish(),
    canonical: z.string().nullish(),
    og_title: z.string().default(""),
    og_description: z.string().default(""),
    og_image_path: z.string().nullish(),
    og_image: z.string().nullish(),
    og_image_alt: z.string().default(""),
    og_type: z.string().default("website"),
    robots: z.string().default(""),
    noindex: z.boolean().default(false),
    twitter_card: z.string().default("summary_large_image"),
    schema_type: z.string().default("WebPage"),
    faq: z
        .array(z.object({ question: z.string(), answer: z.string() }))
        .default([]),
});

/** `GET /api/content/pages/{slug}` and `GET /api/content/preview/{token}` payload. */
export const contentPageSchema = z.object({
    id: z.union([z.string(), z.number()]),
    title: z.string(),
    slug: z.string(),
    // Validated, but kept as sent: Puck stores extra keys (block `id`) that Render needs.
    content: z
        .unknown()
        .transform(normalizePuckData)
        .refine((value) => puckDataSchema.safeParse(value).success, "invalid Puck document")
        .transform((value) => value as PuckData),
    seo: seoSchema,
    // Resolved laravel/head document from platform-api (optional during rollout).
    head: z.unknown().optional(),
    published_at: z.string().nullish(),
    updated_at: z.string().nullish(),
    // Draft previews only: the optimistic lock to send back on save, and whether the token may save.
    version: z.coerce.number().int().optional(),
    // Some bridges send 1/0; coerce so an edit token is not mistaken for view-only.
    editable: z.preprocess((value) => value === true || value === 1 || value === "1" || value === "true", z.boolean()).optional(),
});

export type ContentPage = z.infer<typeof contentPageSchema>;
export type ContentSeo = z.infer<typeof seoSchema>;

/** One row from `GET /api/content/preview/{token}/revisions`. */
export const contentRevisionSchema = z.object({
    id: z.union([z.string(), z.number()]).transform(String),
    number: z.coerce.number().int(),
    kind: z.string(),
    title: z.string().optional().default(""),
    slug: z.string().optional().default(""),
    content: z
        .unknown()
        .transform(normalizePuckData)
        .refine((value) => puckDataSchema.safeParse(value).success, "invalid Puck document")
        .transform((value) => value as PuckData),
    note: z.string().optional().default(""),
    restored_from_number: z.coerce.number().int().optional().default(0),
    created_at: z.string().optional().default(""),
});

export const contentRevisionsSchema = z.object({
    items: z.array(contentRevisionSchema),
});

export type ContentRevision = z.infer<typeof contentRevisionSchema>;

const linkSchema = z.object({ label: z.string(), href: z.string() });

/** `GET /api/content/footer` payload: CMS footer links plus the shared contact block. */
export const contentFooterSchema = z.object({
    links: z.array(linkSchema),
    contact: z
        .object({
            email: z.string().nullable(),
            phone: z.string().nullable(),
            whatsapp: z.string().nullable().optional(),
        })
        .default({ email: null, phone: null, whatsapp: null }),
});

export type ContentFooter = z.infer<typeof contentFooterSchema>;
export type ContentFooterLink = z.infer<typeof linkSchema>;
