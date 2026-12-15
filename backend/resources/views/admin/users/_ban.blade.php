<form method="POST" action="{{ route('admin.users.ban', $u) }}" x-data="{ o: false }" class="inline">
    @csrf
    @if($u->isBanned())
        <button class="btn btn-mint btn-sm">Unban</button>
    @else
        <button type="button" class="btn btn-white btn-sm" @click="o = !o">🚫 Ban</button>
        <div x-show="o" x-cloak x-collapse class="mt-2 flex gap-2"><input name="reason" class="input !min-h-0 !py-2" placeholder="Reason"><button class="btn btn-ink btn-sm">Confirm</button></div>
    @endif
</form>
