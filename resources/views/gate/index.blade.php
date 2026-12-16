<x-layouts.gate>
    <h1 class="mb-5 text-2xl font-semibold">{{ $event->name() }}</h1>
    <div x-data="finder(@js(array_map(fn ($party) => $party->referencePrefix(), App\Enums\Party::cases())), @js(url('/gate/t')))">
        <button type="button" x-show="! scanning" @click="scan()" class="btn btn-gold min-h-20 w-full text-xl">Scan QR code</button>

        <div x-show="scanning" x-cloak>
            <div id="camera" class="min-h-72 overflow-hidden rounded-sm bg-black [&_video]:w-full!"></div>
            <div class="mt-3 flex gap-3">
                <button type="button" x-show="torchable" @click="toggleTorch()" :aria-pressed="torch" class="btn btn-outline min-h-14 flex-1 text-lg">Light</button>
                <button type="button" @click="stop()" class="btn btn-outline min-h-14 flex-1 text-lg">Stop</button>
            </div>
        </div>
        <p x-show="problem" x-text="problem" x-cloak role="alert" class="mt-3 bg-deny px-4 py-3"></p>

        <form method="POST" action="{{ route('gate.lookup') }}" class="mt-7">
            @csrf
            <label for="reference" class="block font-semibold">Or type the reference</label>
            <div class="mt-2 flex items-stretch rounded-sm bg-white text-midnight-950 focus-within:ring-4 focus-within:ring-gold-400">
                <span class="grid place-items-center pl-4 text-2xl font-semibold text-midnight-600">{{ $event->party()->referencePrefix() }}-</span>
                <input id="reference" name="reference" value="{{ old('reference') }}" @input="format($event)" placeholder="XXXX-XXXX" required
                    autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" enterkeyhint="search"
                    @error('reference') aria-invalid="true" aria-describedby="reference-error" @enderror
                    class="min-h-16 w-full min-w-0 border-0 bg-transparent px-1 text-2xl font-semibold uppercase placeholder:text-midnight-600/40 focus:ring-0">
            </div>
            @error('reference')
                <p id="reference-error" role="alert" class="mt-3 bg-deny px-4 py-3">{{ $message }}</p>
            @enderror
            <button class="btn btn-outline mt-3 min-h-16 w-full text-xl">Find ticket</button>
        </form>
    </div>

    <div x-data="refresh(@js(route('gate.activity', absolute: false)))" class="mt-10">
        @include('gate.activity')
    </div>
</x-layouts.gate>
