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
    public $showDeleteConfirm = false;
    public $deleteCollectionId = null;
    public $deleteCollectionName = '';
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = 'success';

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

    public function confirmDelete($id): void
    {
        $collection = Collection::findOrFail($id);
        $this->deleteCollectionId = $id;
        $this->deleteCollectionName = $collection->name;
        $this->showDeleteConfirm = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirm = false;
        $this->deleteCollectionId = null;
        $this->deleteCollectionName = '';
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
            $this->showNotification('Collection "' . $collection->name . '" has been updated successfully!', 'success');
            $this->dispatch('collection-updated');
        } else {
            // Create new collection
            $newCollection = Collection::create($validated);
            $this->showNotification('Collection "' . $newCollection->name . '" has been created successfully!', 'success');
            $this->dispatch('collection-saved');
        }

        $this->reset(['name', 'description', 'color', 'editingCollectionId']);
    }

    public function deleteCollection(): void
    {
        if ($this->deleteCollectionId) {
            $collection = Collection::findOrFail($this->deleteCollectionId);
            $collectionName = $collection->name;
            $collection->delete();
            $this->showNotification('Collection "' . $collectionName . '" has been deleted successfully!', 'success');
            $this->dispatch('collection-deleted');
            $this->cancelDelete();
        }
    }

    public function showNotification($message, $type = 'success'): void
    {
        $this->notificationMessage = $message;
        $this->notificationType = $type;
        $this->showNotification = true;
    }

    public function hideNotification(): void
    {
        $this->showNotification = false;
        $this->notificationMessage = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <h1 class="text-3xl font-bold text-white">Collections</h1>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">COLLECTIONS</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['collections'] }}</div>
        </div>
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">CROCHET WORKS</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['works'] }}</div>
        </div>
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">HIGHLIGHT</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['highlight'] }}</div>
        </div>
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">BUSIEST SET</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['busiest'] }}</div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- New/Edit Collection Form -->
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">{{ $editingCollectionId ? 'EDIT COLLECTION' : 'NEW COLLECTION' }}</h2>
                    <span class="text-sm text-purple-300 font-medium">{{ $editingCollectionId ? 'Update collection' : 'Add a set' }}</span>
                </div>
                @if($editingCollectionId)
                    <flux:button wire:click="cancelEdit" variant="ghost" size="sm" class="text-purple-400 hover:text-purple-200">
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
                <flux:button type="submit" variant="primary" class="w-full bg-gradient-to-r from-purple-800 via-purple-900 to-black hover:from-purple-700 hover:via-purple-800 hover:to-gray-900 shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-all duration-200">
                    {{ $editingCollectionId ? 'UPDATE COLLECTION' : 'SAVE COLLECTION' }}
                </flux:button>
            </form>
        </div>

        <!-- Directory -->
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">DIRECTORY</h2>
                    <span class="text-sm text-purple-300 font-medium">Collections</span>
                </div>
                <div class="text-sm text-purple-400/80 font-medium">{{ $this->collections->count() }} total</div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-purple-800/30">
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">COLLECTION</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">DESCRIPTION</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">WORKS</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->collections as $collection)
                            <tr class="border-b border-purple-900/20 hover:bg-purple-950/30 transition-colors duration-150">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-white">{{ $collection->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-purple-200">{{ $collection->description ?: '—' }}</td>
                                <td class="px-4 py-3 text-sm text-purple-200">{{ $collection->crochet_works_count }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <flux:button wire:click="editCollection({{ $collection->id }})" variant="ghost" size="sm" class="text-purple-400 hover:text-purple-200">
                                            Edit
                                        </flux:button>
                                        <flux:button wire:click="confirmDelete({{ $collection->id }})" variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                            Delete
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-12 text-center text-purple-400/80">
                                    Start your first palette above to see it appear here.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    @if($showDeleteConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-6 shadow-2xl shadow-black/60 max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-900/20 mb-4">
                        <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">Delete Collection</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to delete "<span class="font-medium text-white">{{ $deleteCollectionName }}</span>"? This action cannot be undone.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelDelete" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="deleteCollection" class="bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white shadow-lg shadow-red-900/30">
                            Delete Collection
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif
    
    <!-- Notification Alert -->
    @if($showNotification)
        <div class="fixed top-4 right-4 z-50 max-w-sm w-full">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-4 shadow-2xl shadow-black/60 backdrop-blur-sm">
                <div class="flex items-start gap-3">
                    @if($notificationType === 'success')
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-green-900/20 flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    @elseif($notificationType === 'error')
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-red-900/20 flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                    @else
                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-900/20 flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853L15.75 14.25M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                            </svg>
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-white">{{ $notificationMessage }}</p>
                    </div>
                    <button wire:click="hideNotification" class="flex h-6 w-6 items-center justify-center rounded-full hover:bg-purple-800/20 transition-colors">
                        <svg class="h-4 w-4 text-purple-400 hover:text-purple-200" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <script>
            setTimeout(() => {
                @this.call('hideNotification');
            }, 5000);
        </script>
    @endif
</div>
