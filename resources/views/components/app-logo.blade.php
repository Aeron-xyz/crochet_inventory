@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="CROCHET Inventory System" {{ $attributes }} class="!bg-purple-600 !text-white rounded-lg px-3 py-2">
        <x-slot name="logo" class="flex aspect-square size-6 items-center justify-center text-white mr-2">
            <x-app-logo-icon class="size-5 fill-current text-white" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="CROCHET Inventory System" {{ $attributes }} class="!bg-purple-600 !text-white rounded-lg px-3 py-2">
        <x-slot name="logo" class="flex aspect-square size-6 items-center justify-center text-white mr-2">
            <x-app-logo-icon class="size-5 fill-current text-white" />
        </x-slot>
    </flux:brand>
@endif
