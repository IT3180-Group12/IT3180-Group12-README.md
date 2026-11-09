<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $name = trim((string) preg_replace('/\s+/', ' ', (string) $this->input('name')));
        $slug = $this->filled('slug')
            ? Str::slug((string) $this->input('slug'))
            : Str::slug($name);

        $this->merge([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof Category ? $category->id : $category;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'name')->ignore($categoryId),
            ],
            'slug' => [
                'required',
                'string',
                'min:2',
                'max:255',
                Rule::unique('categories', 'slug')->ignore($categoryId),
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Tên danh mục là bắt buộc.',
            'name.min' => 'Tên danh mục phải có ít nhất :min ký tự.',
            'name.max' => 'Tên danh mục không được vượt quá :max ký tự.',
            'name.unique' => 'Tên danh mục này đã tồn tại trong hệ thống.',
            'slug.required' => 'Đường dẫn (slug) không được để trống hoặc chỉ chứa ký tự đặc biệt.',
            'slug.min' => 'Đường dẫn (slug) phải có ít nhất :min ký tự.',
            'slug.max' => 'Đường dẫn (slug) không được vượt quá :max ký tự.',
            'slug.unique' => 'Đường dẫn (slug) này đã tồn tại trong hệ thống.',
        ];
    }
}
