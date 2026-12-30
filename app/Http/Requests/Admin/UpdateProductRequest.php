<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Support\PriceFormatter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    public const MAX_IMAGES = 8;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = trim((string) $this->input('name'));
        $slugInput = trim((string) $this->input('slug'));
        $priceType = (string) $this->input('price_type', 'fixed');
        $rawPrice = $this->input('price');
        $price = ($rawPrice === null || trim((string) $rawPrice) === '') ? null : trim((string) $rawPrice);

        if ($priceType === 'contact') {
            $price = null;
        }

        $this->merge([
            'name' => $name,
            'slug' => $slugInput !== '' ? Str::slug($slugInput) : Str::slug($name),
            'price_type' => $priceType,
            'price' => $price,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'meta_title' => $this->filled('meta_title') ? trim((string) $this->input('meta_title')) : null,
            'meta_description' => $this->filled('meta_description') ? trim((string) $this->input('meta_description')) : null,
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'is_available' => $this->boolean('is_available'),
            'is_featured' => $this->boolean('is_featured'),
            'is_popular' => $this->boolean('is_popular'),
            'is_bestseller' => $this->boolean('is_bestseller'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($product?->id),
            ],
            'description' => ['nullable', 'string', 'max:20000'],
            'price_type' => ['required', Rule::in(array_keys(PriceFormatter::TYPES))],
            'price' => [
                Rule::requiredIf(fn () => in_array((string) $this->input('price_type'), ['fixed', 'starting_from'], true)),
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999999.99',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
            'is_available' => ['boolean'],
            'is_featured' => ['boolean'],
            'is_popular' => ['boolean'],
            'is_bestseller' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:999999'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Product|null $product */
            $product = $this->route('product');
            $existingCount = $product ? $product->images()->count() : 0;
            $newCount = count($this->file('images', []));

            if ($existingCount + $newCount > self::MAX_IMAGES) {
                $validator->errors()->add('images', 'Total gambar produk maksimal '.self::MAX_IMAGES.' gambar.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
            'name.required' => 'Nama produk wajib diisi.',
            'slug.unique' => 'Slug sudah digunakan oleh produk lain.',
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'price_type.required' => 'Jenis harga wajib dipilih.',
            'price_type.in' => 'Jenis harga tidak valid.',
            'price.required' => 'Harga wajib diisi untuk jenis harga ini.',
            'price.numeric' => 'Harga harus berupa angka.',
            'price.min' => 'Harga tidak boleh negatif.',
            'price.max' => 'Harga terlalu besar.',
            'price.regex' => 'Harga maksimal memiliki 2 angka di belakang koma.',
            'images.max' => 'Maksimal 8 gambar produk dalam satu produk.',
            'images.*.image' => 'Setiap file harus berupa gambar.',
            'images.*.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'images.*.max' => 'Ukuran setiap gambar maksimal 2 MB.',
            'sort_order.integer' => 'Urutan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tidak boleh kurang dari 0.',
        ];
    }
}
