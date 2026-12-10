<header class="mb-4 pb-3 border-bottom">
    <h1 class="h4 mb-1">@yield('admin_heading')</h1>
    @hasSection('admin_subtitle')
        <p class="small at-text-2 mb-0">@yield('admin_subtitle')</p>
    @endif
</header>
