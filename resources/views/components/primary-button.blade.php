<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-ark-navy border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-ark-ink focus:bg-ark-ink active:bg-ark-ink focus:outline-none focus:ring-2 focus:ring-ark-primary focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
