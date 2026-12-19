<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DirectSaleRequest extends FormRequest
{
    public function rules(): array
    {
        // Bloque opcional de las ventas con Cashea (ver CasheaService).
        return array_merge(\App\Services\CasheaService::rules(), [
            'total_amount' => 'required|numeric|min:0',
            'method' => 'required|string|max:50',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|uuid',
            'products.*.variant_id' => 'nullable|uuid',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.unit_cost' => 'required|numeric|min:0',
            'products.*.name' => 'nullable|string',
            'products.*.location_id' => 'nullable|uuid',
            'notes' => 'nullable|string|max:500',
            'paid_date' => 'nullable|date_format:Y-m-d',
            'exchange_rate_used' => 'nullable|numeric|min:0',
            'payments_breakdown' => 'nullable|array',
            'payments_breakdown.*.method' => 'required|string',
            'payments_breakdown.*.inputAmount' => 'required|numeric|min:0',
            'payments_breakdown.*.currency' => 'required|in:USD,VES',
            'payments_breakdown.*.amount' => 'required|numeric|min:0',
            'payments_breakdown.*.gift_card_id' => 'nullable|string',
            'payments_breakdown.*.giftCardId' => 'nullable|string',
            'payments_breakdown.*.bank_id' => 'nullable|uuid',
            'payments_breakdown.*.bankId' => 'nullable|uuid',
            'payments_breakdown.*.bank_name' => 'nullable|string|max:100',
            'payments_breakdown.*.bankName' => 'nullable|string|max:100',
            'client_id' => 'nullable|uuid',
            'client_name' => 'nullable|string|max:255',
            'client_phone' => 'nullable|string|max:50',
            'branch_id' => 'nullable|uuid',
            'subtotal_amount' => 'nullable|numeric|min:0',
            'discount_type' => 'nullable|in:percent,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'tax_amount' => 'nullable|numeric|min:0',
            'catalog_order_id' => 'nullable|uuid',
        ]);
    }
}
