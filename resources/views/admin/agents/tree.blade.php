@extends('adminlte::page')

@section('title', 'Agent Tree')

@section('content_header')
    <h1 class="m-0">Agent Tree</h1>
    <p class="text-muted mb-0">Recruitment hierarchy. Level badges show depth; click a node to collapse its downline.</p>
@stop

@section('content')
    <div class="card">
        <div class="card-body">
            @forelse ($roots as $root)
                <ul class="tms-tree list-unstyled mb-0">
                    @include('admin.agents._node', ['agent' => $root, 'level' => 1])
                </ul>
            @empty
                <p class="text-muted mb-0">No agents to display.</p>
            @endforelse
        </div>
    </div>
@stop

@push('css')
    <style>
        .tms-tree, .tms-tree ul { list-style: none; }
        .tms-tree ul { margin-left: 1.25rem; border-left: 1px dashed #ced4da; padding-left: 1rem; }
        .tms-node { padding: .25rem 0; }
        .tms-node .code { font-weight: 600; }
        .tms-toggle { cursor: pointer; width: 1.25rem; display: inline-block; text-align: center; color: #6c757d; }
    </style>
@endpush

@push('js')
    <script>
        $(function () {
            $('.tms-toggle').on('click', function () {
                $(this).closest('li').children('ul').slideToggle(120);
                $(this).find('i').toggleClass('fa-minus-square fa-plus-square');
            });
        });
    </script>
@endpush
