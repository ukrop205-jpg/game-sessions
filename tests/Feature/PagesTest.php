<?php

namespace Tests\Feature;

use App\Models\{Booking, Category, GameSession, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_demo_data_and_public_pages(): void
    {
        $this->assertDatabaseCount('categories', 3);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('game_sessions', 15);
        $this->assertSame(1, User::where('is_admin', true)->count());
        $this->assertSame(12, GameSession::where('status', 'published')->count());
        $this->assertSame(10, Booking::whereNull('cancelled_at')->count());
        $this->assertSame(2, Booking::whereNotNull('cancelled_at')->count());

        $full = GameSession::where('title', 'Вечір для новачків')->firstOrFail();
        $this->assertSame(9, $full->capacity);
        $this->assertDatabaseHas('categories', ['name' => 'WARNO']);
        $this->get(route('sessions.show', $full))->assertOk()->assertSee('Відділення · 9 гравців');
        $platoon = GameSession::where('capacity', 27)->where('status', 'published')->firstOrFail();
        $this->get(route('sessions.show', $platoon))->assertOk()->assertSee('Взвод · 27 гравців')->assertSee('3-тє відділення');
        $full->update(['capacity' => 2]);
        $this->get('/')->assertOk()->assertSee('Ігрові сесії');
        $this->get('/sessions')->assertOk()->assertViewHas('sessions', fn ($list) => $list->total() === 12 && $list->count() === 9);
        $this->get('/sessions?page=2')->assertOk()->assertViewHas('sessions', fn ($list) => $list->count() === 3);
        $this->get(route('sessions.show', $full))->assertOk()->assertSee('Усі місця зайняті.');
        $this->get('/squad-calculator')->assertNotFound();
        $this->get('/arma-friend')->assertNotFound();
        $this->get(route('sessions.show', GameSession::where('status', 'draft')->firstOrFail()))->assertNotFound();
    }

    public function test_catalog_filters_by_title_game_and_date(): void
    {
        $target = GameSession::where('title', 'Печерна експедиція')->firstOrFail();
        $filters = ['q' => 'експедиція', 'category' => $target->category_id, 'date' => $target->starts_at->toDateString()];

        $this->get(route('sessions.index', $filters))->assertOk()
            ->assertViewHas('sessions', fn ($list) => $list->total() === 1 && $list->first()->is($target));
        $this->get(route('sessions.index', array_replace($filters, ['date' => $target->starts_at->copy()->addDay()->toDateString()])))
            ->assertOk()->assertSee('За цими фільтрами сесій немає.');
    }

    public function test_registration_login_logout_and_admin_permissions(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/sessions')->assertRedirect('/login');

        $this->post('/register', [
            'name' => 'Тестовий гравець',
            'email' => 'player@example.test',
            'password' => 'password12345',
            'password_confirmation' => 'password12345',
            'is_admin' => true,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertOk()->assertSee('Мої заявки');
        $this->get('/admin/sessions')->assertForbidden();
        $this->post('/admin/sessions')->assertForbidden();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', ['email' => 'player@example.test', 'password' => 'password12345'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->actingAs($this->user('admin'))->get('/admin/sessions')->assertOk()->assertSee('Активних заявок');
    }

    public function test_duplicate_capacity_cancellation_and_rebooking(): void
    {
        $session = GameSession::where('title', 'Вечір для новачків')->firstOrFail();
        $session->update(['capacity' => 2]);
        $url = route('bookings.store', $session);
        $position = ['roster_position' => 'alpha-medic'];

        $this->post($url)->assertRedirect('/login');
        $this->actingAs($this->user('olena'))->post($url, $position)->assertSessionHasErrors('booking');
        $this->actingAs($this->user('admin'))->post($url, $position)->assertSessionHasErrors('booking');

        $this->delete($url)->assertRedirect('/dashboard');
        $this->assertSame(2, $session->activeBookings()->count());

        $this->actingAs($this->user('olena'))->delete($url)->assertRedirect('/dashboard');
        $this->assertSame(1, $session->activeBookings()->count());
        $this->post($url, $position)->assertRedirect('/dashboard');
        $this->assertSame(2, $session->activeBookings()->count());
        $this->assertSame(2, $session->bookings()->count());
    }

    public function test_roster_position_cannot_be_double_booked_and_is_released_on_cancellation(): void
    {
        $session = GameSession::where('title', 'Вечір спільноти')->firstOrFail();
        $url = route('bookings.store', $session);
        $position = ['roster_position' => 'alpha-gunner'];

        $this->get(route('sessions.show', $session))->assertOk()->assertSee('Склад сесії та ролі')->assertSee('Кулеметник');
        $this->actingAs($this->user('olena'))->post($url, $position)->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertSee('Відділення · Кулеметник');
        $this->actingAs($this->user('maksym'))->post($url, $position)->assertSessionHasErrors('roster_position');
        $this->actingAs($this->user('olena'))->delete($url)->assertRedirect('/dashboard');
        $this->actingAs($this->user('maksym'))->post($url, $position)->assertRedirect('/dashboard');
        $this->assertSame(1, $session->activeBookings()->count());
    }

    public function test_admin_manages_sessions_images_and_booking_history(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('admin'));
        $this->get('/admin/sessions/create')->assertOk();

        $data = [
            'title' => 'Нова тестова сесія',
            'description' => 'Опис зустрічі',
            'category_id' => Category::firstOrFail()->id,
            'starts_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'capacity' => 12,
        ];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Z1sAAAAASUVORK5CYII=');
        $this->post('/admin/sessions', $data + ['image' => UploadedFile::fake()->createWithContent('session.png', $png)])
            ->assertRedirect('/admin/sessions');
        $session = GameSession::where('title', $data['title'])->firstOrFail();
        Storage::disk('public')->assertExists($session->image_path);
        $this->assertSame('draft', $session->status);

        $this->put(route('admin.sessions.update', $session), array_replace($data, ['title' => 'Змінена сесія']))
            ->assertRedirect('/admin/sessions');
        $this->assertSame('Змінена сесія', $session->fresh()->title);
        $this->patch(route('admin.sessions.publish', $session))->assertRedirect('/admin/sessions');
        $this->get(route('sessions.show', $session))->assertOk()->assertSee('Змінена сесія');
        $this->get(route('sessions.image', $session))->assertOk();
        $this->patch(route('admin.sessions.archive', $session))->assertRedirect('/admin/sessions');
        $this->get(route('sessions.show', $session))->assertNotFound();
        $this->delete(route('admin.sessions.destroy', $session))->assertRedirect('/admin/sessions');
        $this->assertModelMissing($session);
        Storage::disk('public')->assertMissing($session->image_path);

        $withHistory = GameSession::whereHas('bookings', fn ($query) => $query->whereNotNull('cancelled_at'))->firstOrFail();
        $this->get(route('admin.sessions.bookings', $withHistory))->assertOk()->assertSee('olena@example.test');
        $this->delete(route('admin.sessions.destroy', $withHistory))->assertRedirect('/admin/sessions');
        $this->assertSame('archived', $withHistory->fresh()->status);
        $this->assertSame(2, $withHistory->bookings()->count());
    }

    private function user(string $name): User
    {
        return User::where('email', $name.'@example.test')->firstOrFail();
    }
}
