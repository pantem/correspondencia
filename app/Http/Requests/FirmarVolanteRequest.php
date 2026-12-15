<?php

namespace App\Http\Requests;

use App\Models\Movimiento;
use App\Services\FirmaElectronicaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FirmarVolanteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $usuario = $this->user();
        $movimiento = $this->route('movimiento');

        if ($usuario === null || ! $movimiento instanceof Movimiento) {
            return false;
        }

        return app(FirmaElectronicaService::class)->puedeParticipar($usuario, $movimiento);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pin' => ['required', 'string', 'min:4', 'max:64'],
        ];
    }
}
