<?php

namespace Tests\Feature;

use App\Models\AmcPlan;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\CustomerAmcTagging;
use App\Models\Machine;
use App\Models\MachineCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkAssignment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAmcTaggingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    private Machine $machine;

    private AmcPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());
        $this->customer = Customer::create(['customer_name' => 'Acme Industries', 'mobile' => '9000000001', 'address' => 'Main Road', 'city' => 'Kolkata', 'state' => 'West Bengal', 'pin_code' => '700001']);
        $this->machine = Machine::create(['customer_id' => $this->customer->id, 'machine_name' => 'Industrial Press', 'model' => 'IP-10', 'service_period' => '1_year', 'buying_price' => 100, 'selling_price' => 200, 'total_stock' => 1, 'location_name' => 'Site', 'status' => 'active']);
        $category = MachineCategory::create(['category_name' => 'Press']);
        $brand = Brand::create(['brand_name' => 'Acme']);
        $this->plan = AmcPlan::create(['plan_name' => 'Gold Plan', 'machine_category_id' => $category->id, 'brand_id' => $brand->id, 'plan_type' => 'comprehensive', 'duration' => '2_years', 'parts_included' => true, 'price' => 5000, 'tax_percent' => 18, 'status' => 'active']);
    }

    public function test_admin_can_create_update_and_delete_customer_amc_tagging(): void
    {
        $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 4, 'payment_collected_by' => 'staff',
            'paid_amount' => 2500, 'payment_method' => 'upi', 'payment_remarks' => 'Advance received', 'start_date' => '2026-08-22',
        ])->assertRedirect(route('customer-amc-taggings.index'));

        $tagging = CustomerAmcTagging::firstOrFail();
        $this->assertSame('2028-08-21', $tagging->end_date->toDateString());
        $this->assertSame(4, $tagging->service_count);
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index'))->assertOk()->assertSee('Acme Industries')->assertSee('Industrial Press')->assertSee('Gold Plan');

        $this->actingAs($this->admin)->put(route('customer-amc-taggings.update', $tagging), [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 6, 'payment_collected_by' => 'technician', 'start_date' => '2026-09-01',
        ])->assertRedirect(route('customer-amc-taggings.index'));
        $this->assertDatabaseHas('customer_amc_taggings', ['id' => $tagging->id, 'end_date' => '2028-08-31 00:00:00']);

        $this->actingAs($this->admin)->delete(route('customer-amc-taggings.destroy', $tagging))->assertRedirect();
        $this->assertDatabaseMissing('customer_amc_taggings', ['id' => $tagging->id]);
    }

    public function test_machine_can_be_selected_from_machine_master_independent_of_customer(): void
    {
        $other = Customer::create(['customer_name' => 'Other Customer', 'mobile' => '9000000002', 'address' => 'Other Road', 'city' => 'Kolkata', 'state' => 'West Bengal', 'pin_code' => '700002']);
        $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
            'customer_id' => $other->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 2, 'payment_collected_by' => 'technician', 'start_date' => '2026-08-22',
        ])->assertRedirect(route('customer-amc-taggings.index'));
        $this->assertDatabaseHas('customer_amc_taggings', ['customer_id' => $other->id, 'machine_id' => $this->machine->id, 'service_count' => 2]);
    }

    public function test_non_admin_with_view_permission_cannot_modify_taggings(): void
    {
        $viewer = User::factory()->create();
        $viewer->permissions()->attach(Permission::where('slug', 'customer-amc-taggings.view')->firstOrFail());
        $this->actingAs($viewer)->get(route('customer-amc-taggings.index'))->assertOk();
        $this->actingAs($viewer)->get(route('customer-amc-taggings.create'))->assertForbidden();
    }

    public function test_admin_dashboard_shows_amcs_expiring_within_one_month(): void
    {
        CustomerAmcTagging::create(['customer_id' => $this->customer->id, 'machine_id' => $this->machine->id, 'amc_plan_id' => $this->plan->id, 'service_count' => 4, 'payment_collected_by' => 'technician', 'start_date' => today()->subYears(2)->addDays(10), 'end_date' => today()->addDays(9), 'created_by' => $this->admin->id]);
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('AMC Expiry Reminder')->assertSee('Acme Industries');
    }

    public function test_form_has_searchable_selects_plan_price_and_conditional_payment_fields(): void
    {
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.create'))->assertOk()
            ->assertSee('Search or select customer')
            ->assertSee('Search by machine name, code or model')
            ->assertSee('Search or select AMC plan')
            ->assertSee('AMC Plan Price')
            ->assertSee('Payment collected by Staff')
            ->assertSee('Paid Amount');
    }

    public function test_staff_collection_accepts_optional_payment_details(): void
    {
        $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 4,
            'payment_collected_by' => 'staff', 'start_date' => '2026-08-22',
        ])->assertRedirect(route('customer-amc-taggings.index'));
        $this->assertDatabaseHas('customer_amc_taggings', ['payment_collected_by' => 'staff', 'paid_amount' => null]);
    }

    public function test_technician_payment_details_are_saved(): void
    {
        $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'customer_type' => 'amc', 'amc_plan_id' => $this->plan->id,
            'service_count' => 2, 'start_date' => '2026-08-22',
            'payment_collected_by' => 'technician', 'paid_amount' => 500,
            'payment_method' => 'cash', 'payment_remarks' => 'Collected on site',
        ])->assertRedirect(route('customer-amc-taggings.index'));
        $this->assertDatabaseHas('customer_amc_taggings', ['paid_amount' => 500, 'payment_method' => 'cash', 'payment_remarks' => 'Collected on site']);
    }

    public function test_purchase_date_is_saved_and_edited_only_for_warranty_types(): void
    {
        $this->actingAs($this->admin);
        $data = [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'payment_collected_by' => 'staff', 'customer_type' => 'in_warranty',
        ];
        $this->get(route('customer-amc-taggings.create'))->assertOk()->assertSee('Purchase Date');
        $this->post(route('customer-amc-taggings.store'), $data + ['purchase_date' => '2026-02-30'])
            ->assertSessionHasErrors('purchase_date');
        $this->post(route('customer-amc-taggings.store'), $data + ['purchase_date' => '2026-02-20'])
            ->assertSessionHasNoErrors();
        $tagging = CustomerAmcTagging::sole();
        $this->get(route('customer-amc-taggings.edit', $tagging))->assertOk()->assertSee('value="2026-02-20"', false);

        $url = route('customer-amc-taggings.update', $tagging);
        $data['customer_type'] = 'out_of_warranty';
        $this->put($url, $data + ['purchase_date' => '2025-01-10'])->assertSessionHasNoErrors();
        $this->assertSame('2025-01-10', $tagging->refresh()->purchase_date->toDateString());

        $data['customer_type'] = 'purchase';
        $this->put($url, $data + ['purchase_date' => '2025-01-10'])->assertSessionHasNoErrors();
        $this->assertNull($tagging->refresh()->purchase_date);
    }

    public function test_non_amc_customer_types_do_not_require_amc_details(): void
    {
        foreach (['in_warranty', 'out_of_warranty'] as $type) {
            $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
                'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
                'customer_type' => $type, 'payment_collected_by' => 'staff',
            ])->assertRedirect(route('customer-amc-taggings.index'));
            $this->assertDatabaseHas('customer_amc_taggings', ['customer_type' => $type, 'amc_plan_id' => null, 'start_date' => null, 'end_date' => null, 'service_count' => 0]);
        }
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index'))->assertOk()->assertSee('In Warranty')->assertSee('Out Of Warranty');
    }

    public function test_popup_customer_creation_returns_customer_option_and_saves_contacts(): void
    {
        $this->actingAs($this->admin)->get(route('customers.create', ['embedded' => 1]))->assertOk()->assertSee('Additional contacts');
        $this->actingAs($this->admin)->postJson(route('customers.store'), [
            'entry_type' => 'crm', 'refer_type' => 'self', 'customer_type' => 'individual',
            'customer_name' => 'Popup Customer', 'mobile' => '9000000011',
            'address' => 'Test Road', 'city' => 'Kolkata', 'state' => 'West Bengal',
            'pin_code' => '700001', 'status' => 'active',
            'contacts' => [['name' => 'Site Contact', 'mobile' => '9000000012']],
        ])->assertCreated()->assertJsonStructure(['id', 'label']);
        $customer = Customer::where('customer_name', 'Popup Customer')->firstOrFail();
        $this->assertSame('Site Contact', $customer->contacts()->firstOrFail()->name);
    }

    public function test_zero_services_is_accepted_and_renders_without_service_slots(): void
    {
        $this->actingAs($this->admin)->post(route('customer-amc-taggings.store'), [
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 0,
            'payment_collected_by' => 'technician', 'start_date' => '2026-08-22',
        ])->assertRedirect(route('customer-amc-taggings.index'));

        $this->assertDatabaseHas('customer_amc_taggings', ['service_count' => 0]);
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index'))->assertOk()
            ->assertSee('No services included in this AMC plan.')
            ->assertDontSee('Service Request - 0');
    }

    public function test_amc_service_slots_create_prefilled_linked_service_requests_once(): void
    {
        $tagging = CustomerAmcTagging::create([
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_id' => $this->plan->id, 'service_count' => 2,
            'payment_collected_by' => 'technician', 'start_date' => '2026-08-22',
            'end_date' => '2028-08-21', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index'))->assertOk()
            ->assertSee('Service Request - 1')->assertSee('Service Request - 2')->assertSee('Create Service Request');

        $createUrl = route('service-requests.create', ['amc_tagging' => $tagging->id, 'service_number' => 1]);
        $this->actingAs($this->admin)->get($createUrl)->assertOk()
            ->assertSee('Create Service Request - 1')->assertSee('Contract details are locked')
            ->assertSee($this->customer->customer_name)->assertSee($this->machine->machine_name)
            ->assertSee($this->plan->plan_name)->assertSee('AMC Amount')->assertSee($this->customer->address);

        $payload = [
            'customer_amc_tagging_id' => $tagging->id, 'amc_service_number' => 1,
            'request_type' => 'existing_service', 'service_type' => 'amc',
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'amc_plan_ids' => [$this->plan->id], 'contact_phone' => $this->customer->mobile,
            'subject' => 'First AMC service', 'complaint' => 'Routine AMC visit',
            'priority' => 'normal', 'status' => 'open', 'service_address' => $this->customer->address,
            'city' => $this->customer->city, 'state' => $this->customer->state, 'pin_code' => $this->customer->pin_code,
            'notes' => 'Call before arrival',
        ];
        $this->actingAs($this->admin)->post(route('service-requests.store'), $payload)
            ->assertRedirect(route('customer-amc-taggings.index'));

        $serviceRequest = ServiceRequest::firstOrFail();
        $this->assertSame($tagging->id, $serviceRequest->customer_amc_tagging_id);
        $this->assertSame(1, $serviceRequest->amc_service_number);
        $this->assertTrue($serviceRequest->amcPlans->contains($this->plan));

        $this->actingAs($this->admin)->post(route('service-requests.store'), $payload)
            ->assertSessionHasErrors('amc_service_number');
        $this->assertSame(1, ServiceRequest::count());

        $technician = Technician::create(['name' => 'AMC Technician', 'mobile' => '8888888877', 'joining_date' => '2026-01-01', 'employment_type' => 'full_time', 'status' => 'active', 'salary_type' => 'monthly']);
        $assignment = WorkAssignment::create([
            'service_request_id' => $serviceRequest->id, 'technician_id' => $technician->id,
            'assignment_role' => 'primary', 'scheduled_date' => today(), 'start_time' => '10:00',
            'end_time' => '12:00', 'priority' => 'normal', 'status' => 'completed',
            'service_address' => $this->customer->address, 'assigned_by' => $this->admin->id,
        ]);
        $assignment->statusHistories()->create(['from_status' => 'in_progress', 'to_status' => 'completed', 'remarks' => 'Work completed', 'changed_by' => $this->admin->id]);
        $serviceRequest->update(['status' => 'completed']);

        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index'))->assertOk()
            ->assertSee('Completed on')->assertSee('AMC Technician')->assertSee('Total Bill')
            ->assertSee('Download Bill')->assertSee('Download Job Card');
        $this->actingAs($this->admin)->get(route('assignments.bill', $assignment))
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertDownload($assignment->assignment_code.'-bill.pdf');
    }

    public function test_filters_and_exports_use_the_same_matching_records(): void
    {
        $matching = CustomerAmcTagging::create([
            'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
            'customer_type' => 'in_warranty', 'service_count' => 0,
            'payment_collected_by' => 'technician', 'created_by' => $this->admin->id,
        ]);
        $otherCustomer = Customer::create(['customer_name' => 'Excluded Customer', 'mobile' => '9000000033', 'address' => 'Other Road', 'city' => 'Delhi', 'state' => 'Delhi', 'pin_code' => '110001']);
        CustomerAmcTagging::create([
            'customer_id' => $otherCustomer->id, 'machine_id' => $this->machine->id,
            'customer_type' => 'out_of_warranty', 'service_count' => 0,
            'payment_collected_by' => 'staff', 'created_by' => $this->admin->id,
        ]);
        $filters = [
            'customer_type' => 'in_warranty', 'area' => 'Kolkata',
            'machine_id' => $this->machine->id, 'model' => $this->machine->model,
            'from_date' => today()->toDateString(), 'to_date' => today()->toDateString(),
        ];
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->id === $matching->id);
        $csv = $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters + ['export' => 'csv']))
            ->assertOk()->assertDownload('customer-taggings.csv')->streamedContent();
        $this->assertStringContainsString('Acme Industries', $csv);
        $this->assertStringNotContainsString('Excluded Customer', $csv);
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters + ['export' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf')->assertDownload('customer-taggings.pdf');
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', ['to_date' => today()->subDay()->toDateString()]))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    }

    public function test_export_requires_view_permission(): void
    {
        $user = User::factory()->create();
        foreach (['csv', 'pdf'] as $format) {
            $this->actingAs($user)->get(route('customer-amc-taggings.index', ['export' => $format]))->assertForbidden();
        }
    }

    public function test_multiple_filter_values_match_any_selection_and_export_all_matches(): void
    {
        foreach (['in_warranty', 'out_of_warranty'] as $type) {
            CustomerAmcTagging::create([
                'customer_id' => $this->customer->id, 'machine_id' => $this->machine->id,
                'customer_type' => $type, 'service_count' => 0, 'payment_collected_by' => 'staff',
            ]);
        }
        $filters = [
            'customer_type' => ['in_warranty', 'out_of_warranty'],
            'area' => ['Kolkata', 'Delhi'], 'model' => [$this->machine->model, 'Other Model'],
            'machine_id' => [$this->machine->id],
        ];
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 2);
        $csv = $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters + ['export' => 'csv']))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('In Warranty', $csv);
        $this->assertStringContainsString('Out Of Warranty', $csv);
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', $filters + ['export' => 'pdf']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get(route('customer-amc-taggings.index', ['customer_type' => ['amc']]))
            ->assertOk()->assertViewHas('records', fn ($records) => $records->total() === 0);
    }
}
