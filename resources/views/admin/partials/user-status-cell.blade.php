@if($record->trashed())
    <span class="status-pill status-inactive" title="Soft Deleted on {{ $record->deleted_at?->format('d M Y') }}">
        <span class="status-dot"></span> Deleted
    </span>
@elseif($record->isActive())
    @if(!empty($isSelf))
        <span class="status-pill status-active" title="Currently signed-in account">
            <span class="status-dot"></span> Active
        </span>
    @else
        <button type="button" class="status-pill status-active border-0" style="cursor: pointer;"
            title="Active - click to deactivate"
            onclick="UserLifecycleUI.confirmToggleStatus('{{ $toggleRoute }}', '{{ addslashes($record->name) }}', true)">
            <span class="status-dot"></span> Active
        </button>
    @endif
@else
    <button type="button" class="status-pill status-inactive border-0" style="cursor: pointer;"
        title="Inactive - click to activate"
        onclick="UserLifecycleUI.confirmToggleStatus('{{ $toggleRoute }}', '{{ addslashes($record->name) }}', false)">
        <span class="status-dot"></span> Inactive
    </button>
@endif
