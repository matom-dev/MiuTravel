<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\Tour;
use App\Models\User;
use App\Services\PublicContentTranslator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicContentTranslationTest extends TestCase
{
    public function test_translation_is_disabled_until_the_external_provider_is_authorised(): void
    {
        config(['localization.content.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake();
        app(PublicContentTranslator::class)->warm([new Tour(['t_title' => 'Khám phá rừng quốc gia', 't_status' => 1])], 'en');
        Http::assertNothingSent();
    }

    public function test_only_published_content_is_sent_and_results_are_cached_without_changing_links(): void
    {
        config(['localization.content.enabled' => true, 'localization.content.api_key' => 'test-only-key']);
        Http::fake(function (Request $request) {
            $source = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $dictionary = [
                'Khám phá rừng quốc gia' => 'Explore the national forest',
                'Xem hành trình trong rừng' => 'Explore the forest itinerary',
            ];
            $translated = array_map(function ($text) use ($dictionary) {
                if (preg_match('/__MIU_KEEP_[a-f0-9]+_\d+__/', $text, $token)) {
                    return 'This trip lasts '.$token[0].' days.';
                }
                return $dictionary[$text];
            }, $source);
            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode($translated)]]]]]]);
        });
        $tour = new Tour([
            't_title' => 'Khám phá rừng quốc gia', 't_status' => 1,
            't_content' => '<p>Chuyến đi kéo dài 2 ngày.</p><a href="/tour/1/original-slug.html">Xem hành trình trong rừng</a>',
        ]);
        $privateUser = new User(['name' => 'Tên khách riêng tư', 'email' => 'private@example.test']);
        $privateBooking = new BookTour(['b_name' => 'Thông tin người đặt', 'b_phone' => '0900000123']);
        $hiddenTour = new Tour(['t_title' => 'Tour nội bộ chưa công bố', 't_status' => 3]);
        $translator = app(PublicContentTranslator::class);
        $translator->warm([$tour, $privateUser, $privateBooking, $hiddenTour], 'en');
        $translator->warm([$tour], 'en');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $source = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $body = implode(' ', $source);
            return count($source) === 3 && !str_contains($body, 'private@example.test') && !str_contains($body, '0900000123')
                && !str_contains($body, 'Tên khách riêng tư') && !str_contains($body, 'Tour nội bộ chưa công bố');
        });
        $html = $translator->text($tour->t_content, 'en');
        $this->assertStringContainsString('This trip lasts 2 days.', $html);
        $this->assertStringContainsString('href="/tour/1/original-slug.html"', $html);
        $this->assertStringNotContainsString('Chuyến đi', $html);
        $this->assertSame('Khám phá rừng quốc gia', $tour->getRawOriginal('t_title') ?: $tour->t_title);
        $this->assertNotSame($translator->cacheKey('Chuyến đi 2 ngày.', 'en'), $translator->cacheKey('Chuyến đi 3 ngày.', 'en'));
    }

    public function test_a_translation_that_changes_numbers_is_rejected(): void
    {
        config(['localization.content.enabled' => true, 'localization.content.api_key' => 'test-only-key']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"0":"A trip for 9 days."}']]]]]])]);
        $tour = new Tour(['t_title' => 'Chuyến đi 2 ngày.', 't_status' => 1]);
        $translator = app(PublicContentTranslator::class);
        $translator->warm([$tour], 'en');
        $this->assertSame('Chuyến đi 2 ngày.', $translator->text($tour->t_title, 'en'));
        $this->assertNull(Cache::get($translator->cacheKey($tour->t_title, 'en')));
    }

    public function test_encoded_markup_is_kept_as_text_and_numeric_comparisons_do_not_recurse(): void
    {
        $translator = app(PublicContentTranslator::class);
        Cache::put($translator->cacheKey('Tắm <strong>bùn</strong>', 'en'), 'A <strong>mud</strong> bath', now()->addHour());
        $this->assertSame('<p>A &lt;strong&gt;mud&lt;/strong&gt; bath</p>', $translator->text('<p>Tắm &lt;strong&gt;bùn&lt;/strong&gt;</p>', 'en'));
        $this->assertSame('Trẻ <2 tuổi', $translator->text('Trẻ <2 tuổi', 'en'));
    }

    public function test_korean_days_and_nights_keep_their_meaning_and_guide_contacts_are_excluded(): void
    {
        config(['localization.content.enabled' => true, 'localization.content.api_key' => 'test-only-key']);
        Http::fake(function (Request $request) {
            $source = json_decode($request['contents'][0]['parts'][0]['text'], true);
            $translated = [];
            foreach ($source as $id => $text) {
                if (str_contains($text, 'Hành trình')) {
                    preg_match('/__MIU_KEEP_[a-f0-9]+_\d+__/', $text, $token);
                    $translated[$id] = '여행 '.$token[0];
                } else {
                    preg_match('/__MIU_KEEP_[a-f0-9]+_\d+__/', $text, $token);
                    $translated[$id] = $token[0].'년 경력';
                }
            }
            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode($translated)]]]]]]);
        });
        $tour = new Tour(['t_title' => 'Hành trình 3 ngày 2 đêm', 't_status' => 1,
            't_guides' => [['name' => 'Tên hướng dẫn viên', 'phone' => '0900000999', 'email' => 'guide@example.test', 'experience' => '5 năm kinh nghiệm']],
        ]);
        $translator = app(PublicContentTranslator::class);
        $translator->warm([$tour], 'ko');
        $this->assertSame('여행 2박 3일', $translator->text($tour->t_title, 'ko'));
        Http::assertSent(function (Request $request) {
            $body = $request['contents'][0]['parts'][0]['text'];
            return !str_contains($body, 'Tên hướng dẫn viên') && !str_contains($body, '0900000999') && !str_contains($body, 'guide@example.test');
        });
    }

    public function test_japanese_and_korean_dates_preserve_the_original_calendar_date(): void
    {
        $translator = app(PublicContentTranslator::class);
        $source = 'Mở cửa từ ngày 21/12/2023.';
        Cache::put($translator->cacheKey($source, 'ja'), '21年12月2023日より営業します。', now()->addHour());
        Cache::put($translator->cacheKey($source, 'ko'), '21년12월2023일부터 운영합니다.', now()->addHour());
        $this->assertSame('2023年12月21日より営業します。', $translator->text($source, 'ja'));
        $this->assertSame('2023년12월21일부터 운영합니다.', $translator->text($source, 'ko'));
        $urlSource = 'Chi tiết tại https://example.test/21/12/2023';
        Cache::put($translator->cacheKey($urlSource, 'ja'), '詳細は https://example.test/21/12/2023', now()->addHour());
        $this->assertSame('詳細は https://example.test/21/12/2023', $translator->text($urlSource, 'ja'));

        config(['localization.content.enabled' => true, 'localization.content.api_key' => 'test-only-key']);
        Http::fake(function (Request $request) {
            $source = json_decode($request['contents'][0]['parts'][0]['text'], true);
            preg_match_all('/__MIU_KEEP_[a-f0-9]+_\d+__/', $source[0], $tokens);
            $this->assertCount(1, $tokens[0], 'A complete calendar date must be protected as one value.');
            return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['0' => $tokens[0][0].'に出発します。'])]]]]]]);
        });
        $tour = new Tour(['t_title' => 'Khởi hành ngày 16/8/2026.', 't_status' => 1]);
        $translator->warm([$tour], 'ja');
        $this->assertSame('2026年8月16日に出発します。', $translator->text($tour->t_title, 'ja'));
    }

    public function test_reviewed_dictionary_values_override_older_machine_translations(): void
    {
        $translator = app(PublicContentTranslator::class);
        $source = 'Giá tour / khách';
        Cache::put($translator->cacheKey($source, 'ko'), 'Giá tour / khách', now()->addHour());
        $this->assertSame('투어 요금 / 인', $translator->text($source, 'ko'));
    }
}
