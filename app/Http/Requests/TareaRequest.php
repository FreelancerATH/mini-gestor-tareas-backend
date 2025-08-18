<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\Tarea;

class TareaRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $this->validateTitleContent($value, $fail);
                }
            ],
            'description' => 'nullable|string|max:1000',
            'status' => [
                'sometimes',
                function ($attribute, $value, $fail) {
                    $this->validateStatus($value, $fail);
                }
            ],
        ];

        if ($this->isMethod('post')) {
            $rules['title'][] = function ($attribute, $value, $fail) {
                $this->validateTitleUniqueness($value, $fail);
            };
        }

        return $rules;
    }

    protected function validateTitleContent(string $value, callable $fail): void
    {
        $trimmedValue = trim($value);
        $fieldName = $this->attributes()['title'];

        if (empty($trimmedValue)) {
            $fail("El {$fieldName} es obligatorio y no puede contener solo espacios");
            return;
        }

        if (strlen($trimmedValue) < 3) {
            $fail("El {$fieldName} debe tener al menos 3 caracteres");
        }
    }

    protected function validateTitleUniqueness(string $value, callable $fail): void
    {
        $trimmedValue = trim($value);
        $fieldName = $this->attributes()['title'];

        if (!empty($trimmedValue)) {
            $exists = DB::table('tareas')
                ->whereRaw('LOWER(title) = ?', [strtolower($trimmedValue)])
                ->exists();

            if ($exists) {
                $fail("Ya existe una tarea con este {$fieldName}");
            }
        }
    }

    protected function validateStatus(?string $value, callable $fail): void
    {
        $fieldName = $this->attributes()['status'];

        if ($value && !Tarea::validateStatus($value)) {
            $fail("El {$fieldName} debe ser uno de: " . implode(', ', Tarea::getStatuses()));
        }
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El :attribute es obligatorio',
            'title.string' => 'El :attribute debe ser texto válido',
            'title.max' => 'El :attribute no puede exceder :max caracteres',
            'description.string' => 'La :attribute debe ser texto válido',
            'description.max' => 'La :attribute no puede exceder :max caracteres',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'description' => 'descripción',
            'status' => 'estado'
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim($this->title),
            'description' => $this->description ? trim($this->description) : null,
        ]);
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors()
            ], 422)
        );
    }
}
