<script setup lang="ts">
import axios from 'axios';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface Region {
    code: string;
    name: string;
}

export interface WilayahSelection {
    province: string;
    city: string;
    district: string;
    village: string;
    postalCode: string;
    shipperAreaId: string;
}

const props = defineProps<{
    initialValues?: {
        province?: string;
        city?: string;
        district?: string;
        village?: string;
        postalCode?: string;
    };
}>();

const emit = defineEmits<{
    change: [WilayahSelection];
}>();

// ── Data ──────────────────────────────────────────────────────────────────────
const provinces = ref<Region[]>([]);
const cities = ref<Region[]>([]);
const districts = ref<Region[]>([]);
const villages = ref<Region[]>([]);

const selProvince = ref<Region | null>(null);
const selCity = ref<Region | null>(null);
const selDistrict = ref<Region | null>(null);
const selVillage = ref<Region | null>(null);

const qProvince = ref('');
const qCity = ref('');
const qDistrict = ref('');
const qVillage = ref('');

const openProvince = ref(false);
const openCity = ref(false);
const openDistrict = ref(false);
const openVillage = ref(false);

const loadingCities = ref(false);
const loadingDistricts = ref(false);
const loadingVillages = ref(false);

const postalCode = ref('');
const shipperAreaId = ref('');

// ── Filtered lists ────────────────────────────────────────────────────────────
const filteredProvinces = computed(() =>
    qProvince.value.trim()
        ? provinces.value.filter((p) =>
              p.name.toLowerCase().includes(qProvince.value.toLowerCase()),
          )
        : provinces.value,
);
const filteredCities = computed(() =>
    qCity.value.trim()
        ? cities.value.filter((c) =>
              c.name.toLowerCase().includes(qCity.value.toLowerCase()),
          )
        : cities.value,
);
const filteredDistricts = computed(() =>
    qDistrict.value.trim()
        ? districts.value.filter((d) =>
              d.name.toLowerCase().includes(qDistrict.value.toLowerCase()),
          )
        : districts.value,
);
const filteredVillages = computed(() =>
    qVillage.value.trim()
        ? villages.value.filter((v) =>
              v.name.toLowerCase().includes(qVillage.value.toLowerCase()),
          )
        : villages.value,
);

// ── Load provinces on mount ───────────────────────────────────────────────────
onMounted(async () => {
    try {
        const res = await axios.get('/api/region/provinces');
        provinces.value = res.data;
    } catch {}

    // Pre-populate display untuk mode edit (dummy objects tanpa cascade API)
    if (props.initialValues) {
        const iv = props.initialValues;
        if (iv.province) {
            selProvince.value = { code: '', name: iv.province };
            qProvince.value = iv.province;
        }
        if (iv.city) {
            selCity.value = { code: '', name: iv.city };
            qCity.value = iv.city;
        }
        if (iv.district) {
            selDistrict.value = { code: '', name: iv.district };
            qDistrict.value = iv.district;
        }
        if (iv.village) {
            selVillage.value = { code: '', name: iv.village };
            qVillage.value = iv.village;
        }
        if (iv.postalCode) {
            postalCode.value = iv.postalCode;
        }
    }
});

// ── Selection handlers ────────────────────────────────────────────────────────
const pickProvince = async (p: Region) => {
    selProvince.value = p;
    qProvince.value = p.name;
    openProvince.value = false;
    selCity.value = selDistrict.value = selVillage.value = null;
    qCity.value = qDistrict.value = qVillage.value = '';
    cities.value = districts.value = villages.value = [];
    postalCode.value = shipperAreaId.value = '';
    loadingCities.value = true;
    try {
        const res = await axios.get(`/api/region/regencies/${p.code}`);
        cities.value = res.data;
    } finally {
        loadingCities.value = false;
    }
    emitChange();
};

