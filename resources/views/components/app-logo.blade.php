@props([
    'sidebar' => false,
])

@if($sidebar)
    <flux:sidebar.brand name="Crochetel" {{ $attributes }} class="!bg-gradient-to-r !from-gray-900 !via-purple-900 !to-black !text-white rounded-xl px-4 py-3 shadow-lg shadow-black/50 border border-purple-800/30">
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center text-white mr-3 bg-white/10 rounded-lg backdrop-blur-sm">
            <x-app-logo-icon class="size-6 fill-current text-white drop-shadow-sm" />
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="Crochetel" {{ $attributes }} class="!bg-gradient-to-r !from-gray-900 !via-purple-900 !to-black !text-white rounded-xl px-4 py-3 shadow-lg shadow-black/50 border border-purple-800/30">
        <x-slot name="logo" class="flex aspect-square size-8 items-center justify-center text-white mr-3 bg-white/10 rounded-lg backdrop-blur-sm">
            <x-app-logo-icon class="size-6 fill-current text-white drop-shadow-sm" />
        </x-slot>
    </flux:brand>
@endif
