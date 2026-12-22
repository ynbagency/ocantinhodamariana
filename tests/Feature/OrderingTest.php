<?php
namespace Tests\Feature;

use App\Domain\Ordering\OrderAvailability;
use App\Domain\Ordering\OrderSettings;
use App\Domain\Ordering\OrderWorkflow;
use App\Models\AuditLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\OperationalEvent;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Take-away orders: when the site accepts them, what it stores and how staff answer. */
class OrderingTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $chicken;
    private MenuItem $soup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(11, 0));
        $category = MenuCategory::create(['name' => 'Menus Take Away', 'slug' => 'menus-takeaway']);
        $this->chicken = MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Frango no churrasco', 'price_cents' => 900, 'orderable' => true]);
        $this->soup = MenuItem::create(['menu_category_id' => $category->id, 'name' => 'Sopa grande', 'price_cents' => 400, 'orderable' => true]);
    }

    private function open(array $settings = []): void
    {
        app(OrderSettings::class)->save($settings + ['enabled' => true, 'windows' => [['12:00', '14:00']], 'interval' => 30, 'capacity' => 2, 'lead' => 30, 'timeout' => 5]);
        app(OrderAvailability::class)->markAttended();
    }

    private function user(string $role = 'operator'): User
    {
        return User::firstOrCreate(['email' => $role.'@example.test'], ['name' => ucfirst($role), 'password' => 'test-password-123', 'role' => $role]);
    }

    private function payload(array $extra = []): array
    {
        return array_replace([
            'request_key' => (string) Str::uuid(), 'time' => '12:30', 'name' => 'Ana M.', 'phone' => '912 345 678', 'note' => 'Sem picante',
            'items' => [$this->chicken->id => 2, $this->soup->id => 1], 'prices' => [$this->chicken->id => 900, $this->soup->id => 400],
        ], $extra);
    }

    private function place(array $extra = [])
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        return $this->post('/encomendar', $this->payload($extra));
    }

    public function test_ordering_is_off_until_an_admin_enables_it_with_opening_windows(): void
    {
        $this->get('/encomendar')->assertNotFound();
        $this->place()->assertNotFound();
        $this->get('/takeaway')->assertOk()->assertDontSee('Encomendar online');

        $rules = ['enabled' => 1, 'from' => ['', ''], 'to' => ['', ''], 'interval' => 15, 'capacity' => 4, 'lead' => 30, 'timeout' => 5];
        $this->actingAs($this->user())->post('/operacao/encomendas/horarios', $rules)->assertForbidden();
        $this->actingAs($this->user('admin'))->post('/operacao/encomendas/horarios', $rules)->assertSessionHasErrors('from');
        $this->post('/operacao/encomendas/horarios', ['from' => ['14:00', ''], 'to' => ['12:00', '']] + $rules)->assertSessionHasErrors('from');
        $this->assertFalse(app(OrderSettings::class)->enabled());
        $this->post('/operacao/encomendas/horarios', ['from' => ['12:00', ''], 'to' => ['14:00', '']] + $rules)->assertSessionHasNoErrors();
        $this->assertTrue(app(OrderSettings::class)->enabled());
        $this->get('/takeaway')->assertSee('Encomendar online');
        $this->get('/privacidade')->assertSee('Encomendas online');
    }

    public function test_site_only_takes_orders_while_a_restaurant_device_is_listening(): void
    {
        $this->open();
        $this->get('/encomendar')->assertOk()->assertSee('Enviar encomenda')->assertHeader('Cache-Control', 'no-store, private');
        $this->travel(OrderAvailability::ATTENDED_SECONDS + 1)->seconds();
        $this->get('/encomendar')->assertOk()->assertDontSee('Enviar encomenda')->assertSee('não estamos a aceitar');
        $this->place()->assertSessionHasErrors('order');
        $this->assertSame(0, Order::count());

        // Merely having the backoffice open is not enough; only the listening signal reopens it.
        $this->actingAs($this->user())->get('/operacao/encomendas/estado')->assertOk();
        $this->assertSame('unattended', app(OrderAvailability::class)->closedReason());
        $this->post('/operacao/encomendas/presenca')->assertOk()->assertJson(['pending' => 0]);
        $this->assertNull(app(OrderAvailability::class)->closedReason());
        $this->post('/sair');
        $this->post('/operacao/encomendas/presenca')->assertRedirect('/entrar');
    }

    public function test_order_copies_prices_and_is_only_reachable_through_its_private_link(): void
    {
        $this->open();
        $response = $this->place();
        $order = Order::sole();
        $response->assertRedirect('/encomenda/'.$order->public_token);
        $this->assertSame(2200, $order->total_cents);
        $this->assertSame('912345678', $order->customer_phone);
        $this->assertSame('12:30', $order->pickup_at->format('H:i'));
        $this->chicken->update(['price_cents' => 1500, 'name' => 'Outro']);
        $this->get('/encomenda/'.$order->public_token)->assertOk()->assertSee('Frango no churrasco')->assertSee('22,00')->assertHeader('Refresh')->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/encomenda/'.$order->id)->assertNotFound();
    }

    public function test_sending_the_same_form_twice_creates_one_order(): void
    {
        $this->open(); $key = (string) Str::uuid();
        $first = $this->place(['request_key' => $key])->headers->get('Location');
        $this->assertSame($first, $this->place(['request_key' => $key])->headers->get('Location'));
        $this->assertSame(1, Order::count());
    }

    public function test_invalid_orders_are_refused(): void
    {
        $this->open();
        $kilo = MenuItem::create(['menu_category_id' => $this->chicken->menu_category_id, 'name' => 'Ao quilo', 'price_cents' => 1490, 'unit' => 'kg', 'orderable' => true]);
        $plain = MenuItem::create(['menu_category_id' => $this->chicken->menu_category_id, 'name' => 'Não encomendável', 'price_cents' => 500]);
        $this->get('/encomendar')->assertDontSee('Ao quilo')->assertDontSee('Não encomendável');
        foreach ([$kilo, $plain] as $item) $this->place(['items' => [$item->id => 1], 'prices' => [$item->id => $item->price_cents]])->assertSessionHasErrors('items');
        $this->place(['items' => [$this->soup->id => 0]])->assertSessionHasErrors('items');
        $this->place(['items' => [$this->soup->id => 21]])->assertSessionHasErrors('items.'.$this->soup->id);
        $this->place(['items' => [$this->soup->id => -1]])->assertSessionHasErrors('items.'.$this->soup->id);
        $this->place(['prices' => [$this->chicken->id => 1, $this->soup->id => 400]])->assertSessionHasErrors('items');
        $this->place(['phone' => 'abc'])->assertSessionHasErrors('phone');
        foreach (['12:10', '15:00', '03:00'] as $time) $this->place(['time' => $time])->assertSessionHasErrors('time');
        $this->soup->update(['sold_out_on' => today()]);
        $this->place()->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
        $this->soup->update(['sold_out_on' => today()->subDay()]); // yesterday's sold-out does not count
        $this->place()->assertSessionHasNoErrors();
    }

    public function test_lead_time_capacity_and_phone_limit(): void
    {
        $this->open();
        $this->travelTo(today()->setTime(12, 15)); app(OrderAvailability::class)->markAttended();
        $this->place(['time' => '12:30'])->assertSessionHasErrors('time'); // less than 30 minutes away
        $this->place(['time' => '13:00', 'phone' => '911111111'])->assertSessionHasNoErrors();
        $this->place(['time' => '13:00', 'phone' => '922222222'])->assertSessionHasNoErrors();
        $this->place(['time' => '13:00', 'phone' => '933333333'])->assertSessionHasErrors('time');
        app(OrderWorkflow::class)->move(Order::first(), 'rejected'); // a refused order frees its place
        $this->place(['time' => '13:00', 'phone' => '933333333'])->assertSessionHasNoErrors();
        $this->place(['time' => '13:30', 'phone' => '933333333'])->assertSessionHasNoErrors();
        $this->place(['time' => '14:00', 'phone' => '933 333 333'])->assertSessionHasErrors('order');
    }

    public function test_staff_take_an_order_through_every_step(): void
    {
        $this->open(); $this->place(); $order = Order::sole();
        $this->post("/operacao/encomendas/{$order->id}/estado", ['to' => 'accepted'])->assertRedirect('/entrar');
        $this->actingAs($this->user())->get('/operacao/encomendas')->assertOk()->assertSee('Ana M.')->assertSee('Sem picante')->assertSee('912345678');
        $this->getJson('/operacao/encomendas/estado')->assertJson(['pending' => 1]);
        $this->post("/operacao/encomendas/{$order->id}/estado", ['to' => 'ready'])->assertSessionHasErrors('order'); // no skipping
        foreach (['accepted', 'preparing', 'ready', 'collected'] as $to) {
            $this->post("/operacao/encomendas/{$order->id}/estado", ['to' => $to])->assertSessionHasNoErrors();
            $this->get('/encomenda/'.$order->public_token)->assertOk();
        }
        $this->post("/operacao/encomendas/{$order->id}/estado", ['to' => 'cancelled'])->assertSessionHasErrors('order');
        $this->assertSame(['pending', 'accepted', 'preparing', 'ready', 'collected'], $order->events()->pluck('status')->all());
        $this->assertStringNotContainsString('Ana', AuditLog::all()->toJson()); // no customer data in the log
        $this->get('/operacao/atividade?area=encomendas')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/operacao/atividade?area=encomendas')->assertOk()->assertSee('aceitou uma encomenda');
    }

    public function test_rejecting_tells_the_customer_why_and_can_mark_items_sold_out(): void
    {
        $this->open(); $this->place(); $order = Order::sole();
        $other = MenuItem::create(['menu_category_id' => $this->chicken->menu_category_id, 'name' => 'Picanha', 'price_cents' => 1300, 'orderable' => true]);
        $this->actingAs($this->user())->post("/operacao/encomendas/{$order->id}/rejeitar", [])->assertSessionHasErrors('reason');
        $this->post("/operacao/encomendas/{$order->id}/rejeitar", ['reason' => 'sold_out', 'message' => 'Temos picanha.', 'sold_out' => [$this->chicken->id, $other->id]])->assertSessionHasNoErrors();
        $this->get('/encomenda/'.$order->public_token)->assertSee('Encomenda recusada')->assertSee('Temos picanha.')->assertHeaderMissing('Refresh');
        $this->assertTrue(OrderAvailability::soldOut($this->chicken->fresh()));
        $this->assertFalse(OrderAvailability::soldOut($other->fresh())); // not part of this order
    }

    public function test_unanswered_orders_expire_and_cannot_be_accepted_late(): void
    {
        $this->open(); $this->place(); $order = Order::sole();
        $this->travel(4)->minutes();
        $this->artisan('cantinho:expire-orders')->assertSuccessful();
        $this->assertSame('pending', $order->fresh()->status);
        $this->travel(2)->minutes();
        $this->actingAs($this->user())->post("/operacao/encomendas/{$order->id}/estado", ['to' => 'accepted'])->assertSessionHasErrors('order');
        $this->assertSame('expired', $order->fresh()->status);
        $this->get('/encomenda/'.$order->public_token)->assertSee('Sem resposta do restaurante');
        $this->assertSame(1, OperationalEvent::where('type', 'order_expired')->whereNull('resolved_at')->count());
        $this->get('/operacao')->assertSee('expirou sem resposta');
    }

    public function test_customer_can_cancel_only_before_acceptance(): void
    {
        $this->open(); $this->place(); $order = Order::sole();
        app(OrderWorkflow::class)->move($order, 'accepted');
        $this->post("/encomenda/{$order->public_token}/cancelar")->assertSessionHas('error');
        $this->assertSame('accepted', $order->fresh()->status);
        $this->place(['phone' => '922222222']); $second = Order::latest('id')->first();
        $this->post("/encomenda/{$second->public_token}/cancelar")->assertSessionHas('status');
        $this->assertSame('cancelled', $second->fresh()->status);
    }

    public function test_pause_lasts_until_the_end_of_the_day(): void
    {
        $this->open();
        $this->actingAs($this->user())->post('/operacao/encomendas/pausa')->assertRedirect();
        $this->assertSame('paused', app(OrderAvailability::class)->closedReason());
        $this->get('/encomendar')->assertSee('Hoje já não aceitamos');
        $this->travel(1)->days(); app(OrderAvailability::class)->markAttended();
        $this->assertNull(app(OrderAvailability::class)->closedReason());
    }

    public function test_personal_data_is_erased_after_the_retention_period(): void
    {
        $this->open(); $this->place(); $order = Order::sole();
        $this->travel(29)->days(); $this->artisan('cantinho:purge-order-data');
        $this->assertSame('Ana M.', $order->fresh()->customer_name);
        $this->travel(2)->days(); $this->artisan('cantinho:purge-order-data');
        $order->refresh();
        $this->assertNull($order->customer_name); $this->assertNull($order->customer_phone); $this->assertNull($order->note);
        $this->assertSame(2200, $order->total_cents);
    }

    public function test_catalogue_controls_what_can_be_ordered(): void
    {
        $data = ['menu_category_id' => $this->soup->menu_category_id, 'name' => 'Sopa grande', 'price' => '4.00', 'active' => 1];
        $this->actingAs($this->user())->get('/operacao/carta/pratos/'.$this->soup->id)->assertOk()->assertSee('Pode ser encomendado online');
        $this->post('/operacao/carta/pratos/'.$this->soup->id, $data + ['orderable' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($this->soup->fresh()->orderable);
    }

    public function test_repeated_submissions_are_rate_limited(): void
    {
        $this->open();
        for ($i = 0; $i < 5; $i++) $this->post('/encomendar', []);
        $this->post('/encomendar', $this->payload())->assertTooManyRequests();
    }
}
