<?php

namespace App\Services;

use App\Models\Location;
use Carbon\Carbon;
use Illuminate\Support\Str;

class TravelIntentService
{
    public function extract(string $message, array $previous = []): array
    {
        $text = Str::lower(Str::ascii($message));
        if (preg_match('/\b(bat dau lai|tim lai tu dau|new search)\b/', $text)) {
            $previous = [];
        }
        $text = preg_replace_callback('/\b(mot|hai|ba|bon|nam|sau|bay|tam|chin|muoi)\s+(nguoi|ngay|tre|be|trieu)\b/',
            fn ($m) => (array_search($m[1], ['khong', 'mot', 'hai', 'ba', 'bon', 'nam', 'sau', 'bay', 'tam', 'chin', 'muoi'])).' '.$m[2], $text);
        // General destination questions do not accidentally trigger a booking questionnaire.
        $general = preg_match('/\b(mon an|dac san|an gi|mua nao|thoi tiet|huong dan dat|cach dat|khach san|hotel)\b/', $text);
        $active = ! $general && (($previous['active'] ?? false) || ($previous['selection_context'] ?? false)
            || preg_match('/\d\s*(nguoi|adults?|ngay|days?|trieu|tr\b|k\b)|\d{1,2}\/\d{1,2}|\d{4}-\d{2}-\d{2}|tuan sau|thang sau/', $text));
        if (! $active) {
            return ['active' => false, 'selection_context' => ($previous['active'] ?? false) || ($previous['selection_context'] ?? false),
                'criteria' => $previous['criteria'] ?? [], 'missing' => []];
        }
        $c = $previous['criteria'] ?? [];
        $names = ['Phong Nha', 'Huế', 'Đà Nẵng', 'Hội An', 'Đà Lạt', 'Hà Nội', 'Hồ Chí Minh', 'Phú Quốc', 'Nha Trang', 'Hạ Long', 'Sa Pa', 'Quảng Bình'];
        $names = array_unique(array_merge($names, Location::active()->pluck('l_name')->all()));
        usort($names, fn ($a, $b) => strlen($b) <=> strlen($a));
        $destinationFound = false;
        foreach ($names as $name) {
            $normal = Str::lower(Str::ascii($name));
            if (preg_match('/(?<![a-z])'.preg_quote($normal, '/').'(?![a-z])/', $text)) {
                $c['destination'] = $name;
                $destinationFound = true;
                break;
            }
        }
        if (preg_match('/(?:doi|chuyen)\s+(?:sang|di)\s+(.+)/', $text, $m)
            && ! $destinationFound) {
            unset($c['destination']);
        }
        $childFields = ['b_number_children', 'b_number_child6', 'b_number_child2'];
        if (preg_match('/(?<![\d.,-])(\d+)\s*(?:nguoi lon|adults?)\b/', $text, $m)) {
            $c['b_number_adults'] = (int) $m[1];
            unset($c['party_ambiguous'], $c['party_total'], $c['party_includes_children'], $c['party_error']);
        } elseif (preg_match('/(?<![\d.,-])(\d+)\s*(?:nguoi|people|persons?)\b/', $text, $m)) {
            $hasChildren = array_sum(array_intersect_key($c, array_flip($childFields))) > 0
                || ! empty($c['unclassified_children']) || preg_match('/\b(tre|be)\b/', $text);
            if (! $hasChildren) {
                foreach (TourPricingService::GUEST_FIELDS as $field) {
                    $c[$field] = 0;
                }
                unset($c['unclassified_children'], $c['party_ambiguous'], $c['party_includes_children']);
            } else {
                $c['party_ambiguous'] = true;
                $c['party_includes_children'] = (bool) preg_match('/\b(gom|trong do)\b/', $text);
            }
            $c['b_number_adults'] = (int) $m[1];
            $c['party_total'] = (int) $m[1];
            unset($c['party_error']);
        }
        if (preg_match_all('/(?:(\d+)\s*)?(?:tre(?: em)?|be)\s*(\d+)\s*tuoi/', $text, $ages, PREG_SET_ORDER)) {
            foreach (['b_number_children', 'b_number_child6', 'b_number_child2'] as $field) {
                $c[$field] = 0;
            }
            foreach ($ages as $age) {
                $count = $age[1] !== '' ? (int) $age[1] : 1;
                $years = (int) $age[2];
                $field = $years < 2 ? 'b_number_child2' : ($years < 6 ? 'b_number_child6' : ($years <= 12 ? 'b_number_children' : 'b_number_adults'));
                $c[$field] = ($c[$field] ?? 0) + $count;
            }
            unset($c['unclassified_children']);
        } elseif (preg_match('/(?<![\d-])(\d+)\s*(?:tre em|tre|be)\b/', $text, $m)) {
            $c['unclassified_children'] = (int) $m[1];
        }
        if (preg_match('/khong (?:co )?(?:tre em|tre nho)/', $text)) {
            foreach (['b_number_children', 'b_number_child6', 'b_number_child2'] as $field) {
                $c[$field] = 0;
            }
            unset($c['unclassified_children'], $c['party_ambiguous'], $c['party_includes_children']);
        }
        if (($c['party_includes_children'] ?? false) && empty($c['unclassified_children'])) {
            $children = array_sum(array_intersect_key($c, array_flip($childFields)));
            $c['b_number_adults'] = ($c['party_total'] ?? 0) - $children;
            unset($c['party_ambiguous']);
            if ($c['b_number_adults'] < 0) {
                $c['party_error'] = true;
            }
        }
        if (preg_match('/-\s*\d+\s*(?:nguoi|adults?)|\d+[.,]\d+\s*(?:nguoi|adults?)/', $text)) {
            $c['party_error'] = true;
        }
        if (preg_match('/(?<![\d.,-])(\d+)\s*(?:ngay|days?)\b/', $text, $m)) {
            $c['duration_days'] = (int) $m[1];
            unset($c['duration_error']);
        }
        if (preg_match('/-\s*\d+\s*(?:ngay|days?)|\d+[.,]\d+\s*(?:ngay|days?)/', $text)) {
            $c['duration_error'] = true;
        }
        if (preg_match('/(?:khong gioi han|bo gioi han)\s*(?:ngan sach|gia)/', $text)) {
            unset($c['budget'], $c['budget_error']);
            $c['budget_scope'] = 'none';
        } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*(trieu|tr\b|million|k\b|nghin|ngan)/', $text, $m)) {
            $c['budget'] = (int) round((float) str_replace(',', '.', $m[1]) * (in_array($m[2], ['trieu', 'tr', 'million']) ? 1000000 : 1000));
            unset($c['budget_error']);
            if (($c['budget_scope'] ?? null) === 'none') {
                unset($c['budget_scope']);
            }
        } elseif (preg_match('/(\d{1,3}(?:[.,]\d{3})+|\d+)\s*(?:dong|vnd|d)\b/', $text, $m)) {
            $c['budget'] = (int) str_replace(['.', ','], '', $m[1]);
            unset($c['budget_error']);
        }
        if (preg_match('/\d+\s*(?:-|den)\s*\d+\s*(?:trieu|tr\b|k\b)|-\s*\d+\s*(?:trieu|tr\b|k\b)|\b(?:usd|eur|dollar)\b/', $text)
            || (isset($c['budget']) && ($c['budget'] <= 0 || $c['budget'] > 20000000000000))) {
            $c['budget_error'] = true;
        }
        if (str_contains($text, 'ngan sach') && ! isset($c['budget']) && ($c['budget_scope'] ?? '') !== 'none') {
            $c['budget_error'] = true;
        }
        if (preg_match('/(?:moi|mot|1)\s*nguoi|\/\s*nguoi|per person/', $text)) {
            $c['budget_scope'] = 'per_person';
        } elseif (preg_match('/tong|ca nhom|cho nhom|ca gia dinh|total/', $text)) {
            $c['budget_scope'] = 'total';
        }
        $dateTokens = [];
        preg_match_all('/\b\d{4}-\d{2}-\d{2}\b|\b\d{1,2}\/\d{1,2}(?:\/\d{4})?\b/', $text, $matches);
        $dateTokens = $matches[0];
        if ($dateTokens) {
            unset($c['date_error']);
            $dates = [];
            foreach ($dateTokens as $token) {
                try {
                    $yearMissing = str_contains($token, '/') && substr_count($token, '/') === 1;
                    $input = $yearMissing ? $token.'/'.now()->year : $token;
                    $format = str_contains($input, '/') ? '!j/n/Y' : '!Y-m-d';
                    $date = Carbon::createFromFormat($format, $input);
                    $canonical = str_contains($input, '/') ? implode('/', array_map('intval', explode('/', $input))) : $input;
                    if (! $date || $date->format(str_contains($input, '/') ? 'j/n/Y' : 'Y-m-d') !== $canonical) {
                        throw new \InvalidArgumentException;
                    }
                    if ($yearMissing && $date->lte(today())) {
                        $date->addYear();
                    }
                    if ($date->lte(today())) {
                        throw new \InvalidArgumentException;
                    }
                    $dates[] = $date->toDateString();
                } catch (\Throwable) {
                    $c['date_error'] = true;
                }
            }
            if (! ($c['date_error'] ?? false) && $dates) {
                $c['date_from'] = $dates[0];
                $c['date_to'] = $dates[1] ?? $dates[0];
                if ($c['date_to'] < $c['date_from']) {
                    $c['date_error'] = true;
                }
            }
        } elseif (str_contains($text, 'tuan sau')) {
            $c['date_from'] = now()->startOfWeek()->addWeek()->toDateString();
            $c['date_to'] = now()->startOfWeek()->addWeek()->endOfWeek()->toDateString();
            unset($c['date_error']);
        } elseif (str_contains($text, 'thang sau')) {
            $c['date_from'] = now()->startOfMonth()->addMonth()->toDateString();
            $c['date_to'] = now()->startOfMonth()->addMonth()->endOfMonth()->toDateString();
            unset($c['date_error']);
        } elseif (str_contains($text, 'bat ky ngay nao')) {
            unset($c['date_from'], $c['date_to'], $c['date_error']);
        } elseif (str_contains($text, 'ngay mai')) {
            $c['date_from'] = $c['date_to'] = today()->addDay()->toDateString();
            unset($c['date_error']);
        } elseif (preg_match('/\btet\b|he nay|cuoi tuan|ngay\s+\d+\s*(?:thang|$)/', $text)) {
            $c['date_error'] = true;
        }
        foreach (['sinh thai', 'bien', 'van hoa', 'nghi duong', 'mao hiem'] as $preference) {
            if (str_contains($text, $preference)) {
                $c['preference'] = $preference;
            }
        }
        $missing = [];
        if (empty($c['destination'])) {
            $missing[] = 'Bạn muốn đến đâu?';
        }
        if (! isset($c['b_number_adults'])) {
            $missing[] = 'Nhóm có bao nhiêu người lớn và trẻ em?';
        }
        if (! empty($c['unclassified_children'])) {
            $missing[] = 'Bạn cho biết số lượng và tuổi của từng bé, ví dụ “1 bé 5 tuổi, 1 bé 8 tuổi”, để Miu tính đúng giá nhé.';
        }
        if (($c['party_ambiguous'] ?? false) || ($c['party_error'] ?? false)) {
            $missing[] = 'Bạn xác nhận số người lớn và số trẻ em nhé, ví dụ “2 người lớn và 1 bé 5 tuổi”.';
        }
        if ($c['duration_error'] ?? false) {
            $missing[] = 'Thời lượng cần là số ngày nguyên từ 1 đến 60.';
        }
        if (isset($c['budget']) && empty($c['budget_scope'])) {
            $missing[] = 'Ngân sách này là tổng cả nhóm hay cho mỗi người?';
        }
        if ($c['budget_error'] ?? false) {
            $missing[] = 'Bạn cho biết một mức ngân sách tối đa bằng VND, ví dụ “tổng cả nhóm 6 triệu”, nhé.';
        }
        if ($c['date_error'] ?? false) {
            $missing[] = 'Bạn nhập lại ngày đi hợp lệ trong tương lai theo dạng ngày/tháng/năm nhé.';
        }
        $guestTotal = 0;
        foreach (TourPricingService::GUEST_FIELDS as $field) {
            $guestTotal += $c[$field] ?? 0;
        }
        if (isset($c['b_number_adults']) && ($guestTotal < 1 || $guestTotal > 10000)) {
            $missing[] = 'Số khách cần từ 1 đến 10.000 người.';
        }
        if (isset($c['duration_days']) && ($c['duration_days'] < 1 || $c['duration_days'] > 60)) {
            $missing[] = 'Thời lượng cần từ 1 đến 60 ngày.';
        }

        return ['active' => true, 'selection_context' => true, 'criteria' => $c, 'missing' => $missing];
    }
}
