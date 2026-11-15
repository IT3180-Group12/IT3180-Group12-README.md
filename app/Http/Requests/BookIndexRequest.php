<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookIndexRequest extends FormRequest
{
    protected $redirectRoute = 'books.index';

    /**
     * Trang danh sách sách mở cho cả khách vãng lai.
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
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'bestseller'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => 'Từ khóa tìm kiếm quá dài.',
            'min_price.integer' => 'Giá "từ" phải là số.',
            'max_price.integer' => 'Giá "đến" phải là số.',
            'min_price.min' => 'Giá "từ" không được âm.',
            'max_price.min' => 'Giá "đến" không được âm.',
        ];
    }

    /**
     * Kiểm tra thêm: giá "từ" phải nhỏ hơn hoặc bằng giá "đến".
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->filled('min_price') || ! $this->filled('max_price')) {
                return;
            }

            if ($this->integer('min_price') > $this->integer('max_price')) {
                $validator->errors()->add('min_price', 'Giá "từ" phải nhỏ hơn hoặc bằng giá "đến".');
            }
        });
    }
}