const pickCity = async (c: Region) => {
    selCity.value = c;
    qCity.value = c.name;
    openCity.value = false;
    selDistrict.value = selVillage.value = null;
    qDistrict.value = qVillage.value = '';
    districts.value = villages.value = [];
    postalCode.value = shipperAreaId.value = '';
    loadingDistricts.value = true;
    try {
        const res = await axios.get(`/api/region/districts/${c.code}`);
        districts.value = res.data;
    } finally {
        loadingDistricts.value = false;
    }
    emitChange();
};

const pickDistrict = async (d: Region) => {
    selDistrict.value = d;
    qDistrict.value = d.name;
    openDistrict.value = false;
    selVillage.value = null;
    qVillage.value = '';
    villages.value = [];
    postalCode.value = '';
    shipperAreaId.value = '';
    loadingVillages.value = true;
    try {
        const res = await axios.get(`/api/region/villages/${d.code}`);
        villages.value = res.data;
    } finally {
        loadingVillages.value = false;
    }
    emitChange();
};

// Area Shipper harus level kelurahan; dicocokkan di backend dengan kelurahan + kecamatan + kota.
const pickVillage = async (v: Region) => {
    selVillage.value = v;
    qVillage.value = v.name;
    openVillage.value = false;
    shipperAreaId.value = '';
    try {
        const res = await axios.get('/checkout/shipper-area', {
            params: {
                village: v.name,
                district: selDistrict.value?.name ?? '',
                city: selCity.value?.name ?? '',
            },
        });
        shipperAreaId.value = res.data.area_id ?? '';
    } catch {}
    emitChange();
};

const emitChange = () => {
    emit('change', {
        province: selProvince.value?.name ?? '',
        city: selCity.value?.name ?? '',
        district: selDistrict.value?.name ?? '',
        village: selVillage.value?.name ?? '',
        postalCode: postalCode.value,
        shipperAreaId: shipperAreaId.value,
    });
};

// ── Close on outside click ────────────────────────────────────────────────────
const rootEl = ref<HTMLElement | null>(null);
const onOutsideClick = (e: MouseEvent) => {
    if (rootEl.value && !rootEl.value.contains(e.target as Node)) {
        openProvince.value =
            openCity.value =
            openDistrict.value =
            openVillage.value =
                false;
        // reset query to last confirmed selection
        if (!selProvince.value) qProvince.value = '';
        else if (qProvince.value !== selProvince.value.name)
            qProvince.value = selProvince.value.name;
        if (!selCity.value) qCity.value = '';
        else if (qCity.value !== selCity.value.name)
            qCity.value = selCity.value.name;
        if (!selDistrict.value) qDistrict.value = '';
        else if (qDistrict.value !== selDistrict.value.name)
            qDistrict.value = selDistrict.value.name;
        if (!selVillage.value) qVillage.value = '';
        else if (qVillage.value !== selVillage.value.name)
            qVillage.value = selVillage.value.name;
    }
};
onMounted(() => document.addEventListener('mousedown', onOutsideClick));
onBeforeUnmount(() =>
    document.removeEventListener('mousedown', onOutsideClick),
);

const DROPDOWN_STYLE =
    'position:absolute;z-index:200;left:0;right:0;top:calc(100% + 2px);background:#fff;border:1px solid var(--jp-gray-200);border-radius:var(--jp-radius-lg);max-height:220px;overflow-y:auto;box-shadow:0 4px 16px rgba(0,0,0,.12);';
const OPT_STYLE =
    'display:block;width:100%;text-align:left;padding:9px 14px;background:none;border:none;cursor:pointer;font-size:var(--jp-text-sm);color:var(--jp-gray-800);transition:background .1s;';
</script>

