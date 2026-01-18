<?php

use App\Models\Collection;
use App\Models\CrochetWork;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed]
    public function deletedWorks()
    {
        return CrochetWork::onlyTrashed()->with('collection')->orderBy('deleted_at', 'desc')->get();
    }

    #[Computed]
    public function deletedCollections()
    {
        return Collection::onlyTrashed()->withCount('crochetWorks')->orderBy('deleted_at', 'desc')->get();
    }

    public function restoreWork($id): void
    {
        $work = CrochetWork::onlyTrashed()->findOrFail($id);
        $work->restore();
        $this->dispatch('work-restored');
    }

    public function permanentlyDeleteWork($id): void
    {
        $work = CrochetWork::onlyTrashed()->findOrFail($id);
        if ($work->photo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($work->photo);
        }
        $work->forceDelete();
        $this->dispatch('work-permanently-deleted');
    }

    public function restoreCollection($id): void
    {
        $collection = Collection::onlyTrashed()->findOrFail($id);
        $collection->restore();
        $this->dispatch('collection-restored');
    }

    public function permanentlyDeleteCollection($id): void
    {
        $collection = Collection::onlyTrashed()->findOrFail($id);
        $collection->forceDelete();
        $this->dispatch('collection-permanently-deleted');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <!-- Header -->
    <div class="mb-4">
        <h1 class="text-3xl font-bold text-white drop-shadow-sm">Trash</h1>
        <p class="mt-2 text-sm text-purple-200 font-medium">Manage deleted crochet works</p>
    </div>

    <!-- Deleted Crochet Works -->
    <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/70 via-purple-900/50 to-purple-950/70 p-6 backdrop-blur-sm shadow-xl shadow-purple-900/30">
        <div class="mb-4">
            <div class="text-xs font-semibold uppercase text-purple-400/80">DELETED ITEMS</div>
            <h2 class="text-xl font-bold text-white drop-shadow-sm">Crochet Works</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-purple-700/30">
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">PHOTO</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">WORK</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">COLLECTION</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">PRICE</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">DELETED AT</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->deletedWorks as $index => $work)
                        <tr class="border-b border-purple-800/20 hover:bg-purple-900/30 transition-colors duration-150">
                            <td class="px-4 py-3 text-sm text-purple-100">{{ $index + 1 }}</td>
                            <td class="px-4 py-3">
                                @if($work->photo)
                                    <img src="{{ asset('storage/' . $work->photo) }}" alt="{{ $work->name }}" class="h-12 w-12 rounded object-cover opacity-50">
                                @else
                                    @php
                                        $initials = strtoupper(substr($work->name, 0, 2));
                                        if (strlen($work->name) > 0 && strpos($work->name, ' ') !== false) {
                                            $words = explode(' ', $work->name);
                                            $initials = strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1));
                                        }
                                    @endphp
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-purple-700 text-white font-semibold text-sm shadow-md opacity-75">
                                        {{ $initials }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $work->name }}</div>
                                @if($work->material)
                                    <div class="text-xs text-purple-400">{{ $work->material }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-purple-100">{{ $work->collection?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 text-sm text-white">${{ number_format($work->price, 2) }}</td>
                            <td class="px-4 py-3 text-sm text-purple-200">{{ $work->deleted_at->format('M d, Y g:i A') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <flux:button wire:click="restoreWork({{ $work->id }})" variant="ghost" size="sm" class="text-green-400 hover:text-green-300">
                                        Restore
                                    </flux:button>
                                    <flux:button wire:click="permanentlyDeleteWork({{ $work->id }})" wire:confirm="Are you sure you want to permanently delete this work? This action cannot be undone." variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                        Delete
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-purple-300">
                                Trash is empty. No deleted crochet works.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Deleted Collections -->
    <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/70 via-purple-900/50 to-purple-950/70 p-6 backdrop-blur-sm shadow-xl shadow-purple-900/30">
        <div class="mb-4">
            <div class="text-xs font-semibold uppercase text-purple-400/80">DELETED ITEMS</div>
            <h2 class="text-xl font-bold text-white drop-shadow-sm">Collections</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-purple-700/30">
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">NAME</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">COLOR</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">PRODUCTS</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">DELETED AT</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->deletedCollections as $index => $collection)
                        <tr class="border-b border-purple-800/20 hover:bg-purple-900/30 transition-colors duration-150">
                            <td class="px-4 py-3 text-sm text-purple-100">{{ $index + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $collection->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if($collection->color)
                                    <div class="flex items-center gap-2">
                                        <div class="h-4 w-4 rounded" style="background-color: {{ $collection->color }}"></div>
                                        <span class="text-sm text-purple-200">{{ $collection->color }}</span>
                                    </div>
                                @else
                                    <span class="text-sm text-purple-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-purple-100">{{ $collection->crochet_works_count }}</td>
                            <td class="px-4 py-3 text-sm text-purple-200">{{ $collection->deleted_at->format('M d, Y g:i A') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <flux:button wire:click="restoreCollection({{ $collection->id }})" variant="ghost" size="sm" class="text-green-400 hover:text-green-300">
                                        Restore
                                    </flux:button>
                                    <flux:button wire:click="permanentlyDeleteCollection({{ $collection->id }})" wire:confirm="Are you sure you want to permanently delete this collection? This action cannot be undone." variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                        Delete
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-purple-300">
                                No deleted collections.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
