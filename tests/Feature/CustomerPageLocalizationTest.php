<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Agency;
use App\Models\AppNotification;
use App\Models\BookTour;
use App\Models\CarRental;
use App\Models\Category;
use App\Models\Hotel;
use App\Models\Location;
use App\Models\Tour;
use App\Models\User;
use App\Services\PublicContentTranslator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerPageLocalizationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('languages')]
    public function test_customer_pages_follow_the_selected_language(string $locale, array $copy): void
    {
        config(['localization.content.enabled' => false]);
        Http::preventStrayRequests();
        $location = Location::create(['l_name' => 'Phong Nha', 'l_status' => 1]);
        $category = Category::create(['c_name' => 'News', 'c_slug' => 'tin-tuc', 'c_status' => 1, 'c_type' => 2]);
        $tour = Tour::create(['t_title' => 'Test tour', 't_status' => 1, 't_location_id' => $location->id,
            't_duration_days' => 2, 't_duration_nights' => 1, 't_price_adults' => 1000000, 't_price_children' => 500000]);
        $hotel = Hotel::create(['h_name' => 'Test hotel', 'h_status' => 1, 'h_location_id' => $location->id, 'h_phone' => '0900000000']);
        $car = CarRental::create(['cr_name' => 'Test car', 'cr_status' => 1, 'cr_location_id' => $location->id, 'cr_phone' => '0900000000']);
        $article = Article::create(['a_title' => 'Test article', 'a_slug' => 'test-article', 'a_category_id' => $category->id,
            'a_active' => 1, 'a_content' => '<p>A public travel article.</p>']);
        $this->withSession(['customer_locale' => $locale]);
        $pages = [
            [route('about.us'), $copy['about']],
            [route('service.hub'), $copy['service']],
            [route('hotel'), $copy['hotel']],
            [route('hotel.detail', ['id' => $hotel->id, 'slug' => 'test-hotel']), $copy['reception']],
            [route('car.rental'), $copy['cars']],
            [route('car.rental.detail', ['id' => $car->id, 'slug' => 'test-car']), $copy['quote']],
            [route('articles.index'), $copy['search']],
            [route('articles.detail', ['id' => $article->id, 'slug' => 'test-article']), $copy['related']],
            [route('tour.detail', ['id' => $tour->id, 'slug' => 'test-tour']), $copy['prices']],
            [route('tour.activities', ['id' => $tour->id, 'slug' => 'test-tour']), $copy['activities']],
            [route('page.user.forgot.password'), $copy['reset']],
        ];
        foreach ($pages as [$url, $expected]) {
            $response = $this->get($url)->assertOk()->assertHeader('Content-Language', $locale)
                ->assertSee('<html lang="'.$locale.'">', false);
            $this->assertVisibleText($response->getContent(), $expected, $url);
        }

        $user = User::create(['name' => 'Tên khách riêng tư', 'email' => 'customer@example.test', 'password' => bcrypt('password')]);
        $this->actingAs($user, 'users');
        foreach ([
            [route('info.account'), $copy['account']],
            [route('my.tour'), $copy['bookings']],
            [route('change.password'), $copy['password']],
            [route('book.tour', ['id' => $tour->id, 'slug' => 'test-tour']), $copy['booking']],
        ] as [$url, $expected]) {
            $response = $this->get($url)->assertOk()->assertHeader('Content-Language', $locale);
            $this->assertVisibleText($response->getContent(), $expected, $url);
        }
        Http::assertNothingSent();
    }

    private function assertVisibleText(string $html, string $expected, string $url): void
    {
        $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html);
        preg_match_all('/(?:placeholder|aria-label|title|alt)="([^"]*)"/u', $html, $labels);
        $text = html_entity_decode(strip_tags($html).' '.implode(' ', $labels[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString($expected, $text, $url);
    }

    public function test_translated_titles_can_be_searched_without_changing_the_original_links(): void
    {
        Http::preventStrayRequests();
        $category = Category::create(['c_name' => 'News', 'c_slug' => 'tin-tuc', 'c_status' => 1, 'c_type' => 2]);
        $tour = Tour::create(['t_title' => 'Khám phá rừng xanh', 't_status' => 1]);
        $hotel = Hotel::create(['h_name' => 'Nghỉ dưỡng bên biển', 'h_status' => 1]);
        $car = CarRental::create(['cr_name' => 'Xe đưa đón ven biển', 'cr_status' => 1]);
        $article = Article::create(['a_title' => 'Cẩm nang hang động', 'a_slug' => 'cam-nang-hang-dong', 'a_active' => 1, 'a_category_id' => $category->id]);
        $this->withSession(['customer_locale' => 'en']);
        foreach ([
            [$tour, 't_title', 'Forest adventure', 'tour', 'key_tour', 'tour.detail'],
            [$hotel, 'h_name', 'Seaside retreat', 'hotel', 'destination', 'hotel.detail'],
            [$car, 'cr_name', 'Coastal transfer', 'car.rental', 'key_car', 'car.rental.detail'],
            [$article, 'a_title', 'Hidden caves guide', 'articles.index', 'key_search', 'articles.detail'],
        ] as [$record, $field, $translated, $listing, $parameter, $detail]) {
            Cache::put(app(PublicContentTranslator::class)->cacheKey($record->$field, 'en'), $translated, now()->addHour());
            $response = $this->get(route($listing, [$parameter => $translated]))->assertOk();
            $this->assertVisibleText($response->getContent(), $translated, $listing);
            $response->assertSee(route($detail, ['id' => $record->id, 'slug' => $record->a_slug ?: safeTitle($record->$field)]), false);
        }
        Http::assertNothingSent();
    }

    public function test_parsed_itinerary_and_guide_details_use_cached_public_translations(): void
    {
        Http::preventStrayRequests();
        $tour = Tour::create(['t_title' => 'Forest tour', 't_status' => 1,
            't_description' => '<h3>Ngày 1: Khám phá rừng</h3><p>Khởi hành cùng đoàn.</p>',
            't_guides' => [['name' => 'Nguyễn Văn An', 'role' => 'Hướng dẫn viên', 'experience' => '5 năm kinh nghiệm', 'languages' => 'Tiếng Việt, tiếng Anh']],
        ]);
        foreach ([
            'Ngày 1: Khám phá rừng' => 'Day 1: Explore the forest', 'Khởi hành cùng đoàn.' => 'Depart with the group.',
            '5 năm kinh nghiệm' => '5 years of experience', 'Tiếng Việt, tiếng Anh' => 'Vietnamese, English',
        ] as $source => $translated) {
            Cache::put(app(PublicContentTranslator::class)->cacheKey($source, 'en'), $translated, now()->addHour());
        }
        $response = $this->withSession(['customer_locale' => 'en'])->get(route('tour.detail', ['id' => $tour->id, 'slug' => 'forest-tour']))->assertOk();
        foreach (['Day 1: Explore the forest', 'Depart with the group.', '5 years of experience', 'Vietnamese, English', 'Nguyễn Văn An'] as $expected) {
            $this->assertVisibleText($response->getContent(), $expected, 'tour.detail');
        }
        Http::assertNothingSent();
    }

    public function test_customer_validation_errors_are_translated_by_the_server(): void
    {
        foreach (['en' => 'Please enter your login email', 'ko' => '로그인 이메일을 입력하세요', 'ja' => 'ログイン用メールアドレスをご入力ください'] as $locale => $expected) {
            $this->withSession(['customer_locale' => $locale])->postJson(route('account.login'), [])
                ->assertUnprocessable()->assertJsonPath('errors.email.0', $expected);
        }
    }

    public function test_agency_description_is_translated_inside_the_tour_detail(): void
    {
        Http::preventStrayRequests();
        $agency = Agency::create(['name' => 'Travel organiser', 'user_id' => User::factory()->create()->id,
            'active' => 1, 'description' => 'Đơn vị tổ chức hành trình khám phá núi rừng.']);
        $tour = Tour::create(['t_title' => 'Forest tour', 't_status' => 1]);
        $tour->forceFill(['agency_id' => $agency->id])->save();
        Cache::put(app(PublicContentTranslator::class)->cacheKey($agency->description, 'en'), 'An organiser of mountain and forest journeys.', now()->addHour());
        $response = $this->withSession(['customer_locale' => 'en'])->get(route('tour.detail', ['id' => $tour->id, 'slug' => 'forest-tour']))->assertOk();
        $this->assertVisibleText($response->getContent(), 'An organiser of mountain and forest journeys.', 'tour.detail');
        Http::assertNothingSent();
    }

    public function test_booking_notifications_are_rendered_locally_in_the_selected_language(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $tour = Tour::create(['t_title' => 'Chuyến đi trong rừng', 't_status' => 1]);
        Cache::put(app(PublicContentTranslator::class)->cacheKey($tour->t_title, 'en'), 'Forest trip', now()->addHour());
        AppNotification::create(['receiver_guard' => 'users', 'receiver_id' => $user->id, 'type' => 'booking_status_updated',
            'title' => 'Đơn đặt tour đã cập nhật',
            'message' => 'Đơn "Chuyến đi trong rừng" khởi hành ngày 01/12/2026 - ngày về 02/12/2026 đã chuyển sang trạng thái Đã xác nhận. Tổng tiền tạm tính: 2.000.000 đ.',
            'data' => ['new_status' => BookTour::STATUS_CONFIRMED],
        ]);
        $response = $this->actingAs($user, 'users')->withSession(['customer_locale' => 'en'])->get(route('page.home'))->assertOk();
        $this->assertVisibleText($response->getContent(), 'Your booking for "Forest trip", departing 01/12/2026 and returning 02/12/2026, is now', 'page.home');
        $this->assertVisibleText($response->getContent(), '2.000.000 VND.', 'page.home');
        Http::assertNothingSent();
    }

    #[DataProvider('languages')]
    public function test_missing_pages_restore_the_selected_language_without_web_middleware(string $locale, array $copy): void
    {
        $this->withCookie('customer_locale', $locale)->get('/missing-public-page')
            ->assertNotFound()->assertHeader('Content-Language', $locale)->assertSee($copy['missing']);
    }

    public static function languages(): array
    {
        return [
            ['en', ['about' => 'Our story', 'service' => 'Our main services', 'hotel' => 'Find your ideal place to stay',
                'reception' => 'Call reception directly', 'cars' => 'Travel car rentals', 'quote' => 'Request a quote from the rental provider',
                'search' => 'Search articles', 'related' => 'Related articles', 'prices' => 'Prices by age group', 'activities' => 'Tour activities',
                'reset' => 'Reset password', 'account' => 'Account information', 'bookings' => 'My bookings', 'password' => 'Current password',
                'booking' => 'Booking details', 'missing' => 'Page not found']],
            ['ko', ['about' => 'Miu Travel 이야기', 'service' => '주요 서비스', 'hotel' => '알맞은 숙소 찾기',
                'reception' => '프런트에 직접 전화', 'cars' => '여행 차량 대여', 'quote' => '대여 업체에 견적 요청',
                'search' => '게시글 검색', 'related' => '관련 게시글', 'prices' => '연령별 요금', 'activities' => '투어 활동',
                'reset' => '비밀번호 재설정', 'account' => '계정 정보', 'bookings' => '예약 내역', 'password' => '현재 비밀번호',
                'booking' => '투어 예약 정보', 'missing' => '페이지를 찾을 수 없습니다']],
            ['ja', ['about' => 'Miu Travelのストーリー', 'service' => '主なサービス', 'hotel' => 'ご希望の宿泊先を探す',
                'reception' => 'フロントに直接電話', 'cars' => '旅行用レンタカー', 'quote' => 'レンタル会社に見積もりを依頼',
                'search' => '記事を検索', 'related' => '関連記事', 'prices' => '年齢区分別料金', 'activities' => 'ツアーのアクティビティ',
                'reset' => 'パスワードを再設定', 'account' => 'アカウント情報', 'bookings' => '予約したツアー', 'password' => '現在のパスワード',
                'booking' => 'ツアーの予約内容', 'missing' => 'ページが見つかりません']],
        ];
    }
}
