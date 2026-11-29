<?php

namespace Tests\Feature;

use App\Models\BookTour;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminCompactWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions = ['full-quyen-quan-ly']): User
    {
        $user = User::factory()->create(['status' => 1]);
        $role = Role::create(['name' => 'compact-admin-'.$user->id, 'display_name' => 'Đội vận hành']);
        foreach ($permissions as $name) {
            $permission = Permission::firstOrCreate(['name' => $name], ['display_name' => $name]);
            $role->permissionRole()->attach($permission->id);
        }
        $user->userRole()->attach($role->id);
        return $user;
    }

    private function tour(): Tour
    {
        $location = Location::create(['l_name'=>'Quảng Bình','l_slug'=>'quang-binh','l_status'=>1]);
        return Tour::create([
            't_title'=>'Hành trình Phong Nha', 't_location_id'=>$location->id, 't_status'=>1,
            't_price_adults'=>2500000, 't_price_children'=>1500000, 't_duration_days'=>3, 't_duration_nights'=>2,
            't_content'=>'Nội dung dành cho phần chi tiết', 't_description'=>'Lịch trình được hiển thị khi xem chi tiết',
        ]);
    }

    private function booking(Tour $tour, array $attributes = []): BookTour
    {
        return BookTour::create($attributes + [
            'b_tour_id'=>$tour->id, 'b_user_id'=>User::factory()->create()->id,
            'b_name'=>'Khách hàng cần xử lý', 'b_email'=>'detail-only@example.test', 'b_phone'=>'0901234567',
            'b_address'=>'Điểm đón chi tiết', 'b_internal_note'=>'Ghi chú chi tiết cần theo dõi',
            'b_start_date'=>today()->addDays(7), 'b_end_date'=>today()->addDays(9),
            'b_number_adults'=>2, 'b_number_children'=>1, 'b_price_adults'=>2500000, 'b_price_children'=>1500000,
            'b_number_child6'=>0, 'b_number_child2'=>0, 'b_price_child6'=>0, 'b_price_child2'=>0,
            'b_status'=>BookTour::STATUS_PENDING,
        ]);
    }

    public function test_lists_keep_details_available_without_rendering_operational_forms(): void
    {
        $admin = $this->admin();
        $tour = $this->tour();
        $book = $this->booking($tour);
        $this->actingAs($admin, 'admins')->get(route('tour.index'))->assertOk()
            ->assertSee('Hành trình Phong Nha')->assertSee('Xem chi tiết')
            ->assertDontSee('Nội dung dành cho phần chi tiết');
        $this->get(route('tour.preview',$tour->id))->assertOk()
            ->assertSee('Nội dung dành cho phần chi tiết')->assertSee('Lịch trình được hiển thị khi xem chi tiết');
        $this->get(route('book.tour.index'))->assertOk()
            ->assertSee($book->display_code)->assertSee('6.500.000 ₫')
            ->assertDontSee('detail-only@example.test')->assertDontSee('Ghi chú chi tiết cần theo dõi')
            ->assertDontSee('name="b_internal_note"',false);
        $this->get(route('book.tour.show',$book->id))->assertOk()
            ->assertSee('detail-only@example.test')->assertSee('Ghi chú chi tiết cần theo dõi')
            ->assertSee('Điểm đón chi tiết')->assertSee('name="b_internal_note"',false);
    }

    public function test_booking_detail_and_confirmation_obey_assignment_permissions(): void
    {
        $staff = $this->admin(['xem-dat-tour','cap-nhat-trang-thai-dat-tour']);
        $tour = $this->tour();
        $assigned = $this->booking($tour,['b_assigned_staff_id'=>$staff->id]);
        $other = $this->booking($tour);
        $this->actingAs($staff,'admins')->get(route('book.tour.show',$assigned->id))->assertOk();
        $this->get(route('book.tour.show',$other->id))->assertNotFound();
        $this->get(route('book.tour.confirmation',$other->id))->assertNotFound();
        $this->actingAs($this->admin(['quan-ly-noi-dung']),'admins')->get(route('book.tour.show',$assigned->id))->assertForbidden();
    }

    public function test_detail_survives_status_change_even_when_original_filter_no_longer_matches(): void
    {
        Queue::fake();
        $admin = $this->admin();
        $book = $this->booking($this->tour());
        $this->actingAs($admin,'admins')->get(route('book.tour.show',['id'=>$book->id,'b_status'=>BookTour::STATUS_CANCELLED]))->assertOk();
        $this->post(route('book.tour.update.status',['status'=>BookTour::STATUS_CONFIRMED,'id'=>$book->id]),[
            '_method'=>'PATCH', 'return_to_detail'=>1,
        ])->assertRedirect(route('book.tour.show',$book->id))->assertSessionHas('success');
        $this->get(route('book.tour.show',$book->id))->assertOk()->assertSee('Đã xác nhận');
    }

    public function test_read_only_staff_can_read_assigned_detail_without_edit_controls(): void
    {
        $viewer = $this->admin(['xem-dat-tour']);
        $book = $this->booking($this->tour(),['b_assigned_staff_id'=>$viewer->id]);
        $this->actingAs($viewer,'admins')->get(route('book.tour.show',$book->id))->assertOk()
            ->assertSee('detail-only@example.test')->assertDontSee('name="b_internal_note"',false)
            ->assertDontSee('return-to-detail',false);
    }
}
