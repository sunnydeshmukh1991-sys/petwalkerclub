@props(['size' => 40, 'text' => true])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 font-display font-bold text-[22px] leading-none']) }}>
    <svg viewBox="0 0 40 40" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" class="wiggle shrink-0"><circle cx="20" cy="20" r="19" fill="#ff5a36"/><g fill="#fff"><ellipse cx="20" cy="25" rx="7" ry="6"/><circle cx="11" cy="17" r="3"/><circle cx="16" cy="11" r="3"/><circle cx="24" cy="11" r="3"/><circle cx="29" cy="17" r="3"/></g></svg>
    @if($text)<span class="whitespace-nowrap">{{ \App\Services\Settings::get('site_name', 'Pet Walker Club') }}</span>@endif
</span>
