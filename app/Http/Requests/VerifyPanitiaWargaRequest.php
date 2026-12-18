<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPanitiaWargaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $panitia = $this->user();

        return $panitia?->role === 'panitia'
            && filled($panitia->rt)
            && filled($panitia->rw);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_verifikasi' => [
                'required',
                Rule::in([
                    'menunggu_verifikasi',
                    'terverifikasi',
                    'perlu_diperbaiki',
                ]),
            ],
            'catatan_verifikasi' => [
                Rule::requiredIf($this->input('status_verifikasi') === 'perlu_diperbaiki'),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }
}
