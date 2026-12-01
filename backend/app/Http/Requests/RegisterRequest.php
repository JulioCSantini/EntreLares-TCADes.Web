<?php

namespace App\Http\Requests;

use App\Support\CpfValidator;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }

        if ($this->has('cpf')) {
            $this->merge(['cpf' => preg_replace('/\D/', '', (string) $this->input('cpf'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'cpf' => ['required', 'string', 'size:11'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Este e-mail já está cadastrado.',
            'cpf.size' => 'O CPF deve conter 11 dígitos.',
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $cpf = (string) $this->input('cpf');
                if ($cpf !== '' && ! CpfValidator::isValid($cpf)) {
                    $validator->errors()->add('cpf', 'Informe um CPF válido.');
                }
            },
        ];
    }
}
