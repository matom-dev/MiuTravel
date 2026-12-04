<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TourStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tour_leader_id' => $this->input('tour_leader_id'),
            'tour_guide_ids' => $this->input('tour_guide_ids', []),
        ]);
    }

    public function rules(): array
    {
        return [
            'tour_leader_id' => 'nullable|integer|exists:tour_guides,id',
            'tour_guide_ids' => 'present|array',
            'tour_guide_ids.*' => 'required|integer|distinct|exists:tour_guides,id',
        ];
    }

    public function messages(): array
    {
        return [
            'tour_leader_id.integer' => 'Trưởng đoàn không hợp lệ.',
            'tour_leader_id.exists' => 'Trưởng đoàn không tồn tại.',
            'tour_guide_ids.array' => 'Danh sách hướng dẫn viên không hợp lệ.',
            'tour_guide_ids.*.required' => 'Vui lòng chọn hướng dẫn viên hợp lệ.',
            'tour_guide_ids.*.integer' => 'Hướng dẫn viên không hợp lệ.',
            'tour_guide_ids.*.distinct' => 'Mỗi hướng dẫn viên chỉ được chọn một lần.',
            'tour_guide_ids.*.exists' => 'Hướng dẫn viên không tồn tại.',
        ];
    }
}
