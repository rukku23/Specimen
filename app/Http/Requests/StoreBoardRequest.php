<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBoardRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:1', 'max:100'],
            'with_default_columns' => ['sometimes', 'boolean'],
        ];
    }
}
