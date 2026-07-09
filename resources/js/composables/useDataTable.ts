import { router } from '@inertiajs/vue3';
import { debounce } from 'lodash';

interface DataTableOptions {
    routeName: string;
    componentKey: string; // Misal: 'users', 'roles', atau 'products'
}

export function useDataTable({ routeName, componentKey }: DataTableOptions) {
    const updateData = (params: object) => {
        const currentParams = Object.fromEntries(
            new URLSearchParams(window.location.search),
        );

        router.get(
            route(routeName),
            {
                ...currentParams,
                ...params,
            },
            {
                preserveState: true,
                preserveScroll: true,
                only: [componentKey],
            },
        );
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

    const handleFilterChange = (filters: Record<string, string | null>) => {
        updateData({ ...filters, page: 1 });
    };

    return {
        handlePageChange,
        handlePerPageChange,
        handleSearchChange,
        handleFilterChange,
    };
}
