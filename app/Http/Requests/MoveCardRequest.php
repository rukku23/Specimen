<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MoveCardRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'column_id' => ['required', 'integer', 'min:1'],
            'position' => ['required', 'integer', 'min:0'],
        ];
    }
}
