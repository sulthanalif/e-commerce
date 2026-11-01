<script setup lang="ts">
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const props = defineProps<{
    items: NavItem[];
}>();

const manualOpen = ref<Record<string, boolean>>({});

const isOpen = (item: NavItem) =>
    item.isActive || (manualOpen.value[item.title] ?? false);

const toggle = (item: NavItem, val: boolean) => {
    if (!item.isActive) {
        manualOpen.value[item.title] = val;
    }
};

// When navigation changes isActive, close groups that became inactive (if not manually kept open)
watch(
    () => props.items.map((i) => i.isActive),
    () => {
        props.items.forEach((item) => {
            if (item.isActive) {
                manualOpen.value[item.title] = false;
            }
        });
    },
);
</script>

<template>
    <SidebarGroup>
        <SidebarGroupLabel>Platform</SidebarGroupLabel>
        <SidebarMenu>
            <template v-for="item in items" :key="item.title">
                <Collapsible
                    v-if="item.items && item.items.length > 0"
                    as-child
                    :open="isOpen(item)"
                    @update:open="(val: boolean) => toggle(item, val)"
                    class="group/collapsible"
                >
                    <SidebarMenuItem>
                        <CollapsibleTrigger as-child>
                            <SidebarMenuButton
                                :tooltip="item.title"
                                :is-active="item.isActive"
                                v-bind="
                                    item.dataTour
                                        ? { 'data-tour': item.dataTour }
                                        : {}
                                "
                            >
                                <component :is="item.icon" v-if="item.icon" />
                                <span>{{ item.title }}</span>
                                <ChevronRight
                                    class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                                />
                            </SidebarMenuButton>
                        </CollapsibleTrigger>

                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem
                                    v-for="subItem in item.items"
                                    :key="subItem.title"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="subItem.isActive"
                                        v-bind="
                                            subItem.dataTour
                                                ? {
                                                      'data-tour':
                                                          subItem.dataTour,
                                                  }
                                                : {}
                                        "
                                    >
                                        <Link :href="subItem.href">
                                            <span>{{ subItem.title }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </SidebarMenuItem>
                </Collapsible>

                <SidebarMenuItem v-else>
                    <!-- action-type: button tanpa navigasi -->
                    <SidebarMenuButton
                        v-if="item.action"
                        :tooltip="item.title"
                        :is-active="item.isActive"
                        v-bind="
                            item.dataTour ? { 'data-tour': item.dataTour } : {}
                        "
                        @click="item.action()"
                    >
                        <component :is="item.icon" v-if="item.icon" />
                        <span>{{ item.title }}</span>
                    </SidebarMenuButton>

                    <!-- link-type normal -->
                    <SidebarMenuButton
                        v-else
                        as-child
                        :tooltip="item.title"
                        :is-active="item.isActive"
                        v-bind="
                            item.dataTour ? { 'data-tour': item.dataTour } : {}
                        "
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" v-if="item.icon" />
                            <span>{{ item.title }}</span>
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuBadge
                        v-if="item.badge"
                        class="bg-primary text-primary-foreground"
                        >{{ item.badge > 99 ? '99+' : item.badge }}</SidebarMenuBadge
                    >
                </SidebarMenuItem>
            </template>
        </SidebarMenu>
    </SidebarGroup>
</template>
