import { ViewTabs } from '@/components/admin/view-tabs';

/** Switches between the owner-only settings pages. */
export function SettingsTabs({ current }: { current: 'general' | 'delivery' }) {
    return (
        <ViewTabs
            label="Settings pages"
            current={current}
            views={[
                { value: 'general', label: 'Shop and site', count: null },
                { value: 'delivery', label: 'Delivery', count: null },
            ]}
            href={(view) =>
                view === 'delivery' ? '/admin/delivery' : '/admin/settings'
            }
        />
    );
}
