@props(['label','name','required'=>false])
<div x-data="{ show:false }" class="relative">
    <x-ui.input
        :label="$label"
        name="{{ $name }}"
        type="password"
        :required="$required"
        x-bind:type="show ? 'text' : 'password'"
        x-on:click.away="show = false"
    />
    <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center px-3 text-text-muted hover:text-primary focus:outline-none">
        <span x-show="!show">
            <x-ui.icon name="eye" size="sm" />
        </span>
        <span x-show="show" style="display: none;">
            <x-ui.icon name="eye-off" size="sm" />
        </span>
    </button>
</div>
