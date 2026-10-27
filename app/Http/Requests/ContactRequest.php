<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nom' => [
                'required',
            ],
            'prenom' => [
                'required',
            ],
            'email' => [
                'required',
                'email',
            ],
            'telephone' => [
                'nullable',
                'phone:FR',
            ],
            'message' => [
                'required',
            ],
            'rgpd' => [
                'required',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'nom' => '« '.trans('contact/form.nom').' »',
            'prenom' => '« '.trans('contact/form.prenom').' »',
            'email' => '« '.trans('contact/form.email').' »',
            'telephone' => '« '.trans('contact/form.telephone').' »',
            'message' => '« '.trans('contact/form.message').' »',
            'rgpd' => 'Validation RGPD',
        ];
    }

    public function messages(): array
    {
        return [
            'rgpd' => [
                'required' => trans('contact/form.rgpd_required'),
            ],
        ];
    }
}
