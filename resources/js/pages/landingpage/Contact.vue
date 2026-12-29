<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    Clock,
    Headset,
    MapPin,
    MessageSquare,
    Plus,
    Save,
    Share2,
    Trash2,
} from 'lucide-vue-next';

interface Baris {
    day: string;
    time: string;
}
interface Sosmed {
    icon: string;
    link: string;
}
interface Topik {
    icon: string;
    label: string;
}

interface ContactData {
    hero_title: string;
    hero_subtitle: string;
    info_title: string;
    info_desc: string;
    whatsapp_label: string;
    phone: string;
    email: string;
    address: string;
    maps_link: string | null;
    social_links: Sosmed[];
    hours: Baris[];
    form_title: string;
    form_desc: string;
    topics: Topik[];
}

const props = defineProps<{
    data: ContactData;
    formEmail: string;
    storeEmail: string;
}>();

const form = useForm({
    _method: 'PUT',
    hero_title: props.data?.hero_title ?? '',
    hero_subtitle: props.data?.hero_subtitle ?? '',
    info_title: props.data?.info_title ?? '',
    info_desc: props.data?.info_desc ?? '',
    whatsapp_label: props.data?.whatsapp_label ?? '',
    phone: props.data?.phone ?? '',
    email: props.data?.email ?? '',
    address: props.data?.address ?? '',
    maps_link: props.data?.maps_link ?? '',
    social_links: props.data?.social_links?.length
        ? props.data.social_links.map((s) => ({ ...s }))
        : [],
    hours: props.data?.hours?.length
        ? props.data.hours.map((h) => ({ ...h }))
        : [{ day: '', time: '' }],
    form_title: props.data?.form_title ?? '',
    form_desc: props.data?.form_desc ?? '',
    contact_form_email: props.formEmail ?? '',
    topics: props.data?.topics?.length
        ? props.data.topics.map((t) => ({ ...t }))
        : [{ icon: '', label: '' }],
});

const addSocial = () => form.social_links.push({ icon: '', link: '' });
const removeSocial = (i: number) => form.social_links.splice(i, 1);

const addHour = () => form.hours.push({ day: '', time: '' });
const removeHour = (i: number) => form.hours.splice(i, 1);
const addTopic = () => form.topics.push({ icon: '', label: '' });
const removeTopic = (i: number) => form.topics.splice(i, 1);

const submit = () => {
    form.post(route('landingpage.contact.update'), { preserveScroll: true });
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Kontak', href: '#' },
];
</script>