<template>
    <div
        ref="rootEl"
        style="display: flex; flex-direction: column; gap: var(--jp-space-4)"
    >
        <!-- Provinsi -->
        <div class="jp-form-group" style="margin: 0; position: relative">
            <label class="jp-form-label"
                >Provinsi <span class="required">*</span></label
            >
            <input
                type="text"
                class="jp-form-control"
                placeholder="Ketik nama provinsi..."
                autocomplete="off"
                v-model="qProvince"
                @focus="openProvince = true"
                @input="openProvince = true"
            />
            <div
                v-if="openProvince && filteredProvinces.length"
                :style="DROPDOWN_STYLE"
            >
                <button
                    v-for="p in filteredProvinces"
                    :key="p.code"
                    type="button"
                    :style="OPT_STYLE"
                    @mousedown.prevent="pickProvince(p)"
                >
                    {{ p.name }}
                </button>
            </div>
        </div>

        <!-- Kota / Kabupaten -->
        <div
            v-if="selProvince"
            class="jp-form-group"
            style="margin: 0; position: relative"
        >
            <label class="jp-form-label"
                >Kota / Kabupaten <span class="required">*</span></label
            >
            <input
                type="text"
                class="jp-form-control"
                :placeholder="
                    loadingCities
                        ? 'Memuat kota...'
                        : 'Ketik nama kota atau kabupaten...'
                "
                :disabled="loadingCities"
                autocomplete="off"
                v-model="qCity"
                @focus="openCity = true"
                @input="openCity = true"
            />
            <div
                v-if="openCity && filteredCities.length"
                :style="DROPDOWN_STYLE"
            >
                <button
                    v-for="c in filteredCities"
                    :key="c.code"
                    type="button"
                    :style="OPT_STYLE"
                    @mousedown.prevent="pickCity(c)"
                >
                    {{ c.name }}
                </button>
            </div>
        </div>

        <!-- Kecamatan -->
        <div
            v-if="selCity"
            class="jp-form-group"
            style="margin: 0; position: relative"
        >
            <label class="jp-form-label"
                >Kecamatan <span class="required">*</span></label
            >
            <input
                type="text"
                class="jp-form-control"
                :placeholder="
                    loadingDistricts
                        ? 'Memuat kecamatan...'
                        : 'Ketik nama kecamatan...'
                "
                :disabled="loadingDistricts"
                autocomplete="off"
                v-model="qDistrict"
                @focus="openDistrict = true"
                @input="openDistrict = true"
            />
            <div
                v-if="openDistrict && filteredDistricts.length"
                :style="DROPDOWN_STYLE"
            >
                <button
                    v-for="d in filteredDistricts"
                    :key="d.code"
                    type="button"
                    :style="OPT_STYLE"
                    @mousedown.prevent="pickDistrict(d)"
                >
                    {{ d.name }}
                </button>
            </div>
            <p
                v-if="selDistrict && loadingVillages"
                style="
                    font-size: var(--jp-text-xs);
                    color: var(--jp-gray-400);
                    margin: 4px 0 0;
                "
            >
                Memuat kelurahan &amp; mencari area pengiriman...
            </p>
        </div>

        <!-- Kelurahan / Desa -->
        <div
            v-if="selDistrict && !loadingVillages"
            class="jp-form-group"
            style="margin: 0; position: relative"
        >
            <label class="jp-form-label">Kelurahan / Desa</label>
            <input
                type="text"
                class="jp-form-control"
                placeholder="Ketik nama kelurahan (opsional)..."
                autocomplete="off"
                v-model="qVillage"
                @focus="openVillage = true"
                @input="openVillage = true"
            />
            <div
                v-if="openVillage && filteredVillages.length"
                :style="DROPDOWN_STYLE"
            >
                <button
                    v-for="v in filteredVillages"
                    :key="v.code"
                    type="button"
                    :style="OPT_STYLE"
                    @mousedown.prevent="pickVillage(v)"
                >
                    {{ v.name }}
                </button>
            </div>
        </div>

        <!-- Kode Pos -->
        <div v-if="selDistrict" class="jp-form-group" style="margin: 0">
            <label class="jp-form-label"
                >Kode Pos <span class="required">*</span></label
            >
            <input
                type="text"
                class="jp-form-control"
                placeholder="Contoh: 12160"
                maxlength="5"
                v-model="postalCode"
                @input="emitChange"
            />
        </div>
    </div>
</template>
