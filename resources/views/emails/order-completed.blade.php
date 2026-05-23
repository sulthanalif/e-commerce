<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pesanan Selesai</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9fafb; color: #111827; margin: 0; padding: 0; }
        .wrap { max-width: 600px; margin: 32px auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08); }
        .header { background: linear-gradient(135deg,#0ea5e9,#6366f1); padding: 32px; text-align: center; color: #fff; }
        .header h1 { margin: 0; font-size: 22px; }
        .body { padding: 32px; }
        .review-box { background: #faf5ff; border-radius: 8px; padding: 20px; margin: 20px 0; text-align: center; border: 1px solid #e9d5ff; }
        .btn { display: inline-block; background: #6366f1; color: #fff; padding: 10px 22px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 14px; margin: 8px; }
        .btn-outline { background: transparent; color: #6366f1; border: 2px solid #6366f1; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #9ca3af; border-top: 1px solid #f3f4f6; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="header">
        <h1>🎉 Pesanan Selesai! Terima Kasih!</h1>
    </div>
    <div class="body">
        <p>Halo <strong>{{ $order->user?->name ?? $order->receiver_name }}</strong>,</p>
        <p>Pesanan <strong>{{ $order->order_number }}</strong> telah selesai. Kami harap kamu puas dengan produk yang kamu terima!</p>

        <div class="review-box">
            <p style="margin:0 0 12px;font-weight:700;font-size:15px;color:#6d28d9;">Bagaimana produknya?</p>
            <p style="margin:0 0 16px;font-size:13px;color:#7c3aed;">Bantu pembeli lain dengan memberikan ulasanmu.</p>
            <a href="{{ url('/shop') }}" class="btn">Beri Ulasan Produk</a>
            <a href="{{ url('/shop') }}" class="btn btn-outline">Belanja Lagi</a>
        </div>

        <p style="font-size:14px;color:#6b7280;text-align:center;">
            Ada pertanyaan atau masalah? Hubungi kami via WhatsApp atau email.
        </p>
    </div>
    <div class="footer">&copy; {{ date('Y') }} Jaya PC Jakarta — Terima kasih telah berbelanja bersama kami!</div>
</div>
</body>
</html>