<template>
    <Head title="Pengaturan Halaman Kontak" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        Halaman Kontak
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Isi halaman
                        <code class="text-xs">/contact</code> — kartu Hubungi
                        Kami, jam operasional, dan form pesan.
                    </p>
                </div>
                <Button type="submit" :disabled="form.processing">
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <div class="space-y-6">
                    <!-- Judul halaman -->
                    <Card>
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Headset class="h-4 w-4 text-primary" /> Judul
                                Halaman
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-1.5">
                                <Label>Judul</Label>
                                <Input
                                    v-model="form.hero_title"
                                    placeholder="Kontak & Help Support"
                                />
                                <p
                                    v-if="form.errors.hero_title"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.hero_title }}
                                </p>
                            </div>
                            <div class="space-y-1.5">
                                <Label>Subjudul</Label>
                                <Textarea
                                    v-model="form.hero_subtitle"
                                    :rows="2"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Kartu Hubungi Kami -->
                    <Card>
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <MapPin class="h-4 w-4 text-primary" /> Kartu
                                Hubungi Kami
                            </CardTitle>
                            <CardDescription>
                                Nomor &amp; pesan WhatsApp-nya diatur terpusat di
                                <Link
                                    :href="route('admin-settings.profile.index')"
                                    class="font-medium text-primary underline underline-offset-2"
                                    >Setelan → Profil Toko</Link
                                >.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-1.5">
                                <Label>Judul kartu</Label>
                                <Input
                                    v-model="form.info_title"
                                    placeholder="Hubungi Kami"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Keterangan</Label>
                                <Textarea v-model="form.info_desc" :rows="2" />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Keterangan baris WhatsApp</Label>
                                <Input
                                    v-model="form.whatsapp_label"
                                    placeholder="Balasan tercepat"
                                />
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="space-y-1.5">
                                    <Label>Telepon</Label>
                                    <Input
                                        v-model="form.phone"
                                        placeholder="0812-8009-7479"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <Label>Email</Label>
                                    <Input
                                        v-model="form.email"
                                        placeholder="info@jayapc.com"
                                    />
                                    <p
                                        v-if="form.errors.email"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.email }}
                                    </p>
                                </div>
                            </div>
                            <div class="space-y-1.5">
                                <Label>Alamat</Label>
                                <Textarea
                                    v-model="form.address"
                                    :rows="2"
                                    placeholder="Jakarta, Indonesia"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Tautan Google Maps (opsional)</Label>
                                <Input
                                    v-model="form.maps_link"
                                    placeholder="https://maps.app.goo.gl/..."
                                />
                                <p class="text-xs text-muted-foreground">
                                    Kalau diisi, alamat jadi tautan yang bisa
                                    diklik.
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Ikuti Kami -->
                    <Card>
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Share2 class="h-4 w-4 text-primary" />
                                    Ikuti Kami
                                </CardTitle>
                                <CardDescription class="mt-1">
                                    Ikon di bagian bawah kartu Hubungi Kami.
                                    Kosongkan semua kalau tidak mau ditampilkan.
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addSocial"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div
                                v-for="(sos, i) in form.social_links"
                                :key="i"
                                class="flex items-end gap-2 rounded-lg border bg-muted/20 p-3"
                            >
                                <div class="grid flex-1 grid-cols-3 gap-2">
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Ikon</Label
                                        >
                                        <Input
                                            v-model="sos.icon"
                                            placeholder="instagram"
                                            class="font-mono text-xs"
                                        />
                                    </div>
                                    <div class="col-span-2 space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Tautan</Label
                                        >
                                        <Input
                                            v-model="sos.link"
                                            placeholder="https://instagram.com/jaya_pc"
                                        />
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-9 w-9 text-destructive"
                                    @click="removeSocial(i)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Ikon: instagram, facebook, youtube, tiktok, x,
                                whatsapp — atau kelas Font Awesome utuh.
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div class="space-y-6">
                    <!-- Jam operasional -->
                    <Card>
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <Clock class="h-4 w-4 text-primary" /> Jam
                                    Operasional
                                </CardTitle>
                                <CardDescription class="mt-1">
                                    Tulis "Tutup" di kolom jam untuk hari libur.
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addHour"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <div
                                v-for="(row, i) in form.hours"
                                :key="i"
                                class="flex items-end gap-2 rounded-lg border bg-muted/20 p-3"
                            >
                                <div class="grid flex-1 grid-cols-2 gap-2">
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Hari</Label
                                        >
                                        <Input
                                            v-model="row.day"
                                            placeholder="Senin – Jumat"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Jam</Label
                                        >
                                        <Input
                                            v-model="row.time"
                                            placeholder="09.00 – 18.00 WIB"
                                        />
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-9 w-9 text-destructive"
                                    @click="removeHour(i)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Form pesan -->
                    <Card>
                        <CardHeader
                            class="flex flex-row items-center justify-between"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <MessageSquare
                                        class="h-4 w-4 text-primary"
                                    />
                                    Form Pesan
                                </CardTitle>
                                <CardDescription class="mt-1">
                                    Topik jadi pilihan yang diketuk pengunjung.
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addTopic"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-1.5">
                                <Label>Judul</Label>
                                <Input
                                    v-model="form.form_title"
                                    placeholder="Kirim Pesan"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label>Keterangan</Label>
                                <Textarea v-model="form.form_desc" :rows="2" />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="contact_form_email"
                                    >Email Penerima Pesan</Label
                                >
                                <Input
                                    id="contact_form_email"
                                    v-model="form.contact_form_email"
                                    type="email"
                                    :placeholder="storeEmail || 'cs@domain.com'"
                                    aria-describedby="contact_form_email_hint"
                                />
                                <p
                                    v-if="form.errors.contact_form_email"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.contact_form_email }}
                                </p>
                                <p
                                    id="contact_form_email_hint"
                                    class="text-xs text-muted-foreground"
                                >
                                    <template v-if="storeEmail">
                                        Kalau kosong, pesan masuk ke email toko
                                        ({{ storeEmail }}).
                                    </template>
                                    <template v-else>
                                        Wajib diisi: email toko di Profil Toko
                                        juga kosong, jadi form belum bisa
                                        menerima pesan.
                                    </template>
                                </p>
                            </div>

                            <div
                                v-for="(topic, i) in form.topics"
                                :key="i"
                                class="flex items-end gap-2 rounded-lg border bg-muted/20 p-3"
                            >
                                <div class="grid flex-1 grid-cols-2 gap-2">
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Label</Label
                                        >
                                        <Input
                                            v-model="topic.label"
                                            placeholder="Konsultasi Produk"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Ikon</Label
                                        >
                                        <Input
                                            v-model="topic.icon"
                                            placeholder="fa-solid fa-microchip"
                                            class="font-mono text-xs"
                                        />
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-9 w-9 text-destructive"
                                    @click="removeTopic(i)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
