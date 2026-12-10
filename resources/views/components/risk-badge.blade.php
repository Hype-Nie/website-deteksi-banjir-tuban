@props(['risk'])
@php $slug = strtolower($risk); @endphp
<span class="risk-badge risk-badge-{{ $slug }}">
    <span class="risk-mark risk-mark-{{ $slug }}" aria-hidden="true"></span>{{ $risk }}
</span>
