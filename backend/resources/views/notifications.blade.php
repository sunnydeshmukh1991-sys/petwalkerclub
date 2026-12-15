@php($u = auth()->user())
@if($u->isAdmin())
<x-layouts.admin title="Notifications">@include('partials.notification-list')</x-layouts.admin>
@else
<x-layouts.app title="Notifications" :role="$u->role">
    <h1 class="text-3xl font-bold mb-5">Notifications 🔔</h1>
    @include('partials.notification-list')
</x-layouts.app>
@endif
