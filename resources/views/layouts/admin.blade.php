@extends('layouts.app')

@section('content')
    <div class="container at-admin-container py-4 py-md-5">
        @include('admin.partials.nav')

        @yield('admin_content')
    </div>
@endsection
