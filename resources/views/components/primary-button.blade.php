<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-ark-navy border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest shadow-ark-sm hover:bg-ark-ink focus:bg-ark-ink active:bg-ark-ink active:shadow-none focus:outline-none focus:ring-2 focus:ring-ark-primary focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
