<?php

namespace App\Http\Requests\Customer;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $order = $this->resolveOrder();
        if ($order === null) {
            return false;
        }

        return $user->can('review', $order);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'comment' => $this->filled('comment') ? Str::squish((string) $this->input('comment')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating' => 'bintang rating',
            'comment' => 'komentar ulasan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Bintang rating wajib diisi.',
            'rating.integer' => 'Bintang rating harus berupa angka bulat.',
            'rating.min' => 'Bintang rating minimal :min bintang.',
            'rating.max' => 'Bintang rating maksimal :max bintang.',
            'comment.max' => 'Komentar ulasan maksimal :max karakter.',
        ];
    }

    protected function resolveOrder(): ?Order
    {
        $orderId = $this->route('order');

        if ($orderId === null) {
            return null;
        }

        return Order::query()->whereKey($orderId)->first();
    }
}
