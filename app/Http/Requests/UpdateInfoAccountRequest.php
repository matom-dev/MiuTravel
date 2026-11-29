<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInfoAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $userId = \Auth::guard('users')->id();

        return [
            //
            'name'  => 'required|max:191',
            'email' => 'required|email|max:191|unique:users,email,'.$userId,
            'phone' => 'required',
            'address' => 'required',
            'images' => 'nullable|image|mimes:jpeg,jpg,png,webp|mimetypes:image/jpeg,image/png,image/webp|max:5120|dimensions:min_width=1,min_height=1,max_width=8000,max_height=8000',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => __('Vui lòng nhập vào họ tên'),
            'email.required' => __('Vui lòng nhập vào email đăng nhập'),
            'email.unique' => __('Email đăng nhập không thể trùng lặp'),
            'email.max' => __('Email vượt quá số ký tự cho phép'),
            'phone.required' => __('Vui lòng nhập số điện thoại liên hệ'),
            'address.required' => __('Vui lòng nhập địa chỉ'),
            'images.image' => __('Vui lòng nhập đúng định dạng file ảnh'),
            'images.mimes' => __('Vui lòng nhập đúng định dạng file ảnh'),
            'images.max' => __('Dung lượng ảnh không được vượt quá 5MB'),

        ];
    }
}
