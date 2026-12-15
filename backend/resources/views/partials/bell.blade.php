<a href="{{ route('notifications') }}" class="btn btn-white btn-sm !px-3 relative" aria-label="Notifications"
   x-data="{ n: 0, async poll(){ try{ this.n = (await api('{{ route('notifications.unread') }}')).count }catch(e){} } }"
   x-init="poll(); setInterval(() => poll(), 30000)">
    🔔<span x-show="n > 0" x-cloak x-text="n > 9 ? '9+' : n" class="absolute -top-2 -right-2 bg-coral text-white text-[11px] font-bold rounded-full min-w-5 h-5 px-1 grid place-items-center border-2 border-[var(--line)]"></span>
</a>
