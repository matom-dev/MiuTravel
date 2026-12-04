<?php

namespace App\Services;

use App\Models\BookTour;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingDocumentService
{
    public function __construct(private SimplePdfService $pdf) {}

    public function confirmation(BookTour $booking): Response
    {
        $booking->loadMissing(['tour']);
        $filename = 'booking-'.$booking->display_code.'.pdf';

        $html = view('pdf.bookings.confirmation', [
            'booking' => $booking,
            'statusLabel' => $this->statusLabel($booking),
            'generatedAt' => now(),
        ])->render();

        return $this->pdfResponse($this->pdf->render($html), $filename);
    }

    public function exportPdf(Collection $bookings): Response
    {
        $data = [
            'statuses' => BookTour::STATUS,
            'generatedAt' => now(),
            'totalBookings' => $bookings->count(),
            'totalGuests' => $bookings->sum('total_guests'),
            'totalPrice' => $bookings->sum('total_price'),
        ];
        $documents = function () use ($bookings, $data) {
            $chunks = $bookings->isEmpty() ? collect([collect()]) : $bookings->chunk(50)->values();
            foreach ($chunks as $index => $chunk) {
                yield view('pdf.bookings.export', $data + [
                    'bookings' => $chunk,
                    'offset' => $index * 50,
                    'showHeader' => $index === 0,
                    'isLastChunk' => $index === $chunks->count() - 1,
                ])->render();
            }
        };

        return $this->pdfResponse($this->pdf->renderBatches($documents()), 'booking-export-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportCsv(Collection $bookings): StreamedResponse
    {
        $filename = 'booking-export-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Mã booking',
                'Trạng thái',
                'Tour',
                'Khách hàng',
                'Email',
                'Số điện thoại',
                'Ngày đi',
                'Ngày về',
                'Nhân viên phụ trách',
                'Tổng khách',
                'Tổng tiền',
                'Ghi chú nội bộ',
                'Lý do hủy',
            ]);

            foreach ($bookings as $booking) {
                fputcsv($handle, [
                    $booking->display_code,
                    $this->statusLabel($booking),
                    optional($booking->tour)->t_title,
                    $booking->b_name,
                    $booking->b_email,
                    $booking->b_phone,
                    $this->date($booking->b_start_date),
                    $this->date($booking->b_end_date),
                    optional($booking->assignedStaff)->name,
                    $booking->total_guests,
                    $booking->total_price,
                    $booking->b_internal_note,
                    $booking->b_cancel_reason,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function pdfResponse(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function statusLabel(BookTour $booking): string
    {
        return BookTour::STATUS[(int) $booking->b_status] ?? 'Không rõ';
    }

    private function date($value): string
    {
        return $value ? Carbon::parse($value)->format('d/m/Y') : '---';
    }
}
