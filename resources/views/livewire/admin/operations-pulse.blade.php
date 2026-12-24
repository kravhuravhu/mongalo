<div wire:poll.20s.visible>
    @include('admin.operations.cards', ['operationCards' => $operationCards])
    <p class="ops-footnote">
        <i class="fas fa-sync-alt" aria-hidden="true"></i>
        Work queues refresh every 20 seconds while visible.
        <span wire:loading>Refreshing...</span>
    </p>
</div>
