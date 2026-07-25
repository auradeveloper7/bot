import { PLATFORM_OWNER_NAV } from '@/Components/App/navConfig';

/**
 * Canonical Platform Admin destinations — kept for imports that expect
 * PLATFORM_NAV_LINKS. The live navigation is rendered once via AppShell
 * (PLATFORM_OWNER_NAV) to avoid duplicate strips.
 */
export const PLATFORM_NAV_LINKS = PLATFORM_OWNER_NAV.map((item) => ({
    href: item.href,
    key: item.labelKey,
    active: item.active,
}));

/** In-page strip disabled — AppShell is the single Platform navigation source. */
export default function PlatformNav() {
    return null;
}
