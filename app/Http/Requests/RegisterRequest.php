<?php

namespace App\Http\Requests;

use App\Support\CampusEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $npm = trim((string) $this->input('npm'));

        $this->merge([
            'name' => trim((string) preg_replace('/\s+/', ' ', (string) $this->input('name'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'npm' => $npm === '' ? null : $npm,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'npm' => ['nullable', 'regex:/^[0-9]+$/', 'max:30', 'unique:users,npm'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'npm.regex' => 'NPM/NIM hanya boleh berisi angka.',
            'npm.unique' => 'NPM/NIM sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('email')) {
                    return;
                }

                $info = $this->emailInfo();

                if ($info === null) {
                    $validator->errors()->add(
                        'email',
                        'Pendaftaran hanya diperbolehkan menggunakan email kampus UNSIKA/UBP.'
                    );

                    return;
                }

                // NPM/NIM wajib untuk semua mahasiswa sebagai jaminan.
                // UNSIKA: harus sama dengan angka di email. UBP: tidak bisa dicocokkan dengan email.
                $npm = $this->input('npm');

                if ($npm === null) {
                    $validator->errors()->add('npm', 'NPM/NIM wajib diisi.');
                } elseif ($info['campus'] === 'UNSIKA' && $npm !== $info['local']) {
                    $validator->errors()->add('npm', 'NPM harus sama dengan angka pada email kampus.');
                }
            },
        ];
    }

    public function campus(): string
    {
        return $this->emailInfo()['campus'];
    }

    public function cohort(): string
    {
        return $this->emailInfo()['cohort'];
    }

    /**
     * @return array{campus: string, cohort: string, local: string}|null
     */
    private function emailInfo(): ?array
    {
        return CampusEmail::parse((string) $this->input('email'));
    }
}