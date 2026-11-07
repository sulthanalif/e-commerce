<?php

namespace App\Http\Requests\Discount;

// Aturannya sama persis dengan store; Store mengecualikan diskon yang sedang diedit lewat route('discount').
class UpdateDiscountRequest extends StoreDiscountRequest
{
}
