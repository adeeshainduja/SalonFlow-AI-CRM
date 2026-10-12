@props(['status', 'type' => null])

@php
    $statusLower = strtolower($status);
    $badgeClass = 'bg-gray-100 text-gray-700 border-gray-200';
    $dotClass = 'bg-gray-400';

    if (in_array($statusLower, ['confirmed', 'completed', 'active', 'paid', 'approved', 'in stock', 'online', 'solved', 'booked appointment'])) {
        $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        $dotClass = 'bg-emerald-500';
    } elseif (in_array($statusLower, ['in progress', 'pending', 'pending approval', 'on break', 'warning'])) {
        $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        $dotClass = 'bg-amber-500';
    } elseif (in_array($statusLower, ['checked in', 'info', 'rescheduled', 'information provided'])) {
        $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
        $dotClass = 'bg-blue-500';
    } elseif (in_array($statusLower, ['cancelled', 'no show', 'inactive', 'off duty', 'low stock', 'out of stock', 'danger', 'suspended'])) {
        $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
        $dotClass = 'bg-rose-500';
    } elseif (in_array($statusLower, ['primary', 'vip diamond', 'gold glow'])) {
        $badgeClass = 'bg-indigo-50 text-indigo-700 border-indigo-200';
        $dotClass = 'bg-indigo-500';
    }
@endphp

<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $badgeClass }}">
    <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
    {{ $status }}
</span>
