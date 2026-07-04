@php $children = $bySponsor[$agent->id] ?? collect(); @endphp
<li>
    <div class="tms-node">
        @if ($children->count())
            <span class="tms-toggle"><i class="fas fa-minus-square"></i></span>
        @else
            <span class="tms-toggle"><i class="far fa-circle" style="font-size:.6rem"></i></span>
        @endif
        <span class="badge badge-info">L{{ $level }}</span>
        <span class="code">{{ $agent->agent_code }}</span>
        <span class="text-muted">— {{ $agent->user->name ?? '—' }}</span>
        <span class="badge badge-{{ $agent->status === 'active' ? 'success' : 'secondary' }}">{{ $agent->status }}</span>
        @if ($children->count())
            <span class="text-muted small">({{ $children->count() }} direct)</span>
        @endif
    </div>
    @if ($children->count())
        <ul>
            @foreach ($children as $child)
                @include('admin.agents._node', ['agent' => $child, 'level' => $level + 1])
            @endforeach
        </ul>
    @endif
</li>
