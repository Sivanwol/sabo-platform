export type TableLook = 'default' | 'striped' | 'clean' | 'strong';
export type TableTextSize = 'inherit' | 'sm' | 'md' | 'lg';
export type TableTextAlign = 'inherit' | 'start' | 'center';
export type TableTextWeight = 'inherit' | 'normal' | 'bold';
export type TableBorders = 'inherit' | 'on' | 'off';
export type TableHeaderFill = 'inherit' | 'on' | 'off';
export type TableRowStripe = 'inherit' | 'on' | 'off';

export type TableStyleProps = {
    look?: TableLook;
    textSize?: TableTextSize;
    textAlign?: TableTextAlign;
    textWeight?: TableTextWeight;
    borders?: TableBorders;
    headerFill?: TableHeaderFill;
    rowStripe?: TableRowStripe;
};

type Resolved = {
    textSize: 'sm' | 'md' | 'lg';
    textAlign: 'start' | 'center';
    textWeight: 'normal' | 'bold';
    borders: boolean;
    headerFill: boolean;
    rowStripe: boolean;
};

const LOOKS: Record<TableLook, Resolved> = {
    default: {
        textSize: 'sm',
        textAlign: 'start',
        textWeight: 'normal',
        borders: true,
        headerFill: true,
        rowStripe: false,
    },
    striped: {
        textSize: 'sm',
        textAlign: 'start',
        textWeight: 'normal',
        borders: true,
        headerFill: true,
        rowStripe: true,
    },
    clean: {
        textSize: 'sm',
        textAlign: 'start',
        textWeight: 'normal',
        borders: false,
        headerFill: false,
        rowStripe: false,
    },
    strong: {
        textSize: 'md',
        textAlign: 'start',
        textWeight: 'bold',
        borders: true,
        headerFill: true,
        rowStripe: false,
    },
};

/** Merge the named look with per-field overrides. Missing props keep the look. */
export function resolveTableStyles(props: TableStyleProps): Resolved {
    const base = LOOKS[props.look && props.look in LOOKS ? props.look : 'default'];

    return {
        textSize:
            props.textSize && props.textSize !== 'inherit' ? props.textSize : base.textSize,
        textAlign:
            props.textAlign && props.textAlign !== 'inherit' ? props.textAlign : base.textAlign,
        textWeight:
            props.textWeight && props.textWeight !== 'inherit'
                ? props.textWeight
                : base.textWeight,
        borders:
            props.borders && props.borders !== 'inherit' ? props.borders === 'on' : base.borders,
        headerFill:
            props.headerFill && props.headerFill !== 'inherit'
                ? props.headerFill === 'on'
                : base.headerFill,
        rowStripe:
            props.rowStripe && props.rowStripe !== 'inherit'
                ? props.rowStripe === 'on'
                : base.rowStripe,
    };
}

export const TEXT_SIZE_CLASS = {
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-lg',
} as const;
