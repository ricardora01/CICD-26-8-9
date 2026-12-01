<?php

namespace App\Http\Requests;

use App\Http\Responses\RespuestaApi;
use DateTimeImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CotizarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'ubicacion' => 'required|string|in:playa,centro,montana',
            'entrada' => 'required|date_format:Y-m-d|after_or_equal:today',
            'salida' => 'required|date_format:Y-m-d|after:entrada',
            'adultos' => 'required|integer|min:1',
            'ninos' => 'sometimes|integer|min:0',
            'tipo' => 'sometimes|nullable|string|in:sencilla,doble,familiar',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $adultos = (int) $this->integer('adultos');
            $ninos = (int) $this->integer('ninos', 0);

            if ($adultos + $ninos > 10) {
                $validator->errors()->add('adultos', 'El total no puede superar 10 personas.');
            }

            $entrada = DateTimeImmutable::createFromFormat('!Y-m-d', $this->string('entrada')->toString());
            $salida = DateTimeImmutable::createFromFormat('!Y-m-d', $this->string('salida')->toString());

            if ($entrada !== false && $salida !== false && $entrada->diff($salida)->days > 30) {
                $validator->errors()->add('salida', 'La estancia no puede superar 30 noches.');
            }
        });
    }

    /**
     * @return array{ubicacion: string, entrada: string, salida: string, adultos: int, ninos: int, tipo: string|null}
     */
    public function datosCotizacion(): array
    {
        $tipo = $this->input('tipo');

        return [
            'ubicacion' => $this->string('ubicacion')->toString(),
            'entrada' => $this->string('entrada')->toString(),
            'salida' => $this->string('salida')->toString(),
            'adultos' => $this->integer('adultos'),
            'ninos' => $this->integer('ninos'),
            'tipo' => is_string($tipo) && $tipo !== '' ? $tipo : null,
        ];
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            RespuestaApi::error($validator->errors()->first(), 422)
        );
    }
}
