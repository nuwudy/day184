<?php

namespace Tests\Feature;

use App\Livewire\GrowTab;
use App\Livewire\MirrorTab;
use App\Livewire\Onboarding;
use App\Livewire\QuickLogModal;
use App\Livewire\SettingsPage;
use App\Livewire\TodayFeed;
use App\Models\Habit;
use App\Models\LogEntry;
use App\Models\Tag;
use App\Models\User;
use App\Services\GoogleDriveSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Day184FlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_launch_auto_authenticates_and_redirects_to_onboarding(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('onboarding'));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_onboarding_sets_profile_and_creates_custom_tags(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => null,
            'cycle_start_date' => now()->toDateString(),
        ]);

        $this->actingAs($user);

        Livewire::test(Onboarding::class)
            ->set('name', 'Aarav')
            ->set('currencySymbol', '₹')
            ->call('nextStep')
            ->assertSet('step', 2)
            ->call('addTimeTag', 'Scrolling')
            ->call('addTimeTag', 'Reading')
            ->call('nextStep')
            ->assertSet('step', 3)
            ->call('addMoneyTag', 'Tea')
            ->call('addMoneyTag', 'Snacks')
            ->call('nextStep')
            ->assertSet('step', 4)
            ->call('complete')
            ->assertRedirect(route('today'));

        $user->refresh();
        $this->assertEquals('Aarav', $user->name);
        $this->assertEquals('₹', $user->currency_symbol);
        $this->assertNotNull($user->onboarding_completed_at);
        $this->assertEquals(4, $user->tags()->count());
    }

    public function test_quick_log_creates_time_and_money_entries_with_on_the_fly_tags(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
            'cycle_start_date' => now()->toDateString(),
            'currency_symbol' => '₹',
        ]);

        $this->actingAs($user);

        $today = $user->localNow()->toDateString();

        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->set('type', 'time')
            ->set('newTagName', 'Woke up')
            ->set('loggedAt', "{$today}T10:00")
            ->call('save')
            ->assertDispatched('log-saved');

        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->set('type', 'time')
            ->set('newTagName', 'Scrolling')
            ->set('loggedAt', "{$today}T10:45")
            ->set('note', 'Before bed')
            ->call('save')
            ->assertDispatched('log-saved');

        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->call('setType', 'money')
            ->set('newTagName', 'Tea')
            ->set('amount', '15')
            ->call('save')
            ->assertDispatched('log-saved');

        $this->assertEquals(3, LogEntry::where('user_id', $user->id)->count());
        $this->assertEquals(3, Tag::where('user_id', $user->id)->count());

        $this->get(route('today'))
            ->assertOk()
            ->assertSee('Scrolling')
            ->assertSee('45m')
            ->assertSee('Tea')
            ->assertSee('₹15');
    }

    public function test_continuous_time_chain_backfill_recalculation_and_income_separation(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
            'cycle_start_date' => now()->toDateString(),
            'currency_symbol' => '₹',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->actingAs($user);

        // Save timezone endpoint works
        $this->postJson(route('settings.timezone'), ['timezone' => 'Asia/Kolkata'])
            ->assertOk();

        $today = $user->localNow()->toDateString();

        // 7:00 AM Woke up (anchor = 0m)
        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->set('newTagName', 'Woke up')
            ->set('loggedAt', "{$today}T07:00")
            ->call('save');

        // 11:00 AM Coding (auto = 4h = 240m)
        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->set('newTagName', 'Coding')
            ->set('loggedAt', "{$today}T11:00")
            ->call('save');

        $coding = LogEntry::whereHas('tag', fn ($q) => $q->where('name', 'Coding'))->first();
        $this->assertEquals(240, $coding->duration_minutes);

        // Backfill 8:00 AM Breakfast -> Breakfast = 60m, Coding auto-adjusts to 180m (3h)!
        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->set('newTagName', 'Breakfast')
            ->set('loggedAt', "{$today}T08:00")
            ->call('save');

        $breakfast = LogEntry::whereHas('tag', fn ($q) => $q->where('name', 'Breakfast'))->first();
        $this->assertEquals(60, $breakfast->duration_minutes);
        $this->assertEquals(180, $coding->fresh()->duration_minutes);

        // Log Money Earned (separate income tag) & Money Spent
        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->call('setType', 'money')
            ->call('setMoneyDirection', 'earned')
            ->set('newTagName', 'Freelance')
            ->set('amount', '2500')
            ->set('loggedAt', "{$today}T12:00")
            ->call('save');

        Livewire::test(QuickLogModal::class)
            ->call('openModal')
            ->call('setType', 'money')
            ->call('setMoneyDirection', 'spent')
            ->set('newTagName', 'Tea')
            ->set('amount', '20')
            ->set('loggedAt', "{$today}T12:15")
            ->call('save');

        $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'Freelance', 'type' => 'income']);
        $this->assertDatabaseHas('tags', ['user_id' => $user->id, 'name' => 'Tea', 'type' => 'money']);

        $this->get(route('today'))
            ->assertOk()
            ->assertSee('Earned +₹2,500')
            ->assertSee('Spent')
            ->assertSee('Coding')
            ->assertSee('3h');

        $this->get(route('mirror'))
            ->assertOk()
            ->assertSee('Money Earned')
            ->assertSee('+₹2,500');
    }

    public function test_five_phase_progressive_disclosure_and_habits(): void
    {
        $user = User::factory()->create([
            'onboarding_completed_at' => now(),
            'cycle_start_date' => now()->toDateString(),
            'simulated_day' => 3,
        ]);

        $this->actingAs($user);

        // Phase 1: Grow is locked
        Livewire::test(GrowTab::class)
            ->assertSee('Grow unlocks after your 14-day mirror.');

        // Phase 2 (Day 15): Audit Mode in Mirror & Grow
        $user->update(['simulated_day' => 15]);
        $tag = Tag::create(['user_id' => $user->id, 'name' => 'Scrolling', 'type' => 'time']);
        LogEntry::create([
            'user_id' => $user->id,
            'tag_id' => $tag->id,
            'type' => 'time',
            'duration_minutes' => 90,
            'logged_at' => $user->dateForDay(2)->setTime(10, 0),
        ]);

        Livewire::test(MirrorTab::class)
            ->assertSee('Phase 2 · 14-Day Truth Report')
            ->call('setAuditStatus', $tag->id, 'unnecessary');

        $this->assertEquals('unnecessary', $tag->fresh()->audit_status);

        Livewire::test(GrowTab::class)
            ->assertSee('Trim before you add.')
            ->assertSee('Scrolling');

        // Phase 3 (Day 22): Habits unlocked, capped at 2 (1 Mental, 1 Physical)
        $user->update(['simulated_day' => 22]);

        Livewire::test(GrowTab::class)
            ->call('openCreate')
            ->set('name', 'Morning Walk')
            ->set('category', 'physical')
            ->set('normalTarget', 'Walk 30 mins')
            ->set('floorTarget', 'Walk 5 mins outside')
            ->call('saveHabit')
            ->call('openCreate')
            ->set('name', 'Reading')
            ->set('category', 'mental')
            ->set('normalTarget', 'Read 20 pages')
            ->set('floorTarget', 'Read 2 pages')
            ->call('saveHabit');

        $this->assertEquals(2, Habit::where('user_id', $user->id)->where('is_active', true)->count());

        // Check in on Today feed
        $walk = Habit::where('name', 'Morning Walk')->first();
        Livewire::test(TodayFeed::class)
            ->call('setHabitStatus', $walk->id, 'floor');

        $this->assertDatabaseHas('habit_checkins', [
            'habit_id' => $walk->id,
            'status' => 'floor',
        ]);

        // Phase 4 (Day 89): Halfway comparison & habit cap = 4
        $user->update(['simulated_day' => 89]);
        $this->assertEquals(4, $user->fresh()->habitCap());
        Livewire::test(MirrorTab::class)->assertSee('Halfway Comparison');

        // Phase 5 (Day 184): Autonomy prompt & Proof Report
        $user->update(['simulated_day' => 184]);
        Livewire::test(TodayFeed::class)
            ->assertSee("Did I live like the person I'm becoming today?", false)
            ->call('saveAutonomy', 'yes');

        Livewire::test(MirrorTab::class)
            ->assertSee('Day 184 · Proof Report');
    }

    public function test_json_export_import_and_dev_reset_to_day_one(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'onboarding_completed_at' => now(),
            'cycle_start_date' => now()->subDays(20)->toDateString(),
            'simulated_day' => 89,
        ]);

        $tag = Tag::create(['user_id' => $user->id, 'name' => 'Tea', 'type' => 'money']);
        LogEntry::create([
            'user_id' => $user->id,
            'tag_id' => $tag->id,
            'type' => 'money',
            'amount' => 20,
            'logged_at' => now(),
        ]);

        $this->actingAs($user);

        // Local JSON Download works
        $this->get(route('settings.export-json'))
            ->assertOk()
            ->assertHeader('content-type', 'application/json');

        // Export & Restore round-trip
        $service = app(GoogleDriveSyncService::class);
        $payload = $service->buildExportPayload($user);
        $stats = $service->importPayload($user, $payload);
        $this->assertEquals(1, $stats['logs']);
        $this->assertEquals(1, $stats['tags']);

        // Reset to Real Day 1 wipes test logs & resets simulated_day
        Livewire::test(SettingsPage::class)
            ->call('resetToRealDayOne');

        $user->refresh();
        $this->assertNull($user->simulated_day);
        $this->assertEquals(1, $user->currentDay());
        $this->assertEquals(0, $user->logs()->count());
        $this->assertEquals(1, $user->tags()->count());
    }
}
