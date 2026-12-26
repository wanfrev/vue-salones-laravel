<?php

namespace Tests\Feature;

use App\Console\Commands\GenerateReminders;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\MessageTemplate;
use App\Services\NotificationService;
use App\Services\WhatsAppService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

/**
 * El seguimiento por WhatsApp (`follow_up`) cuenta desde la última visita del cliente: si ya volvió
 * después de la cita que cae en la ventana, no se le escribe. SQLite en memoria con las tablas
 * mínimas y el envío de WhatsApp simulado.
 */
class FollowUpWhatsAppTest extends TestCase
{
    private const BIZ = 'biz-1';

    /** @var array<int, string> ids de cita a los que se les "envió" el mensaje */
    private array $sentTo = [];

    /** @var array<int, array<int, string>> ids incluidos en cada visita enviada */
    private array $sentVisits = [];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-24 15:00:00');

        Schema::dropAllTables();
        Schema::create('businesses', function ($t) {
            $t->string('id')->primary();
            $t->boolean('active')->default(true);
        });
        Schema::create('clients', function ($t) {
            $t->string('id')->primary();
            $t->string('full_name')->nullable();
            $t->string('phone')->nullable();
        });
        Schema::create('services', function ($t) {
            $t->string('id')->primary();
            $t->string('name')->nullable();
        });
        Schema::create('appointments', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('branch_id')->nullable();
            $t->string('client_id')->nullable();
            $t->string('service_id')->nullable();
            $t->string('group_id')->nullable();
            $t->dateTime('start_time');
            $t->dateTime('end_time');
            $t->string('status')->default('completed');
            $t->text('reminders_sent')->nullable();
            $t->timestamps();
        });
        Schema::create('message_templates', function ($t) {
            $t->string('id')->primary();
            $t->string('business_id');
            $t->string('type');
            $t->boolean('is_active')->default(true);
        });

        DB::table('businesses')->insert(['id' => self::BIZ, 'active' => true]);
        DB::table('services')->insert(['id' => 's1', 'name' => 'Manicure']);
        DB::table('clients')->insert([
            ['id' => 'c-vino-ayer', 'full_name' => 'Vino Ayer', 'phone' => '0414111'],
            ['id' => 'c-no-volvio', 'full_name' => 'No Volvio', 'phone' => '0414222'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function appt(string $id, string $client, string $start, string $end, string $status = 'completed', ?string $group = null): void
    {
        DB::table('appointments')->insert([
            'id' => $id, 'business_id' => self::BIZ, 'client_id' => $client, 'service_id' => 's1',
            'group_id' => $group, 'start_time' => $start, 'end_time' => $end, 'status' => $status,
        ]);
    }

    /** Resultado que devuelve el envío simulado (OUTCOME_SENT / OUTCOME_RETRY / OUTCOME_FAILED). */
    private string $outcome = WhatsAppService::OUTCOME_SENT;

    private function run432(float $offsetHours = 432, string $type = 'follow_up', array $activeReminderOffsets = []): void
    {
        $whatsapp = Mockery::mock(WhatsAppService::class);
        $whatsapp->shouldReceive('sendReminderOutcome')->andReturnUsing(function (Appointment $appt, string $body, $visit) {
            $this->sentTo[] = $appt->id;
            $this->sentVisits[] = collect($visit)->pluck('id')->sort()->values()->all();

            return $this->outcome;
        });

        $command = new GenerateReminders(Mockery::mock(NotificationService::class), $whatsapp);
        $template = new MessageTemplate(['type' => $type, 'offset_hours' => $offsetHours, 'body' => 'Hola']);
        $template->id = 'tpl-1';

        $method = new ReflectionMethod($command, 'sendWhatsAppForTemplate');
        $business = Business::find(self::BIZ);
        $ids = [];
        $sent = 0;
        $method->invokeArgs($command, [$business, $template, now(), &$ids, &$sent, $activeReminderOffsets]);
    }

    public function test_follow_up_skips_the_client_who_already_came_back(): void
    {
        // 432 h = 18 días antes de "ahora" (24 oct 15:00) → 6 oct 15:00.
        $this->appt('viejo-vino-ayer', 'c-vino-ayer', '2026-10-06 13:00:00', '2026-10-06 15:00:00');
        $this->appt('reciente', 'c-vino-ayer', '2026-10-23 13:00:00', '2026-10-23 14:00:00');
        $this->appt('viejo-no-volvio', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 15:00:00');

        $this->run432();

        $this->assertSame(['viejo-no-volvio'], $this->sentTo);
    }

    public function test_follow_up_ignores_cancelled_and_no_show_returns(): void
    {
        $this->appt('viejo', 'c-vino-ayer', '2026-10-06 13:00:00', '2026-10-06 15:00:00');
        $this->appt('cancelada', 'c-vino-ayer', '2026-10-20 13:00:00', '2026-10-20 14:00:00', 'cancelled');
        $this->appt('falto', 'c-vino-ayer', '2026-10-22 13:00:00', '2026-10-22 14:00:00', 'no_show');

        $this->run432();

        $this->assertSame(['viejo'], $this->sentTo);
    }

    public function test_follow_up_is_not_sent_to_a_client_who_already_has_a_future_booking(): void
    {
        // «Ya tengo cita programada para el sábado»: preguntarle si quiere agendar es un error.
        $this->appt('viejo', 'c-vino-ayer', '2026-10-06 13:00:00', '2026-10-06 15:00:00');
        $this->appt('futura', 'c-vino-ayer', '2026-10-30 13:00:00', '2026-10-30 14:00:00', 'confirmed');
        $this->appt('viejo-otra', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 15:00:00');
        $this->appt('futura-cancelada', 'c-no-volvio', '2026-10-30 13:00:00', '2026-10-30 14:00:00', 'cancelled');

        $this->run432();

        $this->assertSame(['viejo-otra'], $this->sentTo, 'una cita futura cancelada no cuenta como agendada');
    }

    public function test_a_visit_with_services_ending_far_apart_gets_exactly_one_follow_up(): void
    {
        // Mismo grupo; el primer servicio termina dentro de la ventana de ±60 min y el último
        // 2 h y media más tarde. Antes: un mensaje cuando entraba cada servicio (el reportado).
        $this->appt('a', 'c-no-volvio', '2026-10-06 13:30:00', '2026-10-06 14:30:00', 'completed', 'visita');
        $this->appt('b', 'c-no-volvio', '2026-10-06 15:45:00', '2026-10-06 16:45:00', 'completed', 'visita');

        $this->run432();
        $this->assertSame([], $this->sentTo, 'la visita termina a las 16:45: todavía no le toca');

        Carbon::setTestNow('2026-10-24 15:50:00');
        $this->run432();
        $this->assertSame(['a'], $this->sentTo, 'ya le toca: un solo mensaje por la visita completa');

        foreach (['2026-10-24 16:00:00', '2026-10-24 16:30:00', '2026-10-24 16:55:00'] as $moment) {
            Carbon::setTestNow($moment);
            $this->run432();
        }
        $this->assertSame(['a'], $this->sentTo, 'ninguna otra cita de la visita vuelve a disparar el mensaje');
    }

    public function test_services_booked_separately_the_same_day_are_one_visit(): void
    {
        $this->appt('a', 'c-no-volvio', '2026-10-06 13:30:00', '2026-10-06 14:30:00');
        $this->appt('b', 'c-no-volvio', '2026-10-06 14:30:00', '2026-10-06 15:15:00');
        $this->appt('c', 'c-no-volvio', '2026-10-06 15:15:00', '2026-10-06 15:30:00');

        $this->run432();
        Carbon::setTestNow('2026-10-24 15:20:00');
        $this->run432();

        $this->assertCount(1, $this->sentTo, 'sin group_id, las citas de la misma clienta del mismo día son una visita');
    }

    public function test_a_reminder_two_hours_before_is_one_message_per_visit(): void
    {
        // Servicios consecutivos de la misma visita: 17:00 y 17:45. La ventana de «2 h antes» es de
        // ±12 min, así que el segundo entraba solo 45 min después y recibía su propio mensaje.
        $this->appt('a', 'c-no-volvio', '2026-10-24 17:00:00', '2026-10-24 17:45:00', 'confirmed', 'visita');
        $this->appt('b', 'c-no-volvio', '2026-10-24 17:45:00', '2026-10-24 18:15:00', 'confirmed', 'visita');

        $this->run432(2, 'appointment_reminder');
        $this->assertSame(['a'], $this->sentTo);

        Carbon::setTestNow('2026-10-24 15:45:00');
        $this->run432(2, 'appointment_reminder');
        $this->assertSame(['a'], $this->sentTo, 'el segundo servicio no recibe otro recordatorio');
    }

    public function test_a_second_run_at_the_same_time_cannot_send_again(): void
    {
        $this->appt('viejo', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 15:00:00');

        \Illuminate\Support\Facades\Cache::lock('reminders:generate', 60)->get();
        $this->artisan('reminders:generate')->expectsOutputToContain('Ya hay una corrida en curso')->assertSuccessful();

        $this->assertSame([], $this->sentTo);
    }

    public function test_other_services_of_the_same_visit_do_not_count_as_a_return(): void
    {
        $this->appt('a', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 14:00:00', 'completed', 'visita-1');
        $this->appt('b', 'c-no-volvio', '2026-10-06 14:00:00', '2026-10-06 15:00:00', 'completed', 'visita-1');

        $this->run432();

        $this->assertCount(1, $this->sentTo, 'una visita con varios servicios manda un solo mensaje');
    }

    public function test_a_disconnected_number_is_retried_on_the_next_run(): void
    {
        $this->appt('viejo', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 15:00:00');

        $this->outcome = WhatsAppService::OUTCOME_RETRY;
        $this->run432();
        $this->assertSame(['viejo'], $this->sentTo, 'primer intento: el número no estaba conectado');

        $this->outcome = WhatsAppService::OUTCOME_SENT;
        $this->run432();
        $this->assertSame(['viejo', 'viejo'], $this->sentTo, 'segundo intento: sigue pendiente y sale');

        $this->run432();
        $this->assertSame(['viejo', 'viejo'], $this->sentTo, 'ya enviado: no se repite');
    }

    public function test_a_permanent_failure_is_not_retried(): void
    {
        $this->appt('viejo', 'c-no-volvio', '2026-10-06 13:00:00', '2026-10-06 15:00:00');

        $this->outcome = WhatsAppService::OUTCOME_FAILED;
        $this->run432();
        $this->run432();

        $this->assertSame(['viejo'], $this->sentTo);
    }

    public function test_follow_up_window_is_not_stretched_to_43_hours(): void
    {
        // Una cita que terminó hace 16,5 días (≈ 400 h) no debe recibir el seguimiento de 432 h.
        $this->appt('antes-de-tiempo', 'c-no-volvio', '2026-10-07 13:00:00', '2026-10-07 14:00:00');

        $this->run432();

        $this->assertSame([], $this->sentTo);
    }

    public function test_reminder_24h_catches_up_when_appointment_was_booked_less_than_24h_before(): void
    {
        // Caso reportado: agendada ayer 4:30 PM (20:30 UTC) para hoy 10:30 AM (14:30 UTC) — 18h antes.
        // Sin rescate, la ventana de 24h (±2.4h) ya había cerrado y nunca recibía confirmación.
        Carbon::setTestNow('2026-10-24 20:35:00'); // 4:35 PM Caracas (5 min después de agendar)
        DB::table('appointments')->insert([
            'id' => 'tarde-18h',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-10-25 14:30:00', // 10:30 AM Caracas de mañana
            'end_time' => '2026-10-25 15:30:00',
            'status' => 'confirmed',
            'created_at' => '2026-10-24 20:30:00',
            'updated_at' => '2026-10-24 20:30:00',
        ]);

        $this->run432(24, 'appointment_reminder');
        $this->assertSame(['tarde-18h'], $this->sentTo);

        // Segunda corrida: ya se envió, no se repite.
        Carbon::setTestNow('2026-10-24 20:40:00');
        $this->run432(24, 'appointment_reminder');
        $this->assertSame(['tarde-18h'], $this->sentTo);
    }

    public function test_two_separate_appointments_same_client_same_day_receive_separate_reminders(): void
    {
        // Caso reportado: misma clienta el mismo día, dos citas independientes (2:30 PM con Maira
        // y 3:30 PM con Jennifer). Cada una debe disparar su propio recordatorio con su propia hora.
        $this->appt('maira-230', 'c-no-volvio', '2026-10-25 18:30:00', '2026-10-25 19:30:00', 'confirmed', null);
        $this->appt('jennifer-330', 'c-no-volvio', '2026-10-25 19:30:00', '2026-10-25 20:30:00', 'confirmed', null);

        Carbon::setTestNow('2026-10-25 16:30:00'); // 2h antes de 2:30 PM
        $this->run432(2, 'appointment_reminder');
        $this->assertSame(['maira-230'], $this->sentTo);
        $this->assertSame([['maira-230']], $this->sentVisits, 'el mensaje de las 2:30 no debe mezclar la cita de las 3:30');

        Carbon::setTestNow('2026-10-25 17:30:00'); // 2h antes de 3:30 PM
        $this->run432(2, 'appointment_reminder');
        $this->assertSame(['maira-230', 'jennifer-330'], $this->sentTo);
        $this->assertSame([['maira-230'], ['jennifer-330']], $this->sentVisits);
    }

    public function test_two_separate_grouped_appointments_same_client_same_day_receive_separate_reminders(): void
    {
        $this->appt('g1-a', 'c-no-volvio', '2026-10-25 18:30:00', '2026-10-25 19:00:00', 'confirmed', 'grupo-maira');
        $this->appt('g1-b', 'c-no-volvio', '2026-10-25 18:30:00', '2026-10-25 19:30:00', 'confirmed', 'grupo-maira');
        $this->appt('g2-a', 'c-no-volvio', '2026-10-25 19:30:00', '2026-10-25 20:30:00', 'confirmed', 'grupo-jennifer');

        Carbon::setTestNow('2026-10-24 18:30:00'); // 24h antes (la ventana ±2.4h cubre ambas citas)
        $this->run432(24, 'appointment_reminder');

        $this->assertCount(2, $this->sentTo, 'dos grupos independientes el mismo día mandan dos recordatorios');
        $this->assertSame([['g1-a', 'g1-b'], ['g2-a']], $this->sentVisits);
    }

    public function test_reminder_24h_does_not_catch_up_for_same_day_booking(): void
    {
        // Caso real de Mimosa: agendada hoy 12:38 PM VE (16:38 UTC) para hoy 3:00 PM VE (19:00 UTC).
        // El cron de las 12:40 PM VE no debe mandar el recordatorio de 24h ("mañana a las 3:00 PM").
        Carbon::setTestNow('2026-12-26 16:40:00');
        DB::table('appointments')->insert([
            'id' => 'mimosa-hoy',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-12-26 19:00:00',
            'end_time' => '2026-12-26 20:30:00',
            'status' => 'confirmed',
            'created_at' => '2026-12-26 16:38:00',
            'updated_at' => '2026-12-26 16:38:00',
        ]);

        $this->run432(24, 'appointment_reminder', [24, 2]);
        $this->assertSame([], $this->sentTo);
    }

    public function test_reminder_24h_does_not_catch_up_after_midnight_same_local_day(): void
    {
        // Agendada ayer 11:50 PM VE (03:50 UTC) para hoy 10:00 AM VE (14:00 UTC).
        // A las 12:05 AM VE (04:05 UTC) ya es el mismo día local de la cita → no mandar "mañana".
        Carbon::setTestNow('2026-12-26 04:05:00');
        DB::table('appointments')->insert([
            'id' => 'cruce-medianoche',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-12-26 14:00:00',
            'end_time' => '2026-12-26 15:00:00',
            'status' => 'confirmed',
            'created_at' => '2026-12-26 03:50:00',
            'updated_at' => '2026-12-26 03:50:00',
        ]);

        $this->run432(24, 'appointment_reminder', [24]);
        $this->assertSame([], $this->sentTo);
    }

    public function test_only_closest_missed_reminder_catches_up_when_multiple_templates_missed(): void
    {
        // Agendada ayer 4:30 PM VE (20:30 UTC) para hoy 10:30 AM VE (14:30 UTC) — 18h antes.
        // Con plantillas de 72h y 24h, la de 72h NO se rescata y la de 24h SÍ.
        Carbon::setTestNow('2026-10-24 20:35:00');
        DB::table('appointments')->insert([
            'id' => 'multi-perdida',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-10-25 14:30:00',
            'end_time' => '2026-10-25 15:30:00',
            'status' => 'confirmed',
            'created_at' => '2026-10-24 20:30:00',
            'updated_at' => '2026-10-24 20:30:00',
        ]);

        $this->run432(72, 'appointment_reminder', [72, 24]);
        $this->assertSame([], $this->sentTo);

        $this->run432(24, 'appointment_reminder', [72, 24]);
        $this->assertSame(['multi-perdida'], $this->sentTo);
    }

    public function test_longer_reminder_skips_catch_up_when_shorter_reminder_window_opens_soon(): void
    {
        // Agendada 12:30 PM VE (16:30 UTC) para 3:00 PM VE (19:00 UTC) — 2h30m antes.
        // Plantilla de 4h NO se rescata porque la ventana de 2h (±12 min → 16:48 UTC) abre en 13 min.
        Carbon::setTestNow('2026-12-26 16:35:00');
        DB::table('appointments')->insert([
            'id' => 'ventana-proxima',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-12-26 19:00:00',
            'end_time' => '2026-12-26 20:00:00',
            'status' => 'confirmed',
            'created_at' => '2026-12-26 16:30:00',
            'updated_at' => '2026-12-26 16:30:00',
        ]);

        $this->run432(4, 'appointment_reminder', [4, 2]);
        $this->assertSame([], $this->sentTo);

        Carbon::setTestNow('2026-12-26 17:00:00');
        $this->run432(2, 'appointment_reminder', [4, 2]);
        $this->assertSame(['ventana-proxima'], $this->sentTo);
    }

    public function test_short_reminder_still_catches_up_on_same_day_when_24h_is_suppressed(): void
    {
        // Agendada hoy 1:30 PM VE (17:30 UTC) para hoy 3:00 PM VE (19:00 UTC) — 1h30m antes.
        // 24h NO sale; 2h SÍ se rescata.
        Carbon::setTestNow('2026-12-26 17:35:00');
        DB::table('appointments')->insert([
            'id' => 'corta-perdida',
            'business_id' => self::BIZ,
            'client_id' => 'c-no-volvio',
            'service_id' => 's1',
            'start_time' => '2026-12-26 19:00:00',
            'end_time' => '2026-12-26 20:00:00',
            'status' => 'confirmed',
            'created_at' => '2026-12-26 17:30:00',
            'updated_at' => '2026-12-26 17:30:00',
        ]);

        $this->run432(24, 'appointment_reminder', [24, 2]);
        $this->assertSame([], $this->sentTo);

        $this->run432(2, 'appointment_reminder', [24, 2]);
        $this->assertSame(['corta-perdida'], $this->sentTo);
    }
}
