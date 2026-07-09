export const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

export const platformLabel = (p: string) =>
    ({
        youtube: 'YouTube',
        tiktok: 'TikTok',
        instagram: 'Instagram',
        facebook: 'Facebook',
        vimeo: 'Vimeo',
        other: 'Lainnya',
    })[p] ?? p;

export const statusLabel = (s: string) =>
    ({
        pending: 'Menunggu',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        flagged: 'Ditandai',
    })[s] ?? s;

export const statusBadge = (
    s: string,
): 'secondary' | 'default' | 'destructive' =>
    (({
        pending: 'secondary',
        approved: 'default',
        rejected: 'destructive',
        flagged: 'destructive',
    })[s] as any) ?? 'secondary';

export const safetyLabel = (s: string) =>
    ({ safe: 'Aman', unsafe: 'Tidak Aman', unknown: 'Belum Dicek' })[s] ?? s;

export const safetyBadge = (
    s: string,
): 'default' | 'destructive' | 'secondary' =>
    (({ safe: 'default', unsafe: 'destructive', unknown: 'secondary' })[
        s
    ] as any) ?? 'secondary';

export const paymentStatusLabel = (s: string) =>
    ({ unpaid: 'Belum Dibayar', paid: 'Sudah Dibayar' })[s] ?? s;
