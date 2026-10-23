import { safeHref } from './safe-href';
import type { PuckData } from './types';

/** Serializes Puck content to markdown for LLM / .md routes. */
export function toMarkdown(title: string, data: PuckData): string {
    const lines: string[] = [`# ${title}`, ''];

    for (const block of data.content ?? []) {
        const props = block.props ?? {};

        switch (block.type) {
            case 'Title':
                lines.push(
                    `${'#'.repeat(headingLevel(String(props.level ?? 'h2')))} ${String(props.text ?? '')}`,
                );
                break;
            case 'RichText':
                lines.push(stripHtml(String(props.html ?? '')));
                break;
            case 'Image':
                lines.push(image(props));
                break;
            case 'YouTube':
                lines.push(
                    `[YouTube video](https://www.youtube.com/watch?v=${String(props.video_id ?? '')})`,
                );
                break;
            case 'Bullets':
                for (const item of asArray(props.items)) {
                    lines.push(`- ${String(item.text ?? '')}`);
                }

                break;
            case 'Carousel':
                for (const slide of asArray(props.slides)) {
                    lines.push(image(slide));
                }

                break;
            case 'QA':
                for (const item of asArray(props.items)) {
                    lines.push(`### ${String(item.question ?? '')}`);
                    lines.push(String(item.answer ?? ''));
                }

                break;
            case 'Cta':
                lines.push(
                    `[${String(props.label ?? '')}](${safeHref(String(props.href ?? '')) ?? ''})`,
                );
                break;
            default:
                break;
        }

        lines.push('');
    }

    return `${lines.join('\n').trim()}\n`;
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
