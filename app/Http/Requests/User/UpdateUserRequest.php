<?php

namespace App\Http\Requests\User;

use App\Dto\User\UpdateUserDto;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }
    
    public function rules(): array 
    { 
        $userId = $this->route('user');
        if ($userId instanceof \App\Models\User) {
            $userId = $userId->id;
        }

        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => 'nullable|string|min:8|max:255',
            'role' => 'required|string|exists:roles,name|not_in:superadmin',
        ]; 
    }

    public function toDto(): UpdateUserDto
    {
        return new UpdateUserDto($this->validated());
    }
}