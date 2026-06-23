<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\User\StoreUserDto;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool 
    { 
        return true; 
    }
    
    public function rules(): array 
    { 
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:255',
            'role' => 'required|string|exists:roles,name|not_in:superadmin',
        ]; 
    }

    public function toDto(): StoreUserDto
    {
        return new StoreUserDto($this->validated());
    }
}