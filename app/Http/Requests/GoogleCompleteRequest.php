<?php

namespace App\Http\Requests;

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Support\CampusEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GoogleCompleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Tanpa data Google di sesi, kembali ke halaman login.
        if (! is_array($this->session()->get(GoogleAuthController::SESSION_SIGNUP))) {
            throw new HttpResponseException(redirect()->route('login'));
        }

        $npm = trim((string) $this->input('npm'));

        $this->merge([
            'name' => trim((string) preg_replace('/\s+/', ' ', (string) $this->input('name'))),
            'npm' => $npm === '' ? null : $npm,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'npm' => ['required', 'regex:/^[0-9]+$/', 'max:30', 'unique:users,npm'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'terms' => ['accepted'],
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
            'npm.required' => 'NPM/NIM wajib diisi.',
            'npm.regex' => 'NPM/NIM hanya boleh berisi angka.',
            'npm.unique' => 'NPM/NIM sudah digunakan.',
            'gender.required' => 'Pilih jenis kelamin.',
            'gender.in' => 'Pilih jenis kelamin.',
            'terms.accepted' => 'Kamu perlu menyetujui Syarat & Ketentuan.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $info = CampusEmail::parse($this->signup()['email']);

                if (! $validator->errors()->has('npm') && $info['campus'] === 'UNSIKA' && $this->input('npm') !== $info['local']) {
                    $validator->errors()->add('npm', 'NPM harus sama dengan angka pada email kampus.');
                }
            },
        ];
    }

    /**
     * @return array{google_id: string, email: string, name: string}
     */
    public function signup(): array
    {
        return $this->session()->get(GoogleAuthController::SESSION_SIGNUP);
    }
}
