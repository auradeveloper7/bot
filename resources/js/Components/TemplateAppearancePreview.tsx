import { CSSProperties } from 'react';

type Appearance = {
    layout: string;
    theme: {
        primary_color: string;
        secondary_color: string;
        background_color: string;
        text_color: string;
        font_family: string;
        border_radius: string;
    };
    header: {
        show_logo: boolean;
        show_store_name: boolean;
        style: string;
    };
    product_grid: {
        columns: number;
        show_price: boolean;
        card_style: string;
    };
};

const radiusMap: Record<string, string> = {
    none: '0',
    sm: '0.25rem',
    md: '0.5rem',
    lg: '0.75rem',
};

const fontMap: Record<string, string> = {
    sans: 'ui-sans-serif, system-ui, sans-serif',
    serif: 'ui-serif, Georgia, serif',
    display: 'ui-sans-serif, system-ui, sans-serif',
};

/**
 * Single reusable appearance preview — configuration-driven, no per-template codebases.
 */
export default function TemplateAppearancePreview({
    appearance,
    storeName = 'Demo Store',
}: {
    appearance: Appearance;
    storeName?: string;
}) {
    const radius = radiusMap[appearance.theme.border_radius] ?? '0.5rem';
    const style: CSSProperties = {
        backgroundColor: appearance.theme.background_color,
        color: appearance.theme.text_color,
        fontFamily: fontMap[appearance.theme.font_family] ?? fontMap.sans,
        borderRadius: radius,
    };

    const columns = appearance.product_grid.columns;
    const placeholders = Array.from({ length: columns }, (_, i) => i + 1);

    return (
        <div className="overflow-hidden border border-gray-200 shadow-sm" style={style}>
            <div
                className={
                    appearance.header.style === 'banner'
                        ? 'px-4 py-6'
                        : 'px-4 py-3'
                }
                style={{ backgroundColor: appearance.theme.primary_color, color: '#fff' }}
            >
                <div className="flex items-center gap-3">
                    {appearance.header.show_logo && (
                        <div
                            className="flex h-10 w-10 items-center justify-center text-xs font-semibold"
                            style={{
                                backgroundColor: appearance.theme.secondary_color,
                                borderRadius: radius,
                            }}
                        >
                            Logo
                        </div>
                    )}
                    {appearance.header.show_store_name && (
                        <div className="text-lg font-semibold">{storeName}</div>
                    )}
                </div>
                <div className="mt-1 text-xs opacity-80">
                    Layout: {appearance.layout}
                </div>
            </div>

            <div
                className="grid gap-3 p-4"
                style={{
                    gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))`,
                }}
            >
                {placeholders.map((n) => (
                    <div
                        key={n}
                        className="p-3"
                        style={{
                            borderRadius: radius,
                            border:
                                appearance.product_grid.card_style === 'outlined'
                                    ? `1px solid ${appearance.theme.secondary_color}`
                                    : 'none',
                            backgroundColor:
                                appearance.product_grid.card_style === 'flat'
                                    ? appearance.theme.secondary_color + '22'
                                    : '#ffffffaa',
                        }}
                    >
                        <div className="mb-2 h-16 rounded bg-white/40" />
                        <div className="text-sm font-medium">Sample {n}</div>
                        {appearance.product_grid.show_price && (
                            <div
                                className="mt-1 text-sm font-semibold"
                                style={{ color: appearance.theme.primary_color }}
                            >
                                120,000
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </div>
    );
}
