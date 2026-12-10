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
        return $this->user()->can('update', $this->route('event'));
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
            'debut_inscription' => ['required', 'date', 'after_or_equal:now'],
            'fin_inscription' => ['required', 'date', 'after:debut_inscription'],
            'debut_evenement' => ['required', 'date', 'after:fin_inscription'],
            'fin_evenement' => ['required', 'date', 'after:debut_evenement'],
            'nombre_place' => ['required', 'integer', 'min:'.max(1, $inscrits)],
            'categorie_id' => ['required', 'integer', 'exists:categories,id']
        ];
    }
}
