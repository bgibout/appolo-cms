@extends('cms::layouts.site')

@section('content')
    @include('cms::partials.blocs', ['blocks' => $page->visibleBlocks(), 'page' => $page])
@endsection
