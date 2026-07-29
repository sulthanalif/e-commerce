<?php

namespace App\Http\Requests;

use App\Services\LoginScheduleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class LoginScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schedulableRoles = Role::whereNotIn('name', LoginScheduleService::UNSCHEDULABLE_ROLES)
            ->pluck('name')
            ->all();

        return [
            'is_active'           => 'required|boolean',
            'start_time'          => 'required|date_format:H:i',
            'end_time'            => 'required|date_format:H:i|after:start_time',
            'days'                => 'required|array|min:1',
            'days.*'              => 'integer|between:1,7',
            'roles'               => 'array',
            'roles.*'             => ['string', Rule::in($schedulableRoles)],
            'excluded_user_ids'   => 'array',
            'excluded_user_ids.*' => 'string|exists:users,id',
            'included_user_ids'   => 'array',
            'included_user_ids.*' => 'string|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'end_time.after' => 'Jam selesai harus lebih malam dari jam mulai. Jendela yang melewati tengah malam belum didukung.',
            'days.required'   => 'Pilih minimal satu hari.',
            'days.min'        => 'Pilih minimal satu hari.',
        ];
    }
}
