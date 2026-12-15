import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    ChartColumn,
    ExternalLink,
    FileText,
    Inbox,
    LayoutGrid,
    Mail,
    MailOpen,
    Settings,
    ShoppingBag,
    TicketPercent,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [
    { title: 'View website', href: '/', icon: ExternalLink },
];

export function AppSidebar() {
    const { auth, inboxUnread } = usePage().props;
    const can = auth.can;

    // Each staff role sees only its own sections; the routes enforce the same rules.
    const mainNavItems: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        { title: 'Enquiries', href: '/admin/enquiries', icon: Inbox },
        ...(can?.orders
            ? [
                  { title: 'Orders', href: '/admin/orders', icon: ShoppingBag },
                  {
                      title: 'Products',
                      href: '/admin/products',
                      icon: BookOpen,
                  },
                  {
                      title: 'Discount codes',
                      href: '/admin/discounts',
                      icon: TicketPercent,
                  },
              ]
            : []),
        ...(can?.inbox
            ? [
                  {
                      title: 'Inbox',
                      href: '/admin/inbox',
                      icon: MailOpen,
                      badge: inboxUnread,
                  },
              ]
            : []),
        ...(can?.events
            ? [{ title: 'Events', href: '/admin/events', icon: CalendarDays }]
            : []),
        ...(can?.content
            ? [{ title: 'Content', href: '/admin/posts', icon: FileText }]
            : []),
        ...(can?.settings
            ? [
                  {
                      title: 'Sales report',
                      href: '/admin/reports/sales',
                      icon: ChartColumn,
                  },
                  { title: 'Emails', href: '/admin/emails', icon: Mail },
                  {
                      title: 'Settings',
                      href: '/admin/settings',
                      icon: Settings,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
