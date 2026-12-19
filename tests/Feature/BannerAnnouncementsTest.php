<?php

namespace Tests\Feature;

use App\Livewire\BannerAnnouncements;
use App\Models\Banner;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class BannerAnnouncementsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });

        (require database_path('migrations/2026_02_19_233129_create_banners_table.php'))->up();
    }

    private function upgrade(): void
    {
        (require database_path('migrations/2026_12_18_000000_add_announcement_acknowledgements.php'))->up();
    }

    private function banner(array $attributes = []): Banner
    {
        return Banner::create($attributes + ['title' => 'Aviso', 'content' => '<p>Servicio</p>'])->fresh();
    }

    private function user(): User
    {
        $id = DB::table('users')->insertGetId([]);

        return (new User())->forceFill(['id' => $id]);
    }

    public function test_upgrade_preserves_legacy_announcements_and_enables_confirmation(): void
    {
        $legacy = $this->banner(['type' => 'danger']);
        $original = $legacy->getRawOriginal();

        $this->assertSame([$legacy->announcementHash()], Banner::pendingHashes(Banner::activeAnnouncements(), 1));

        $this->upgrade();

        $legacy->refresh();
        $this->assertSame($original, array_intersect_key($legacy->getRawOriginal(), $original));
        $this->assertSame('outage', $legacy->category);
        $this->assertTrue($legacy->requires_acknowledgement);
        $this->assertSame(0, $legacy->priority);
        $this->assertDatabaseCount('banners', 1);
    }

    public function test_severity_priority_sort_order_and_recency_are_applied(): void
    {
        $this->upgrade();

        $info = $this->banner(['category' => 'info', 'priority' => 1000]);
        $maintenance = $this->banner(['category' => 'maintenance', 'priority' => 100]);
        $delay = $this->banner(['category' => 'delay']);
        $low = $this->banner(['category' => 'outage']);
        $later = $this->banner(['category' => 'outage', 'priority' => 9, 'sort_order' => 2]);
        $first = $this->banner(['category' => 'outage', 'priority' => 9, 'sort_order' => 1]);
        $newer = $this->banner(['category' => 'outage', 'priority' => 9, 'sort_order' => 1]);
        $this->banner(['category' => 'outage', 'priority' => 999, 'is_active' => false]);

        $this->assertSame(
            [$newer->id, $first->id, $later->id, $low->id, $delay->id, $maintenance->id, $info->id],
            Banner::activeAnnouncements()->modelKeys(),
        );
    }

    public function test_confirmation_is_required_persistent_and_scoped_to_user_and_version(): void
    {
        $this->upgrade();
        $user = $this->user();
        $other = $this->user();
        $banner = $this->banner(['category' => 'outage']);
        $this->banner(['requires_acknowledgement' => false]);

        $component = Livewire::actingAs($user)->test(BannerAnnouncements::class)
            ->assertSet('pendingHashes', [$banner->announcementHash()])
            ->call('acknowledge')
            ->assertHasErrors('confirmed');

        $this->assertDatabaseCount('banner_acknowledgements', 0);

        $component->set('confirmed', true)->call('acknowledge')
            ->assertSet('pendingHashes', [])
            ->assertDispatched('announcements-acknowledged');

        Livewire::actingAs($user)->test(BannerAnnouncements::class)
            ->assertSet('pendingHashes', [])
            ->set('confirmed', true)->call('acknowledge');

        $this->assertDatabaseCount('banner_acknowledgements', 1);
        Livewire::actingAs($other)->test(BannerAnnouncements::class)
            ->assertSet('pendingHashes', [$banner->announcementHash()]);

        $banner->update(['content' => '<p>Actualizado</p>']);
        $newBanner = $this->banner(['category' => 'delay']);

        Livewire::actingAs($user)->test(BannerAnnouncements::class)
            ->assertSet('pendingHashes', [$banner->announcementHash(), $newBanner->announcementHash()]);
    }

    public function test_inactive_and_optional_announcements_do_not_gate_navigation(): void
    {
        $this->upgrade();
        $user = $this->user();

        $this->banner(['is_active' => false]);
        $this->banner(['requires_acknowledgement' => false]);

        $component = Livewire::actingAs($user)->test(BannerAnnouncements::class)
            ->assertSet('pendingHashes', [])
            ->assertSee('Anuncios');
        $this->assertDatabaseCount('banner_acknowledgements', 0);

        $new = $this->banner(['category' => 'outage']);

        $component->call('refreshAnnouncements')
            ->assertSet('pendingHashes', [$new->announcementHash()])
            ->assertSet('confirmed', false);
    }

    public function test_changed_announcements_require_a_new_confirmation_and_missing_table_fails_safely(): void
    {
        $user = $this->user();
        $banner = $this->banner();

        Livewire::actingAs($user)->test(BannerAnnouncements::class)
            ->set('confirmed', true)->call('acknowledge')
            ->assertHasErrors('confirmed')
            ->assertSet('pendingHashes', [$banner->announcementHash()]);

        $this->upgrade();
        $component = Livewire::actingAs($user)->test(BannerAnnouncements::class);
        $new = $this->banner(['category' => 'outage']);
        $component->set('confirmed', true)->call('acknowledge')
            ->assertHasErrors('confirmed')
            ->assertSet('confirmed', false)
            ->assertSet('pendingHashes', [$new->announcementHash(), $banner->fresh()->announcementHash()]);
        $this->assertDatabaseCount('banner_acknowledgements', 0);
    }
}
