<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReserverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'debut' => ['required', 'date', 'after_or_equal:today'],
            'fin' => ['required', 'date', 'after_or_equal:debut'],
            'livraison' => ['nullable', 'boolean'],

            'adresse_livraison' => ['required_if:livraison,1', 'nullable', 'string', 'max:255'],
        ];
    }
}
