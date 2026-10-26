import type { PuckData } from './types';

/**
 * The domain is PHP, so an empty Puck map (`root.props`, `zones`) arrives as `[]`.
 * Puck and the Zod schema expect objects.
 */
export function normalizePuckData(value: unknown): unknown {
    if (typeof value !== 'object' || value === null) {
        return value;
    }

    const data = value as Partial<PuckData> & Record<string, unknown>;
    const root = (data.root ?? {}) as { props?: unknown };

    return {
        ...data,
        root: { ...root, props: Array.isArray(root.props) ? {} : (root.props ?? {}) },
        content: data.content ?? [],
        zones: Array.isArray(data.zones) ? {} : (data.zones ?? {}),
    };
}
