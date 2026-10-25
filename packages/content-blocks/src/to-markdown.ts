import { safeHref } from './safe-href';
import type { PuckBlock, PuckData } from './types';

/** Serializes Puck content to markdown for LLM / .md routes. */
export function toMarkdown(title: string, data: PuckData): string {
    const lines: string[] = [`# ${title}`, ''];

    for (const block of data.content ?? []) {
        lines.push(...blockToMarkdown(block), '');
    }

    for (const zoneBlocks of Object.values(data.zones ?? {})) {
        for (const block of zoneBlocks) {
            lines.push(...blockToMarkdown(block), '');
        }
    }

    return `${lines.join('\n').trim()}\n`;
}

function blockToMarkdown(block: PuckBlock): string[] {
    const props = block.props ?? {};

    switch (block.type) {
        case 'Title':
            return [
                `${'#'.repeat(headingLevel(String(props.level ?? 'h2')))} ${String(props.text ?? '')}`,
            ];
        case 'RichText':
            return [stripHtml(String(props.html ?? ''))];
        case 'Image':
            return [image(props)];
        case 'YouTube':
            return [
                `[YouTube video](https://www.youtube.com/watch?v=${String(props.video_id ?? '')})`,
            ];
        case 'Bullets':
            return asArray(props.items).map((item) => `- ${String(item.text ?? '')}`);
        case 'Carousel':
            return asArray(props.slides).map((slide) => image(slide));
        case 'QA':
            return asArray(props.items).flatMap((item) => [
                `### ${String(item.question ?? '')}`,
                stripHtml(String(item.answer ?? '')),
            ]);
        case 'Cta':
            return [`[${String(props.label ?? '')}](${safeHref(String(props.href ?? '')) ?? ''})`];
        case 'Columns': {
            const nested: string[] = [];

            for (const slot of ['left', 'center', 'right'] as const) {
                for (const child of asBlocks(props[slot])) {
                    nested.push(...blockToMarkdown(child), '');
                }
            }

            return nested.length === 0 ? [] : nested.slice(0, -1);
        }
        case 'Grid':
            return [];
        case 'Table':
            return tableMarkdown(props);
        default:
            return [];
    }
}

function tableMarkdown(props: Record<string, unknown>): string[] {
    const headers = asArray(props.headers);
    if (headers.length === 0) {
        return [];
    }

    const head = headers.map((cell) => String(cell.text ?? ''));
    const width = head.length;
    const lines = [
        `| ${head.join(' | ')} |`,
        `| ${Array.from({ length: width }, () => '---').join(' | ')} |`,
    ];

    for (const row of asArray(props.rows)) {
        const cells = asArray(row.cells);
        const texts = Array.from({ length: width }, (_, i) => String(cells[i]?.text ?? ''));
        lines.push(`| ${texts.join(' | ')} |`);
    }

    return lines;
}

function image(props: Record<string, unknown>): string {
    return `![${String(props.alt ?? '')}](${safeHref(String(props.src ?? ''), 'image') ?? ''})`;
}

function headingLevel(level: string): number {
    if (level === 'h1') {
        return 1;
    }

    if (level === 'h3') {
        return 3;
    }

    return 2;
}

function stripHtml(html: string): string {
    return html
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function asArray(value: unknown): Record<string, unknown>[] {
    return Array.isArray(value)
        ? value.filter(
              (item): item is Record<string, unknown> =>
                  typeof item === 'object' && item !== null,
          )
        : [];
}

function asBlocks(value: unknown): PuckBlock[] {
    return asArray(value)
        .filter((item) => typeof item.type === 'string')
        .map((item) => ({
            type: String(item.type),
            props:
                typeof item.props === 'object' && item.props !== null && !Array.isArray(item.props)
                    ? (item.props as Record<string, unknown>)
                    : {},
        }));
}
