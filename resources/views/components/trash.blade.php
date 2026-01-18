<?php

use App\Models\Collection;
use App\Models\CrochetWork;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public $showRestoreWorkConfirm = false;
    public $showDeleteWorkConfirm = false;
    public $showRestoreCollectionConfirm = false;
    public $showDeleteCollectionConfirm = false;
    public $restoreWorkId = null;
    public $deleteWorkId = null;
    public $restoreCollectionId = null;
    public $deleteCollectionId = null;
    public $restoreWorkName = '';
    public $deleteWorkName = '';
    public $restoreCollectionName = '';
    public $deleteCollectionName = '';
    public $showNotification = false;
    public $notificationMessage = '';
    public $notificationType = 'success';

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

    public function confirmRestoreWork($id): void
    {
        $work = CrochetWork::onlyTrashed()->findOrFail($id);
        $this->restoreWorkId = $id;
        $this->restoreWorkName = $work->name;
        $this->showRestoreWorkConfirm = true;
    }

    public function confirmDeleteWork($id): void
    {
        $work = CrochetWork::onlyTrashed()->findOrFail($id);
        $this->deleteWorkId = $id;
        $this->deleteWorkName = $work->name;
        $this->showDeleteWorkConfirm = true;
    }

    public function confirmRestoreCollection($id): void
    {
        $collection = Collection::onlyTrashed()->findOrFail($id);
        $this->restoreCollectionId = $id;
        $this->restoreCollectionName = $collection->name;
        $this->showRestoreCollectionConfirm = true;
    }

    public function confirmDeleteCollection($id): void
    {
        $collection = Collection::onlyTrashed()->findOrFail($id);
        $this->deleteCollectionId = $id;
        $this->deleteCollectionName = $collection->name;
        $this->showDeleteCollectionConfirm = true;
    }

    public function restoreWork(): void
    {
        if ($this->restoreWorkId) {
            $work = CrochetWork::onlyTrashed()->findOrFail($this->restoreWorkId);
            $workName = $work->name;
            $work->restore();
            $this->showNotification('Crochet work "' . $workName . '" has been restored successfully!', 'success');
            $this->dispatch('work-restored');
            $this->cancelRestoreWork();
        }
    }

    public function permanentlyDeleteWork(): void
    {
        if ($this->deleteWorkId) {
            $work = CrochetWork::onlyTrashed()->findOrFail($this->deleteWorkId);
            $workName = $work->name;
            if ($work->photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($work->photo);
            }
            $work->forceDelete();
            $this->showNotification('Crochet work "' . $workName . '" has been permanently deleted!', 'success');
            $this->dispatch('work-permanently-deleted');
            $this->cancelDeleteWork();
        }
    }

    public function restoreCollection(): void
    {
        if ($this->restoreCollectionId) {
            $collection = Collection::onlyTrashed()->findOrFail($this->restoreCollectionId);
            $collectionName = $collection->name;
            $collection->restore();
            $this->showNotification('Collection "' . $collectionName . '" has been restored successfully!', 'success');
            $this->dispatch('collection-restored');
            $this->cancelRestoreCollection();
        }
    }

    public function permanentlyDeleteCollection(): void
    {
        if ($this->deleteCollectionId) {
            $collection = Collection::onlyTrashed()->findOrFail($this->deleteCollectionId);
            $collectionName = $collection->name;
            $collection->forceDelete();
            $this->showNotification('Collection "' . $collectionName . '" has been permanently deleted!', 'success');
            $this->dispatch('collection-permanently-deleted');
            $this->cancelDeleteCollection();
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

    public function cancelRestoreWork(): void
    {
        $this->showRestoreWorkConfirm = false;
        $this->restoreWorkId = null;
        $this->restoreWorkName = '';
    }

    public function cancelDeleteWork(): void
    {
        $this->showDeleteWorkConfirm = false;
        $this->deleteWorkId = null;
        $this->deleteWorkName = '';
    }

    public function cancelRestoreCollection(): void
    {
        $this->showRestoreCollectionConfirm = false;
        $this->restoreCollectionId = null;
        $this->restoreCollectionName = '';
    }

    public function cancelDeleteCollection(): void
    {
        $this->showDeleteCollectionConfirm = false;
        $this->deleteCollectionId = null;
        $this->deleteCollectionName = '';
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6 p-6">
    <!-- Header -->
    <div class="mb-4">
        <h1 class="text-3xl font-bold text-white drop-shadow-sm">Trash</h1>
        <p class="mt-2 text-sm text-purple-200 font-medium">Manage deleted crochet works</p>
    </div>

    <!-- Deleted Crochet Works -->
    <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
        <div class="mb-4">
            <div class="text-xs font-semibold uppercase text-purple-400/80">DELETED ITEMS</div>
            <h2 class="text-xl font-bold text-white drop-shadow-sm">Crochet Works</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-purple-800/30">
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">PHOTO</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">WORK</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">COLLECTION</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">PRICE</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">DELETED AT</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->deletedWorks as $index => $work)
                        <tr class="border-b border-purple-900/20 hover:bg-purple-950/30 transition-colors duration-150">
                            <td class="px-4 py-3 text-sm text-purple-200">{{ $index + 1 }}</td>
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
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-purple-800 to-purple-900 text-white font-semibold text-sm shadow-md opacity-75">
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
                            <td class="px-4 py-3 text-sm text-purple-300">{{ $work->deleted_at->format('M d, Y g:i A') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <flux:button wire:click="confirmRestoreWork({{ $work->id }})" variant="ghost" size="sm" class="text-green-400 hover:text-green-300">
                                        Restore
                                    </flux:button>
                                    <flux:button wire:click="confirmDeleteWork({{ $work->id }})" variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                        Delete
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-purple-400">
                                Trash is empty. No deleted crochet works.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Deleted Collections -->
    <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/80 to-gray-900 p-6 backdrop-blur-sm shadow-xl shadow-black/50">
        <div class="mb-4">
            <div class="text-xs font-semibold uppercase text-purple-400/80">DELETED ITEMS</div>
            <h2 class="text-xl font-bold text-white drop-shadow-sm">Collections</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-purple-800/30">
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">#</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">NAME</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">COLOR</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">PRODUCTS</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">DELETED AT</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-purple-300">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($this->deletedCollections as $index => $collection)
                        <tr class="border-b border-purple-900/20 hover:bg-purple-950/30 transition-colors duration-150">
                            <td class="px-4 py-3 text-sm text-purple-200">{{ $index + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $collection->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if($collection->color)
                                    <div class="flex items-center gap-2">
                                        <div class="h-4 w-4 rounded" style="background-color: {{ $collection->color }}"></div>
                                        <span class="text-sm text-purple-300">{{ $collection->color }}</span>
                                    </div>
                                @else
                                    <span class="text-sm text-purple-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-purple-200">{{ $collection->crochet_works_count }}</td>
                            <td class="px-4 py-3 text-sm text-purple-300">{{ $collection->deleted_at->format('M d, Y g:i A') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-2">
                                    <flux:button wire:click="confirmRestoreCollection({{ $collection->id }})" variant="ghost" size="sm" class="text-green-400 hover:text-green-300">
                                        Restore
                                    </flux:button>
                                    <flux:button wire:click="confirmDeleteCollection({{ $collection->id }})" variant="ghost" size="sm" class="text-red-400 hover:text-red-300">
                                        Delete
                                    </flux:button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-purple-400">
                                No deleted collections.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Restore Work Confirmation Modal -->
    @if($showRestoreWorkConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-6 shadow-2xl shadow-black/60 max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-900/20 mb-4">
                        <svg class="h-6 w-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">Restore Crochet Work</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to restore "<span class="font-medium text-white">{{ $restoreWorkName }}</span>"? It will be moved back to your active inventory.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelRestoreWork" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="restoreWork" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-500 hover:to-green-600 text-white shadow-lg shadow-green-900/30">
                            Restore Work
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Delete Work Confirmation Modal -->
    @if($showDeleteWorkConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-6 shadow-2xl shadow-black/60 max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-900/20 mb-4">
                        <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">Permanently Delete Work</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to permanently delete "<span class="font-medium text-white">{{ $deleteWorkName }}</span>"? This action cannot be undone and all data will be lost forever.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelDeleteWork" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="permanentlyDeleteWork" class="bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white shadow-lg shadow-red-900/30">
                            Delete Forever
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Restore Collection Confirmation Modal -->
    @if($showRestoreCollectionConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-6 shadow-2xl shadow-black/60 max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-green-900/20 mb-4">
                        <svg class="h-6 w-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">Restore Collection</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to restore "<span class="font-medium text-white">{{ $restoreCollectionName }}</span>"? It will be moved back to your active collections.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelRestoreCollection" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="restoreCollection" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-500 hover:to-green-600 text-white shadow-lg shadow-green-900/30">
                            Restore Collection
                        </flux:button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Delete Collection Confirmation Modal -->
    @if($showDeleteCollectionConfirm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
            <div class="rounded-xl border border-purple-800/40 bg-gradient-to-br from-black via-purple-950/90 to-gray-900 p-6 shadow-2xl shadow-black/60 max-w-md w-full mx-4">
                <div class="text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-900/20 mb-4">
                        <svg class="h-6 w-6 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-white mb-2">Permanently Delete Collection</h3>
                    <p class="text-purple-300 mb-6">
                        Are you sure you want to permanently delete "<span class="font-medium text-white">{{ $deleteCollectionName }}</span>"? This action cannot be undone and all data will be lost forever.
                    </p>
                    <div class="flex gap-3 justify-center">
                        <flux:button wire:click="cancelDeleteCollection" variant="ghost" class="text-purple-400 hover:text-purple-200 border border-purple-800/40">
                            Cancel
                        </flux:button>
                        <flux:button wire:click="permanentlyDeleteCollection" class="bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white shadow-lg shadow-red-900/30">
                            Delete Forever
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
