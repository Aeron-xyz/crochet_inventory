<?php

use App\Models\Collection;
use App\Models\CrochetWork;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public $name = '';
    public $description = '';
    public $color = '';
    public $editingCollectionId = null;

    #[Computed]
    public function collections()
    {
        return Collection::withCount('crochetWorks')->orderBy('name')->get();
    }

    #[Computed]
    public function stats()
    {
        return [
            'collections' => Collection::count(),
            'works' => CrochetWork::count(),
            'highlight' => Collection::withCount('crochetWorks')->orderBy('crochet_works_count', 'desc')->first()?->name ?? 'N/A',
            'busiest' => Collection::withCount('crochetWorks')->orderBy('crochet_works_count', 'desc')->first()?->name ?? 'N/A',
        ];
    }

    public function editCollection($id): void
    {
        $collection = Collection::findOrFail($id);
        $this->editingCollectionId = $collection->id;
        $this->name = $collection->name;
        $this->description = $collection->description ?? '';
        $this->color = $collection->color ?? '';
    }

    public function cancelEdit(): void
    {
        $this->reset(['name', 'description', 'color', 'editingCollectionId']);
    }

    public function saveCollection(): void
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:7',
        ]);

        if ($this->editingCollectionId) {
            // Update existing collection
            $collection = Collection::findOrFail($this->editingCollectionId);
            $collection->update($validated);
            $this->dispatch('collection-updated');
        } else {
            // Create new collection
            Collection::create($validated);
            $this->dispatch('collection-saved');
        }

        $this->reset(['name', 'description', 'color', 'editingCollectionId']);
    }

    public function deleteCollection($id): void
    {
        $collection = Collection::findOrFail($id);
        $collection->delete();
        $this->dispatch('collection-deleted');
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <h1 class="text-3xl font-bold text-white">Collections</h1>
    </div>

    <!-- Stats Cards with Busiest Set -->
    <div class="relative w-full">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/80 via-purple-900/60 to-purple-950/80 p-6 backdrop-blur-sm shadow-lg shadow-purple-900/30 hover:shadow-xl hover:shadow-purple-900/40 transition-shadow duration-300">
                <div class="text-sm font-medium text-purple-200">COLLECTIONS</div>
                <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['collections'] }}</div>
            </div>
            <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/80 via-purple-900/60 to-purple-950/80 p-6 backdrop-blur-sm shadow-lg shadow-purple-900/30 hover:shadow-xl hover:shadow-purple-900/40 transition-shadow duration-300">
                <div class="text-sm font-medium text-purple-200">CROCHET WORKS</div>
                <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['works'] }}</div>
            </div>
            <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/80 via-purple-900/60 to-purple-950/80 p-6 backdrop-blur-sm shadow-lg shadow-purple-900/30 hover:shadow-xl hover:shadow-purple-900/40 transition-shadow duration-300">
                <div class="text-sm font-medium text-purple-200">HIGHLIGHT</div>
                <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['highlight'] }}</div>
            </div>
        </div>
        <!-- Busiest Set Card - Top Right -->
        <div class="absolute top-0 right-0 rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/80 via-purple-900/60 to-purple-950/80 p-4 backdrop-blur-sm w-[200px] shadow-lg shadow-purple-900/30 z-10">
            <div class="text-sm font-medium text-purple-200">Busiest set</div>
            <div class="mt-1 text-2xl font-bold text-white drop-shadow-sm">{{ $this->stats['busiest'] }}</div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- New/Edit Collection Form -->
        <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/70 via-purple-900/50 to-purple-950/70 p-6 backdrop-blur-sm shadow-xl shadow-purple-900/30">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">{{ $editingCollectionId ? 'EDIT COLLECTION' : 'NEW COLLECTION' }}</h2>
                    <span class="text-sm text-purple-200 font-medium">{{ $editingCollectionId ? 'Update collection' : 'Add a set' }}</span>
                </div>
                @if($editingCollectionId)
                    <flux:button wire:click="cancelEdit" variant="ghost" size="sm" class="text-purple-300 hover:text-purple-100">
                        Cancel
                    </flux:button>
                @endif
            </div>
            <p class="mb-4 text-sm text-purple-400/80">Think hues, vibe, or launch series.</p>

            <form wire:submit="saveCollection" class="space-y-4">
                <!-- Name -->
                <div>
                    <flux:input wire:model="name" label="Name" placeholder="Enter collection name" class="dark" />
                    @error('name') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Description -->
                <div>
                    <flux:textarea wire:model="description" label="Description" placeholder="Describe this collection..." rows="4" class="dark" />
                    @error('description') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Submit Button -->
                <flux:button type="submit" variant="primary" class="w-full bg-gradient-to-r from-purple-600 via-purple-600 to-purple-700 hover:from-purple-500 hover:via-purple-600 hover:to-purple-700 shadow-lg shadow-purple-900/50 hover:shadow-xl hover:shadow-purple-900/60 transition-all duration-200">
                    {{ $editingCollectionId ? 'UPDATE COLLECTION' : 'SAVE COLLECTION' }}
                </flux:button>
            </form>
        </div>

        <!-- Directory -->
        <div class="rounded-xl border border-purple-700/40 bg-gradient-to-br from-purple-950/70 via-purple-900/50 to-purple-950/70 p-6 backdrop-blur-sm shadow-xl shadow-purple-900/30">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">DIRECTORY</h2>
                    <span class="text-sm text-purple-200 font-medium">Collections</span>
                </div>
                <div class="text-sm text-purple-400/80 font-medium">{{ $this->collections->count() }} total</div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-purple-700/30">
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">COLLECTION</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">DESCRIPTION</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">WORKS</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-200">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->collections as $collection)
                            <tr class="border-b border-purple-800/20 hover:bg-purple-900/30 transition-colors duration-150">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-white">{{ $collection->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-purple-100">{{ $collection->description ?: '—' }}</td>
                                <td class="px-4 py-3 text-sm text-purple-100">{{ $collection->crochet_works_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <flux:button wire:click="editCollection({{ $collection->id }})" variant="ghost" size="sm" class="text-purple-300 hover:text-purple-100">
                                            Edit
                                        </flux:button>
                                        <flux:button wire:click="deleteCollection({{ $collection->id }})" wire:confirm="Are you sure you want to delete this collection?" variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                            Delete
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-12 text-center text-purple-300/80">
                                    Start your first palette above to see it appear here.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
