<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkAssignment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ListExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'super-admin')->first());
        $this->actingAs($user);
    }

    private function customer(int $number, string $city = 'Kolkata'): Customer
    {
        return Customer::create([
            'customer_code' => 'AC'.(100000 + $number), 'customer_type' => 'company',
            'customer_name' => 'Client '.$number, 'mobile' => (string) (9000000000 + $number),
            'address' => 'Road', 'city' => $city, 'state' => 'West Bengal', 'pin_code' => '700001', 'status' => 'active',
        ]);
    }

    public function test_location_filters_and_exports_across_pages(): void
    {
        foreach (range(1, 16) as $number) {
            $this->customer($number);
        }
        $this->customer(17, 'Howrah');
        $filters = ['city' => 'Kolkata', 'state' => 'West Bengal', 'search' => 'Client'];
        $this->get(route('customers.index', $filters))->assertOk()->assertSee('Download Excel')
            ->assertViewHas('records', fn ($records) => $records->total() === 16);
        $sheet = $this->downloads('customers.index', $filters);
        $this->assertSame(17, substr_count($sheet, '<row '));
        $this->assertStringNotContainsString('Howrah', $sheet);
    }

    public function test_technician_filter_and_downloads_on_all_service_lists(): void
    {
        foreach ([1, 2] as $i) {
            $customer = $this->customer($i);
            $requests[$i] = ServiceRequest::create([
                'customer_id' => $customer->id, 'request_type' => 'new_installation', 'service_type' => 'paid_service',
                'contact_phone' => $customer->mobile, 'product_name' => 'Press', 'subject' => 'Repair',
                'priority' => 'high', 'preferred_date' => '2026-08-20', 'preferred_time' => '10:00',
                'service_address' => 'Road', 'city' => 'Kolkata', 'state' => 'West Bengal', 'pin_code' => '700001', 'status' => 'open',
            ]);
            $tech = Technician::create([
                'name' => 'Technician '.$i, 'mobile' => '888888888'.$i, 'joining_date' => '2026-01-01',
                'employment_type' => 'full_time', 'status' => 'active', 'salary_type' => 'monthly',
            ]);
            $jobs[$i] = WorkAssignment::create([
                'service_request_id' => $requests[$i]->id, 'technician_id' => $tech->id,
                'scheduled_date' => '2026-08-20', 'start_time' => '10:00', 'end_time' => '12:00',
                'status' => 'scheduled', 'service_address' => 'Road',
            ]);
        }
        $shared = $jobs[2]->replicate(['assignment_code']);
        $shared->service_request_id = $requests[1]->id;
        $shared->save();

        foreach (['service-requests', 'assignments', 'job-cards', 'work-status', 'service-reports'] as $menu) {
            $filters = ['technician_id' => $jobs[1]->technician_id, 'month' => '2026-08'];
            $this->get(route($menu.'.index', $filters))->assertOk()->assertSee('Download PDF')
                ->assertSee('Client 1')->assertDontSee('Client 2');
            $sheet = $this->downloads($menu.'.index', $filters);
            $this->assertSame(2, substr_count($sheet, '<row '));
            $this->assertStringContainsString('Technician 1', $sheet);
            $this->assertStringNotContainsString('Technician 2', $sheet);
        }
    }

    private function downloads(string $route, array $filters): string
    {
        $pdf = $this->get(route($route, $filters + ['export' => 'pdf']))->assertOk()->assertDownload();
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $excel = $this->get(route($route, $filters + ['export' => 'xlsx']))->assertOk()->assertDownload();
        $file = tempnam(sys_get_temp_dir(), 'sheet');
        try {
            file_put_contents($file, $excel->streamedContent());
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($file));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();

            return $sheet;
        } finally {
            unlink($file);
        }
    }
}
