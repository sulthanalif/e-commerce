<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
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
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Folder, LayoutGrid, Users, ShieldCheck, Tag } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage();

const userPermissions = computed(() => {
    return (page.props.auth as any).permissions || [];
});

const can = (permission: string | string[]) => {
    if (Array.isArray(permission)) {
        return permission.some(p => userPermissions.value.includes(p));
    }

    return userPermissions.value.includes(permission);
}

interface NavItemWithPermission extends NavItem {
    permission?: string | string[];
}

const rawMainNavItems: NavItemWithPermission[] = [
    {
        title: 'Dashboard',
        href: route('dashboard'),
        icon: LayoutGrid,
        isActive: route().current('dashboard'),
        permission: 'dashboard',
    },
    {
        title: 'Diskon',
        href: route('discounts.index'),
        icon: Tag,
        isActive: route().current('discounts.*'),
    },
    {
        title: 'Master',
        href: '#',
        icon: Folder,
        isActive: route().current('master.*'),
        permission: ['category-page', 'product-page'],
        items: [
            {
                title: 'Categories',
                href: route('master.categories.index'),
                isActive: route().current('master.categories.*'),
                permission: 'category-page',
            },
            {
                title: 'Products',
                href: route('master.products.index'),
                isActive: route().current('master.products.*'),
                permission: 'product-page',
            },
            {
                title: 'Brands',
                href: route('master.brands.index'),
                isActive: route().current('master.brands.*'),
                permission: 'brand-page',
            }
        ]
    },
    {
        title: 'Landingpage',
        href: '#',
        icon: Folder,
        isActive: route().current('landingpage.*'),
        permission: ['landingpage-page'],
        items: [
            {
                title: 'Header',
                href: route('landingpage.header.index'),
                isActive: route().current('landingpage.header.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Partner Brand',
                href: route('landingpage.partner-brand.index'),
                isActive: route().current('landingpage.partner-brand.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Gaming PC Indonesia',
                href: route('landingpage.gaming-pc.index'),
                isActive: route().current('landingpage.gaming-pc.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Telusuri Kategori',
                href: route('landingpage.searching-category.index'),
                isActive: route().current('landingpage.searching-category.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Produk Unggulan',
                href: route('landingpage.featured-section.index'),
                isActive: route().current('landingpage.featured-section.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Keunggulan Kami',
                href: route('landingpage.why-choose-us.index'),
                isActive: route().current('landingpage.why-choose-us.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Testimonial',
                href: route('landingpage.testimonial.index'),
                isActive: route().current('landingpage.testimonial.index'),
                permission: 'landingpage-page',
            },
            {
                title: 'Footer',
                href: route('landingpage.footer.index'),
                isActive: route().current('landingpage.footer.index'),
                permission: 'landingpage-page',
            }
        ],
    },
    {
        title: 'Authentication',
        href: '#',
        icon: ShieldCheck,
        isActive: route().current('users.*') || route().current('roles.*') || route().current('permissions.*'),
        permission: ['user-page', 'role-page', 'permission-page'],
        items: [
            {
                title: 'Users',
                href: route('users.index'),
                isActive: route().current('users.*'),
                permission: 'user-page',
            },
            {
                title: 'Roles',
                href: route('roles.index'),
                isActive: route().current('roles.*'),
                permission: 'role-page',
            },
            {
                title: 'Permissions',
                href: route('permissions.index'),
                isActive: route().current('permissions.*'),
                permission: 'permission-page',
            },
        ]
    },
];

const mainNavItems = computed(() => {
    return rawMainNavItems.map(item => {
        if (item.items) {
            const filteredChildren = item.items.filter(child => {
                return !child.permission || can(child.permission);
            });

            return {
                ...item,
                items: filteredChildren
            };
        }

        return item;
    }).filter(item => {

        if (item.permission && !can(item.permission)) {
            return false;
        }

        if (item.items) {
            return item.items.length > 0;
        }

        return true;
    });
});

const footerNavItems: NavItem[] = [
    // {
    //     title: 'Github Repo',
    //     href: 'https://github.com/laravel/vue-starter-kit',
    //     icon: Folder,
    // },
    // {
    //     title: 'Documentation',
    //     href: 'https://laravel.com/docs/starter-kits#vue',
    //     icon: BookOpen,
    // },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
