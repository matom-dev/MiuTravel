<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Tour;
use App\Services\TourCompetitiveInsightService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TourInsightController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.agency.tour-research', [
            'agency' => $request->attributes->get('agency'),
            'tour' => null,
            'locations' => Location::active()->orderBy('l_name')->get(),
        ]);
    }

    public function prepareDraft(Request $request)
    {
        $data = $request->validate([
            't_title' => 'nullable|string|max:191',
            't_location_id' => 'nullable|integer|exists:locations,id',
            't_type' => ['nullable', Rule::in(array_keys(Tour::TOUR_TYPES))],
            't_starting_gate' => 'nullable|string|max:191',
            't_duration_days' => 'nullable|required_with:t_duration_nights|integer|between:1,60',
            't_duration_nights' => 'nullable|integer|between:0,59|lte:t_duration_days',
            't_price_adults' => 'nullable|integer|between:0,2000000000',
            't_sale' => 'nullable|integer|between:0,100',
            'cancellation_policy' => 'nullable|string|max:10000',
            'activities' => 'nullable|array|list|max:30',
            'activities.*.title' => 'required|string|max:191',
            'activities.*.description' => 'nullable|string|max:1000',
        ]);
        $activities = $data['activities'] ?? [];
        unset($data['activities']);
        $fields = array_filter($data, fn ($value) => $value !== null && $value !== '');
        if (! $fields && ! $activities) {
            throw ValidationException::withMessages(['draft' => 'Chọn tiêu chí hoặc đề xuất muốn dùng trước khi tiếp tục tạo tour.']);
        }
        $fields['t_status'] = Tour::STATUS_HIDDEN;
        if ($activities) {
            $fields['activity_title'] = array_column($activities, 'title');
            $fields['activity_description'] = array_map(fn ($item) => $item['description'] ?? '', $activities);
            $fields['activity_icon'] = array_fill(0, count($activities), 'fa fa-check-circle');
        }
        $token = Str::random(40);
        $request->session()->flash('agency_tour_research_draft', [
            'token' => $token, 'agency_id' => $request->attributes->get('agency')->id, 'fields' => $fields,
        ]);

        return response()->json(['redirect_url' => route('agency.tour.form.create', ['research_draft' => $token])])
            ->header('Cache-Control', 'private, no-store');
    }

    public function __invoke(Request $request, TourCompetitiveInsightService $insights)
    {
        $data = $request->validate([
            'action' => 'sometimes|in:search,analyze',
            'reference_ids' => 'sometimes|array|list|min:1|max:5',
            'reference_ids.*' => 'required|integer|min:1|distinct',
            'tour_id' => 'nullable|integer|min:1',
            't_title' => 'nullable|string|max:191',
            't_location_id' => 'nullable|integer|exists:locations,id',
            'keyword' => 'nullable|string|min:2|max:120',
            't_starting_gate' => 'nullable|string|max:191',
            't_type' => ['nullable', Rule::in(array_keys(Tour::TOUR_TYPES))],
            't_duration_days' => 'nullable|required_with:t_duration_nights|integer|between:1,60',
            't_duration_nights' => 'nullable|integer|between:0,59|lte:t_duration_days',
            'departure_date' => 'nullable|date_format:Y-m-d|after:today',
            't_price_adults' => 'nullable|integer|between:0,2000000000',
            't_sale' => 'nullable|integer|between:0,100',
            'estimated_cost' => 'nullable|integer|between:0,2000000000',
            'additional_cost' => 'nullable|integer|between:0,2000000000',
            'minimum_margin' => 'nullable|numeric|between:0,90',
        ]);
        $agency = $request->attributes->get('agency');
        if (! empty($data['tour_id'])) {
            Tour::where('agency_id', $agency->id)->findOrFail($data['tour_id']);
        }
        if (empty($data['t_location_id']) && empty($data['keyword'])) {
            throw ValidationException::withMessages(['keyword' => 'Chọn địa điểm hoặc nhập điểm đến cụ thể để tìm tour tương tự.']);
        }

        return response()->json($insights->analyze($data, $agency->id))
            ->header('Cache-Control', 'private, no-store');
    }
}
