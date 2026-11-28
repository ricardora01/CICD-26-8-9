<?php

namespace App\Http\Requests;

use App\Services\Equipo2\CotizadorEnvios;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Equipo 2 - Validación de la solicitud de cotización de envío.
 */
class Equipo2CotizarEnvioRequest extends FormRequest
{
    /**
     * El endpoint es público: no requiere usuario autenticado.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $medida = ['required', 'numeric', 'min:'.CotizadorEnvios::MEDIDA_MIN_CM, 'max:'.CotizadorEnvios::MEDIDA_MAX_CM];

        return [
            'zona' => ['required', 'string', Rule::in(CotizadorEnvios::ZONAS)],
            'servicio' => ['required', 'string', Rule::in(CotizadorEnvios::SERVICIOS)],
            'paquetes' => ['required', 'array', 'list', 'min:'.CotizadorEnvios::MIN_PAQUETES, 'max:'.CotizadorEnvios::MAX_PAQUETES],
            'paquetes.*' => ['required', 'array:peso_kg,largo_cm,ancho_cm,alto_cm'],
            'paquetes.*.peso_kg' => ['required', 'numeric', 'min:'.CotizadorEnvios::PESO_MIN_KG, 'max:'.CotizadorEnvios::PESO_MAX_KG],
            'paquetes.*.largo_cm' => $medida,
            'paquetes.*.ancho_cm' => $medida,
            'paquetes.*.alto_cm' => $medida,
            'cupon' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Z0-9]{4,12}$/'],
        ];
    }

    /**
     * @return array<string, string|array<string, string>>
     */
    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'numeric' => 'El campo :attribute debe ser numérico.',
            'in' => 'El valor de :attribute no es válido.',
            'list' => 'El campo :attribute debe ser una lista.',
            'array' => 'El campo :attribute debe ser una lista o un objeto con los campos permitidos.',
            'min' => [
                'numeric' => 'El campo :attribute debe ser al menos :min.',
                'array' => 'Se debe enviar al menos :min paquete.',
            ],
            'max' => [
                'numeric' => 'El campo :attribute no debe ser mayor a :max.',
                'array' => 'No se pueden enviar más de :max paquetes.',
            ],
            'cupon.regex' => 'El cupón debe tener de 4 a 12 letras mayúsculas o números.',
        ];
    }

    /**
     * Responde siempre en JSON con el formato del equipo, aunque el cliente
     * no envíe el encabezado Accept: application/json.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'error' => [
                'codigo' => 'VALIDACION',
                'mensaje' => 'Los datos enviados no son válidos.',
                'detalles' => $validator->errors()->toArray(),
            ],
        ], 422));
    }
}
