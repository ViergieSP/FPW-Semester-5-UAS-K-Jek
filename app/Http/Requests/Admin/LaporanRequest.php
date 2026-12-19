<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class LaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAnyLaporan') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date', Rule::when($this->filled('end_date'), ['before_or_equal:end_date'])],
            'end_date' => ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'start_date' => 'tanggal awal',
            'end_date' => 'tanggal akhir',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.date' => 'Tanggal awal harus berupa tanggal yang valid.',
            'end_date.date' => 'Tanggal akhir harus berupa tanggal yang valid.',
            'start_date.before_or_equal' => 'Tanggal awal tidak boleh lebih dari tanggal akhir.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }

    public function startDate(): ?Carbon
    {
        $value = $this->validated('start_date');

        return $value ? Carbon::parse($value)->startOfDay() : null;
    }

    public function endDate(): ?Carbon
    {
        $value = $this->validated('end_date');

        return $value ? Carbon::parse($value)->endOfDay() : null;
    }
}
