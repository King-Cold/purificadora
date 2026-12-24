<?php

namespace Tests\Feature;

use App\Models\PlantChlorinationLog;
use App\Models\PlantLogbookEntry;
use App\Models\PlantLogbookItem;
use App\Models\PlantLogbookMonthMeta;
use App\Models\User;
use App\Services\PlantLogbookService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PlantLogbookTest extends TestCase
{
    use RefreshDatabase;

    protected User $plantUser;
    protected User $adminUser;
    protected User $clientUser;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Administrador', 'Operador Planta', 'Repartidor', 'Cliente'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->plantUser = User::factory()->create(['name' => 'Llenador']);
        $this->plantUser->assignRole('Operador Planta');

        $this->adminUser = User::factory()->create(['name' => 'Administrador']);
        $this->adminUser->assignRole('Administrador');

        $this->clientUser = User::factory()->create(['name' => 'Cliente Prueba']);
        $this->clientUser->assignRole('Cliente');
    }

    public function test_plant_operator_can_view_logbooks_and_auto_seeds_20_items(): void
    {
        $response = $this->actingAs($this->plantUser)->get(route('planta.logbooks.index'));
        $response->assertOk();

        $this->assertEquals(10, PlantLogbookItem::where('logbook_type', 'maintenance')->count());
        $this->assertEquals(10, PlantLogbookItem::where('logbook_type', 'cleaning')->count());
    }

    public function test_plant_operator_can_toggle_today_entry_and_manage_today_chlorination(): void
    {
        app(PlantLogbookService::class)->ensureDefaultItems();
        $item = PlantLogbookItem::where('logbook_type', 'maintenance')->firstOrFail();
        $today = Carbon::now(PlantLogbookService::TZ)->toDateString();

        // Marcar actividad de hoy
        $this->actingAs($this->plantUser)
            ->post(route('planta.logbooks.entries.toggle'), [
                'item_id' => $item->id,
                'log_date' => $today,
                'is_completed' => true,
                'performed_at' => '08:30',
                'notes' => 'Revisión completa sin fugas',
            ])
            ->assertRedirect();

        $entry = PlantLogbookEntry::where('item_id', $item->id)->whereDate('log_date', $today)->first();
        $this->assertNotNull($entry);
        $this->assertTrue($entry->is_completed);
        $this->assertEquals('Revisión completa sin fugas', $entry->notes);

        // Registrar cloración de hoy
        $this->actingAs($this->plantUser)
            ->post(route('planta.logbooks.chlorination.store'), [
                'log_date' => $today,
                'log_time' => '09:00',
                'initial_liters' => 1000,
                'final_liters' => 3000,
                'hypochlorite_ml' => 20,
                'chlorine_ppm' => 2.0,
                'notes' => 'Prueba matutina',
            ])
            ->assertRedirect();

        $log = PlantChlorinationLog::first();
        $this->assertNotNull($log);
        $this->assertEquals(3000, $log->final_liters);
        $this->assertEquals(2.0, (float) $log->chlorine_ppm);
    }

    public function test_plant_operator_cannot_edit_past_dates_but_admin_can(): void
    {
        app(PlantLogbookService::class)->ensureDefaultItems();
        $item = PlantLogbookItem::where('logbook_type', 'cleaning')->firstOrFail();
        $yesterday = Carbon::now(PlantLogbookService::TZ)->subDay()->toDateString();

        // Operador bloqueado para días anteriores
        $this->actingAs($this->plantUser)
            ->post(route('planta.logbooks.entries.toggle'), [
                'item_id' => $item->id,
                'log_date' => $yesterday,
                'is_completed' => true,
            ])
            ->assertSessionHasErrors('logbook');

        $this->assertDatabaseCount('plant_logbook_entries', 0);

        // Administrador sí puede modificar días anteriores y metadatos de PDF
        $this->actingAs($this->adminUser)
            ->post(route('admin.logbooks.entries.toggle'), [
                'item_id' => $item->id,
                'log_date' => $yesterday,
                'is_completed' => true,
                'performed_at' => '10:00',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plant_logbook_entries', [
            'item_id' => $item->id,
            'is_completed' => true,
        ]);

        $now = Carbon::now(PlantLogbookService::TZ);
        $this->actingAs($this->adminUser)
            ->put(route('admin.logbooks.meta.update'), [
                'year' => $now->year,
                'month' => $now->month,
                'logbook_type' => 'cleaning',
                'performer_name' => 'Carlos Operador',
                'supervisor_name' => 'Ing. Ana Supervisora',
                'general_notes' => 'Todo en orden',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('plant_logbook_month_meta', [
            'year' => $now->year,
            'month' => $now->month,
            'logbook_type' => 'cleaning',
            'performer_name' => 'Carlos Operador',
            'supervisor_name' => 'Ing. Ana Supervisora',
        ]);
    }

    public function test_both_plant_and_admin_can_download_all_4_pdfs(): void
    {
        $now = Carbon::now(PlantLogbookService::TZ);

        foreach (['maintenance', 'cleaning', 'chlorination', 'complete'] as $type) {
            $resPlanta = $this->actingAs($this->plantUser)
                ->get(route('planta.logbooks.pdf', ['type' => $type, 'year' => $now->year, 'month' => $now->month]));
            $resPlanta->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resPlanta->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $resPlanta->getContent());

            $resAdmin = $this->actingAs($this->adminUser)
                ->get(route('admin.logbooks.pdf', ['type' => $type, 'year' => $now->year, 'month' => $now->month]));
            $resAdmin->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resAdmin->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF-', $resAdmin->getContent());
        }
    }

    public function test_client_cannot_access_logbooks(): void
    {
        $this->actingAs($this->clientUser)->get(route('planta.logbooks.index'))->assertForbidden();
        $this->actingAs($this->clientUser)->get(route('admin.logbooks.index'))->assertForbidden();
    }

    public function test_admin_can_download_monthly_executive_summary_pdf(): void
    {
        $now = Carbon::now(PlantLogbookService::TZ);

        $res = $this->actingAs($this->adminUser)
            ->get(route('admin.dashboard.monthly-pdf', ['year' => $now->year, 'month' => $now->month]));

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());

        // Cliente y Planta no pueden descargar el reporte financiero de Admin
        $this->actingAs($this->clientUser)
            ->get(route('admin.dashboard.monthly-pdf'))
            ->assertForbidden();
        $this->actingAs($this->plantUser)
            ->get(route('admin.dashboard.monthly-pdf'))
            ->assertForbidden();
    }

    public function test_admin_can_create_edit_and_delete_logbook_items(): void
    {
        $this->actingAs($this->adminUser)
            ->post(route('admin.logbooks.items.store'), [
                'logbook_type' => 'maintenance',
                'name' => 'Revisión de bomba presurizadora',
                'frequency_type' => 'weekly',
            ])
            ->assertRedirect();

        $item = PlantLogbookItem::where('name', 'Revisión de bomba presurizadora')->first();
        $this->assertNotNull($item);
        $this->assertEquals(7, $item->frequency_days);
        $this->assertEquals('SEMANAL', $item->frequency_label);

        $this->actingAs($this->adminUser)
            ->put(route('admin.logbooks.items.update', $item->id), [
                'name' => 'Revisión de bomba principal',
                'frequency_type' => 'biweekly',
                'is_active' => true,
            ])
            ->assertRedirect();

        $item->refresh();
        $this->assertEquals('Revisión de bomba principal', $item->name);
        $this->assertEquals(15, $item->frequency_days);

        // Sin registros históricos se elimina físicamente
        $this->actingAs($this->adminUser)
            ->delete(route('admin.logbooks.items.destroy', $item->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('plant_logbook_items', ['id' => $item->id]);
    }
}
