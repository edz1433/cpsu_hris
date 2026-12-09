{{--
    Dark theme stylesheets: include after every other stylesheet of the page.
    $darkBundle: the generated file that matches the page's own stylesheets
    (app = layouts/master stack, error = error pages, verify = verify page),
    or null for pages whose styles live in their own <style> block.
    media="screen": printing always uses the light theme.
--}}
@php
    $themeCss = function ($path) {
        return asset($path) . '?v=' . @filemtime(public_path($path));
    };
    $darkBundle = $darkBundle ?? null;
@endphp
<link rel="stylesheet" media="screen" href="{{ $themeCss('template/dist/css/dark-mode.css') }}">
@if($darkBundle)
<link rel="stylesheet" media="screen" href="{{ $themeCss('template/dist/css/dark/' . $darkBundle . '.dark.css') }}">
@endif
<link rel="stylesheet" media="screen" href="{{ $themeCss('template/dist/css/dark/inline.dark.css') }}">
<link rel="stylesheet" href="{{ $themeCss('template/dist/css/theme-toggle.css') }}">
