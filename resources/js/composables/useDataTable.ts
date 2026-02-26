import { router } from '@inertiajs/vue3';
import { debounce } from 'lodash';

interface DataTableOptions {
    routeName: string;
    componentKey: string; // Misal: 'users', 'roles', atau 'products'
}

export function useDataTable({ routeName, componentKey }: DataTableOptions) {
    
    // Fungsi internal untuk eksekusi router
    const updateData = (params: object) => {
        // Ambil semua query params saat ini agar filter lain tidak hilang
        const currentParams = route().params;

        router.get(route(routeName), {
            ...currentParams,
            ...params,
        }, {
            preserveState: true,
            preserveScroll: true,
            only: [componentKey], // Hanya reload data spesifik (Lazy Loading)
        });
    };

    const handlePageChange = (page: number) => {
        updateData({ page });
    };

    const handlePerPageChange = (per_page: number) => {
        // Reset ke halaman 1 jika limit berubah
        updateData({ per_page, page: 1 });
    };

    const handleSearchChange = debounce((search: string) => {
        updateData({ search, page: 1 });
    }, 500);

    return {
        handlePageChange,
        handlePerPageChange,
        handleSearchChange,
    };
}