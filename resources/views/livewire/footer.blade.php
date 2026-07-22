<footer class="bg-surface/80 dark:bg-surface-dark/80 backdrop-blur-lg border-t border-slate-200 dark:border-slate-700">
    <div class="max-w-7xl mx-auto px-4 md:px-6 py-4">
        <div class="flex flex-col sm:flex-row justify-between items-center gap-2">
            <div class="flex items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="Lumyna" class="h-5 w-auto object-contain">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    &copy; {{ date('Y') }} All rights reserved.
                </p>
            </div>
            <p class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">v1.0.0 &middot; Laravel {{ app()->version() }}</p>
        </div>
    </div>
</footer>
