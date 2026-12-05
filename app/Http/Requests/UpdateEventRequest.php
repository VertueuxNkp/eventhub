<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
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
        $event = $this->route('event');
        $inscrits = $event ? $event->participants()->count() : 0;

        return [
            'nom' => ['required', 'string'],
            'description' => ['required', 'string'],
            'lieu' => ['required', 'string'],
            'debut_evenement' => ['required', 'date'],
            'fin_evenement' => ['required', 'date'],
            'debut_inscription' => ['required', 'date'],
            'fin_inscription' => ['required', 'date'],
            'nombre_place' => ['required', 'integer', 'min:'.max(1, $inscrits)],
            'categorie_id' => ['required', 'integer', 'exists:categories,id']
        ];
    }
}
