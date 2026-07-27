import type { ReactNode } from 'react';

const iconClass = 'h-5 w-5';

function Svg({
    children,
    className = iconClass,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <svg
            className={className}
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            aria-hidden
        >
            {children}
        </svg>
    );
}

export function WizardStepIcon({
    stepKey,
    className = iconClass,
}: {
    stepKey: string;
    className?: string;
}) {
    switch (stepKey) {
        case 'register':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0"
                    />
                </Svg>
            );
        case 'store':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M13.5 21v-7.5A.75.75 0 0114.25 12h4.5a.75.75 0 01.75.75V21M3 10.5l9-7.5 9 7.5M4.5 10.5V21h15V10.5"
                    />
                </Svg>
            );
        case 'template':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M3.75 6A2.25 2.25 0 016 3.75h12A2.25 2.25 0 0120.25 6v12A2.25 2.25 0 0118 20.25H6A2.25 2.25 0 013.75 18V6zM3.75 9h16.5"
                    />
                </Svg>
            );
        case 'customize':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"
                    />
                </Svg>
            );
        case 'payment':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"
                    />
                </Svg>
            );
        case 'telegram':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M6 12a6 6 0 1112 0 6 6 0 01-12 0zm6-9v1.5M6.34 6.34l1.06 1.06M3 12h1.5m1.84 5.66l1.06-1.06M12 19.5V21m5.66-3.34l-1.06-1.06M19.5 12H21m-3.34-5.66l-1.06 1.06"
                    />
                </Svg>
            );
        case 'category':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M3.75 6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l1.122 1.12A1.5 1.5 0 0014.122 6H18A2.25 2.25 0 0120.25 8.25v9A2.25 2.25 0 0118 19.75H6A2.25 2.25 0 013.75 17.5V6z"
                    />
                </Svg>
            );
        case 'product':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M21 7.5l-9-4.5-9 4.5m18 0l-9 4.5m9-4.5v9l-9 4.5m0-9L3 7.5m9 4.5v9M3 7.5v9l9 4.5"
                    />
                </Svg>
            );
        case 'billing':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"
                    />
                </Svg>
            );
        case 'finish':
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </Svg>
            );
        default:
            return (
                <Svg className={className}>
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={1.75}
                        d="M12 6v12m6-6H6"
                    />
                </Svg>
            );
    }
}
