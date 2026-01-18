<?php

use App\Models\Collection;
use App\Models\CrochetWork;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    use WithFileUploads;

    public $name = '';
    public $price = '';
    public $stock = '';
    public $material = '';
    public $collection_id = '';
    public $description = '';
    public $photo;
    public $search = '';
    public $filterCollection = '';
    public $editingWorkId = null;
    public $existingPhoto = null;
    public $showDeleteConfirm = false;
    public $deleteWorkId = null;
    public $deleteWorkName = '';
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = 'success'; // success, error, info

    public function mount(): void
    {
        $this->collection_id = '';
    }

    #[Computed]
    public function collections()
    {
        return Collection::orderBy('name')->get();
    }

    #[Computed]
    public function crochetWorks()
    {
        $query = CrochetWork::with('collection')
            ->orderBy('created_at', 'desc');

        if ($this->search) {
            $query->where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('material', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterCollection) {
            $query->where('collection_id', $this->filterCollection);
        }

        return $query->get();
    }

    #[Computed]
    public function stats()
    {
        return [
            'works' => CrochetWork::count(),
            'collections' => Collection::count(),
            'stocks' => CrochetWork::sum('stock'),
            'low_stocks' => CrochetWork::where('stock', '<', 10)->count(),
        ];
    }

    public function editWork($id): void
    {
        $work = CrochetWork::findOrFail($id);
        $this->editingWorkId = $work->id;
        $this->name = $work->name;
        $this->price = $work->price;
        $this->stock = $work->stock;
        $this->material = $work->material ?? '';
        $this->collection_id = $work->collection_id ?? '';
        $this->description = $work->description ?? '';
        $this->existingPhoto = $work->photo;
        $this->photo = null;
    }

    public function cancelEdit(): void
    {
        $this->reset(['name', 'price', 'stock', 'material', 'collection_id', 'description', 'photo', 'editingWorkId', 'existingPhoto']);
    }

    public function confirmDelete($id): void
    {
        $work = CrochetWork::findOrFail($id);
        $this->deleteWorkId = $id;
        $this->deleteWorkName = $work->name;
        $this->showDeleteConfirm = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirm = false;
        $this->deleteWorkId = null;
        $this->deleteWorkName = '';
    }

    public function saveWork(): void
    {
        $validated = $this->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'material' => 'nullable|string|max:255',
            'collection_id' => 'nullable|exists:collections,id',
            'description' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        $photoPath = $this->existingPhoto;
        if ($this->photo) {
            // Delete old photo if exists
            if ($this->existingPhoto) {
                Storage::disk('public')->delete($this->existingPhoto);
            }
            $photoPath = $this->photo->store('photos', 'public');
        }

        if ($this->editingWorkId) {
            // Update existing work
            $work = CrochetWork::findOrFail($this->editingWorkId);
            $work->update([
                'name' => $validated['name'],
                'price' => $validated['price'],
                'stock' => $validated['stock'],
                'material' => $validated['material'] ?? null,
                'collection_id' => $validated['collection_id'] ?: null,
                'description' => $validated['description'] ?? null,
                'photo' => $photoPath,
            ]);
            $this->showNotification('Crochet work "' . $work->name . '" has been updated successfully!', 'success');
            $this->dispatch('work-updated');
        } else {
            // Create new work
            $newWork = CrochetWork::create([
                'name' => $validated['name'],
                'price' => $validated['price'],
                'stock' => $validated['stock'],
                'material' => $validated['material'] ?? null,
                'collection_id' => $validated['collection_id'] ?: null,
                'description' => $validated['description'] ?? null,
                'photo' => $photoPath,
            ]);
            $this->showNotification('Crochet work "' . $newWork->name . '" has been created successfully!', 'success');
            $this->dispatch('work-saved');
        }

        $this->reset(['name', 'price', 'stock', 'material', 'collection_id', 'description', 'photo', 'editingWorkId', 'existingPhoto']);
    }

    public function deleteWork(): void
    {
        if ($this->deleteWorkId) {
            $work = CrochetWork::findOrFail($this->deleteWorkId);
            $workName = $work->name;
            $work->delete();
            $this->showNotification('Crochet work "' . $workName . '" has been deleted successfully!', 'success');
            $this->dispatch('work-deleted');
            $this->cancelDelete();
        }
    }

    public function showNotification($message, $type = 'success'): void
    {
        $this->notificationMessage = $message;
        $this->notificationType = $type;
        $this->showNotification = true;
        
        // Auto-hide after 5 seconds
        $this->dispatch('hide-notification');
    }

    public function hideNotification(): void
    {
        $this->showNotification = false;
        $this->notificationMessage = '';
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterCollection = '';
    }

}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <h1 class="text-3xl font-bold text-white">Dashboard</h1>
        <div class="rounded-lg bg-gradient-to-br from-black/60 to-purple-900/60 border border-purple-800/40 px-4 py-2 text-sm text-purple-300 shadow-md shadow-black/30">
            TODAY
            <div class="text-lg font-semibold text-white">{{ now()->format('l, F j') }}</div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">CROCHET WORKS</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['works'] }}</div>
        </div>
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="text-sm font-medium text-purple-300">COLLECTIONS</div>
            <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['collections'] }}</div>
        </div>
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950 to-gray-900 p-6 backdrop-blur-sm shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-shadow duration-300">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm font-medium text-purple-300">STOCKS</div>
                    <div class="mt-2 text-4xl font-bold text-white drop-shadow-lg">{{ $this->stats['stocks'] }}</div>
                </div>
                <div class="text-sm text-purple-400 font-medium">{{ $this->stats['low_stocks'] }} low</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Add/Edit Inventory Form -->
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">{{ $editingWorkId ? 'EDIT CROCHET WORK' : 'NEW CROCHET WORK' }}</h2>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-purple-300 font-medium">{{ $editingWorkId ? 'Update Inventory' : 'Add Inventory' }}</span>
                        @if(!$editingWorkId)
                            <span class="rounded bg-gradient-to-r from-purple-800/60 to-purple-900/60 border border-purple-700/40 px-2 py-0.5 text-xs text-purple-200 font-semibold shadow-sm">Real-time</span>
                        @endif
                    </div>
                </div>
                @if($editingWorkId)
                    <flux:button wire:click="cancelEdit" variant="ghost" size="sm" class="text-purple-400 hover:text-purple-200">
                        Cancel
                    </flux:button>
                @endif
            </div>

            <form wire:submit="saveWork" class="space-y-4">
                <!-- Photo -->
                <div>
                    <label class="block text-sm font-medium text-purple-300 mb-2">Photo</label>
                    @if($existingPhoto && !$photo)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $existingPhoto) }}" alt="Current photo" class="h-20 w-20 rounded object-cover">
                            <p class="mt-1 text-xs text-purple-400">Current photo</p>
                        </div>
                    @endif
                    <input type="file" wire:model="photo" accept="image/jpeg,image/png" class="block w-full text-sm text-purple-300 file:mr-4 file:rounded file:border-0 file:bg-purple-800 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-purple-700">
                    @if ($photo)
                        <p class="mt-1 text-xs text-purple-400">New file chosen: {{ $photo->getClientOriginalName() }}</p>
                    @elseif(!$existingPhoto)
                        <p class="mt-1 text-xs text-purple-400">No file chosen</p>
                    @endif
                    <p class="mt-1 text-xs text-purple-400">JPG/PNG only, max 2MB</p>
                    @error('photo') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Name -->
                <div>
                    <flux:input wire:model="name" label="Name" placeholder="Luna Shell Blanket" class="dark" />
                    @error('name') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Price -->
                <div>
                    <flux:input wire:model="price" type="number" step="0.01" label="Price" placeholder="0.00" class="dark" />
                    @error('price') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Stock -->
                <div>
                    <flux:input wire:model="stock" type="number" label="Stock" placeholder="0" class="dark" />
                    @error('stock') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Material -->
                <div>
                    <flux:select wire:model="material" label="Material" placeholder="Select material" class="dark">
                        <option value="">Select material</option>
                        <option value="Cotton">Cotton</option>
                        <option value="Wool">Wool</option>
                        <option value="Acrylic">Acrylic</option>
                        <option value="Bamboo">Bamboo</option>
                        <option value="Silk">Silk</option>
                        <option value="Other">Other</option>
                    </flux:select>
                    @error('material') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Collection -->
                <div>
                    <flux:select wire:model="collection_id" label="Collection" placeholder="Unassigned" class="dark">
                        <option value="">Unassigned</option>
                        @foreach($this->collections as $collection)
                            <option value="{{ $collection->id }}">{{ $collection->name }}</option>
                        @endforeach
                    </flux:select>
                    @error('collection_id') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Description -->
                <div>
                    <flux:textarea wire:model="description" label="Description" placeholder="Stitch story, palette, or packaging notes" rows="3" class="dark" />
                    @error('description') <span class="text-red-400 text-xs">{{ $message }}</span> @enderror
                </div>

                <!-- Submit Button -->
                <flux:button type="submit" variant="primary" class="w-full bg-gradient-to-r from-purple-800 via-purple-900 to-black hover:from-purple-700 hover:via-purple-800 hover:to-gray-900 shadow-lg shadow-black/50 hover:shadow-xl hover:shadow-black/60 transition-all duration-200">
                    {{ $editingWorkId ? 'UPDATE WORK' : 'SAVE WORK' }}
                </flux:button>
            </form>
        </div>

        <!-- Live Inventory -->
        <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-bold text-white drop-shadow-sm">LIVE INVENTORY</h2>
                    <span class="text-sm text-purple-300 font-medium">Crochet Works</span>
                </div>
                <div class="text-xs text-purple-400/80 font-medium">Last sync {{ now()->format('g:i A') }}</div>
            </div>

            <!-- Search and Filter -->
            <div class="mb-4 space-y-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search by name, material, or description..." class="dark" />
                
                <div class="flex items-center gap-3">
                    <label class="text-sm text-purple-300">Filter by Collection</label>
                    <flux:select wire:model.live="filterCollection" class="dark flex-1">
                        <option value="">All Collections</option>
                        @foreach($this->collections as $collection)
                            <option value="{{ $collection->id }}">{{ $collection->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:button wire:click="clearFilters" variant="ghost" class="text-purple-400 hover:text-purple-200 hover:bg-purple-900/20 border border-purple-800/40">
                        Clear Filters
                    </flux:button>
                    <a href="{{ route('export.inventory-pdf', ['search' => $search, 'collection' => $filterCollection]) }}" class="px-3 py-1.5 text-sm text-white hover:text-purple-50 rounded bg-gradient-to-r from-purple-800 to-purple-900 hover:from-purple-700 hover:to-purple-800 shadow-md shadow-black/30 transition-all duration-200 font-semibold">
                        Export PDF
                    </a>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-purple-800/30">
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">#</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">PHOTO</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">WORK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">COLLECTION</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">PRICE</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">STOCK</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->crochetWorks as $index => $work)
                            <tr class="border-b border-purple-900/20 hover:bg-purple-950/30 transition-colors duration-150">
                                <td class="px-4 py-3 text-sm text-purple-200">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">
                                    @if($work->photo)
                                        <img src="{{ asset('storage/' . $work->photo) }}" alt="{{ $work->name }}" class="h-12 w-12 rounded object-cover">
                                    @else
                                        @php
                                            $initials = strtoupper(substr($work->name, 0, 2));
                                            if (strlen($work->name) > 0 && strpos($work->name, ' ') !== false) {
                                                $words = explode(' ', $work->name);
                                                $initials = strtoupper(substr($words[0], 0, 1) . substr(end($words), 0, 1));
                                            }
                                        @endphp
                                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-purple-800 to-purple-900 text-white font-semibold text-sm shadow-md">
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
                                <td class="px-4 py-3 text-sm text-purple-200">{{ $work->collection?->name ?? 'Unassigned' }}</td>
                                <td class="px-4 py-3 text-sm text-white">${{ number_format($work->price, 2) }}</td>
                                <td class="px-4 py-3">
                                    <span class="text-sm {{ $work->stock < 10 ? 'text-red-400' : 'text-green-400' }}">{{ $work->stock }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <flux:button wire:click="editWork({{ $work->id }})" variant="ghost" size="sm" class="text-purple-400 hover:text-purple-200">
                                            Edit
                                        </flux:button>
                                        <flux:button wire:click="confirmDelete({{ $work->id }})" variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                            Delete
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-purple-400/80">
                                    No crochet works yet. Use the form on the left to craft your first piece.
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
                    <h3 class="text-lg font-semibold text-white mb-2">Delete Crochet Work</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to delete "<span class="font-medium text-white">{{ $deleteWorkName }}</span>"? This action cannot be undone.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelDelete" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="deleteWork" class="bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white shadow-lg shadow-red-900/30">
                            Delete Work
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
