@props(['name'])
@php($path = resource_path('icons/'.basename($name).'.svg'))
@if (is_file($path))
{!! str_replace('<svg', '<svg aria-hidden="true" focusable="false" '.$attributes->toHtml(), file_get_contents($path)) !!}
@endif
