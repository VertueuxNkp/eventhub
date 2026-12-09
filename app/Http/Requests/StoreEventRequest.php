<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nom' => ['required','string', 'min:2', 'max:50'],
            'description' => ['required', 'string', 'min:10'],
            'lieu' => ['required', 'string', 'min:2', 'max:255'],
            'debut_inscription' => ['required', 'date', 'after_or_equal:now'],
            'fin_inscription' => ['required', 'date', 'after:debut_inscription'],
            'debut_evenement' => ['required', 'date', 'after_or_equal:fin_inscription'],
            'fin_evenement' => ['required', 'date', 'after:debut_evenement'],
            'nombre_place' => ['required', 'integer', 'min:1'],
            'organizer_id' => ['required', 'integer', 'exists:users,id'],
            'categorie_id' => ['required', 'integer', 'exists:categories,id']
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['organizer_id' => $this->user()->id]);
    }
}
