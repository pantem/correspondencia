<?php

namespace App\Http\Requests;

use App\Models\Area;
use App\Services\JerarquiaAreas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin.catalogs') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'string', 'max:255', Rule::unique('areas')->ignore($this->route('area'))],
            'siglas' => ['nullable', 'string', 'max:20'],
            'parent_id' => ['nullable', 'integer', 'exists:areas,id'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Evita ciclos en la jerarquía: un área no puede depender de sí misma ni
     * de una de sus descendientes.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->has('parent_id')) {
                return;
            }

            $area = $this->route('area');

            if (! $area instanceof Area) {
                return;
            }

            $parentId = $this->input('parent_id');

            if ($parentId === null) {
                return;
            }

            $parentId = (int) $parentId;

            if ($parentId === (int) $area->id) {
                $validator->errors()->add('parent_id', 'Un área no puede ser su propio padre.');

                return;
            }

            if (app(JerarquiaAreas::class)->esDescendiente($parentId, (int) $area->id)) {
                $validator->errors()->add('parent_id', 'El área padre no puede ser descendiente del área.');
            }
        });
    }
}
