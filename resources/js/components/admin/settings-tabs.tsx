import { ViewTabs } from '@/components/admin/view-tabs';

const pages = {
    general: '/admin/settings',
    delivery: '/admin/delivery',
    staff: '/admin/staff',
} as const;

/** Switches between the owner-only settings pages. */
export function SettingsTabs({ current }: { current: keyof typeof pages }) {
    return (
        <ViewTabs
            label="Settings pages"
            current={current}
            views={[
                { value: 'general', label: 'Shop and site', count: null },
                { value: 'delivery', label: 'Delivery', count: null },
                { value: 'staff', label: 'Staff', count: null },
            ]}
            href={(view) => pages[view as keyof typeof pages]}
        />
    );
}
