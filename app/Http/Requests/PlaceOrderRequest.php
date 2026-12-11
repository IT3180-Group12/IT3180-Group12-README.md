<?php

namespace App\Http\Requests;

use App\Services\PaymentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    /**
     * Route đã có middleware auth; quyền sở hữu địa chỉ do OrderService kiểm tra.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'address_id' => ['required', 'integer'],
            'payment_method' => ['required', Rule::in(app(PaymentService::class)->allowedMethodCodes())],
            'note' => ['nullable', 'string', 'max:500'],
            'checkout_token' => ['required', 'string', 'max:64'],
            'selected_cover_ids' => ['sometimes', 'array'],
            'selected_cover_ids.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'address_id' => __('shipping address'),
            'payment_method' => __('payment method'),
            'note' => __('note'),
            'checkout_token' => __('checkout session'),
        ];
    }
}
