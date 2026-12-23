@props(['name' => 'image', 'id' => 'image', 'current' => null])
{{-- Drag-and-drop photo box. Still a normal <input type="file">, so the form posts it as usual; dropping or choosing a file shows a preview. --}}
<div x-data="{
        over: false, preview: null, fileName: '', error: '',
        pick(files) {
            const f = files && files[0];
            this.error = '';
            if (!f) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) { this.error = 'Use a JPG, PNG or WebP image.'; return; }
            if (f.size > 3 * 1024 * 1024) { this.error = 'The photo must be 3 MB or smaller.'; return; }
            const dt = new DataTransfer(); dt.items.add(f);
            this.$refs.input.files = dt.files;
            this.fileName = f.name;
            this.preview = URL.createObjectURL(f);
        },
        clear() { this.$refs.input.value = ''; this.preview = null; this.fileName = ''; this.error = ''; },
     }"
     @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; pick($event.dataTransfer.files)">
    <label for="{{ $id }}" class="flex cursor-pointer items-center gap-4 rounded-xl border-2 border-dashed p-3 transition"
           :class="over ? 'border-brand bg-brand/10' : 'border-line bg-surface-2 hover:border-brand'">
        <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-canvas text-xs text-muted">
            <template x-if="preview"><img :src="preview" alt="Selected photo" class="size-full object-cover"></template>
            <template x-if="!preview">
                @if ($current)<img src="{{ $current }}" alt="Current photo" class="size-full object-cover">@else<span>No photo</span>@endif
            </template>
        </span>
        <span class="min-w-0 text-sm">
            <b class="block text-brand" x-text="fileName || 'Drag a photo here or click to choose'"></b>
            <span class="text-xs text-muted">JPG, PNG or WebP, up to 3 MB</span>
        </span>
    </label>
    <input x-ref="input" type="file" name="{{ $name }}" id="{{ $id }}" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick($event.target.files)">
    <p x-show="error" x-cloak class="mt-1 text-xs text-bad" x-text="error"></p>
    <button type="button" x-show="preview" x-cloak @click="clear()" class="mt-1 text-xs font-bold text-muted hover:text-brand">Remove selected photo</button>
</div>
