<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\Tour;
use App\Models\User;
use App\Services\BookingDocumentService;
use App\Services\SimplePdfService;
use Tests\TestCase;

class BookingDocumentTest extends TestCase
{
    public function test_confirmation_preserves_vietnamese_and_embeds_fonts_without_internal_notes(): void
    {
        $response = app(BookingDocumentService::class)->confirmation($this->booking());
        $pdf = $response->getContent();
        $streams = $this->streams($pdf);

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('/FontFile2', $pdf);
        $this->assertStringContainsString('/ToUnicode', $pdf);
        $this->assertStringContainsString('BeVietnamPro-Regular', $pdf);
        $this->assertSame(1, preg_match_all('~/Type /Page\b~', $pdf));

        foreach (['Phiếu xác nhận đặt tour', 'Nguyễn Thị Ánh Tuyết', 'Đã xác nhận',
            'Đà Nẵng - Hội An', 'Người lớn', '11.350.000', '₫', 'Hỗ trợ suất ăn chay', 'Trang 1 / 1'] as $text) {
            $this->assertStringContainsString($this->unicode($text), $streams);
        }
        $this->assertStringNotContainsString($this->unicode('Ghi chú nội bộ riêng tư'), $streams);
    }

    public function test_export_contains_every_booking_and_repeats_table_headings_on_landscape_pages(): void
    {
        $bookings = collect(range(1, 55))->map(fn ($number) => $this->booking([
            'b_code' => 'MT-2026-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT),
        ]));
        $pdf = app(BookingDocumentService::class)->exportPdf($bookings)->getContent();
        $streams = $this->streams($pdf);
        $pageCount = preg_match_all('~/Type /Page\b~', $pdf);

        $this->assertGreaterThan(1, $pageCount);
        preg_match('~/MediaBox \[([\d.]+) ([\d.]+) ([\d.]+) ([\d.]+)\]~', $pdf, $mediaBox);
        $this->assertGreaterThan((float) $mediaBox[4], (float) $mediaBox[3]);
        foreach ($bookings as $booking) {
            $this->assertSame(1, substr_count($streams, $this->unicode($booking->display_code)));
        }
        $this->assertSame($pageCount, substr_count($streams, $this->unicode('Mã đặt / Trạng thái')));
        $this->assertStringContainsString('Trang '.$pageCount.' / '.$pageCount, $streams);
        $this->assertStringContainsString($this->unicode('Trần Quốc Bảo'), $streams);
        $this->assertStringNotContainsString($this->unicode('Ghi chú nội bộ riêng tư'), $streams);
    }

    public function test_four_digit_row_numbers_stay_on_one_line(): void
    {
        $html = view('pdf.bookings.export', [
            'bookings' => collect([$this->booking()]),
            'statuses' => BookTour::STATUS,
            'generatedAt' => now(),
            'offset' => 1999,
            'showHeader' => false,
            'isLastChunk' => true,
        ])->render();
        $pdf = app(SimplePdfService::class)->render($html, 'landscape');

        $this->assertStringContainsString($this->unicode('2000'), $this->streams($pdf));
    }

    public function test_empty_export_and_missing_tour_are_readable_in_vietnamese(): void
    {
        $service = app(BookingDocumentService::class);
        $empty = $this->streams($service->exportPdf(collect())->getContent());
        $this->assertStringContainsString($this->unicode('Không có đơn đặt tour phù hợp với bộ lọc.'), $empty);

        $booking = $this->booking([
            'b_status' => BookTour::STATUS_CANCELLED,
            'b_cancel_reason' => 'Gia đình đổi lịch khởi hành',
            'b_start_date' => null,
            'b_end_date' => null,
        ]);
        $booking->setRelation('tour', null);
        $pdf = $this->streams($service->confirmation($booking)->getContent());
        foreach (['Đã hủy', 'Lý do hủy đơn', 'Gia đình đổi lịch khởi hành', 'Tour không còn tồn tại', 'Chưa cập nhật'] as $text) {
            $this->assertStringContainsString($this->unicode($text), $pdf);
        }
    }

    public function test_long_customer_notes_continue_to_later_pages_without_losing_the_end(): void
    {
        $booking = $this->booking([
            'b_note' => str_repeat("Gia đình cần hỗ trợ suất ăn chay và bố trí chỗ ngồi gần nhau.\n", 60).'Dòng cuối ghi chú tiếng Việt',
        ]);
        $pdf = app(BookingDocumentService::class)->confirmation($booking)->getContent();

        $this->assertGreaterThan(1, preg_match_all('~/Type /Page\b~', $pdf));
        $this->assertStringContainsString($this->unicode('Dòng cuối ghi chú tiếng Việt'), $this->streams($pdf));
    }

    private function booking(array $attributes = []): BookTour
    {
        $booking = new BookTour(array_merge([
            'b_code' => 'MT-2026-000128',
            'b_name' => 'Nguyễn Thị Ánh Tuyết',
            'b_phone' => '0901234567',
            'b_email' => 'tuyet@example.com',
            'b_address' => '18 Nguyễn Huệ, Thành phố Hồ Chí Minh',
            'b_start_date' => '2026-12-20',
            'b_end_date' => '2026-12-23',
            'b_status' => BookTour::STATUS_CONFIRMED,
            'b_number_adults' => 2, 'b_price_adults' => 3500000,
            'b_number_children' => 1, 'b_price_children' => 2500000,
            'b_number_child6' => 1, 'b_price_child6' => 1500000,
            'b_number_child2' => 1, 'b_price_child2' => 350000,
            'b_note' => 'Hỗ trợ suất ăn chay',
            'b_internal_note' => 'Ghi chú nội bộ riêng tư',
        ], $attributes));
        $booking->setRelation('tour', new Tour(['t_title' => 'Đà Nẵng - Hội An']));
        $booking->setRelation('assignedStaff', new User(['name' => 'Trần Quốc Bảo']));

        return $booking;
    }

    private function unicode(string $text): string
    {
        return mb_convert_encoding($text, 'UTF-16BE', 'UTF-8');
    }

    // Inspect decoded content streams, since embedded Unicode text is compressed in the PDF.
    private function streams(string $pdf): string
    {
        preg_match_all('~\bstream\r?\n(.*?)\nendstream~s', $pdf, $matches);

        return implode("\n", array_map(fn ($stream) => @gzuncompress($stream) ?: $stream, $matches[1]));
    }
}
