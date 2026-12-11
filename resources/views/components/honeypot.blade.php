{{-- Spam trap: hidden from people, filled in by bots. The server rejects the form if it has a value. --}}
<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
    <label for="hp_website_{{ $id = \Illuminate\Support\Str::random(6) }}">Leave this field empty</label>
    <input type="text" name="hp_website" id="hp_website_{{ $id }}" value="" tabindex="-1" autocomplete="off">
</div>
@error('hp_website')
    <p class="text-sm text-red-600">{{ $message }}</p>
@enderror
