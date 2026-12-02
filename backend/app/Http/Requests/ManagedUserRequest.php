<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\CpfHasher;
use App\Support\CpfValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManagedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->name === 'ADMINISTRADOR';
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
        $user = $this->route('user');
        $isUpdate = $user instanceof User;

        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'address' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'cpf' => [$isUpdate ? 'sometimes' : 'required', 'string', 'size:11'],
            'email' => [
                $isUpdate ? 'sometimes' : 'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:30'],
            'role' => [$isUpdate ? 'sometimes' : 'required', Rule::in(['VENDEDOR', 'VISTORIADOR'])],
            'password' => [$isUpdate ? 'sometimes' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function after(): array
    {
        return [function ($validator): void {
            $cpf = (string) $this->input('cpf', '');
            if ($cpf === '') {
                return;
            }

            if (! CpfValidator::isValid($cpf)) {
                $validator->errors()->add('cpf', 'Informe um CPF válido.');
                return;
            }

            $query = User::query()->where('cpf_hash', CpfHasher::hash($cpf));
            $user = $this->route('user');
            if ($user instanceof User) {
                $query->whereKeyNot($user->id);
            }

            if ($query->exists()) {
                $validator->errors()->add('cpf', 'Este CPF já está cadastrado.');
            }
        }];
    }
}