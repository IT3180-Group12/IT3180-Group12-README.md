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
            'min_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort' => ['nullable', Rule::in(['newest', 'price_asc', 'price_desc', 'bestseller', 'rating_desc'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.max' => __('Search keyword is too long.'),
            'min_price.integer' => __('Minimum price must be a number.'),
            'max_price.integer' => __('Maximum price must be a number.'),
            'min_price.min' => __('Minimum price cannot be negative.'),
            'max_price.min' => __('Maximum price cannot be negative.'),
            'min_rating.integer' => __('Minimum rating must be between 1 and 5 stars.'),
            'min_rating.min' => __('Minimum rating must be between 1 and 5 stars.'),
            'min_rating.max' => __('Minimum rating must be between 1 and 5 stars.'),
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
                $validator->errors()->add('min_price', __('Minimum price must be less than or equal to maximum price.'));
            }
        });
    }
}
