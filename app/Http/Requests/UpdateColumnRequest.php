<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateColumnRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }
    }

    public function rules()
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:1', 'max:100'],
            'position' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_done' => ['sometimes', 'boolean'],
        ];
    }
}
