@props(['route', 'icon', 'active' => false])

<a
    href="{{ route($route) }}"
    class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $active ? 'bg-primary-600 text-white shadow-sm' : 'text-primary-100/80 hover:bg-white/10 hover:text-white' }}"
    @if ($active) aria-current="page" @endif
>
    <x-icon :name="$icon" :size="18" class="{{ $active ? 'text-white' : 'text-primary-200/80 group-hover:text-white' }}" />
    <span class="truncate">{{ $slot }}</span>
</a>
