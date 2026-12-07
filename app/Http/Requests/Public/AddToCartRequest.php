<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'redirect_to' => ['nullable', 'string', 'in:cart,back'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.integer' => 'ID produk tidak valid.',
            'quantity.integer' => 'Jumlah produk harus berupa angka bulat.',
            'quantity.min' => 'Jumlah produk minimal adalah 1.',
        ];
    }
}
