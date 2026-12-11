<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreContentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:movie,series'],
            'title' => ['required', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'between:1870,2100'],
            'tmdb_id' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['title.required' => 'Escribe el título que quieres pedir.', 'type.in' => 'Selecciona película o serie.', 'year.between' => 'El año debe estar entre 1870 y 2100.', 'note.max' => 'La nota no puede superar 2000 caracteres.'];
    }
}
