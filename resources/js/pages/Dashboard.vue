<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

// Import Komponen Shadcn-vue
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { 
    Table, 
    TableBody, 
    TableCell, 
    TableHead, 
    TableHeader, 
    TableRow 
} from '@/components/ui/table';

// Icons
import { 
    DollarSign, 
    Users, 
    CreditCard, 
    Activity, 
    Download, 
    Plus, 
    ArrowUpRight 
} from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
];

// Data Dummy Penjualan
const recentSales = [
    { name: 'Sultan Alif', email: 'alif@example.com', amount: '+Rp 1.500.000', status: 'Success', initial: 'SA' },
    { name: 'Putri Salma', email: 'salma@example.com', amount: '+Rp 250.000', status: 'Pending', initial: 'PS' },
    { name: 'Pangeran Surya', email: 'surya@example.com', amount: '+Rp 450.000', status: 'Success', initial: 'PY' },
    { name: 'Ratu Atika', email: 'atika@example.com', amount: '+Rp 120.000', status: 'Success', initial: 'RA' },
];
</script>

<template>
    <Head title="Sales Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 space-y-4 p-8 pt-6">
            
            <div class="flex items-center justify-between space-y-2">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Dashboard</h2>
                    <p class="text-muted-foreground italic">Laporan penjualan dan pelanggan.</p>
                </div>
                <div class="flex items-center space-x-2">
                    <Button variant="outline" size="sm">
                        <Download class="mr-2 h-4 w-4" /> Unduh Laporan
                    </Button>
                    <Button size="sm" class="bg-primary text-primary-foreground hover:opacity-90">
                        <Plus class="mr-2 h-4 w-4" /> Transaksi Baru
                    </Button>
                </div>
            </div>

            <Tabs default-value="overview" class="space-y-4">
                <TabsList class="bg-secondary/50">
                    <TabsTrigger value="overview">Ringkasan</TabsTrigger>
                    <TabsTrigger value="analytics">Analitik</TabsTrigger>
                    <TabsTrigger value="reports">Laporan</TabsTrigger>
                </TabsList>

                <TabsContent value="overview" class="space-y-4">
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium">Total Pendapatan</CardTitle>
                                <DollarSign class="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold text-primary">Rp 45.231.890</div>
                                <p class="text-xs text-muted-foreground">+20.1% dari bulan lalu</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium">Pelanggan Baru</CardTitle>
                                <Users class="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold">+2.350</div>
                                <p class="text-xs text-muted-foreground">+180.1% dari bulan lalu</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium">Penjualan</CardTitle>
                                <CreditCard class="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold">+12,234</div>
                                <p class="text-xs text-muted-foreground">+19% dari bulan lalu</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle class="text-sm font-medium">Aktif Sekarang</CardTitle>
                                <Activity class="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div class="text-2xl font-bold">+573</div>
                                <p class="text-xs text-muted-foreground">+201 sejak jam terakhir</p>
                            </CardContent>
                        </Card>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-7">
                        
                        <Card class="col-span-4">
                            <CardHeader>
                                <CardTitle>Pendapatan</CardTitle>
                            </CardHeader>
                            <CardContent class="pl-2">
                                <div class="h-[350px] w-full flex items-end justify-around px-4">
                                    <div v-for="(h, i) in [40, 60, 35, 80, 50, 90, 70, 85, 40, 95, 60, 80]" :key="i" 
                                        class="w-[6%] bg-primary/20 rounded-t-sm transition-all hover:bg-primary cursor-pointer"
                                        :style="{ height: h + '%' }">
                                    </div>
                                </div>
                                <div class="flex justify-between mt-4 px-4 text-xs text-muted-foreground font-medium">
                                    <span>Jan</span><span>Mar</span><span>Mei</span><span>Jul</span><span>Sep</span><span>Des</span>
                                </div>
                            </CardContent>
                        </Card>

                        <Card class="col-span-3">
                            <CardHeader>
                                <CardTitle>Penjualan Terakhir</CardTitle>
                                <CardDescription>Ada 265 penjualan bulan ini.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div class="space-y-8">
                                    <div v-for="sale in recentSales" :key="sale.email" class="flex items-center">
                                        <Avatar class="h-9 w-9">
                                            <AvatarFallback class="bg-secondary text-primary font-bold">{{ sale.initial }}</AvatarFallback>
                                        </Avatar>
                                        <div class="ml-4 space-y-1">
                                            <p class="text-sm font-medium leading-none">{{ sale.name }}</p>
                                            <p class="text-sm text-muted-foreground">{{ sale.email }}</p>
                                        </div>
                                        <div class="ml-auto font-medium text-primary">
                                            {{ sale.amount }}
                                        </div>
                                    </div>
                                </div>
                                <Button variant="ghost" class="w-full mt-6 text-primary hover:bg-primary/5">
                                    Lihat Semua <ArrowUpRight class="ml-2 h-4 w-4" />
                                </Button>
                            </CardContent>
                        </Card>
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AppLayout>
</template>