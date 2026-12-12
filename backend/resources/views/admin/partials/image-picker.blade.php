{{-- Image field: upload from the device or paste a link. Expects $current (url|null), optional $label, $removable --}}
<div class="field">
  <span class="lbl">{{ $label ?? __('الصورة') }}</span>
  <div class="imgpick" data-imgpick data-current="{{ $current }}" data-msg-large="{{ __('الصورة أكبر من 4 ميجابايت. اختر صورة أصغر.') }}" data-msg-type="{{ __('نوع الملف غير مدعوم. استخدم JPG أو PNG أو WEBP أو GIF.') }}">
    <div class="tabs" role="tablist">
      <button type="button" class="tab on" data-tab="upload" role="tab"><i class="fa-solid fa-upload"></i> {{ __('رفع من الجهاز') }}</button>
      <button type="button" class="tab" data-tab="link" role="tab"><i class="fa-solid fa-link"></i> {{ __('رابط صورة') }}</button>
    </div>
    <div class="pane" data-pane="upload">
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
      <small>JPG {{ __('أو') }} PNG {{ __('أو') }} WEBP — {{ __('حتى 4 ميجابايت') }}. {{ $hint ?? '' }}</small>
      <small class="field-error" data-file-error role="alert" hidden></small>
      <small class="hint">{{ __('تُضغط الصورة وتُصغَّر تلقائياً لتناسب الموقع وتُحمَّل بسرعة.') }}</small>
    </div>
    <div class="pane" data-pane="link" hidden>
      <input class="ltr" type="url" name="image_url" placeholder="https://example.com/photo.jpg" value="{{ old('image_url') }}">
      <small>{{ __('الرابط لازم يبدأ بـ') }} https:// . {{ __('لو حُذفت الصورة من موقعها الأصلي ستختفي من موقعك أيضاً، لذا الرفع من الجهاز أضمن') }}.</small>
    </div>
    <img class="preview" src="{{ $current }}" alt="{{ __('معاينة الصورة') }}" width="320" height="200" @if(!$current) hidden @endif>
    @if(($removable ?? false) && $current)
      <label class="check"><input type="checkbox" name="remove_image" value="1"> {{ __('حذف الصورة الحالية') }}</label>
    @endif
  </div>
</div>
