<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    HelpCircle,
    Mail,
    MessageCircle,
    Phone,
    Plus,
    Save,
    Settings,
    Trash2,
} from 'lucide-vue-next';

interface FaqItem {
    question: string;
    answer: string;
}

interface HelpSupportData {
    id: string;
    hero_title: string;
    hero_subtitle: string;
    is_team_online: boolean;
    open_time: string;
    close_time: string;
    online_label: string;
    whatsapp_number: string;
    whatsapp_message: string;
    whatsapp_cta_label: string;
    whatsapp_cta_desc: string;
    phone_number: string;
    email_address: string;
    faq: FaqItem[];
    footer_text: string;
}

const defaultFaq: FaqItem[] = [
    {
        question: 'Berapa lama estimasi pengiriman?',
        answer: 'Estimasi pengiriman 2–5 hari kerja untuk area Jakarta, dan 3–7 hari kerja untuk luar Jakarta.',
    },
    {
        question: 'Apakah barang bergaransi resmi?',
        answer: 'Ya, semua produk yang kami jual bergaransi resmi dari distributor atau produsen bersangkutan.',
    },
    {
        question: 'Bagaimana cara cek status pesanan?',
        answer: 'Kamu bisa cek status pesanan melalui halaman Lacak Pesanan di website kami menggunakan nomor order.',
    },
];

const normalizeFaq = (raw: any[]): FaqItem[] => {
    return raw.map((item) =>
        typeof item === 'string'
            ? { question: item, answer: '' }
            : { question: item.question ?? '', answer: item.answer ?? '' },
    );
};

const props = defineProps<{ data: HelpSupportData }>();

const form = useForm({
    _method: 'PUT',
    hero_title: props.data?.hero_title ?? 'Ada yang bisa kami bantu?',
    hero_subtitle:
        props.data?.hero_subtitle ??
        'Tim Jaya PC siap membantu Senin–Sabtu, 09.00–18.00 WIB',
    is_team_online: props.data?.is_team_online ?? true,
    open_time: props.data?.open_time ?? '09:00',
    close_time: props.data?.close_time ?? '18:00',
    online_label: props.data?.online_label ?? 'Tim online sekarang',
    whatsapp_number: props.data?.whatsapp_number ?? '6281288977479',
    whatsapp_message:
        props.data?.whatsapp_message ?? 'Halo Jaya PC, saya ingin bertanya.',
    whatsapp_cta_label: props.data?.whatsapp_cta_label ?? 'Chat via WhatsApp',
    whatsapp_cta_desc:
        props.data?.whatsapp_cta_desc ?? 'Respon cepat dalam hitungan menit',
    phone_number: props.data?.phone_number ?? '0812-8897-7479',
    email_address: props.data?.email_address ?? 'info@jayapc.com',
    faq: props.data?.faq?.length ? normalizeFaq(props.data.faq) : defaultFaq,
    footer_text:
        props.data?.footer_text ?? 'Jaya PC — Garansi resmi semua produk.',
});

const addFaq = () => form.faq.push({ question: '', answer: '' });
const removeFaq = (i: number) => form.faq.splice(i, 1);

const submit = () => {
    form.put(route('landingpage.help-support.update'), {
        preserveScroll: true,
    });
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Help & Support', href: '#' },
];
</script>

