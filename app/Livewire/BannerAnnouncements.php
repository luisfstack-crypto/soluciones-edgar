<?php

namespace App\Livewire;

use App\Models\Banner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BannerAnnouncements extends Component
{
    #[Locked]
    public array $pendingHashes = [];

    public bool $confirmed = false;

    public function mount(): void
    {
        $this->pendingHashes = Banner::pendingHashes(Banner::activeAnnouncements(), (int) auth()->id());
    }

    public function refreshAnnouncements(): void
    {
        abort_unless(auth()->check(), 403);

        $pending = Banner::pendingHashes(Banner::activeAnnouncements(), (int) auth()->id());

        if (array_diff($pending, $this->pendingHashes)) {
            $this->confirmed = false;
        }

        $this->pendingHashes = $pending;
    }

    public function acknowledge(): void
    {
        abort_unless(auth()->check(), 403);

        $this->validate(['confirmed' => 'accepted'], [
            'confirmed.accepted' => 'Confirma que leíste y entendiste los avisos para continuar.',
        ]);

        $userId = (int) auth()->id();
        $pending = Banner::pendingHashes(Banner::activeAnnouncements(), $userId);

        if (array_diff($pending, $this->pendingHashes)) {
            $this->pendingHashes = $pending;
            $this->confirmed = false;
            $this->addError('confirmed', 'Hay avisos nuevos o actualizados. Revísalos antes de continuar.');

            return;
        }

        if ($pending && !Schema::hasTable('banner_acknowledgements')) {
            $this->addError('confirmed', 'No se pudo guardar tu confirmación. Inténtalo de nuevo más tarde.');

            return;
        }

        try {
            $now = now();
            if ($pending) {
                DB::table('banner_acknowledgements')->insertOrIgnore(array_map(
                    fn (string $hash) => [
                        'user_id' => $userId,
                        'announcement_hash' => $hash,
                        'acknowledged_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $pending,
                ));
            }

            $this->pendingHashes = Banner::pendingHashes(Banner::activeAnnouncements(), $userId);
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('confirmed', 'No se pudo guardar tu confirmación. Inténtalo nuevamente.');

            return;
        }

        $this->confirmed = false;

        if ($this->pendingHashes) {
            $this->addError('confirmed', 'Hay avisos nuevos o actualizados. Revísalos antes de continuar.');

            return;
        }

        $this->dispatch('announcements-acknowledged');
    }

    public function render()
    {
        return view('filament.components.banners', [
            'announcements' => Banner::activeAnnouncements(),
        ]);
    }
}
