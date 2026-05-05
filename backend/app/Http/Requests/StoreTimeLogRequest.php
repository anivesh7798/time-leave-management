<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTimeLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'tasks' => ['required', 'array', 'min:1'],
            'tasks.*.project_id' => ['required', 'integer', 'exists:projects,id'],
            'tasks.*.task_description' => ['required', 'string', 'max:500'],
            'tasks.*.time' => ['required', 'string', 'regex:/^\d{1,2}:[0-5]\d$/'],
        ];
    }
}
