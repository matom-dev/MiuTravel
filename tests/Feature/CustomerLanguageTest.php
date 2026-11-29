<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CustomerLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_vietnamese_remains_the_default_even_for_an_english_browser(): void
    {
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9,vi;q=0.8')
            ->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', 'vi')
            ->assertSee('<html lang="vi">', false)
            ->assertSee('Ngôn ngữ đề xuất')
            ->assertSee('Chọn lịch khởi hành, sẵn sàng khám phá')
            ->assertSeeInOrder(['name="locale" value="en"', 'name="locale" value="vi"'], false);
    }

    public function test_switching_to_english_keeps_the_current_search_and_remembers_the_choice(): void
    {
        $returnTo = '/tour.html?key_tour=Quang%20Tri&duration=2-3#tours';

        $this->post(route('page.language.update'), ['locale' => 'en', 'return_to' => $returnTo])
            ->assertRedirect($returnTo)
            ->assertSessionHas('customer_locale', 'en')
            ->assertCookie('customer_locale', 'en');

        $this->get('/tour.html?duration=2-3')
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('<html lang="en">', false)
            ->assertSee('Recommended languages')
            ->assertSee('Scheduled departures, limited places')
            ->assertSee('Search for your next tour')
            ->assertSee('About us');

        $this->get('/')
            ->assertOk()
            ->assertSee('Choose your departure. Start exploring.')
            ->assertDontSee('Chọn lịch khởi hành, sẵn sàng khám phá');
    }

    public function test_english_choice_can_be_restored_from_the_cookie_without_a_session(): void
    {
        $this->withCookie('customer_locale', 'en')
            ->get(route('page.user.account'))
            ->assertOk()
            ->assertHeader('Content-Language', 'en')
            ->assertSee('Enter your password')
            ->assertSee('Forgot password?');
    }

    public function test_customer_can_switch_back_to_vietnamese(): void
    {
        $this->withSession(['customer_locale' => 'en'])
            ->post(route('page.language.update'), ['locale' => 'vi', 'return_to' => '/'])
            ->assertRedirect('/')
            ->assertSessionHas('customer_locale', 'vi')
            ->assertCookie('customer_locale', 'vi');

        $this->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', 'vi')
            ->assertSee('Chọn lịch khởi hành, sẵn sàng khám phá');
    }

    public function test_unsupported_languages_are_rejected_without_changing_the_preference(): void
    {
        $this->withSession(['customer_locale' => 'vi'])
            ->postJson(route('page.language.update'), ['locale' => 'fr'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('locale')
            ->assertSessionHas('customer_locale', 'vi');
    }

    public function test_invalid_saved_language_falls_back_to_vietnamese(): void
    {
        foreach (['../../invalid', ['en']] as $locale) {
            $this->withSession(['customer_locale' => $locale])
                ->get('/')
                ->assertOk()
                ->assertHeader('Content-Language', 'vi')
                ->assertSee('Ngôn ngữ đề xuất');
        }
    }

    public function test_registration_is_available_in_english(): void
    {
        $this->withSession(['customer_locale' => 'en'])
            ->get(route('user.register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('Personal details')
            ->assertSee('Confirm password');
    }

    #[DataProvider('asianLanguages')]
    public function test_customer_can_switch_to_an_asian_language_and_keep_search_filters(string $locale, array $copy): void
    {
        $returnTo = '/tour.html?key_tour=Quang%20Tri&duration=2-3#tours';

        $this->post(route('page.language.update'), ['locale' => $locale, 'return_to' => $returnTo])
            ->assertRedirect($returnTo)
            ->assertSessionHas('customer_locale', $locale)
            ->assertCookie('customer_locale', $locale);

        $this->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', $locale)
            ->assertSee('<html lang="' . $locale . '">', false)
            ->assertSee($copy['hero'])
            ->assertSee($copy['guest_count'])
            ->assertDontSee('Chọn lịch khởi hành, sẵn sàng khám phá');

        $this->get('/tour.html?duration=2-3')
            ->assertOk()
            ->assertSee($copy['tour_heading'])
            ->assertSee('value="2-3" selected', false);

        $this->get(route('page.user.account'))
            ->assertOk()
            ->assertSee($copy['password_placeholder']);

        $this->get(route('user.register'))
            ->assertOk()
            ->assertSee($copy['confirmation_label']);
    }

    #[DataProvider('asianLanguages')]
    public function test_asian_language_preference_is_restored_from_the_cookie(string $locale, array $copy): void
    {
        $this->withCookie('customer_locale', $locale)
            ->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', $locale)
            ->assertSee($copy['hero']);
    }

    #[DataProvider('asianLanguages')]
    public function test_browser_language_recommends_korean_or_japanese_without_changing_the_default(string $locale, array $copy): void
    {
        $this->withHeader('Accept-Language', $copy['browser_language'])
            ->get('/')
            ->assertOk()
            ->assertHeader('Content-Language', 'vi')
            ->assertSee('한국어')
            ->assertSee('日本語')
            ->assertSeeInOrder(['name="locale" value="' . $locale . '"', 'name="locale" value="vi"'], false);
    }

    public static function asianLanguages(): array
    {
        return [
            'Korean' => ['ko', [
                'browser_language' => 'ko-KR,ko;q=0.9,en;q=0.8',
                'hero' => '출발일을 고르고, 새로운 여행을 시작하세요',
                'tour_heading' => '출발일이 정해진 투어, 한정된 좌석',
                'password_placeholder' => '비밀번호를 입력하세요',
                'confirmation_label' => '비밀번호 확인',
                'guest_count' => '3명',
            ]],
            'Japanese' => ['ja', [
                'browser_language' => 'ja-JP,ja;q=0.9,en;q=0.8',
                'hero' => '出発日を選んで、新しい旅へ。',
                'tour_heading' => '出発日指定のツアー、定員に限りがあります',
                'password_placeholder' => 'パスワードを入力',
                'confirmation_label' => 'パスワードの確認',
                'guest_count' => '3名',
            ]],
        ];
    }

    public function test_language_switch_cannot_redirect_to_an_external_website(): void
    {
        foreach (['https://example.org', '//example.org', '/\\example.org', "/\r\nLocation: https://example.org"] as $returnTo) {
            $this->post(route('page.language.update'), ['locale' => 'en', 'return_to' => $returnTo])
                ->assertRedirect('/');
        }
    }

    public function test_customer_language_does_not_change_the_admin_portal_locale(): void
    {
        $this->withSession(['customer_locale' => 'vi'])
            ->get(route('admin.login'))
            ->assertOk();

        $this->assertSame(config('app.locale'), app()->getLocale());
    }
}
