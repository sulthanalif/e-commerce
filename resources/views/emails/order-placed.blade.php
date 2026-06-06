<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil Dibuat</title>
</head>
<body style="margin:0;padding:0;background:#eef2ff;font-family:'Segoe UI',-apple-system,Arial,sans-serif;color:#1e293b;">

<div style="max-width:620px;margin:0 auto;padding:32px 16px 48px;">

    <!-- Brand -->
    <div style="text-align:center;padding-bottom:20px;">
        <span style="font-size:20px;font-weight:800;color:#2563eb;letter-spacing:-0.5px;">Jaya PC</span><span style="font-size:20px;font-weight:400;color:#475569;"> Jakarta</span>
    </div>

    <!-- Card -->
    <div style="background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 4px 32px rgba(37,99,235,0.10);border:1px solid #dde4f8;">

        <!-- Header -->
        <div style="background:linear-gradient(135deg,#2563eb 0%,#1d4ed8 100%);padding:36px 40px;text-align:center;">
            <div style="width:60px;height:60px;border-radius:50%;background:rgba(255,255,255,0.2);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;font-size:28px;line-height:60px;">🛍️</div>
            <h1 style="margin:0;color:#ffffff;font-size:22px;font-weight:700;letter-spacing:-0.3px;">Pesanan Berhasil Dibuat!</h1>
            <p style="margin:8px 0 0;color:rgba(255,255,255,0.82);font-size:14px;">Terima kasih telah berbelanja di Jaya PC Jakarta</p>
        </div>

        <!-- Status badge -->
        <div style="background:#fffbeb;border-bottom:1px solid #fde68a;padding:10px 40px;text-align:center;">
            <span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:12px;font-weight:700;padding:4px 14px;border-radius:999px;letter-spacing:0.3px;">⏳ MENUNGGU PEMBAYARAN</span>
        </div>

        <!-- Body -->
        <div style="padding:32px 40px;">
            <p style="margin:0 0 6px;font-size:15px;">Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">Pesananmu telah berhasil dibuat. Silakan lakukan pembayaran sesuai informasi di bawah agar pesananmu segera diproses.</p>

            <!-- Order Info -->
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:20px 24px;margin-bottom:24px;">
                <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Detail Pesanan</p>
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;width:45%;">No. Pesanan</td>
                        <td style="padding:5px 0;font-size:14px;font-weight:600;color:#1e293b;">{{ $order->order_number }}</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Tanggal</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $order->created_at->translatedFormat('d F Y, H:i') }} WIB</td>
                    </tr>
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Pembayaran</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $order->payment_method }}</td>
                    </tr>
                    @if($order->courier)
                    <tr>
                        <td style="padding:5px 0;font-size:14px;color:#64748b;">Kurir</td>
                        <td style="padding:5px 0;font-size:14px;color:#1e293b;">{{ $order->courier }} {{ $order->courier_service }} <span style="color:#64748b;">(est. {{ $order->estimated_days }})</span></td>
                    </tr>
                    @endif
                </table>
            </div>

            <!-- Product Table -->
            <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#94a3b8;letter-spacing:0.5px;text-transform:uppercase;">Produk</p>
            <table style="width:100%;border-collapse:collapse;margin-bottom:4px;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="padding:10px 12px;text-align:left;font-size:12px;font-weight:600;color:#64748b;border-radius:6px 0 0 6px;">Produk</th>
                        <th style="padding:10px 8px;text-align:center;font-size:12px;font-weight:600;color:#64748b;white-space:nowrap;">Qty</th>
                        <th style="padding:10px 12px;text-align:right;font-size:12px;font-weight:600;color:#64748b;border-radius:0 6px 6px 0;white-space:nowrap;">Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    <tr>
                        <td style="padding:10px 12px;font-size:14px;border-bottom:1px solid #f1f5f9;">
                            {{ $item->product_name }}<br>
                            <span style="font-size:12px;color:#94a3b8;">{{ $item->sku_code }}</span>
                        </td>
                        <td style="padding:10px 8px;text-align:center;font-size:14px;border-bottom:1px solid #f1f5f9;">{{ $item->quantity }}</td>
                        <td style="padding:10px 12px;text-align:right;font-size:14px;border-bottom:1px solid #f1f5f9;white-space:nowrap;">Rp {{ number_format($item->price_at_purchase * $item->quantity, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <!-- Subtotal -->
                    <tr>
                        <td colspan="2" style="padding:8px 12px;font-size:13px;color:#64748b;">Subtotal Produk</td>
                        <td style="padding:8px 12px;text-align:right;font-size:13px;color:#64748b;white-space:nowrap;">Rp {{ number_format($order->total_product_price, 0, ',', '.') }}</td>
                    </tr>
                    @if($order->voucher_discount > 0)
                    <tr>
                        <td colspan="2" style="padding:8px 12px;font-size:13px;color:#16a34a;">Diskon ({{ $order->voucher_code }})</td>
                        <td style="padding:8px 12px;text-align:right;font-size:13px;color:#16a34a;white-space:nowrap;">-Rp {{ number_format($order->voucher_discount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td colspan="2" style="padding:8px 12px;font-size:13px;color:#64748b;">
                            Ongkos Kirim
                            @if($order->shipping_voucher_code && $order->shipping_cost == 0)
                                <span style="color:#16a34a;font-size:11px;display:block;">Gratis via {{ $order->shipping_voucher_code }}</span>
                            @endif
                        </td>
                        <td style="padding:8px 12px;text-align:right;font-size:13px;color:{{ $order->shipping_cost == 0 ? '#16a34a' : '#64748b' }};white-space:nowrap;">
                            {{ $order->shipping_cost > 0 ? 'Rp ' . number_format($order->shipping_cost, 0, ',', '.') : 'GRATIS' }}
                        </td>
                    </tr>
                    <!-- Grand Total -->
                    <tr style="background:#eff6ff;">
                        <td colspan="2" style="padding:12px 12px;font-size:15px;font-weight:700;color:#1e40af;border-radius:8px 0 0 8px;">TOTAL</td>
                        <td style="padding:12px 12px;text-align:right;font-size:15px;font-weight:700;color:#1e40af;border-radius:0 8px 8px 0;white-space:nowrap;">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            @php
                $isMidtrans  = str_starts_with(strtolower($order->payment_method ?? ''), 'midtrans');
                $details     = $order->midtrans_payment_details ?? [];
                $snapUrl     = null;
                if ($order->midtrans_snap_token) {
                    $isProduction = config('midtrans.is_production', false);
                    $snapUrl = $isProduction
                        ? 'https://app.midtrans.com/snap/v2/vtweb/' . $order->midtrans_snap_token
                        : 'https://app.sandbox.midtrans.com/snap/v2/vtweb/' . $order->midtrans_snap_token;
                }
                $bankLabels  = ['bca'=>'BCA','bni'=>'BNI','bri'=>'BRI','cimb'=>'CIMB Niaga','permata'=>'Permata','mandiri'=>'Mandiri'];
                $bankAccounts = json_decode(\App\Models\StoreSetting::get('bank_accounts', '[]'), true) ?? [];
            @endphp

            @if($isMidtrans)
                @if(!empty($details['va_number']))
                {{-- Virtual Account --}}
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                    <p style="margin:0 0 12px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">🏦 NOMOR VIRTUAL ACCOUNT</p>
                    <div style="background:#fff;border-radius:8px;padding:16px 20px;border:1px solid #dbeafe;text-align:center;">
                        <p style="margin:0;font-size:13px;color:#64748b;">{{ $bankLabels[$details['bank'] ?? ''] ?? strtoupper($details['bank'] ?? '') }} Virtual Account</p>
                        <p style="margin:8px 0 4px;font-size:28px;font-weight:800;color:#2563eb;letter-spacing:3px;">{{ $details['va_number'] }}</p>
                        <p style="margin:0;font-size:12px;color:#94a3b8;">Salin nomor di atas dan transfer melalui ATM / m-banking</p>
                    </div>
                    <p style="margin:12px 0 0;font-size:12px;color:#3b82f6;line-height:1.5;">Transfer tepat sesuai nominal tagihan. VA berlaku dalam batas waktu yang ditentukan.</p>
                </div>

                @elseif(!empty($details['bill_key']))
                {{-- Mandiri Echannel --}}
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                    <p style="margin:0 0 12px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">🏦 MANDIRI BILL PAYMENT</p>
                    <div style="background:#fff;border-radius:8px;padding:12px 16px;border:1px solid #dbeafe;">
                        <p style="margin:0;font-size:13px;color:#64748b;">Kode Perusahaan</p>
                        <p style="margin:4px 0 12px;font-size:20px;font-weight:800;color:#2563eb;letter-spacing:2px;">{{ $details['biller_key'] ?? '-' }}</p>
                        <p style="margin:0;font-size:13px;color:#64748b;">Kode Bayar</p>
                        <p style="margin:4px 0 0;font-size:20px;font-weight:800;color:#2563eb;letter-spacing:2px;">{{ $details['bill_key'] }}</p>
                    </div>
                </div>

                @elseif(!empty($details['payment_code']))
                {{-- Minimarket --}}
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                    <p style="margin:0 0 12px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">🏪 BAYAR DI {{ strtoupper($details['store'] ?? 'MINIMARKET') }}</p>
                    <div style="background:#fff;border-radius:8px;padding:16px 20px;border:1px solid #dbeafe;text-align:center;">
                        <p style="margin:0;font-size:13px;color:#64748b;">Kode Pembayaran</p>
                        <p style="margin:8px 0 4px;font-size:28px;font-weight:800;color:#2563eb;letter-spacing:3px;">{{ $details['payment_code'] }}</p>
                        <p style="margin:0;font-size:12px;color:#94a3b8;">Tunjukkan kode ini ke kasir {{ $details['store'] ?? 'minimarket' }}</p>
                    </div>
                </div>

                @elseif(!empty($details['qr_direct_url']) || in_array($details['type'] ?? '', ['qris','gopay','shopeepay']))
                {{-- QRIS / E-wallet --}}
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                    <p style="margin:0 0 12px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">📱 PEMBAYARAN {{ strtoupper($details['type'] ?? 'QRIS') }}</p>
                    @if(!empty($details['qr_direct_url']))
                    <div style="text-align:center;padding:12px 0;">
                        <img src="{{ $details['qr_direct_url'] }}" alt="QR Code" style="width:180px;height:180px;border-radius:12px;border:1px solid #dbeafe;" />
                        <p style="margin:8px 0 0;font-size:12px;color:#64748b;">Scan QR code menggunakan aplikasi e-wallet / QRIS</p>
                    </div>
                    @endif
                    @if(!empty($details['deeplink_url']))
                    <div style="text-align:center;margin-top:12px;">
                        <a href="{{ $details['deeplink_url'] }}" style="display:inline-block;background:#2563eb;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:700;">Buka di Aplikasi</a>
                    </div>
                    @endif
                </div>

                @elseif($snapUrl)
                {{-- Snap (credit card / paylater) --}}
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                    <p style="margin:0 0 8px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">💳 SELESAIKAN PEMBAYARAN</p>
                    <p style="margin:0 0 16px;font-size:13px;color:#475569;line-height:1.5;">Klik tombol di bawah untuk menyelesaikan pembayaran melalui halaman Midtrans yang aman.</p>
                    <div style="text-align:center;">
                        <a href="{{ $snapUrl }}" style="display:inline-block;background:#2563eb;color:#fff;padding:12px 32px;border-radius:8px;text-decoration:none;font-size:14px;font-weight:700;">Bayar Sekarang</a>
                    </div>
                </div>
                @endif

            @elseif(count($bankAccounts) > 0)
            <!-- Bank Transfer -->
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:20px 24px;margin-top:24px;">
                <p style="margin:0 0 12px;font-size:13px;font-weight:700;color:#1e40af;letter-spacing:0.3px;">💳 INFORMASI PEMBAYARAN</p>
                @foreach($bankAccounts as $bank)
                <div style="background:#fff;border-radius:8px;padding:12px 16px;margin-bottom:8px;border:1px solid #dbeafe;">
                    <p style="margin:0;font-size:13px;font-weight:700;color:#1e293b;">{{ $bank['bank'] }}</p>
                    <p style="margin:4px 0 0;font-size:16px;font-weight:800;color:#2563eb;letter-spacing:1px;">{{ $bank['account_number'] }}</p>
                    <p style="margin:2px 0 0;font-size:12px;color:#64748b;">a.n. {{ $bank['account_name'] }}</p>
                </div>
                @endforeach
                <p style="margin:12px 0 0;font-size:12px;color:#3b82f6;line-height:1.5;">Transfer tepat sesuai nominal dan upload bukti pembayaran melalui tombol di bawah.</p>
            </div>
            @endif

            <!-- CTA -->
            <div style="text-align:center;margin-top:32px;">
                @if($isMidtrans && $snapUrl && empty($details['va_number']) && empty($details['payment_code']))
                    <a href="{{ $snapUrl }}" style="display:inline-block;background:#2563eb;color:#ffffff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:700;font-size:15px;letter-spacing:0.2px;">Bayar Sekarang</a>
                @else
                    <a href="{{ url('/order/' . $order->order_number) }}" style="display:inline-block;background:#2563eb;color:#ffffff;padding:14px 36px;border-radius:10px;text-decoration:none;font-weight:700;font-size:15px;letter-spacing:0.2px;">
                        {{ $isMidtrans ? 'Lihat Detail Pesanan' : 'Lihat Pesanan &amp; Upload Bukti Bayar' }}
                    </a>
                @endif
            </div>
        </div>

        <!-- Footer inside card -->
        <div style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:20px 40px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#94a3b8;line-height:1.6;">
                Email ini dikirim otomatis oleh sistem Jaya PC Jakarta.<br>
                Mohon tidak membalas email ini.
            </p>
        </div>
    </div>

    <!-- Outside footer -->
    <p style="text-align:center;font-size:12px;color:#94a3b8;margin:20px 0 0;">&copy; {{ date('Y') }} Jaya PC Jakarta. All rights reserved.</p>
</div>
</body>
</html>
