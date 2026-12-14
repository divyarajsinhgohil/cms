<?php

namespace Tests\Feature;

use App\Models\HostelRoom;
use App\Models\RoomAllotment;
use App\Models\Student;
use App\Models\User;
use App\Models\WhatsAppLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Features not yet open to a role show a "Coming soon" page to that role, never the real
 * page or its data, and the feature's actions do nothing for them. Management keeps full access.
 */
class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const COMING_SOON = 'is on its way';

    private function user(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    public function test_student_sees_coming_soon_instead_of_other_students_hostel_rooms(): void
    {
        $room = HostelRoom::create(['building_name' => 'Boys Hostel - Block A', 'room_no' => 'A-101', 'capacity' => 3, 'current_occupancy' => 1, 'annual_fee' => 45000]);
        $other = Student::whereHas('user', fn ($q) => $q->where('email', 'rahul@cms.edu'))->firstOrFail();
        RoomAllotment::create(['student_id' => $other->id, 'hostel_room_id' => $room->id, 'allotment_date' => '2026-07-10']);

        $this->actingAs(User::where('email', 'student@cms.edu')->firstOrFail())
            ->get('/hostels')
            ->assertOk()
            ->assertSee('Hostel ' . self::COMING_SOON)
            ->assertDontSee('Rahul Sharma')
            ->assertDontSee('A-101');
    }

    public static function staffComingSoonPages(): array
    {
        return [
            'whatsapp hub' => ['/whatsapp', 'WhatsApp Messaging'],
            'whatsapp logs' => ['/whatsapp/logs', 'WhatsApp Messaging'],
            'bulk import' => ['/admissions/import', 'Bulk Student Import'],
            'import template' => ['/admissions/import/template', 'Bulk Student Import'],
        ];
    }

    #[DataProvider('staffComingSoonPages')]
    public function test_staff_see_coming_soon_page(string $url, string $feature): void
    {
        $this->actingAs($this->user('staff'))->get($url)
            ->assertOk()
            ->assertSee($feature . ' ' . self::COMING_SOON);
    }

    public function test_staff_cannot_send_whatsapp_or_import_students(): void
    {
        $logs = WhatsAppLog::count();
        $students = Student::count();
        $staff = $this->actingAs($this->user('staff'));

        $staff->post('/whatsapp/send-direct', ['phone' => '+91 90000 00000', 'message' => 'Hello'])
            ->assertSee(self::COMING_SOON);
        $staff->post('/admissions/import/run')->assertSee(self::COMING_SOON);

        $this->assertSame($logs, WhatsAppLog::count());
        $this->assertSame($students, Student::count());
    }

    public function test_staff_still_open_the_hostel_page_to_issue_outpasses(): void
    {
        $this->actingAs($this->user('staff'))->get('/hostels')
            ->assertOk()
            ->assertDontSee(self::COMING_SOON);
    }

    public function test_student_is_still_sent_back_from_whatsapp(): void
    {
        $this->actingAs($this->user('student'))->get('/whatsapp')
            ->assertRedirect(route('dashboard'));
    }

    public function test_api_clients_get_a_403_not_the_page(): void
    {
        $this->actingAs($this->user('staff'))->getJson('/whatsapp')->assertForbidden();
    }

    #[DataProvider('managementPages')]
    public function test_management_gets_the_real_page(string $url): void
    {
        $this->actingAs($this->user('management'))->get($url)
            ->assertOk()
            ->assertDontSee(self::COMING_SOON);
    }

    public static function managementPages(): array
    {
        return [
            'hostel' => ['/hostels'],
            'whatsapp hub' => ['/whatsapp'],
            'bulk import' => ['/admissions/import'],
        ];
    }
}
