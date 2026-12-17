<x-filament-panels::page>
    <div class="space-y-4">
        @if (method_exists($this, 'getListSubtitle') && filled($this->getListSubtitle()))
            <p class="text-sm text-gray-700 dark:text-gray-300">
                {{ $this->getListSubtitle() }}
            </p>
        @endif

        <div class="min-w-0 overflow-x-auto">
            {{ $this->table }}
        </div>
    </div>
</x-filament-panels::page>
