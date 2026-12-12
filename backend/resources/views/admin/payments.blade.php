@extends('layouts.admin')
@section('title', __('بيانات الدفع'))
@section('heading', __('بيانات الدفع'))
@section('content')
@php($blocked = \App\Models\PaymentMethod::blockedCodes())
@php($icons = ['cod' => 'fa-money-bill-wave', 'iban' => 'fa-building-columns', 'instapay' => 'fa-bolt', 'wallet' => 'fa-wallet', 'paypal' => 'fa-paypal', 'card' => 'fa-credit-card'])
@php($labels = ['iban' => [__('اسم صاحب الحساب'), __('رقم الـ IBAN')], 'instapay' => [__('اسم صاحب الحساب'), __('عنوان إنستاباي أو رقم الهاتف')], 'wallet' => [__('اسم صاحب المحفظة'), __('رقم المحفظة')], 'paypal' => [__('الاسم'), __('بريد أو رابط PayPal')]])
<p class="muted">{{ __('هذه البيانات تظهر للعميل في صفحة إتمام الطلب عند اختياره طريقة الدفع. الطرق المعطّلة لا تظهر ولا تُقبل') }}.</p>
<div class="alert alert-ok" style="background:var(--warn-soft);color:var(--warn);border-color:transparent"><i class="fa-solid fa-circle-info"></i><span>{{ __('التحقق من التحويلات يتم يدوياً: راجع الإيصال من صفحة الطلب ثم غيّر حالة الدفع. الدفع بالبطاقة (') }}Paymob) {{ __('يُؤكَّد تلقائياً من البوابة ولا يمكن تغييره يدوياً. لا يوجد ربط تلقائي مع البنك أو') }} PayPal.</span></div>

<form class="form" method="POST" action="{{ route('admin.payments.update') }}">
  @csrf @method('PUT')
  @foreach($methods as $m)
    @php($k = 'methods.'.$m->code)
    <section class="pay-card">
      <header>
        <strong><i class="{{ $m->code === 'paypal' ? 'fa-brands' : 'fa-solid' }} {{ $icons[$m->code] ?? 'fa-credit-card' }}"></i> {{ __('messages.pm_'.$m->code) }}</strong>
        <label class="check"><span class="switch"><input type="checkbox" name="methods[{{ $m->code }}][is_enabled]" value="1" @checked(old('methods') ? !empty(old($k.'.is_enabled')) : $m->is_enabled) @disabled(in_array($m->code, $blocked, true))><span></span></span> {{ __('مفعّلة') }}@if(in_array($m->code, $blocked, true)) <small class="muted">({{ $m->code === 'card' ? __('غير متاحة: أضف مفاتيح Paymob في ملف .env') : __('غير متاحة: لا توجد بوابة دفع إلكتروني') }})</small>@endif</label>
      </header>
      @if(! in_array($m->code, ['cod', 'card'], true))
        <div class="row2">
          <div class="field"><label>{{ $labels[$m->code][0] ?? __('اسم الحساب') }}</label><input name="methods[{{ $m->code }}][account_name]" maxlength="150" value="{{ old($k.'.account_name', $m->account_name) }}"></div>
          <div class="field"><label>{{ $labels[$m->code][1] ?? __('رقم الحساب') }}</label><input class="ltr" name="methods[{{ $m->code }}][account_number]" maxlength="255" value="{{ old($k.'.account_number', $m->account_number) }}"></div>
        </div>
      @endif
      <div class="field"><label>{{ __('تعليمات للعميل (اختياري)') }}</label><textarea name="methods[{{ $m->code }}][instructions]" maxlength="1000" style="min-height:70px" placeholder="{{ $m->code === 'cod' ? __('مثال: جهّز المبلغ كاملاً عند الاستلام.') : __('مثال: بعد التحويل ارفع صورة الإيصال هنا.') }}">{{ old($k.'.instructions', $m->instructions) }}</textarea></div>
      @if(in_array($m->code, config('rich.receipt_required_methods'), true))<small class="muted"><i class="fa-solid fa-paperclip"></i> {{ __('هذه الطريقة تتطلب من العميل رفع إيصال') }}.</small>@endif
    </section>
  @endforeach
  <div class="form-actions"><button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ __('حفظ بيانات الدفع') }}</button></div>
</form>
@endsection
