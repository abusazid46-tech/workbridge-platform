@props(['id', 'title'])

<div id="{{ $id }}" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs" data-modal>
    <div class="wb-card w-full max-w-lg p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
            <button type="button" data-modal-close="{{ $id }}" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>
        <div class="mt-4">{{ $slot }}</div>
    </div>
</div>
