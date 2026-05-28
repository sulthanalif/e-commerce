<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ReflectionMethod;

class OrderNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_order_number_format_and_sequence()
    {
        $service = app(OrderService::class);
        $method = new ReflectionMethod(OrderService::class, 'generateOrderNumber');
        $method->setAccessible(true);

        $date = now()->format('Ymd');

        // First order of the day
        $number1 = $method->invoke($service);
        $this->assertEquals($date . '0001', $number1);

        // Create an order in DB
        Order::create([
            'order_number' => $number1,
            'total_product_price' => 1000,
            'shipping_cost' => 0,
            'grand_total' => 1000,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
        ]);

        // Second order of the day
        $number2 = $method->invoke($service);
        $this->assertEquals($date . '0002', $number2);

        // Create another order
        Order::create([
            'order_number' => $number2,
            'total_product_price' => 2000,
            'shipping_cost' => 0,
            'grand_total' => 2000,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
        ]);

        // Third order of the day
        $number3 = $method->invoke($service);
        $this->assertEquals($date . '0003', $number3);
    }

    public function test_order_number_resets_on_new_day()
    {
        $service = app(OrderService::class);
        $method = new ReflectionMethod(OrderService::class, 'generateOrderNumber');
        $method->setAccessible(true);

        // Create an order for yesterday
        $yesterday = now()->subDay();
        $yesterdayDate = $yesterday->format('Ymd');
        
        Order::create([
            'order_number' => $yesterdayDate . '0001',
            'total_product_price' => 1000,
            'shipping_cost' => 0,
            'grand_total' => 1000,
            'status' => 'pending',
            'payment_method' => 'bank_transfer',
            'created_at' => $yesterday,
        ]);

        // Today's order should still start at 0001
        $todayDate = now()->format('Ymd');
        $number = $method->invoke($service);
        $this->assertEquals($todayDate . '0001', $number);
    }
}
