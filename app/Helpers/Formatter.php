<?php

namespace App\Helpers;

class Formatter
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function formatSlug(string $name): string
    {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        return trim($slug, '-');
    }

    public function generateOrderNumber(): string
    {
        $date = now()->format('Ymd');
        $lastOrder = \App\Models\Order::whereDate('created_at', now()->today())
            ->where('order_number', 'LIKE', $date . '%')
            ->orderBy('order_number', 'desc')
            ->first();

        if ($lastOrder) {
            $lastSequence = (int) substr($lastOrder->order_number, -4);
            $newSequence = str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newSequence = '0001';
        }

        return $date . $newSequence;
    }
}