<template>
    <Head title="Help & Support Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        Help &amp; Support
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola konten drawer bantuan yang muncul di halaman
                        depan.
                    </p>
                </div>
                <Button type="submit" :disabled="form.processing">
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <!-- Kolom kiri -->
                <div class="space-y-6">
                    <!-- Hero -->
                    <Card data-tour="lp-help-support-header">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Settings class="h-4 w-4 text-primary" /> Hero
                                Card
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label>Judul</Label>
                                <Input
                                    v-model="form.hero_title"
                                    placeholder="Ada yang bisa kami bantu?"
                                />
                                <p
                                    v-if="form.errors.hero_title"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.hero_title }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label>Subjudul</Label>
                                <Input
                                    v-model="form.hero_subtitle"
                                    placeholder="Tim Jaya PC siap membantu..."
                                />
                                <p
                                    v-if="form.errors.hero_subtitle"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.hero_subtitle }}
                                </p>
                            </div>
                            <div class="space-y-3 rounded-lg border p-3">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="relative inline-flex h-5 w-9 items-center"
                                    >
                                        <input
                                            id="is_active"
                                            type="checkbox"
                                            v-model="form.is_team_online"
                                            class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                        />
                                        <span
                                            class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                        ></span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">
                                            Status Tim Online
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground"
                                        >
                                            Tampilkan indikator online di drawer
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3 pt-1">
                                    <div class="space-y-1.5">
                                        <Label class="text-xs">Jam Buka</Label>
                                        <Input
                                            v-model="form.open_time"
                                            type="time"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label class="text-xs">Jam Tutup</Label>
                                        <Input
                                            v-model="form.close_time"
                                            type="time"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <Label>Label Status Online</Label>
                                <Input
                                    v-model="form.online_label"
                                    placeholder="Tim online sekarang"
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <!-- WhatsApp -->
                    <Card data-tour="lp-help-support-contact">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <MessageCircle class="h-4 w-4 text-green-600" />
                                WhatsApp
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label
                                    >Nomor WhatsApp
                                    <span class="text-xs text-muted-foreground"
                                        >(format internasional tanpa +, contoh:
                                        6281288977479)</span
                                    ></Label
                                >
                                <Input
                                    v-model="form.whatsapp_number"
                                    placeholder="6281288977479"
                                />
                                <p
                                    v-if="form.errors.whatsapp_number"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.whatsapp_number }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label>Pesan Default WA</Label>
                                <Input
                                    v-model="form.whatsapp_message"
                                    placeholder="Halo Jaya PC, saya ingin bertanya."
                                />
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Label Tombol</Label>
                                    <Input
                                        v-model="form.whatsapp_cta_label"
                                        placeholder="Chat via WhatsApp"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label>Deskripsi Tombol</Label>
                                    <Input
                                        v-model="form.whatsapp_cta_desc"
                                        placeholder="Respon cepat..."
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Kontak Lain -->
                    <Card data-tour="lp-help-support-other-contact">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <Phone class="h-4 w-4 text-primary" /> Kontak
                                Lain
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5"
                                    ><Phone class="h-3.5 w-3.5" /> Nomor
                                    Telepon</Label
                                >
                                <Input
                                    v-model="form.phone_number"
                                    placeholder="0812-8897-7479"
                                />
                                <p
                                    v-if="form.errors.phone_number"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.phone_number }}
                                </p>
                            </div>
                            <div class="space-y-2">
                                <Label class="flex items-center gap-1.5"
                                    ><Mail class="h-3.5 w-3.5" /> Email</Label
                                >
                                <Input
                                    v-model="form.email_address"
                                    type="email"
                                    placeholder="info@jayapc.com"
                                />
                                <p
                                    v-if="form.errors.email_address"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.email_address }}
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Kolom kanan -->
                <div class="space-y-6">
                    <!-- FAQ -->
                    <Card data-tour="lp-help-support-faq">
                        <CardHeader>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <HelpCircle class="h-4 w-4 text-primary" /> FAQ
                                Populer
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-3">
                            <p class="text-xs text-muted-foreground">
                                Pertanyaan &amp; jawaban yang ditampilkan di
                                drawer bantuan. Maks 8 item.
                            </p>

                            <div
                                v-for="(item, i) in form.faq"
                                :key="i"
                                class="space-y-2 rounded-lg border p-3"
                            >
                                <div class="flex items-center justify-between">
                                    <span
                                        class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                    >
                                        Pertanyaan {{ i + 1 }}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7 text-destructive"
                                        @click="removeFaq(i)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </Button>
                                </div>
                                <Input
                                    v-model="form.faq[i].question"
                                    :placeholder="`Pertanyaan ${i + 1}...`"
                                    class="text-sm"
                                />
                                <Textarea
                                    v-model="form.faq[i].answer"
                                    :placeholder="`Jawaban pertanyaan ${i + 1}...`"
                                    :rows="2"
                                    class="resize-none text-sm"
                                />
                            </div>

                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-full gap-1.5"
                                :disabled="form.faq.length >= 8"
                                @click="addFaq"
                            >
                                <Plus class="h-3.5 w-3.5" /> Tambah Pertanyaan
                            </Button>
                        </CardContent>
                    </Card>

                    <!-- Footer -->
                    <Card data-tour="lp-help-support-footer">
                        <CardHeader>
                            <CardTitle class="text-base"
                                >Teks Footer Drawer</CardTitle
                            >
                        </CardHeader>
                        <CardContent>
                            <Input
                                v-model="form.footer_text"
                                placeholder="Jaya PC — Garansi resmi semua produk."
                            />
                        </CardContent>
                    </Card>

                    <!-- Preview -->
                    <Card
                        data-tour="lp-help-support-preview"
                        class="overflow-hidden"
                    >
                        <CardHeader class="border-b bg-muted/40 px-4 py-2.5">
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="h-2.5 w-2.5 rounded-full bg-red-400"
                                ></span>
                                <span
                                    class="h-2.5 w-2.5 rounded-full bg-yellow-400"
                                ></span>
                                <span
                                    class="h-2.5 w-2.5 rounded-full bg-green-400"
                                ></span>
                                <span
                                    class="ml-2 font-mono text-xs text-muted-foreground"
                                    >preview — Help Drawer</span
                                >
                            </div>
                        </CardHeader>
                        <CardContent class="p-0">
                            <div
                                class="pointer-events-none space-y-3 p-4 text-xs select-none"
                                style="max-width: 320px; margin: 0 auto"
                            >
                                <!-- Hero card preview -->
                                <div
                                    style="
                                        background: linear-gradient(
                                            135deg,
                                            #0ea5e9,
                                            #0284c7
                                        );
                                        border-radius: 0.65rem;
                                        padding: 1rem;
                                        color: #fff;
                                    "
                                >
                                    <div
                                        style="
                                            font-size: 0.75rem;
                                            font-weight: 700;
                                            margin-bottom: 0.25rem;
                                            color: #fff;
                                        "
                                    >
                                        {{ form.hero_title }}
                                    </div>
                                    <div
                                        style="
                                            font-size: 0.6rem;
                                            color: rgba(255, 255, 255, 0.85);
                                            margin-bottom: 0.5rem;
                                        "
                                    >
                                        {{ form.hero_subtitle }}
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 0.35rem;
                                            flex-wrap: wrap;
                                        "
                                    >
                                        <div
                                            v-if="form.is_team_online"
                                            style="
                                                display: inline-flex;
                                                align-items: center;
                                                gap: 0.3rem;
                                                background: rgba(
                                                    255,
                                                    255,
                                                    255,
                                                    0.15
                                                );
                                                border-radius: 999px;
                                                padding: 0.2rem 0.5rem;
                                                font-size: 0.55rem;
                                                color: #fff;
                                            "
                                        >
                                            <span
                                                style="
                                                    width: 6px;
                                                    height: 6px;
                                                    border-radius: 50%;
                                                    background: #4ade80;
                                                    flex-shrink: 0;
                                                "
                                            ></span>
                                            {{ form.online_label }}
                                        </div>
                                        <div
                                            style="
                                                display: inline-flex;
                                                align-items: center;
                                                gap: 0.25rem;
                                                background: rgba(
                                                    255,
                                                    255,
                                                    255,
                                                    0.1
                                                );
                                                border-radius: 999px;
                                                padding: 0.2rem 0.5rem;
                                                font-size: 0.52rem;
                                                color: rgba(255, 255, 255, 0.9);
                                            "
                                        >
                                            🕐
                                            {{
                                                form.open_time.replace(
                                                    ':',
                                                    '.',
                                                )
                                            }}–{{
                                                form.close_time.replace(
                                                    ':',
                                                    '.',
                                                )
                                            }}
                                            WIB
                                        </div>
                                    </div>
                                </div>

                                <!-- WA button preview -->
                                <div
                                    style="
                                        background: #25d366;
                                        border-radius: 0.5rem;
                                        padding: 0.6rem 0.75rem;
                                        display: flex;
                                        align-items: center;
                                        gap: 0.5rem;
                                        color: #fff;
                                    "
                                >
                                    <span
                                        style="
                                            font-size: 0.65rem;
                                            font-weight: 700;
                                            color: #fff;
                                        "
                                        >{{ form.whatsapp_cta_label }}</span
                                    >
                                    <span
                                        style="
                                            font-size: 0.55rem;
                                            opacity: 0.85;
                                            margin-left: auto;
                                            color: #fff;
                                        "
                                        >{{ form.whatsapp_cta_desc }}</span
                                    >
                                </div>

                                <!-- Phone & Email preview -->
                                <div
                                    style="
                                        border: 1px solid #e5e7eb;
                                        border-radius: 0.5rem;
                                        padding: 0.6rem 0.75rem;
                                        font-size: 0.6rem;
                                        color: #374151;
                                    "
                                >
                                    📞 {{ form.phone_number }}
                                </div>
                                <div
                                    style="
                                        border: 1px solid #e5e7eb;
                                        border-radius: 0.5rem;
                                        padding: 0.6rem 0.75rem;
                                        font-size: 0.6rem;
                                        color: #374151;
                                    "
                                >
                                    ✉️ {{ form.email_address }}
                                </div>

                                <Separator />

                                <!-- FAQ preview -->
                                <div
                                    style="
                                        font-size: 0.55rem;
                                        font-weight: 700;
                                        letter-spacing: 0.08em;
                                        text-transform: uppercase;
                                        color: #9ca3af;
                                    "
                                >
                                    FAQ Populer
                                </div>
                                <div
                                    v-for="(item, i) in form.faq.slice(0, 4)"
                                    :key="i"
                                    style="
                                        border-bottom: 1px solid #f3f4f6;
                                        padding: 0.35rem 0;
                                    "
                                >
                                    <div
                                        style="
                                            display: flex;
                                            justify-content: space-between;
                                            align-items: center;
                                        "
                                    >
                                        <span
                                            style="
                                                font-size: 0.6rem;
                                                color: #374151;
                                                font-weight: 600;
                                            "
                                            >{{
                                                item.question ||
                                                `Pertanyaan ${i + 1}`
                                            }}</span
                                        >
                                        <span
                                            style="
                                                font-size: 0.5rem;
                                                color: #9ca3af;
                                            "
                                            >›</span
                                        >
                                    </div>
                                    <div
                                        v-if="item.answer"
                                        style="
                                            font-size: 0.55rem;
                                            color: #6b7280;
                                            margin-top: 0.15rem;
                                            line-height: 1.4;
                                        "
                                    >
                                        {{ item.answer }}
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
