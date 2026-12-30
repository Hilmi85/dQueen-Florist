<?php

namespace App\Http\Requests\Admin;

use App\Support\SafeUrl;
use Illuminate\Foundation\Http\FormRequest;

class StoreBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title')),
            'subtitle' => $this->filled('subtitle') ? trim((string) $this->input('subtitle')) : null,
            'button_label' => $this->filled('button_label') ? trim((string) $this->input('button_label')) : null,
            'button_link' => $this->filled('button_link') ? trim((string) $this->input('button_link')) : null,
            'sort_order' => $this->filled('sort_order') ? $this->input('sort_order') : 0,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'button_label' => ['nullable', 'string', 'max:100'],
            'button_link' => [
                'nullable',
                'required_with:button_label',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (filled($value) && ! SafeUrl::isSafeLink((string) $value)) {
                        $fail('Link tombol harus berupa URL http/https yang valid atau path internal yang diawali "/".');
                    }
                },
            ],
            'is_active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul banner wajib diisi.',
            'image.required' => 'Gambar banner wajib diunggah.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'button_link.required_with' => 'Link tombol wajib diisi jika label tombol diisi.',
            'sort_order.integer' => 'Urutan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan tidak boleh kurang dari 0.',
        ];
    }
}
